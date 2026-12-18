<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Security\SettingSecret;

final class SettingSecretTest extends TestCase
{
    private const SECRET = 'sekret-testowy';

    public function testProtectedValueIsNotPlainAndCanBeRead(): void
    {
        $stored = SettingSecret::protect('haslo-smtp', self::SECRET);

        self::assertStringStartsWith('enc:v1:', $stored);
        self::assertStringNotContainsString('haslo-smtp', $stored);
        self::assertSame('haslo-smtp', SettingSecret::reveal($stored, self::SECRET));
    }

    public function testPlainLegacyValuePassesAndWrongSecretGivesEmptyString(): void
    {
        self::assertSame('stare-haslo', SettingSecret::reveal('stare-haslo', self::SECRET));
        self::assertSame('', SettingSecret::reveal(SettingSecret::protect('x', self::SECRET), 'inny'));
        self::assertSame('', SettingSecret::protect('', self::SECRET));
    }
}
