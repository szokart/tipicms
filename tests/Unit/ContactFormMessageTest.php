<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class ContactFormMessageTest extends TestCase
{
    protected function setUp(): void
    {
        $root = dirname(__DIR__, 2);
        $alertPath = $root . '/src/Tipi/Accessibility/AlertHtml.php';
        $textPath = $root . '/tipi/core/text/text.class.php';
        $contactPath = $root . '/tipi/core/contact/contact.class.php';

        if (!class_exists(\Tipi\Accessibility\AlertHtml::class, false) && is_file($alertPath)) {
            require_once $alertPath;
        }
        if (!class_exists(\Text::class, false) && is_file($textPath)) {
            require_once $textPath;
        }
        if (!class_exists(\Contact::class, false) && is_file($contactPath)) {
            require_once $contactPath;
        }
    }

    public function testRenderFormMessageKeepsFormAlertClassWithoutByRefError(): void
    {
        $contact = new \Contact();
        $setter = new ReflectionMethod($contact, 'setFormMessage');
        $setter->invoke($contact, 'Wiadomość została wysłana.', 2);

        $html = $contact->renderFormMessage();

        $this->assertNotSame('', $html);
        $this->assertStringContainsString('Wiadomość została wysłana.', $html);
        $this->assertStringContainsString('tipi-contact-alert', $html);
        $this->assertStringContainsString('tipi-alert-success', $html);
    }
}
