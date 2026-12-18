<?php

declare(strict_types=1);

namespace Tipi\Api\Handler;

use Tipi\Api\ApiRequest;
use Tipi\Api\ApiResponse;
use Tipi\Api\Support\ContentSupport;

final class PageHandler
{
    private const TEXT_PAGE_TYPE = 1;

    public static function create(): void
    {
        if (!class_exists('Db', false)) {
            ApiResponse::error('server_error', 'Baza danych jest niedostepna.', 500, 0);
        }

        $payload = ApiRequest::jsonBody();
        $title = ApiRequest::string($payload, 'title', 'nazwa');
        if ($title === '') {
            ApiResponse::error('validation_error', 'Pole title jest wymagane.', 422, 0);
        }

        $parentId = ApiRequest::int($payload, 'parent_id', 'rodzic');
        $urlInput = ApiRequest::string($payload, 'url', 'path');
        $slug = $urlInput !== '' ? ContentSupport::slug($urlInput) : ContentSupport::slug($title);
        $slug = ContentSupport::uniqueRootUrl($slug);

        $meta = ApiRequest::arrayValue($payload, 'meta');
        $content = ApiRequest::string($payload, 'content_html', 'tresc', 'content');

        $row = [
            'nazwa' => $title,
            'url' => $slug,
            'path' => ContentSupport::buildPagePath($slug, $parentId),
            'layout' => ApiRequest::string($payload, 'layout'),
            'tresc' => $content,
            'tresc_b' => '',
            'tytul_meta' => ApiRequest::string($meta, 'title', 'tytul_meta'),
            'slowa_meta' => ApiRequest::string($meta, 'keywords', 'slowa_meta'),
            'opis_meta' => ApiRequest::string($meta, 'description', 'opis_meta'),
            'seo_noindex' => self::metaNoindex($meta),
            'og_image' => ApiRequest::string($meta, 'og_image'),
            'rodzic' => $parentId,
            'poziom' => ContentSupport::parentLevel($parentId),
            'loock' => 'b',
            'typ' => ApiRequest::int($payload, 'type', 'typ') ?: self::TEXT_PAGE_TYPE,
            'sort' => ApiRequest::int($payload, 'sort'),
            'in_menu' => ApiRequest::string($payload, 'in_menu') !== '' ? ApiRequest::string($payload, 'in_menu') : '1',
            'design' => ApiRequest::string($payload, 'design'),
        ];

        $result = \Db::insert('root', $row);
        if ($result === false) {
            ApiResponse::error('server_error', 'Nie udalo sie utworzyc strony.', 500, 0);
        }

        $id = (int) \Db::lastInsertId();
        ContentSupport::flushTags(['sites', 'menu', 'pages', 'routing', 'content', 'sitemap']);
        ContentSupport::audit('api.pages.create', 'page', (string) $id, ['title' => $title, 'url' => $slug]);

        $page = self::fetchPage($id);
        if ($page === null) {
            ApiResponse::error('server_error', 'Utworzona strona jest niedostepna.', 500, 0);
        }

        ApiResponse::send([
            'ok' => true,
            'data' => self::mapPage($page),
        ], 201, 0);
    }

