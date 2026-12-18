<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tipi\Admin\AiConnectionStore;
use Tipi\Admin\AiSecretCipher;

final class AiSecretCipherTest extends TestCase
{
    private string|false $previousKey;

    protected function setUp(): void
    {
        $this->previousKey = getenv('TIPI_AI_ENCRYPTION_KEY');
        putenv('TIPI_AI_ENCRYPTION_KEY=' . base64_encode(str_repeat('a', 32)));
    }

    protected function tearDown(): void
    {
        putenv($this->previousKey === false ? 'TIPI_AI_ENCRYPTION_KEY' : 'TIPI_AI_ENCRYPTION_KEY=' . $this->previousKey);
    }

    public function testEncryptsAndDecryptsWithoutExposingPlaintext(): void
    {
        $encrypted = AiSecretCipher::encrypt('tajny-klucz-api');

        self::assertStringStartsWith('v1:', $encrypted);
        self::assertStringNotContainsString('tajny-klucz-api', $encrypted);
        self::assertSame('tajny-klucz-api', AiSecretCipher::decrypt($encrypted));
        self::assertNotSame($encrypted, AiSecretCipher::encrypt('tajny-klucz-api'));
    }

    public function testRejectsTamperedCiphertext(): void
    {
        $encrypted = AiSecretCipher::encrypt('tajny-klucz-api');
        $payload = base64_decode(substr($encrypted, 3), true);
        self::assertIsString($payload);
        $payload[30] = chr(ord($payload[30]) ^ 1);

        $this->expectException(RuntimeException::class);
        AiSecretCipher::decrypt('v1:' . base64_encode($payload));
    }

    public function testRejectsInvalidModelBeforeWriting(): void
    {
        $this->expectException(RuntimeException::class);
        AiConnectionStore::save('openai', "model\nother", 'key', false);
    }
}
