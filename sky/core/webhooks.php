<?php

declare(strict_types=1);

/**
 * TIPIcms 2.7.4 - Webhooks / observers event dispatcher.
 *
 * Dispatch zapisuje dostawy do kolejki, a worker wysyla je poza requestem.
 * Wpis webhooka obsluguje event dokladny (`content_builder.publish`), wildcard
 * globalny (`*`) albo prefix (`content_builder.*`).
 */
class TipiWebhooks
{
    public const STATUS_ACTIVE = 1;
    public const DELIVERY_QUEUED = 'queued';
    public const DELIVERY_SENDING = 'sending';
    public const DELIVERY_SENT = 'sent';
    public const DELIVERY_FAILED = 'failed';

    /** @param array<string, mixed> $payload */
    public static function dispatch(string $event, array $payload = []): int
    {
        $event = self::normalizeEvent($event);
        if ($event === '' || !self::isReady()) {
            return 0;
        }

        $hooks = self::matchingHooks($event);
        if ($hooks === []) {
            return 0;
        }

        $payload = [
            'event' => $event,
            'created_at' => date('c'),
            'tipicms_version' => defined('TIPI_VERSION') ? TIPI_VERSION : null,
            'data' => $payload,
        ];
        $json = (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $queued = 0;

        foreach ($hooks as $hook) {
            $insert = Db::insert('cms_webhook_deliveries', [
                'webhook_id' => (int) $hook['id'],
                'event' => $event,
                'payload_json' => $json,
                'status' => self::DELIVERY_QUEUED,
                'attempts' => 0,
                'next_attempt_at' => date('Y-m-d H:i:s'),
            ]);
            if ($insert !== false) {
                $queued++;
            }
        }

        return $queued;
    }

    /** @return array<string, int> */
    public static function processQueue(int $limit = 20): array
    {
        $stats = ['processed' => 0, 'sent' => 0, 'failed' => 0, 'deferred' => 0];
        if (!self::isReady()) {
            return $stats;
        }

        $limit = max(1, min(100, $limit));
        $rows = Db::fetchAll(Db::query(
            "SELECT d.*, w.url, w.secret, w.headers_json, w.timeout_seconds, w.max_attempts, w.status AS webhook_status "
            . "FROM cms_webhook_deliveries d "
            . "LEFT JOIN cms_webhooks w ON w.id = d.webhook_id "
            . "WHERE d.status IN ('queued', 'failed') "
            . "AND d.next_attempt_at <= NOW() "
            . "AND (w.status = 1 OR w.status IS NULL) "
            . "ORDER BY d.next_attempt_at ASC, d.id ASC LIMIT " . $limit
        ));

        foreach ($rows as $row) {
            $stats['processed']++;
            if (empty($row['url']) || !self::urlAllowed((string) $row['url'])) {
                self::markDelivery((int) $row['id'], false, 0, 'URL webhooka niedozwolony albo pusty', null, (int) $row['attempts'], (int) ($row['max_attempts'] ?? 1));
                $stats['failed']++;
                continue;
            }

            Db::update('cms_webhook_deliveries', ['status' => self::DELIVERY_SENDING], ['id' => (int) $row['id']]);
            $result = self::send($row);
            $ok = $result['ok'];
            self::markDelivery(
                (int) $row['id'],
                $ok,
                (int) ($result['http_code'] ?? 0),
                (string) ($result['error'] ?? ''),
                (string) ($result['body'] ?? ''),
                (int) $row['attempts'],
                (int) ($row['max_attempts'] ?? 5)
            );

            if ($ok) {
                $stats['sent']++;
            } elseif (((int) $row['attempts'] + 1) < (int) ($row['max_attempts'] ?? 5)) {
                $stats['deferred']++;
            } else {
                $stats['failed']++;
            }
        }

        return $stats;
    }

    /** @return array<int, array<string, mixed>> */
    public static function listHooks(): array
    {
        if (!self::isReady()) {
            return [];
        }
        return Db::fetchAll(Db::select('cms_webhooks', null, '*', 'event ASC, name ASC'));
    }

    /** @return array<int, array<string, mixed>> */
    public static function listDeliveries(int $limit = 50): array
    {
        if (!self::isReady()) {
            return [];
        }
        $limit = max(1, min(200, $limit));
        return Db::fetchAll(Db::query(
            'SELECT d.*, w.name AS webhook_name, w.url AS webhook_url '
            . 'FROM cms_webhook_deliveries d LEFT JOIN cms_webhooks w ON w.id = d.webhook_id '
            . 'ORDER BY d.id DESC LIMIT ' . $limit
        ));
    }

    /** @return array<int, array<string, mixed>> */
    private static function matchingHooks(string $event): array
    {
        $hooks = self::listHooks();
        $matched = [];
        foreach ($hooks as $hook) {
            if ((int) ($hook['status'] ?? 0) !== self::STATUS_ACTIVE) {
                continue;
            }
            $pattern = (string) ($hook['event'] ?? '*');
            if (self::matchesEvent($pattern, $event)) {
                $matched[] = $hook;
            }
        }
        return $matched;
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    private static function send(array $row): array
    {
        $payload = (string) $row['payload_json'];
        $secret = (string) ($row['secret'] ?? '');
        $headers = [
            'Content-Type: application/json',
            'User-Agent: TIPIcms-Webhooks/' . (defined('TIPI_VERSION') ? TIPI_VERSION : '2.x'),
            'X-TIPI-Event: ' . (string) $row['event'],
            'X-TIPI-Delivery: ' . (string) $row['id'],
        ];
        if ($secret !== '') {
            $headers[] = 'X-TIPI-Signature: ' . self::signature($payload, $secret);
        }

        $extraHeaders = json_decode((string) ($row['headers_json'] ?? ''), true);
        if (is_array($extraHeaders)) {
            foreach ($extraHeaders as $name => $value) {
                $name = preg_replace('/[^A-Za-z0-9-]/', '', (string) $name);
                if ($name !== '' && is_scalar($value)) {
                    $headers[] = $name . ': ' . (string) $value;
                }
            }
        }

        $timeout = max(2, min(30, (int) ($row['timeout_seconds'] ?? 10)));

        if (function_exists('curl_init')) {
            $ch = curl_init((string) $row['url']);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => false,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
                CURLOPT_FOLLOWLOCATION => false,
            ]);
            $body = curl_exec($ch);
            $error = curl_error($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            return ['ok' => $body !== false && $code >= 200 && $code < 300, 'http_code' => $code, 'error' => $error, 'body' => substr((string) $body, 0, 8192)];
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'content' => $payload,
                'timeout' => $timeout,
                'ignore_errors' => true,
            ],
        ]);
        $body = @file_get_contents((string) $row['url'], false, $context);
        $code = 0;
        foreach ((http_get_last_response_headers() ?? []) as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $m)) {
                $code = (int) $m[1];
                break;
            }
        }

        return ['ok' => $body !== false && $code >= 200 && $code < 300, 'http_code' => $code, 'error' => $body === false ? 'HTTP request failed' : '', 'body' => substr((string) $body, 0, 8192)];
    }

    private static function markDelivery(int $id, bool $ok, int $code, string $error, ?string $body, int $previousAttempts, int $maxAttempts): void
    {
        $attempts = $previousAttempts + 1;
        if ($ok) {
            Db::update('cms_webhook_deliveries', [
                'status' => self::DELIVERY_SENT,
                'attempts' => $attempts,
                'last_http_code' => $code > 0 ? $code : null,
                'last_error' => null,
                'response_body' => $body !== null ? substr($body, 0, 8192) : null,
                'sent_at' => date('Y-m-d H:i:s'),
                'next_attempt_at' => date('Y-m-d H:i:s'),
            ], ['id' => $id]);
            return;
        }

        $final = $attempts >= max(1, $maxAttempts);
        $delay = self::retryDelay($attempts);
        Db::update('cms_webhook_deliveries', [
            'status' => self::DELIVERY_FAILED,
            'attempts' => $attempts,
            'last_http_code' => $code > 0 ? $code : null,
            'last_error' => substr($error !== '' ? $error : 'HTTP ' . $code, 0, 2000),
            'response_body' => $body !== null ? substr($body, 0, 8192) : null,
            'next_attempt_at' => $final ? date('Y-m-d H:i:s') : date('Y-m-d H:i:s', time() + $delay),
        ], ['id' => $id]);
    }

    private static function urlAllowed(string $url): bool
    {
        $parts = parse_url($url);
        if (!is_array($parts) || !in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host'])) {
            return false;
        }

        if (getenv('TIPI_WEBHOOK_ALLOW_PRIVATE') === '1') {
            return true;
        }

        $host = (string) $parts['host'];
        if (in_array(strtolower($host), ['localhost'], true)) {
            return false;
        }
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    private static function isReady(): bool
    {
        if (!class_exists('Db', false)) {
            return false;
        }
        try {
            return Db::getTableColumns('cms_webhooks') !== [] && Db::getTableColumns('cms_webhook_deliveries') !== [];
        } catch (Throwable $e) {
            return false;
        }
    }

    private static function normalizeEvent(string $event): string
    {
        return substr(preg_replace('/[^a-zA-Z0-9_.:-]/', '', $event) ?? '', 0, 120);
    }

    public static function signature(string $payload, string $secret): string
    {
        return 'sha256=' . hash_hmac('sha256', $payload, $secret);
    }

    public static function retryDelay(int $attempt): int
    {
        return min(3600, 60 * (2 ** min(5, max(0, $attempt - 1))));
    }

    public static function matchesEvent(string $pattern, string $event): bool
    {
        return $pattern === '*'
            || $pattern === $event
            || (str_ends_with($pattern, '.*') && str_starts_with($event, substr($pattern, 0, -1)));
    }
}