    public static function update(int $id): void
    {
        if (!class_exists('Db', false)) {
            ApiResponse::error('server_error', 'Baza danych jest niedostepna.', 500, 0);
        }

        $existing = self::fetchPage($id);
        if ($existing === null) {
            ApiResponse::error('not_found', 'Strona nie istnieje.', 404, 0);
        }

        $payload = ApiRequest::jsonBody();
        $updates = [];

        $title = ApiRequest::string($payload, 'title', 'nazwa');
        if ($title !== '') {
            $updates['nazwa'] = $title;
        }

        $urlInput = ApiRequest::string($payload, 'url', 'path');
        if ($urlInput !== '') {
            $slug = ContentSupport::uniqueRootUrl(ContentSupport::slug($urlInput), $id);
            $updates['url'] = $slug;
        } elseif ($title !== '' && ApiRequest::string($payload, 'url', 'path') === '') {
            $slug = ContentSupport::uniqueRootUrl(ContentSupport::slug($title), $id);
            $updates['url'] = $slug;
        } else {
            $slug = (string) ($existing['url'] ?? '');
        }

        if (array_key_exists('parent_id', $payload) || array_key_exists('rodzic', $payload)) {
            $parentId = ApiRequest::int($payload, 'parent_id', 'rodzic');
            $updates['rodzic'] = $parentId;
            $updates['poziom'] = ContentSupport::parentLevel($parentId);
        } else {
            $parentId = (int) ($existing['rodzic'] ?? 0);
        }

        if (isset($updates['url']) || array_key_exists('parent_id', $payload) || array_key_exists('rodzic', $payload)) {
            $finalSlug = (string) ($updates['url'] ?? $slug);
            $updates['path'] = ContentSupport::buildPagePath($finalSlug, $parentId);
        }

        if (array_key_exists('content_html', $payload) || array_key_exists('tresc', $payload) || array_key_exists('content', $payload)) {
            $updates['tresc'] = ApiRequest::string($payload, 'content_html', 'tresc', 'content');
        }

        if (array_key_exists('layout', $payload)) {
            $updates['layout'] = ApiRequest::string($payload, 'layout');
        }

        $meta = ApiRequest::arrayValue($payload, 'meta');
        if ($meta !== []) {
            $metaTitle = ApiRequest::string($meta, 'title', 'tytul_meta');
            if ($metaTitle !== '' || array_key_exists('title', $meta) || array_key_exists('tytul_meta', $meta)) {
                $updates['tytul_meta'] = $metaTitle;
            }
            if (array_key_exists('keywords', $meta) || array_key_exists('slowa_meta', $meta)) {
                $updates['slowa_meta'] = ApiRequest::string($meta, 'keywords', 'slowa_meta');
            }
            if (array_key_exists('description', $meta) || array_key_exists('opis_meta', $meta)) {
                $updates['opis_meta'] = ApiRequest::string($meta, 'description', 'opis_meta');
            }
            if (array_key_exists('noindex', $meta) || array_key_exists('seo_noindex', $meta)) {
                $updates['seo_noindex'] = self::metaNoindex($meta);
            }
            if (array_key_exists('og_image', $meta)) {
                $updates['og_image'] = ApiRequest::string($meta, 'og_image');
            }
        }

        if ($updates === []) {
            ApiResponse::error('validation_error', 'Brak pol do aktualizacji.', 422, 0);
        }

        $result = \Db::update('root', $updates, ['id' => $id]);
        \Db::close();
        if ($result === false) {
            ApiResponse::error('server_error', 'Nie udalo sie zaktualizowac strony.', 500, 0);
        }

        ContentSupport::flushTags(['sites', 'menu', 'pages', 'routing', 'content', 'sitemap']);
        ContentSupport::audit('api.pages.update', 'page', (string) $id, ['fields' => array_keys($updates)]);

        $page = self::fetchPage($id);
        if ($page === null) {
            ApiResponse::error('server_error', 'Zaktualizowana strona jest niedostepna.', 500, 0);
        }

        ApiResponse::send([
            'ok' => true,
            'data' => self::mapPage($page),
        ], 200, 0);
    }

    /** @return ?array<string, mixed> */
    private static function fetchPage(int $id): ?array
    {
        $row = \Db::fetch(\Db::select('root', ['id' => $id], '*', null, '1'));
        \Db::close();

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function mapPage(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'parent_id' => (int) ($row['rodzic'] ?? 0),
            'title' => (string) ($row['nazwa'] ?? ''),
            'path' => trim((string) ($row['path'] ?? $row['url'] ?? ''), '/'),
            'url' => (string) ($row['url'] ?? ''),
            'type' => (int) ($row['typ'] ?? 0),
            'layout' => (string) ($row['layout'] ?? ''),
            'content_html' => (string) ($row['tresc'] ?? ''),
            'meta' => [
                'title' => (string) ($row['tytul_meta'] ?? ''),
                'description' => (string) ($row['opis_meta'] ?? ''),
                'keywords' => (string) ($row['slowa_meta'] ?? ''),
                'noindex' => (int) ($row['seo_noindex'] ?? 0) === 1,
                'og_image' => (string) ($row['og_image'] ?? ''),
            ],
        ];
    }

    /** @param array<string, mixed> $meta */
    private static function metaNoindex(array $meta): int
    {
        if (array_key_exists('noindex', $meta)) {
            $value = $meta['noindex'];
        } elseif (array_key_exists('seo_noindex', $meta)) {
            $value = $meta['seo_noindex'];
        } else {
            return 0;
        }

        if (is_bool($value)) {
            return $value ? 1 : 0;
        }

        return ((int) $value === 1 || $value === '1' || $value === 'true') ? 1 : 0;
    }
}
