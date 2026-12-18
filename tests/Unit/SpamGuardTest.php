<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Security\SpamGuard;

final class SpamGuardTest extends TestCase
{
    /** @var array<string,string> */
    private const CLEAN_FIELDS = [
        'imie' => 'Anna Kowalska',
        'emailx' => 'anna@example.com',
        'tel' => '500000000',
        'tresc' => 'Dzień dobry, chciałabym zapisać się na zajęcia jogi w czwartek. Czy są wolne miejsca?',
    ];

    protected function setUp(): void
    {
        $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (test)';
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testNewsletterTokenCanOnlyBeUsedOnce(): void
    {
        $post = $this->postWithToken() + ['first_name' => 'Łucja'];
        $this->assertNull(SpamGuard::inspectNewsletter($post));
        $this->assertNotNull(SpamGuard::inspectNewsletter($post));
    }

    public function testNewsletterRejectsTrapAndMalformedNames(): void
    {
        foreach ([['website' => 'bot'], ['last_name' => ['x']], ['first_name' => 'https://example.test']] as $fields) {
            $this->assertNotNull(SpamGuard::inspectNewsletter($this->postWithToken() + $fields));
        }
    }

    public function testCleanSubmissionPasses(): void
    {
        $post = $this->postWithToken();

        $this->assertNull(SpamGuard::inspect($post, self::CLEAN_FIELDS));
    }

    public function testHoneypotRejects(): void
    {
        $post = $this->postWithToken();
        $post[SpamGuard::HONEYPOT_FIELD] = 'https://spam.example';

        $this->assertSame('honeypot wypelniony', SpamGuard::inspect($post, self::CLEAN_FIELDS));
    }

    public function testMissingTokenRejects(): void
    {
        $this->assertSame(
            'brak lub nieprawidlowy token formularza',
            SpamGuard::inspect(['observer' => 'contact'], self::CLEAN_FIELDS)
        );
    }

    public function testTokenCannotBeUsedTwice(): void
    {
        $post = $this->postWithToken();

        $this->assertNull(SpamGuard::inspect($post, self::CLEAN_FIELDS));
        $this->assertSame(
            'token nieznany, przedawniony lub juz uzyty',
            SpamGuard::inspect($post, self::CLEAN_FIELDS)
        );
    }

    public function testSubmissionFasterThanMinimumRejects(): void
    {
        $post = $this->postWithToken(0);

        $this->assertStringContainsString('za szybko', (string) SpamGuard::inspect($post, self::CLEAN_FIELDS));
    }

    public function testTokenIssuedForAnotherBrowserRejects(): void
    {
        $post = $this->postWithToken();
        $_SERVER['HTTP_USER_AGENT'] = 'curl/8.4.0';

        $this->assertSame(
            'token wystawiony dla innej przegladarki',
            SpamGuard::inspect($post, self::CLEAN_FIELDS)
        );
    }

    public function testRandomStringInNameRejects(): void
    {
        $fields = self::CLEAN_FIELDS;
        $fields['imie'] = 'KYrrEJIhbzkZMnlic';

        $this->assertSame(
            'losowy ciag znakow w polu imie',
            SpamGuard::inspect($this->postWithToken(), $fields)
        );
    }

    public function testRandomStringInMessageRejects(): void
    {
        $fields = self::CLEAN_FIELDS;
        $fields['tresc'] = 'CHEHQYalsRbwthIugy';

        $this->assertSame(
            'losowy ciag znakow w tresci',
            SpamGuard::inspect($this->postWithToken(), $fields)
        );
    }

    public function testCamelCaseWordsAreNotTreatedAsRandom(): void
    {
        $fields = self::CLEAN_FIELDS;
        $fields['imie'] = 'Anna McDonald-Przybyszewska';
        $fields['tresc'] = 'Piszę w sprawie zajęć jogi dla początkujących. Proszę o grafik na przyszły tydzień.';

        $this->assertNull(SpamGuard::inspect($this->postWithToken(), $fields));
    }

    public function testHeaderInjectionRejects(): void
    {
        $fields = self::CLEAN_FIELDS;
        $fields['emailx'] = "anna@example.com\r\nBcc: ofiara@example.com";

        $this->assertStringContainsString(
            'wstrzykniecia naglowkow',
            (string) SpamGuard::inspect($this->postWithToken(), $fields)
        );
    }

    /**
     * Regresja po tescie odbioru E2 (4.12.2026): jeden adres zawierajacy
     * "www." byl liczony jako dwa linki, wiec prawdziwe zgloszenie
     * z pojedynczym linkiem konczylo sie odrzuceniem.
     */
    public function testSingleLinkWithWwwPasses(): void
    {
        $fields = self::CLEAN_FIELDS;
        $fields['tresc'] = 'Dzień dobry, piszę w sprawie zajęć. https://www.facebook.com/example — proszę o kontakt.';

        $this->assertNull(SpamGuard::inspect($this->postWithToken(), $fields));
    }

    public function testBareWwwLinkPasses(): void
    {
        $fields = self::CLEAN_FIELDS;
        $fields['tresc'] = 'Witam, znalazłam Was przez www.google.pl i chciałabym zapisać się na zajęcia jutro.';

        $this->assertNull(SpamGuard::inspect($this->postWithToken(), $fields));
    }

    public function testTwoLinksInMessageReject(): void
    {
        $fields = self::CLEAN_FIELDS;
        $fields['tresc'] = 'Zapraszam na https://www.a.example oraz https://www.b.example, proszę o kontakt.';

        $this->assertSame(
            'co najmniej 2 linki w tresci',
            SpamGuard::inspect($this->postWithToken(), $fields)
        );
    }

    /**
     * Zgloszenie z waznym tokenem. $ageSeconds pozwala udawac formularz
     * wypelniany odpowiednio dlugo bez czekania w tescie.
     *
     * @return array<string,string>
     */
    private function postWithToken(int $ageSeconds = 30): array
    {
        $issued = SpamGuard::issueToken();
        $token = $issued['token'];

        $_SESSION['tipi_form_tokens'][$token]['issued_at'] = time() - $ageSeconds;

        return [
            'observer' => 'contact',
            SpamGuard::TOKEN_FIELD => $token,
            SpamGuard::HONEYPOT_FIELD => '',
        ];
    }
}
