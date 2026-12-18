<?php

declare(strict_types=1);

namespace Tipi\Core\Seo;

use RuntimeException;

final class IndexNow
{
    public const ENDPOINT = 'https://www.bing.com/indexnow';
    public const MAX_URLS_PER_REQUEST = 10000;

    public static function isValidKey(string $key): bool
    {
        return preg_match('/^[A-Za-z0-9-]{8,128}$/', $key) === 1;
    }

    public static function generateKey(): string
    {
        return bin2hex(random_bytes(16));
    }

    /**
     * @param list<string> $urls
     * @return array{host: string, key: string, keyLocation: string, urlList: list<string>}
     */
    public static function buildPayload(string $key, string $keyLocation, array $urls): array
    {
        $key = trim($key);
        if (!self::isValidKey($key)) {
            throw new RuntimeException('Klucz IndexNow ma nieprawidlowy format.');
        }

        $keyLocation = trim($keyLocation);
        $host = parse_url($keyLocation, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            throw new RuntimeException('Adres pliku weryfikacyjnego IndexNow jest nieprawidlowy.');
        }

        $normalized = [];
        foreach ($urls as $url) {
            $url = trim((string) $url);
            if ($url === '' || parse_url($url, PHP_URL_HOST) !== $host) {
                continue;
            }
            $normalized[$url] = $url;
        }

        if ($normalized === []) {
            throw new RuntimeException('Brak poprawnych adresow URL do wyslania.');
        }
        if (count($normalized) > self::MAX_URLS_PER_REQUEST) {
            throw new RuntimeException('Jedno zadanie IndexNow moze zawierac najwyzej 10 000 adresow URL.');
        }

        return [
            'host' => $host,
            'key' => $key,
            'keyLocation' => $keyLocation,
            'urlList' => array_values($normalized),
        ];
    }

    /**
     * @param array{host: string, key: string, keyLocation: string, urlList: list<string>} $payload
     * @return array{ok: bool, http_code: int, error: string, body: string}
     */
    public static function submit(array $payload, string $endpoint = self::ENDPOINT): array
    {
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new RuntimeException('Nie udalo sie przygotowac danych IndexNow.');
        }

        $headers = [
            'Content-Type: application/json; charset=utf-8',
            'User-Agent: TIPIcms-IndexNow/' . (defined('TIPI_VERSION') ? TIPI_VERSION : '3.2.3'),
        ];

        if (function_exists('curl_init')) {
            $curl = curl_init($endpoint);
            if ($curl === false) {
                throw new RuntimeException('Nie udalo sie uruchomic polaczenia IndexNow.');
            }

            curl_setopt_array($curl, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $json,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => false,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_FOLLOWLOCATION => false,
            ]);
            $body = curl_exec($curl);
            $error = curl_error($curl);
            $code = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);

            return [
                'ok' => $body !== false && ($code === 200 || $code === 202),
                'http_code' => $code,
                'error' => $error,
                'body' => substr((string) $body, 0, 8192),
            ];
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'content' => $json,
                'timeout' => 20,
                'ignore_errors' => true,
            ],
        ]);
        $body = @file_get_contents($endpoint, false, $context);
        $code = 0;
        foreach ((http_get_last_response_headers() ?? []) as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $matches) === 1) {
                $code = (int) $matches[1];
                break;
            }
        }

        return [
            'ok' => $body !== false && ($code === 200 || $code === 202),
            'http_code' => $code,
            'error' => $body === false ? 'Nie udalo sie polaczyc z usluga IndexNow.' : '',
            'body' => substr((string) $body, 0, 8192),
        ];
    }
}
