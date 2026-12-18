<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Core\ContentBuilder\BlockRegistry;
use Tipi\Core\ContentBuilder\FormBlock;
use Tipi\Core\ContentBuilder\Renderer;
use Tipi\Module\Forms\FormDefinition;
use Tipi\Module\Forms\PublishedForms;

final class PublishedFormsTest extends TestCase
{
    private const ID = 'form_0123456789abcdef';
    private const BLOCK = ['type' => 'form', 'form_id' => self::ID];
    private int $deliveries = 0;

    protected function setUp(): void
    {
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    /** @param array<string,mixed> $post */
    private function page(array $post = [], int $version = 1, string $recipient = 'office@example.org'): string
    {
        $forms = new PublishedForms(
            7,
            $version,
            $post,
            static fn(string $id) => $id === self::ID ? new FormDefinition([
                'name' => 'Oferta',
                'recipient' => $recipient,
                'button' => 'Wyślij',
                'success' => 'Wysłano!',
                'fields' => ['email' => ['type' => 'email', 'label' => 'E-mail', 'required' => true]],
            ]) : null,
            function (string $to, string $body): bool {
                ++$this->deliveries;
                return $to === 'office@example.org' && $body === 'E-mail: a@example.org';
            }
        );
        $registry = clone BlockRegistry::defaults();
        $registry->register(new FormBlock($forms->display(...)));
        $column = ['width' => 12, 'blocks' => [self::BLOCK, self::BLOCK]];
        return Renderer::render(['rows' => [['columns' => [$column]]]], 'bootstrap_5', $registry);
    }

    /** @return array<string,mixed> */
    private function submission(string $html): array
    {
        preg_match_all('/name="keysec" value="([a-f0-9]+)"/', $html, $tokens);
        self::assertCount(2, $tokens[1]);
        $token = $tokens[1][1];
        $_SESSION['tipi_form_tokens'][$token]['issued_at'] = time() - 10;
        return [
            'keysec' => $token,
            'inquiry' => 'inquiry-7-' . self::ID . '-2',
            'answers' => ['email' => 'a@example.org'],
        ];
    }

    public function testOnlyPublishedInstanceCanSendOnce(): void
    {
        $html = $this->page();
        self::assertStringNotContainsString('office@example.org', $html);
        self::assertStringContainsString('id="inquiry-7-' . self::ID . '-2"', $html);
        $post = $this->submission($html);
        $success = $this->page($post);
        self::assertStringContainsString('Wysłano!', $success);
        self::assertSame(1, substr_count($success, '<form '));
        self::assertStringNotContainsString('Wysłano!', $this->page($post));
        self::assertSame(1, $this->deliveries);
    }

    public function testTokenIsBoundToLayoutInstanceAndConfiguration(): void
    {
        $this->page($this->submission($this->page()), 2);
        $this->page($this->submission($this->page()), 1, 'other@example.org');
        $post = $this->submission($this->page());
        $post['inquiry'] = 'inquiry-7-' . self::ID . '-1';
        $this->page($post);
        self::assertSame(0, $this->deliveries);
    }

    public function testInvalidSubmissionGetsNewTokenAndCannotExpandShortcodes(): void
    {
        $post = $this->submission($this->page());
        $post['answers'] = ['email' => '[newsletter_form]{{test}}'];
        $error = $this->page($post);
        self::assertStringContainsString('aria-invalid="true"', $error);
        self::assertStringNotContainsString('[newsletter_form]', $error);
        self::assertStringNotContainsString('{{test}}', $error);
        $retry = $this->submission($error);
        self::assertNotSame($post['keysec'], $retry['keysec']);
        self::assertStringContainsString('Wysłano!', $this->page($retry));
        self::assertSame(1, $this->deliveries);
    }

    public function testDefaultRegistryIsInertAndDropsUntrustedParameters(): void
    {
        $registry = BlockRegistry::defaults();
        self::assertSame(self::BLOCK, $registry->normalize(self::BLOCK + ['recipient' => 'other@example.org']));
        self::assertSame('', $registry->render(self::BLOCK, 'bootstrap_3'));
        $block = new FormBlock(static fn(string $id) => $id);
        self::assertSame('', $block->render(['form_id' => ['x']], 'bootstrap_3'));
    }
}
