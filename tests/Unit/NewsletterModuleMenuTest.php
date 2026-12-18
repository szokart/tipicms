<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Module\Newsletter\NewsletterSchema;

/**
 * menu modulu prowadzi do sekcji, nie do formularzy dodawania.
 *
 * Wcześniej w menu byly "Nowa grupa" i "Nowy subskrybent", wiec z menu nie
 * dalo sie wejsc na liste grup ani szablonow.
 */
final class NewsletterModuleMenuTest extends TestCase
{
    private const VIEW_DIR = '/tipiadmin/panel/strukture/general/newsletter/';

    public function testMenuHasTheSectionsForNewsletter(): void
    {
        $names = array_column(NewsletterSchema::MODULE_SUBMENU, 'name');

        self::assertContains('Grupy', $names);
        self::assertContains('Szablony', $names);
        self::assertContains('Kampanie', $names);
        self::assertContains('Kontakty', $names);
    }

    public function testMenuDoesNotOfferAddNewFormsAsSections(): void
    {
        foreach (NewsletterSchema::MODULE_SUBMENU as $item) {
            $name = (string) $item['name'];
            $url = (string) $item['url'];

            self::assertDoesNotMatchRegularExpression(
                '~^Now[ya]\s~ui',
                $name,
                'Pozycja menu "' . $name . '" to formularz dodawania, a nie sekcja.'
            );

            self::assertStringNotContainsString(
                '-new',
                $url,
                'Pozycja menu "' . $name . '" prowadzi do formularza dodawania (' . $url . ').'
            );
        }
    }

    public function testEveryMenuEntryPointsToAnExistingView(): void
    {
        $root = defined('ROOT_DIR') ? rtrim((string) ROOT_DIR, '/\\') : dirname(__DIR__, 2);

        foreach (NewsletterSchema::MODULE_SUBMENU as $item) {
            $url = (string) $item['url'];
            $view = $url === '' ? 'index.php' : $url . '.php';
            $path = $root . self::VIEW_DIR . $view;

            self::assertFileExists(
                $path,
                'Pozycja menu "' . (string) $item['name'] . '" prowadzi pod /' . $url
                . ', ale brakuje widoku ' . $view . '.'
            );
        }
    }

    public function testMenuEntriesAreUniqueAndWellFormed(): void
    {
        $urls = array_column(NewsletterSchema::MODULE_SUBMENU, 'url');
        self::assertSame(array_values(array_unique($urls)), array_values($urls), 'Powtorzony adres w menu.');

        foreach (NewsletterSchema::MODULE_SUBMENU as $item) {
            self::assertArrayHasKey('name', $item);
            self::assertArrayHasKey('url', $item);
            self::assertArrayHasKey('icon', $item);
            self::assertNotSame('', trim((string) $item['name']));
            self::assertStringStartsWith('fa-', (string) $item['icon']);
        }
    }

    public function testMenuSerialisesToJsonTheSidebarCanRead(): void
    {
        // Sidebar robi json_decode(panel_menu, true) i oczekuje listy obiektow.
        $json = json_encode(NewsletterSchema::MODULE_SUBMENU, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        self::assertIsString($json);

        $decoded = json_decode((string) $json, true);
        self::assertIsArray($decoded);
        self::assertSame(NewsletterSchema::MODULE_SUBMENU, $decoded);
        self::assertStringNotContainsString('\/', (string) $json, 'Niepotrzebne escapowanie slashy.');
    }
}
