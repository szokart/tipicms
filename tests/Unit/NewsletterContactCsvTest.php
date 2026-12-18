<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Module\Newsletter\ContactCsv;

/**
 * import list kontaktowych (sponsorzy, media) z arkuszy klubu.
 */
final class NewsletterContactCsvTest extends TestCase
{
    public function testParsesPolishSemicolonSheetWithBom(): void
    {
        $csv = "\xEF\xBB\xBFemail;imie;nazwisko;firma;redakcja;grupa;podstawa;zrodlo;data zgody\r\n"
            . "Kontakt@Sponsor.PL;Anna;Kowalska;Sponsor S.A.;;Sponsorzy|VIP;"
            . "uzasadniony interes;targi 2026;02.10.2026\r\n"
            . "redakcja@media.pl;Jan;Nowak;;Przykladowe Media;Media;zgoda;baza prasowa;2026-09-15\r\n";

        $parsed = ContactCsv::parse($csv);

        self::assertSame(';', $parsed['delimiter']);
        self::assertSame([], $parsed['errors']);
        self::assertCount(2, $parsed['rows']);

        $first = $parsed['rows'][0];
        self::assertSame('kontakt@sponsor.pl', $first['email'], 'adres powinien byc znormalizowany do malych liter');
        self::assertSame('Anna', $first['first_name']);
        self::assertSame('Sponsor S.A.', $first['company']);
        self::assertSame(['Sponsorzy', 'VIP'], $first['groups']);
        self::assertSame('legitimate_interest', $first['legal_basis']);
        self::assertSame('targi 2026', $first['consent_source']);
        self::assertSame('2026-10-02 00:00:00', $first['consent_at']);

        $second = $parsed['rows'][1];
        self::assertSame('Przykladowe Media', $second['outlet']);
        self::assertSame('consent', $second['legal_basis']);
    }

    public function testDetectsCommaDelimiterAndEnglishHeaders(): void
    {
        $csv = "email,first_name,company,status\n"
            . "a@b.pl,Ola,Firma,active\n";

        $parsed = ContactCsv::parse($csv);

        self::assertSame(',', $parsed['delimiter']);
        self::assertSame('Ola', $parsed['rows'][0]['first_name']);
        self::assertSame('active', $parsed['rows'][0]['status']);
    }

    public function testReportsInvalidAddressesAndSkipsDuplicates(): void
    {
        $csv = "email;imie\n"
            . "ok@example.pl;Ala\n"
            . "to-nie-jest-mail;Bob\n"
            . "OK@example.pl;Ala druga\n"
            . ";\n";

        $parsed = ContactCsv::parse($csv);

        self::assertCount(1, $parsed['rows'], 'zostaje tylko pierwszy poprawny, unikalny adres');
        self::assertSame('ok@example.pl', $parsed['rows'][0]['email']);
        self::assertSame(3, $parsed['skipped']);
        self::assertCount(2, $parsed['errors']);
        self::assertStringContainsString('niepoprawny adres', $parsed['errors'][0]);
        self::assertStringContainsString('powtarza sie', $parsed['errors'][1]);
    }

    public function testAcceptsSheetWithoutHeaderWhenFirstCellIsEmail(): void
    {
        $csv = "jan@example.pl;Jan;Kowalski;Firma Jana\n"
            . "ola@example.pl;Ola;Nowak;\n";

        $parsed = ContactCsv::parse($csv);

        self::assertCount(2, $parsed['rows']);
        self::assertSame('jan@example.pl', $parsed['rows'][0]['email']);
        self::assertSame('Firma Jana', $parsed['rows'][0]['company']);
    }

    public function testRejectsSheetWithoutEmailColumn(): void
    {
        $parsed = ContactCsv::parse("imie;nazwisko\nAla;Kot\n");

        self::assertSame([], $parsed['rows']);
        self::assertStringContainsString('adresem e-mail', $parsed['errors'][0]);
    }

    public function testEmptyInputIsReportedNotCrashing(): void
    {
        $parsed = ContactCsv::parse("   \n");

        self::assertSame([], $parsed['rows']);
        self::assertNotSame([], $parsed['errors']);
    }

    public function testExportIsExcelFriendlyAndEscapesSeparators(): void
    {
        $csv = ContactCsv::export([
            [
                'email' => 'a@b.pl',
                'first_name' => 'Anna',
                'company' => 'Firma; z przecinkiem',
                'groups' => ['Sponsorzy', 'Media'],
                'notes' => 'cytat "w srodku"',
            ],
        ]);

        self::assertStringStartsWith("\xEF\xBB\xBF", $csv, 'BOM, zeby Excel wykryl UTF-8');
        self::assertStringContainsString('email;first_name', $csv);
        self::assertStringContainsString('"Firma; z przecinkiem"', $csv);
        self::assertStringContainsString('Sponsorzy|Media', $csv);
        self::assertStringContainsString('"cytat ""w srodku"""', $csv);
    }

    public function testExportRoundTripsThroughParse(): void
    {
        $csv = ContactCsv::export([
            [
                'email' => 'a@b.pl',
                'first_name' => 'Anna',
                'last_name' => 'Kowalska',
                'company' => 'Firma; z przecinkiem',
                'groups' => ['Sponsorzy', 'Media'],
                'legal_basis' => 'legitimate_interest',
            ],
        ]);

        $parsed = ContactCsv::parse($csv);

        self::assertCount(1, $parsed['rows']);
        self::assertSame('Firma; z przecinkiem', $parsed['rows'][0]['company']);
        self::assertSame(['Sponsorzy', 'Media'], $parsed['rows'][0]['groups']);
        self::assertSame('legitimate_interest', $parsed['rows'][0]['legal_basis']);
    }

    /** @return list<array{0: string, 1: string}> */
    public static function legalBases(): array
    {
        return [
            ['', 'consent'],
            ['zgoda', 'consent'],
            ['uzasadniony interes', 'legitimate_interest'],
            ['uzasadniony interes', 'legitimate_interest'],
            ['UMOWA', 'contract'],
            ['cos dziwnego', 'consent'],
        ];
    }

    /** @dataProvider legalBases */
    public function testNormalizesLegalBasis(string $input, string $expected): void
    {
        self::assertSame($expected, ContactCsv::normalizeLegalBasis($input));
    }

    public function testNormalizesPolishStatusLabels(): void
    {
        self::assertSame('active', ContactCsv::normalizeStatus('aktywny'));
        self::assertSame('unsubscribed', ContactCsv::normalizeStatus('wypisany'));
        self::assertSame('active', ContactCsv::normalizeStatus('nieznane'));
    }
}
