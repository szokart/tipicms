<?php

declare(strict_types=1);

namespace Tipi\Api\Handler;

use Tipi\Api\ApiRequest;
use Tipi\Api\ApiResponse;
use Tipi\Api\Support\ContentSupport;

final class SettingsHandler
{
    public static function patch(string $scope, string $key): void
    {
        if (!class_exists('CmsSettingsStore', false) || !\CmsSettingsStore::isAvailable()) {
            ApiResponse::error('server_error', 'Magazyn ustawien CMS jest niedostepny.', 500, 0);
        }

        $scope = trim($scope);
        $key = trim($key);
        if ($scope === '' || $key === '') {
            ApiResponse::error('validation_error', 'Scope i key sa wymagane.', 422, 0);
        }

        if ($scope === 'api' && in_array($key, ['write_token', 'write_token_rotated_at'], true)) {
            ApiResponse::error('forbidden', 'Tego ustawienia nie mozna zmienic przez API.', 403, 0);
        }

        $payload = ApiRequest::jsonBody();
        if (!array_key_exists('value', $payload)) {
            ApiResponse::error('validation_error', 'Pole value jest wymagane.', 422, 0);
        }

        $value = $payload['value'];
        $meta = ApiRequest::arrayValue($payload, 'meta');
        $valueType = ApiRequest::string($meta, 'value_type');
        $label = ApiRequest::string($meta, 'label', $key);
        $isPublic = !empty($meta['is_public']);

        $saveMeta = [
            'label' => $label !== '' ? $label : $key,
            'value_type' => $valueType !== '' ? $valueType : null,
            'is_public' => $isPublic,
        ];
        if ($saveMeta['value_type'] === null) {
            unset($saveMeta['value_type']);
        }

        $saved = \CmsSettingsStore::save($key, $value, $saveMeta, $scope);
        if ($saved === false) {
            ApiResponse::error('server_error', 'Nie udalo sie zapisac ustawienia.', 500, 0);
        }

        ContentSupport::flushTags(['settings', 'content']);
        ContentSupport::audit('api.settings.patch', 'cms_settings', $scope . ':' . $key, [
            'scope' => $scope,
            'key' => $key,
        ]);

        ApiResponse::send([
            'ok' => true,
            'data' => [
                'scope' => $scope,
                'key' => $key,
                'value' => self::normalizeStoredValue($value),
            ],
        ], 200, 0);
    }

    private static function normalizeStoredValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_array($value) || is_object($value)) {
            $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return $encoded === false ? '' : $encoded;
        }

        return trim((string) $value);
    }
}
