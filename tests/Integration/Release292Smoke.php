<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/sky/core/cache/CacheInterface.php';
require_once $root . '/sky/core/cache/FileCache.php';
require_once $root . '/sky/core/cache/TaggedCache.php';
require_once $root . '/sky/core/webhooks.php';
require_once $root . '/sky/core/backup.php';

function release292Expect(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$temp = sys_get_temp_dir() . '/tipicms-292-' . bin2hex(random_bytes(6));
$cache = new TaggedCache(new FileCache($temp . '/cache', 'smoke'), 'smoke');
release292Expect($cache->set('page', 'cached', 0, ['pages']), 'cache set');
release292Expect($cache->flushTags(['pages']) === 1 && !$cache->has('page'), 'cache tag invalidation');

release292Expect(
    TipiWebhooks::signature('{}', 'secret') === 'sha256=' . hash_hmac('sha256', '{}', 'secret'),
    'webhook HMAC contract'
);
release292Expect(TipiWebhooks::matchesEvent('posts.*', 'posts.saved'), 'webhook prefix event');
release292Expect(TipiWebhooks::retryDelay(2) === 120, 'webhook retry delay');

$set = $temp . '/backups/20260705-120000';
mkdir($set, 0777, true);
file_put_contents($set . '/manifest.json', (string) json_encode(['schema' => 1, 'label' => '20260705-120000']));
$plan = (new TipiBackup($temp, $temp . '/backups'))->planRestore('latest');
release292Expect($plan['restorable'] === true && $plan['label'] === '20260705-120000', 'backup dry-run plan');

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($temp, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::CHILD_FIRST
);
foreach ($iterator as $item) {
    $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
}
rmdir($temp);

echo "TIPIcms 2.9.2 cache/webhook/backup smoke OK\n";
