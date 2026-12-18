<?php

declare(strict_types=1);

namespace Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tipi\Module\Forms\FormDefinition;
use Tipi\Module\ManifestValidator;
use Tipi\Module\ModuleRegistry;

final class FormDefinitionTest extends TestCase
{
    private const INPUT = [
        'name' => ' Oferta ',
        'button' => 'Wyślij',
        'success' => 'Dziękujemy!',
        'recipient' => 'office@example.org',
        'fields' => [
            'service' => [
                'label' => 'Usługa',
                'type' => 'select',
                'required' => '1',
                'options' => " Projekt \r\nRealizacja\n",
            ],
            'email' => ['label' => 'E-mail', 'type' => 'email', 'options' => 'stare opcje'],
        ],
    ];

    public function testSettingsRoundTripPreservesFieldOrderAndNormalizesOptions(): void
    {
        $definition = FormDefinition::fromPanel(self::INPUT + ['unexpected' => 'x']);
        $data = $definition->data();
        self::assertArrayNotHasKey('unexpected', $data);
        $stored = json_encode($data, JSON_THROW_ON_ERROR);
        $copy = new FormDefinition(json_decode($stored, true, 512, JSON_THROW_ON_ERROR));
        self::assertSame($data, $copy->data());
        self::assertSame('Oferta', $copy->name);
        $fields = $copy->form()->fields();
        self::assertSame(['service', 'email'], array_keys($fields));
        self::assertSame(['Projekt', 'Realizacja'], $fields['service']['options']);
        self::assertTrue($fields['service']['required']);
        self::assertFalse($fields['email']['required']);
        self::assertSame([], $fields['email']['options']);
    }

    public function testRejectsInvalidSettings(): void
    {
        $cases = [
            ['recipient' => "a@example.org\nBcc: b@example.org"],
            ['button' => []],
            ['success' => str_repeat('ą', 501)],
            ['fields' => []],
            ['fields' => ['field' => ['type' => 'text', 'label' => 'X', 'options' => []]]],
            ['fields' => ['field' => ['type' => 'select', 'label' => 'X', 'options' => "Tak\n Tak"]]],
        ];
        foreach ($cases as $input) {
            try {
                FormDefinition::fromPanel($input + self::INPUT);
                self::fail('Przyjęto błędną konfigurację.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotEmpty($exception->getMessage());
            }
        }
    }

    public function testCoreManifest(): void
    {
        $directory = dirname(__DIR__, 2) . '/tipiadmin/tipi/core/forms';
        $manifest = ModuleRegistry::load($directory);
        self::assertSame('forms', $manifest['name'] ?? null);
        $raw = json_decode((string) file_get_contents($directory . '/module.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['errors' => [], 'warnings' => []], ManifestValidator::validate($raw, 'forms'));
    }
}
