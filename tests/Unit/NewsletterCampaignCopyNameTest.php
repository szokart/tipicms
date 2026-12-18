<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Module\Newsletter\CampaignCopyName;

/**
 * nazwa kopii kampanii (ta sama tresc do kolejnych list).
 */
final class NewsletterCampaignCopyNameTest extends TestCase
{
    public function testFirstCopyGetsPrefix(): void
    {
        self::assertSame('Kopia Zaproszenie dla mediow', CampaignCopyName::next('Zaproszenie dla mediow'));
    }

    public function testSecondCopyIsNumberedInsteadOfDoublePrefix(): void
    {
        self::assertSame('Kopia Zaproszenie (2)', CampaignCopyName::next('Kopia Zaproszenie'));
    }

    public function testFurtherCopiesIncrementTheNumber(): void
    {
        self::assertSame('Kopia Zaproszenie (3)', CampaignCopyName::next('Kopia Zaproszenie (2)'));
        self::assertSame('Kopia Zaproszenie (10)', CampaignCopyName::next('Kopia Zaproszenie (9)'));
    }

    public function testEmptyNameFallsBackToGenericLabel(): void
    {
        self::assertSame('Kopia Kampania', CampaignCopyName::next('   '));
    }

    public function testNameThatOnlySaysKopiaIsStillHandled(): void
    {
        // "Kopia" bez reszty nie wpada w grupe (.+?), wiec dostaje prefiks.
        self::assertSame('Kopia Kopia', CampaignCopyName::next('Kopia'));
    }

    public function testBracketsInOriginalNameAreNotMistakenForCounter(): void
    {
        self::assertSame('Kopia Mecz (Choroszcz)', CampaignCopyName::next('Mecz (Choroszcz)'));
        // Dopiero kopia tej kopii dolicza numer.
        self::assertSame('Kopia Mecz (Choroszcz) (2)', CampaignCopyName::next('Kopia Mecz (Choroszcz)'));
    }

    public function testResultNeverExceedsColumnLimit(): void
    {
        $long = str_repeat('a', 190);

        $first = CampaignCopyName::next($long);
        self::assertSame(190, mb_strlen($first));

        $second = CampaignCopyName::next($first);
        self::assertLessThanOrEqual(190, mb_strlen($second));
        self::assertStringEndsWith(' (2)', $second, 'numer kopii musi przetrwac przyciecie');
    }

    public function testPolishCharactersAreCountedAsSingleCharacters(): void
    {
        $name = str_repeat('ą', 189);

        self::assertLessThanOrEqual(190, mb_strlen(CampaignCopyName::next($name)));
    }
}
