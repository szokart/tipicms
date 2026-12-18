<?php

declare(strict_types=1);

namespace Tipi\Admin;

use Db;
use RuntimeException;
use Throwable;

final class AiConnectionStore
{
    public const PROVIDERS = ['openai', 'grok', 'claude'];

    /** @return array<string, array{model: string, api_key_encrypted: string}> */
    public static function all(): array
    {
        if (!class_exists(Db::class)) {
            return [];
        }
        try {
            $rows = Db::select('cms_ai_connections', null, 'provider, model, api_key_encrypted');
        } catch (Throwable $exception) {
            return [];
        }
        if ($rows === false) {
            return [];
        }

        $result = [];
        while (($row = Db::fetch($rows)) !== false) {
            $provider = (string) ($row['provider'] ?? '');
            if (in_array($provider, self::PROVIDERS, true)) {
                $result[$provider] = [
                    'model' => (string) ($row['model'] ?? ''),
                    'api_key_encrypted' => (string) ($row['api_key_encrypted'] ?? ''),
                ];
            }
        }

        return $result;
    }

    public static function save(string $provider, string $model, string $apiKey, bool $removeKey): void
    {
        if (!in_array($provider, self::PROVIDERS, true)) {
            throw new RuntimeException('Nieznany dostawca AI.');
        }
        $model = trim($model);
        $apiKey = trim($apiKey);
        if (strlen($model) > 128 || ($model !== '' && preg_match('/^[A-Za-z0-9._:\/-]+$/D', $model) !== 1)) {
            throw new RuntimeException('Nieprawidłowy identyfikator modelu.');
        }
        if (strlen($apiKey) > 4096 || preg_match('/[\x00-\x1F\x7F]/', $apiKey) === 1) {
            throw new RuntimeException('Nieprawidłowy klucz API.');
        }

        $existing = self::all()[$provider]['api_key_encrypted'] ?? '';
        $encrypted = $removeKey ? '' : ($apiKey !== '' ? AiSecretCipher::encrypt($apiKey) : $existing);
        $statement = Db::query(
            'INSERT INTO {prefix}cms_ai_connections (`provider`, `model`, `api_key_encrypted`) '
            . 'VALUES (:provider, :model, :api_key_encrypted) '
            . 'ON DUPLICATE KEY UPDATE `model` = VALUES(`model`), `api_key_encrypted` = VALUES(`api_key_encrypted`)',
            ['provider' => $provider, 'model' => $model, 'api_key_encrypted' => $encrypted]
        );
        if ($statement === false) {
            throw new RuntimeException('Nie udało się zapisać połączenia AI. Sprawdź migrację bazy danych.');
        }
    }
}
