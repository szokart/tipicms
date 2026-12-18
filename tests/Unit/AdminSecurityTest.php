<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Security\AdminAuthToken;
use Tipi\Security\RequestOrigin;

final class AdminSecurityTest extends TestCase
{
    private const SECRET = 'sekret-testowy';

    public function testIssuedTokenIsValidForTheSameUserData(): void
    {
        $token = AdminAuthToken::issue(7, 'hash', 123456, self::SECRET, 1000);

        self::assertTrue(AdminAuthToken::verify($token, 'hash', 123456, self::SECRET, 2000));
    }

    public function testTokenIsRejectedAfterLogoutPasswordChangeExpiryOrTampering(): void
    {
        $token = AdminAuthToken::issue(7, 'hash', 123456, self::SECRET, 1000);

        self::assertFalse(AdminAuthToken::verify($token, 'hash', 654321, self::SECRET, 2000));
        self::assertFalse(AdminAuthToken::verify($token, 'nowy', 123456, self::SECRET, 2000));
        self::assertFalse(AdminAuthToken::verify($token, 'hash', 123456, 'inny', 2000));
        self::assertFalse(AdminAuthToken::verify($token, 'hash', 123456, self::SECRET, 1000 + AdminAuthToken::TTL_SECONDS));
        self::assertFalse(AdminAuthToken::verify(str_replace('v1.7.', 'v1.1.', $token), 'hash', 123456, self::SECRET, 2000));
        self::assertNull(AdminAuthToken::parse('1234567-7654321'));
    }

    public function testForeignRequestsCannotTriggerActions(): void
    {
        $foreign = ['REQUEST_METHOD' => 'GET', 'HTTP_SEC_FETCH_SITE' => 'cross-site'];
        $own = ['REQUEST_METHOD' => 'GET', 'HTTP_SEC_FETCH_SITE' => 'same-origin'];

        self::assertTrue(RequestOrigin::shouldBlock($foreign, ['users', 'del', '3']));
        self::assertFalse(RequestOrigin::shouldBlock($foreign, ['posts', 'edit', '3']));
        self::assertFalse(RequestOrigin::shouldBlock($own, ['users', 'del', '3']));
        self::assertTrue(RequestOrigin::shouldBlock(
            ['REQUEST_METHOD' => 'POST', 'HTTP_HOST' => 'a.pl', 'HTTP_REFERER' => 'https://b.pl/x'],
            ['posts', 'save']
        ));
    }
}
