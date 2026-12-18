<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use TipiBackup;

final class BackupTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/tipicms-backup-' . bin2hex(random_bytes(6));
        mkdir($this->root . '/backups/20260705-120000', 0777, true);
        file_put_contents($this->root . '/backups/20260705-120000/manifest.json', json_encode(['schema' => 1, 'label' => '20260705-120000', 'database' => null, 'uploads' => null]));
    }

    protected function tearDown(): void
    {
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($iterator as $item) { $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname()); }
        rmdir($this->root);
    }

    public function testManifestAndDryRunRestorePlan(): void
    {
        $backup = new TipiBackup($this->root, $this->root . '/backups');
        $plan = $backup->planRestore('latest');
        self::assertSame('20260705-120000', $plan['label']);
        self::assertTrue($plan['restorable']);
        self::assertFalse($plan['artifacts']['database']['present']);
    }

    public function testRetentionDryRunDoesNotDeleteSets(): void
    {
        mkdir($this->root . '/backups/20260704-120000');
        file_put_contents($this->root . '/backups/20260704-120000/manifest.json', '{"schema":1}');
        $backup = new TipiBackup($this->root, $this->root . '/backups');
        self::assertSame(['20260704-120000'], $backup->applyRetention(1, true));
        self::assertDirectoryExists($this->root . '/backups/20260704-120000');
    }

    public function testPlanRejectsMissingDeclaredArtifact(): void
    {
        file_put_contents(
            $this->root . '/backups/20260705-120000/manifest.json',
            (string) json_encode(['schema' => 1, 'database' => ['sha256' => str_repeat('0', 64)]])
        );
        $plan = (new TipiBackup($this->root, $this->root . '/backups'))->planRestore('latest');
        self::assertFalse($plan['restorable']);
        self::assertFalse($plan['artifacts']['database']['valid']);
    }
}
