<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class Release292ContractTest extends TestCase
{
    public function testCorePanelUsesVanillaAssets(): void
    {
        $root = dirname(__DIR__, 2);
        $footer = (string) file_get_contents($root . '/tipiadmin/panel/strukture/footer.php');
        $table = (string) file_get_contents($root . '/tipiadmin/panel/strukture/footer/tabel.php');
        $gallery = (string) file_get_contents($root . '/tipiadmin/panel/strukture/general/gallery/plus/footer.php');
        self::assertStringContainsString('tipi-admin-core-2.9.2.js', $footer);
        self::assertStringNotContainsString('jquery.dataTables', $table);
        self::assertStringContainsString('gallery-upload-2.9.2.js', $gallery);
        self::assertStringNotContainsString('jquery.fileupload', $gallery);
    }

    public function testCoreModulesRemovedFromLegacyJqueryFallback(): void
    {
        $root = dirname(__DIR__, 2);
        $footer = (string) file_get_contents($root . '/tipiadmin/panel/strukture/footer.php');
        $textFooter = (string) file_get_contents($root . '/tipiadmin/panel/strukture/general/text/plus/footer.php');
        $contactFooter = (string) file_get_contents($root . '/tipiadmin/panel/strukture/general/contact/plus/footer.php');

        preg_match('/\$legacyJqueryModules\s*=\s*array\((.*?)\);/s', $footer, $matches);
        $legacyList = $matches[1] ?? '';
        foreach (['text', 'contact', 'bannery'] as $coreModule) {
            self::assertStringNotContainsString("'" . $coreModule . "'", $legacyList, 'Modul core nie powinien byc na liscie fallbacku jQuery');
        }
        self::assertStringNotContainsString('$(function', $textFooter);
        self::assertStringNotContainsString('$(function', $contactFooter);
        self::assertStringContainsString('TIPI_CKEDITOR_MEDIA_BROWSER_URL', $footer);
        self::assertStringContainsString('settings/ckeditor-media-browser', $footer);
        self::assertStringContainsString('settings/ckeditor-media-browser', (string) file_get_contents($root . '/tipiadmin/panel/plugins/ckeditor/plugins/imageuploader/plugin.js'));
        self::assertFileDoesNotExist($root . '/tipiadmin/panel/plugins/ckeditor/plugins/imageuploader/imgbrowser.php');
        self::assertFileExists($root . '/tipiadmin/panel/js/tipi-ckeditor-media.js');
        self::assertFileExists($root . '/tipiadmin/tipi/core/contentbuilder/ckeditor_media_browser.php');
    }

    public function testBuilderKeepsAllVersion28Presets(): void
    {
        $root = dirname(__DIR__, 2);
        $view = (string) file_get_contents($root . '/tipiadmin/panel/strukture/general/contentbuilder/editor.php');
        $script = (string) file_get_contents($root . '/tipiadmin/panel/js/content-builder.js');
        self::assertStringContainsString('var presets = {', $script);
        foreach (['hero', 'text-image', 'cards', 'cta', 'faq'] as $preset) {
            self::assertStringContainsString('data-add-preset="' . $preset . '"', $view);
            $needle = str_contains($preset, '-')
                ? "'" . $preset . "':"
                : $preset . ':';
            self::assertStringContainsString($needle, $script, 'Preset ' . $preset . ' missing in content-builder.js');
        }
    }
}
