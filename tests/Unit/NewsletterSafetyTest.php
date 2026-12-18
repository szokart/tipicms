<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class NewsletterSafetyTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 2);
        require_once $this->root . '/tests/Fixtures/newsletter_stubs.php';
    }

    public function testActiveSubscriberIsNotResetByPublicForm(): void
    {
        self::assertSame([], $this->subscriberWrites('active'));
    }

    public function testUnsubscribedAddressCanSignUpAgain(): void
    {
        self::assertContains(['update', 'newsletter_subscribers'], $this->subscriberWrites('unsubscribed'));
    }

    /** @param array<string, string> $post */
    #[DataProvider('actionRequests')]
    public function testStateChangingActionsRequirePostWithToken(string $method, array $post, bool $allowed): void
    {
        require_once $this->root . '/tipiadmin/tipi/local/newsletter/newsletter.class.php';
        $_SERVER['REQUEST_METHOD'] = $method;
        $_POST = $post;

        self::assertSame($allowed, (new \NewsletterModule())->validateAction());
    }

    /** @return array<string, array{string, array<string, string>, bool}> */
    public static function actionRequests(): array
    {
        return [
            'GET' => ['GET', [], false],
            'GET z tokenem' => ['GET', ['keyform' => 'ok'], false],
            'POST bez tokenu' => ['POST', ['id' => '1'], false],
            'POST z tokenem' => ['POST', ['id' => '1', 'keyform' => 'ok'], true],
        ];
    }

    public function testControllerGuardsEveryStateChangingAction(): void
    {
        $source = (string) file_get_contents($this->root . '/tipiadmin/tipi/core/newsletter/controller.php');

        $actions = '(?:delete\w+|queueCampaign|duplicateCampaign|cancelCampaign|clearQueue|retryFailedQueue)';
        self::assertSame(9, preg_match_all('/\$newsletterModule->' . $actions . '\(/', $source));
        self::assertSame(
            9,
            preg_match_all('/\$newsletterGuard\(\) && !?\$newsletterModule->' . $actions . '\(/', $source)
        );
    }

    /** @return list<array{0: string, 1: string}> */
    private function subscriberWrites(string $status): array
    {
        require_once $this->root . '/tipi/core/newsletter/newsletter.class.php';
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REMOTE_ADDR'] = 'phpunit-' . bin2hex(random_bytes(8));
        $token = \Tipi\Security\SpamGuard::issueToken()['token'];
        $_SESSION['tipi_form_tokens'][$token]['issued_at'] = time() - 5;
        $_POST = [
            'keysec' => $token,
            'observer' => 'newsletter',
            'email' => 'osoba@example.com',
            'consent_granted' => '1',
        ];
        $db = 'Db';
        $db::$row = ['id' => 7, 'email' => 'osoba@example.com', 'status' => $status];

        $limiter = new \Tipi\Security\RateLimiter();
        $bucket = 'newsletter-email:' . hash('sha256', 'osoba@example.com');
        $limiter->clear($bucket);
        $class = 'Newsletter';
        call_user_func([new $class(), 'handleSubscribe']);
        $limiter->clear($bucket);
        $limiter->clear('newsletter:' . $_SERVER['REMOTE_ADDR']);

        /** @var list<array{0: string, 1: string}> $writes */
        $writes = $db::$writes;
        return array_values(array_filter(
            $writes,
            static fn (array $write): bool => $write[1] === 'newsletter_subscribers'
        ));
    }
}
