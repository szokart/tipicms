<?php

declare(strict_types=1);

namespace Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tipi\Admin\SeoFileEditor;

final class SeoFileEditorTest extends TestCase
{
    private string $root = '';

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/tipi-seo-' . bin2hex(random_bytes(6));
        mkdir($this->root);
    }

    protected function tearDown(): void
    {
        foreach (SeoFileEditor::FILES as $name) {
            @unlink($this->root . '/' . $name);
            @unlink($this->root . '/var/backups/seo-files/' . $name . '.bak');
        }
        @rmdir($this->root . '/var/backups/seo-files');
        @rmdir($this->root . '/var/backups');
        @rmdir($this->root . '/var');
        @rmdir($this->root);
    }

    public function testSaveNormalizesKeepsBackupAndRestores(): void
    {
        $editor = new SeoFileEditor($this->root);
        $editor->save('llms.txt', "# Pierwsza\r\n\r\n", $editor->status('llms.txt')['hash']);
        self::assertSame("# Pierwsza\n", $editor->read('llms.txt'));

        $editor->save('llms.txt', '# Druga', $editor->status('llms.txt')['hash']);
        $editor->restore('llms.txt');
        self::assertSame("# Pierwsza\n", $editor->read('llms.txt'));
    }

    public function testStaleFormDoesNotOverwriteNewerContent(): void
    {
        $editor = new SeoFileEditor($this->root);
        $stale = $editor->status('robots.txt')['hash'];
        $editor->save('robots.txt', 'User-agent: *', $stale);

        $this->expectException(RuntimeException::class);
        $editor->save('robots.txt', 'Disallow: /', $stale);
    }

    public function testOnlyListedFilesCanBeEdited(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new SeoFileEditor($this->root))->read('../index.php');
    }

    public function testBlockingRobotsRuleProducesWarning(): void
    {
        $blocking = "User-agent: *\nDisallow: /\nSitemap: https://a.pl/sitemap.xml\n";
        $oneBot = "User-agent: GPTBot\nDisallow: /\n\nUser-agent: *\nAllow: /\nSitemap: https://a.pl/sitemap.xml\n";

        self::assertCount(1, SeoFileEditor::warnings('robots.txt', $blocking));
        self::assertSame([], SeoFileEditor::warnings('robots.txt', $oneBot));
    }
}
