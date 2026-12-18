<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Przypomina o aktualizacji publicznych stron przy podnoszeniu VERSION.
 */
final class PublicVersionLabelsTest extends TestCase
{
    public function testVersionPagesMarkCurrentLine(): void
    {
        $root = dirname(__DIR__, 2);
        [$major, $minor] = explode('.', trim((string) file_get_contents($root . '/VERSION')));
        $anchor = "wersja-{$major}-{$minor}-0";

        foreach (['historia-wersji', 'roadmap'] as $page) {
            $html = (string) file_get_contents($root . '/design/tipi/strukture/general/' . $page . '.php');

            self::assertSame(1, substr_count($html, 'tipi-version-section--current'), $page);
            self::assertStringContainsString('tipi-version-section--current" id="' . $anchor . '"', $html, $page);
            self::assertSame(1, preg_match_all('~href="#([^"]+)">.*<span>aktualn(?:a|ie)</span>~', $html, $match), $page);
            self::assertSame([$anchor], $match[1], $page);
        }

        self::assertStringContainsString(
            "Publiczna wersja: {$major}.{$minor}.",
            (string) file_get_contents($root . '/llms-full.txt')
        );
    }
}
