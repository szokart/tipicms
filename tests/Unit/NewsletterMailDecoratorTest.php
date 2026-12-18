<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Module\Newsletter\MailDecorator;

/**
 * wymogi RODO i dostarczalnosci: wypis w kazdym mailu + List-Unsubscribe.
 */
final class NewsletterMailDecoratorTest extends TestCase
{
    private const URL = 'https://example.org/?newsletter_unsubscribe_token=abc123';

    public function testAppendsUnsubscribeBlockWhenMissing(): void
    {
        $html = MailDecorator::ensureUnsubscribeHtml(
            '<p>Zapraszamy na mecz.</p>',
            self::URL,
            'Firma Testowa, ul. Przykladowa 1'
        );

        self::assertStringContainsString(self::URL, $html);
        self::assertStringContainsString('Wypisz się', $html);
        self::assertStringContainsString('Firma Testowa, ul. Przykladowa 1', $html);
    }

    public function testDoesNotDuplicateUnsubscribeLinkAlreadyInContent(): void
    {
        $html = '<p>Tresc <a href="' . self::URL . '">wypisz mnie</a></p>';

        self::assertSame($html, MailDecorator::ensureUnsubscribeHtml($html, self::URL));
    }

    public function testRecognisesEncodedAmpersandInExistingLink(): void
    {
        $url = 'https://example.org/newsletter?a=1&newsletter_unsubscribe_token=abc';
        $html = '<p><a href="https://example.org/newsletter?a=1&amp;'
            . 'newsletter_unsubscribe_token=abc">wypis</a></p>';

        self::assertTrue(MailDecorator::containsUrl($html, $url));
        self::assertSame($html, MailDecorator::ensureUnsubscribeHtml($html, $url));
    }

    public function testInjectsBlockBeforeClosingBodyTag(): void
    {
        $html = MailDecorator::ensureUnsubscribeHtml('<html><body><p>Hej</p></body></html>', self::URL);

        self::assertStringEndsWith('</body></html>', $html);
        self::assertStringContainsString('Wypisz się</a>', $html);
        self::assertSame(1, substr_count($html, '</body>'));
    }

    public function testEmptyUrlLeavesContentAlone(): void
    {
        self::assertSame('<p>Hej</p>', MailDecorator::ensureUnsubscribeHtml('<p>Hej</p>', ''));
        self::assertSame('Hej', MailDecorator::ensureUnsubscribeText('Hej', ''));
    }

    public function testTextVersionGetsUnsubscribeLineOnce(): void
    {
        $once = MailDecorator::ensureUnsubscribeText('Zapraszamy.', self::URL);
        $twice = MailDecorator::ensureUnsubscribeText($once, self::URL);

        self::assertStringContainsString(self::URL, $once);
        self::assertSame($once, $twice);
    }

    public function testHtmlToTextKeepsLinkTargetsAndStructure(): void
    {
        $text = MailDecorator::htmlToText(
            '<h2>Mecz</h2><p>Zapraszamy w <strong>sobote</strong>.</p>'
            . '<ul><li>godz. 12:00</li></ul>'
            . '<p><a href="https://example.org/mecz">Szczegoly</a></p>'
        );

        self::assertStringContainsString('Mecz', $text);
        self::assertStringContainsString('Zapraszamy w sobote.', $text);
        self::assertStringContainsString('- godz. 12:00', $text);
        self::assertStringContainsString('Szczegoly (https://example.org/mecz)', $text);
        self::assertStringNotContainsString('<', $text);
        self::assertStringNotContainsString("\n\n\n", $text);
    }

    public function testHtmlToTextDecodesEntities(): void
    {
        self::assertSame(
            'Firma & Sponsorzy "2026"',
            MailDecorator::htmlToText('<p>Firma &amp; Sponsorzy &quot;2026&quot;</p>')
        );
    }

    public function testBulkHeadersCarryListUnsubscribeAndOneClick(): void
    {
        $headers = MailDecorator::bulkHeaders(self::URL, 'biuro@example.org', '7');

        self::assertSame('bulk', $headers['Precedence']);
        self::assertSame(
            '<' . self::URL . '>, <mailto:biuro@example.org?subject=unsubscribe>',
            $headers['List-Unsubscribe']
        );
        self::assertSame('List-Unsubscribe=One-Click', $headers['List-Unsubscribe-Post']);
        self::assertSame('7', $headers['X-Campaign-Id']);
    }

    public function testOneClickHeaderOnlyForHttpsTarget(): void
    {
        $headers = MailDecorator::bulkHeaders('http://example.org/?newsletter_unsubscribe_token=abc');

        self::assertArrayHasKey('List-Unsubscribe', $headers);
        self::assertArrayNotHasKey('List-Unsubscribe-Post', $headers, 'One-Click wymaga endpointu HTTPS');
    }

    public function testHeadersWithoutAnyUnsubscribeTargetOmitListHeader(): void
    {
        $headers = MailDecorator::bulkHeaders('', '');

        self::assertArrayNotHasKey('List-Unsubscribe', $headers);
        self::assertArrayNotHasKey('List-Unsubscribe-Post', $headers);
        self::assertSame('bulk', $headers['Precedence']);
    }
}
