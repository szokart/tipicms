<?php

declare(strict_types=1);

namespace Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tipi\Module\Forms\InquiryForm;
use Tipi\Module\Forms\InquiryFormView;
use Tipi\Module\Forms\InquiryMailer;
use Tipi\Security\SpamGuard;

final class InquiryFormTest extends TestCase
{
    private const FIELDS = [
        'name' => ['type' => 'text', 'label' => 'Imię'],
        'email' => ['type' => 'email', 'label' => 'E-mail', 'required' => true],
        'service' => ['type' => 'select', 'label' => 'Usługa', 'options' => ['Strona', 'Sklep']],
        'message' => ['type' => 'textarea', 'label' => 'Opis', 'required' => true],
        'confirm' => ['type' => 'checkbox', 'label' => 'Potwierdzam', 'required' => true],
    ];

    private const ANSWERS = [
        'name' => 'Anna',
        'email' => 'anna@example.org',
        'service' => 'Strona',
        'message' => 'Dzień dobry, proszę o wycenę.',
        'confirm' => '1',
    ];

    protected function setUp(): void
    {
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    /** @return array<string,mixed> */
    private function post(): array
    {
        $token = SpamGuard::issueToken()['token'];
        $_SESSION['tipi_form_tokens'][$token]['issued_at'] = time() - 30;
        return ['keysec' => $token, 'answers' => self::ANSWERS, 'recipient' => 'other@example.org'];
    }

    public function testDeliveryUsesConfiguredRecipientAndConsumesToken(): void
    {
        $form = new InquiryForm('office@example.org', self::FIELDS);
        $post = $this->post();
        $messages = [];
        $send = static function (string $recipient, string $body) use (&$messages): bool {
            $messages[] = [$recipient, $body];
            return true;
        };
        $result = $form->submit($post, $send);
        self::assertTrue($result['sent']);
        self::assertSame([], $result['values']);
        self::assertFalse($form->submit($post, $send)['sent']);
        self::assertCount(1, $messages);
        self::assertSame('office@example.org', $messages[0][0]);
        self::assertStringContainsString('Potwierdzam: Tak', $messages[0][1]);
        self::assertStringContainsString('Usługa: Strona', $messages[0][1]);
        self::assertSame(
            '<p role="status">Dziękujemy!</p>',
            (new InquiryFormView())->render($form, 'offer', '', $result, 'Dziękujemy!')
        );
    }

    public function testSummaryLinksToFieldsAndPreservesEscapedAnswers(): void
    {
        $form = new InquiryForm('office@example.org', self::FIELDS);
        $post = $this->post();
        $post['answers'] = ['email' => 'x', 'message' => '</textarea><script>', 'service' => 'Strona'];
        $result = $form->submit($post, static fn() => self::fail());
        self::assertSame(['email', 'confirm'], array_keys($result['errors']));
        $html = (new InquiryFormView())->render($form, 'offer', 'new', $result);
        foreach (['email', 'confirm'] as $key) {
            self::assertStringContainsString('href="#offer-' . $key . '"', $html);
            self::assertStringContainsString('aria-describedby="offer-' . $key . '-error"', $html);
            self::assertStringContainsString('id="offer-' . $key . '-error"', $html);
        }
        self::assertStringContainsString('&lt;&#47;textarea&gt;&lt;script&gt;', $html);
        self::assertStringContainsString('value="Strona" selected', $html);
        self::assertStringNotContainsString('office@example.org', $html);
    }

    public function testMalformedOrSpamSubmissionsNeverReachTransport(): void
    {
        $form = new InquiryForm('office@example.org', self::FIELDS);
        $cases = [
            ['answers' => ['service' => 'Inne', 'name' => [], 'confirm' => '0'] + self::ANSWERS],
            ['answers' => ['message' => str_repeat('ą', 5001)] + self::ANSWERS],
            ['answers' => ['message' => 'https://a.org https://b.org'] + self::ANSWERS],
            ['answers' => ['email' => "a@example.org\r\nBcc: b@example.org"] + self::ANSWERS],
            ['answers' => 'x'], ['keysec' => []], ['kontakt_www' => 'bot'],
        ];
        foreach ($cases as $changes) {
            $result = $form->submit($changes + $this->post(), static fn() => self::fail());
            self::assertNotEmpty($result['errors']);
        }
    }

    public function testFailedTransportPreservesInput(): void
    {
        $form = new InquiryForm('office@example.org', self::FIELDS);
        $result = $form->submit($this->post(), static fn() => false);
        self::assertFalse($result['sent']);
        self::assertArrayHasKey('', $result['errors']);
        self::assertSame(self::ANSWERS, $result['values']);
    }

    public function testMailEscapesHtmlAndKeepsPlainText(): void
    {
        $body = "Opis: <b>tekst</b>\nTermin: maj";
        $message = (new InquiryMailer('site@example.org'))->message('office@example.org', $body);
        self::assertSame($body, $message['body_text']);
        self::assertSame("Opis: &lt;b&gt;tekst&lt;/b&gt;<br>\nTermin: maj", $message['tresc']);
        self::assertSame('site@example.org', $message['nadawca']);
        self::assertSame('office@example.org', $message['odbiorca']);
    }

    public function testSelectRequiresOptions(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new InquiryForm('office@example.org', ['service' => ['type' => 'select', 'label' => 'Usługa']]);
    }
}
