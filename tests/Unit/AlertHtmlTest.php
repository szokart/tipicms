<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Accessibility\AlertHtml;

final class AlertHtmlTest extends TestCase
{
    protected function setUp(): void
    {
        $alertPath = dirname(__DIR__, 2) . '/src/Tipi/Accessibility/AlertHtml.php';
        if (!class_exists(AlertHtml::class, false) && is_file($alertPath)) {
            require_once $alertPath;
        }
    }

    public function testRenderAddsSafeExtraClass(): void
    {
        $html = AlertHtml::render('Wiadomość została wysłana.', AlertHtml::TYPE_SUCCESS, true, 'tipi-contact-alert');

        $this->assertStringContainsString('tipi-alert-success', $html);
        $this->assertStringContainsString('tipi-contact-alert', $html);
        $this->assertStringContainsString('Wiadomość została wysłana.', $html);
        $this->assertStringContainsString('role="status"', $html);
    }

    public function testRenderStripsUnsafeExtraClassCharacters(): void
    {
        $html = AlertHtml::render('Błąd', AlertHtml::TYPE_ERROR, false, 'tipi-contact-alert"><script>alert(1)</script>');

        $this->assertStringContainsString('tipi-contact-alert', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('alert(1)', $html);
    }
}
