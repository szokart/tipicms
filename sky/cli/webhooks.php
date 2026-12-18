<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Dostep tylko z CLI.\n";
    exit(1);
}

$root = dirname(__DIR__, 2);
require_once $root . '/sky/air.php';
$webhooks = $root . '/sky/core/webhooks.php';
if (is_file($webhooks)) {
    require_once $webhooks;
}

function outw(string $message): void
{
    fwrite(STDOUT, $message . PHP_EOL);
}

function errw(string $message): void
{
    fwrite(STDERR, $message . PHP_EOL);
}

function usagew(): void
{
    outw('TIPIcms webhooks (2.7.4)');
    outw('Uzycie: php sky/cli/webhooks.php [akcja]');
    outw('  --process [--limit=N]           przetworz kolejke dostaw');
    outw('  --list                          pokaz webhooki');
    outw('  --deliveries [--limit=N]        pokaz ostatnie dostawy');
    outw('  --emit=<event> [--payload-json={}]  dodaj testowe zdarzenie do kolejki');
    outw('  --help                          pomoc');
}

$opts = ['process' => false, 'list' => false, 'deliveries' => false, 'limit' => 20, 'emit' => null, 'payload-json' => '{}', 'help' => false];
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--process') { $opts['process'] = true; continue; }
    if ($arg === '--list') { $opts['list'] = true; continue; }
    if ($arg === '--deliveries') { $opts['deliveries'] = true; continue; }
    if ($arg === '--help' || $arg === '-h') { $opts['help'] = true; continue; }
    if (str_starts_with($arg, '--') && str_contains($arg, '=')) {
        [$key, $value] = explode('=', substr($arg, 2), 2);
        if (array_key_exists($key, $opts)) {
            $opts[$key] = $value;
            continue;
        }
    }
    errw('Nieznana opcja: ' . $arg);
    usagew();
    exit(1);
}

if ($opts['help'] || !class_exists('TipiWebhooks', false)) {
    usagew();
    exit(class_exists('TipiWebhooks', false) ? 0 : 1);
}

try {
    if ($opts['process']) {
        $stats = TipiWebhooks::processQueue((int) $opts['limit']);
        outw(json_encode($stats, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        exit(0);
    }
    if ($opts['list']) {
        foreach (TipiWebhooks::listHooks() as $hook) {
            outw(sprintf('#%s [%s] %s -> %s (%s)', $hook['id'], $hook['status'] ? 'on' : 'off', $hook['event'], $hook['url'], $hook['name']));
        }
        exit(0);
    }
    if ($opts['deliveries']) {
        foreach (TipiWebhooks::listDeliveries((int) $opts['limit']) as $delivery) {
            outw(sprintf('#%s %s %s attempts=%s http=%s next=%s', $delivery['id'], $delivery['event'], $delivery['status'], $delivery['attempts'], $delivery['last_http_code'] ?? '-', $delivery['next_attempt_at'] ?? '-'));
        }
        exit(0);
    }
    if ($opts['emit'] !== null) {
        $payload = json_decode((string) $opts['payload-json'], true);
        if (!is_array($payload)) {
            throw new RuntimeException('Niepoprawny JSON w --payload-json');
        }
        $queued = TipiWebhooks::dispatch((string) $opts['emit'], $payload);
        outw('Queued: ' . $queued);
        exit(0);
    }

    usagew();
    exit(0);
} catch (Throwable $e) {
    errw('Blad: ' . $e->getMessage());
    exit(1);
}
