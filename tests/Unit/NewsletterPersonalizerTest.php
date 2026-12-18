<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Module\Newsletter\Personalizer;

/**
 * personalizacja tresci mailingu (polskie aliasy, pola wlasne).
 */
final class NewsletterPersonalizerTest extends TestCase
{
    public function testReplacesCanonicalAndPolishTokens(): void
    {
        $context = Personalizer::contextFromRow([
            'email' => 'Anna@Sponsor.PL',
            'first_name' => 'Anna',
            'last_name' => 'Kowalska',
            'company' => 'Sponsor S.A.',
            'outlet' => 'Przykladowe Media',
        ], ['site_name' => 'Firma Testowa']);

        $rendered = Personalizer::render(
            'Witaj {{imie}} {{nazwisko}} z {{firma}} / {{redakcja}}. {{email}} - {{site_name}}',
            $context
        );

        self::assertSame(
            'Witaj Anna Kowalska z Sponsor S.A. / Przykladowe Media. anna@sponsor.pl - Firma Testowa',
            $rendered
        );
    }

    public function testUsesFallbackWhenValueIsMissing(): void
    {
        $context = Personalizer::contextFromRow(['email' => 'biuro@firma.pl']);

        self::assertSame(
            'Szanowni Panstwo, zapraszamy',
            Personalizer::render('{{imie|Szanowni Panstwo}}, zapraszamy', $context)
        );
    }

    public function testDropsTokensWithoutValueOrFallback(): void
    {
        $context = Personalizer::contextFromRow(['email' => 'biuro@firma.pl']);

        // Lepiej "Witaj ," niz "Witaj {{imie}}," w mailu do sponsora.
        self::assertSame('Witaj ,', Personalizer::render('Witaj {{imie}},', $context));
    }

    public function testReportsMissingTokensForPanelWarning(): void
    {
        $context = Personalizer::contextFromRow(['email' => 'biuro@firma.pl', 'first_name' => 'Anna']);

        $missing = Personalizer::missingTokens(
            'Witaj {{imie}} z {{firma}}, oferta dla {{redakcja|redakcji}}',
            $context
        );

        self::assertSame(['firma'], $missing, 'imie ma wartosc, redakcja ma wartosc zapasowa');
    }

    public function testReadsCustomFieldsFromJsonColumn(): void
    {
        $context = Personalizer::contextFromRow([
            'email' => 'biuro@firma.pl',
            'custom_fields' => '{"nip":"1234567890","miasto":"Bialystok"}',
        ]);

        self::assertSame(
            'NIP 1234567890, Bialystok',
            Personalizer::render('NIP {{pole:nip}}, {{pole:miasto}}', $context)
        );
        self::assertSame(
            '1234567890',
            Personalizer::render('{{nip}}', $context),
            'pole wlasne dostepne tez bezposrednio'
        );
    }

    public function testCustomFieldCannotOverrideCanonicalField(): void
    {
        $context = Personalizer::contextFromRow([
            'email' => 'biuro@firma.pl',
            'first_name' => 'Anna',
            'custom_fields' => '{"first_name":"Podmieniona"}',
        ]);

        self::assertSame('Anna', Personalizer::render('{{first_name}}', $context));
    }

    public function testIgnoresMalformedCustomFields(): void
    {
        self::assertSame([], Personalizer::decodeCustom('to nie json'));
        self::assertSame([], Personalizer::decodeCustom(null));
        self::assertSame(['a' => '1'], Personalizer::decodeCustom(['A' => 1]));
        self::assertSame([], Personalizer::decodeCustom('{"tab":{"zagniezdzone":1}}'), 'tylko wartosci skalarne');
    }

    public function testTemplateWithoutTokensIsReturnedUntouched(): void
    {
        self::assertSame('Zwykly tekst', Personalizer::render('Zwykly tekst', []));
        self::assertSame([], Personalizer::missingTokens('Zwykly tekst', []));
    }

    public function testTokenMatchingIgnoresWhitespaceAndCase(): void
    {
        $context = Personalizer::contextFromRow(['email' => 'a@b.pl', 'first_name' => 'Anna']);

        self::assertSame('Anna Anna', Personalizer::render('{{ imie }} {{IMIE}}', $context));
    }

    public function testFullNameIsBuiltFromParts(): void
    {
        $context = Personalizer::contextFromRow([
            'email' => 'a@b.pl',
            'first_name' => 'Anna',
            'last_name' => 'Kowalska',
        ]);

        self::assertSame('Anna Kowalska', Personalizer::render('{{imie_nazwisko}}', $context));
    }

    public function testSupportedTokensListIsUsefulForUi(): void
    {
        $tokens = Personalizer::supportedTokens();

        self::assertContains('{{imie}}', $tokens);
        self::assertContains('{{firma}}', $tokens);
        self::assertContains('{{redakcja}}', $tokens);
        self::assertContains('{{unsubscribe_url}}', $tokens);
        self::assertContains('{{pole:nazwa_pola}}', $tokens);
    }
}
