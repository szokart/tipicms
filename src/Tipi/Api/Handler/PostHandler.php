<?php

declare(strict_types=1);

namespace Tipi\Api\Handler;

use Tipi\Api\ApiRequest;
use Tipi\Api\ApiResponse;
use Tipi\Api\Support\ContentSupport;

final class PostHandler
{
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

        $urlInput = ApiRequest::string($payload, 'url', 'path');
        $slug = $urlInput !== '' ? ContentSupport::slug($urlInput) : ContentSupport::slug($title);
        $slug = ContentSupport::uniquePostUrl($slug);

        $meta = ApiRequest::arrayValue($payload, 'meta');
        $publishedAt = ApiRequest::string($payload, 'published_at', 'czasp');
        if ($publishedAt === '') {
            $publishedAt = date('Y-m-d H:i:s');
        }

        $status = ApiRequest::string($payload, 'status');
        if ($status === '') {
            $status = '1';
        }

        $row = [
            'nazwa' => $title,
            'url' => $slug,
            'opis' => ApiRequest::string($payload, 'excerpt', 'opis'),
            'tresc' => ApiRequest::string($payload, 'content_html', 'tresc', 'content'),
            'foto' => ApiRequest::string($payload, 'image', 'foto'),
            'gdzial' => ApiRequest::int($payload, 'section_id', 'gdzial'),
            'dzial' => ApiRequest::string($payload, 'dzial'),
            'autor' => ApiRequest::int($payload, 'author_id', 'autor'),
            'sort' => ApiRequest::int($payload, 'sort'),
            'status' => $status === '0' ? '0' : '1',
            'tytul_meta' => ApiRequest::string($meta, 'title', 'tytul_meta'),
            'slowa_meta' => ApiRequest::string($meta, 'keywords', 'slowa_meta'),
            'opis_meta' => ApiRequest::string($meta, 'description', 'opis_meta'),
            'seo_noindex' => self::metaNoindex($meta),
            'og_image' => ApiRequest::string($meta, 'og_image'),
            'czasp' => $publishedAt,
            'pin' => ApiRequest::int($payload, 'pin'),
        ];

        $result = \Db::insert('posts', $row);
        if ($result === false) {
            ApiResponse::error('server_error', 'Nie udalo sie utworzyc wpisu.', 500, 0);
        }

        $id = (int) \Db::lastInsertId();
        ContentSupport::flushTags(['posts', 'content', 'sitemap']);
        ContentSupport::audit('api.posts.create', 'post', (string) $id, ['title' => $title, 'url' => $slug]);

        $post = self::fetchPost($id);
        if ($post === null) {
            ApiResponse::error('server_error', 'Utworzony wpis jest niedostepny.', 500, 0);
        }

        ApiResponse::send([
            'ok' => true,
            'data' => self::mapPost($post),
        ], 201, 0);
    }

    public static function update(int $id): void
    {
        if (!class_exists('Db', false)) {
            ApiResponse::error('server_error', 'Baza danych jest niedostepna.', 500, 0);
        }

        $existing = self::fetchPost($id);
        if ($existing === null) {
            ApiResponse::error('not_found', 'Wpis nie istnieje.', 404, 0);
        }

        $payload = ApiRequest::jsonBody();
        $updates = [];

        $title = ApiRequest::string($payload, 'title', 'nazwa');
        if ($title !== '') {
            $updates['nazwa'] = $title;
        }

        $urlInput = ApiRequest::string($payload, 'url', 'path');
        if ($urlInput !== '') {
            $updates['url'] = ContentSupport::uniquePostUrl(ContentSupport::slug($urlInput), $id);
        } elseif ($title !== '') {
            $updates['url'] = ContentSupport::uniquePostUrl(ContentSupport::slug($title), $id);
        }

        if (array_key_exists('content_html', $payload) || array_key_exists('tresc', $payload) || array_key_exists('content', $payload)) {
            $updates['tresc'] = ApiRequest::string($payload, 'content_html', 'tresc', 'content');
        }
        if (array_key_exists('excerpt', $payload) || array_key_exists('opis', $payload)) {
            $updates['opis'] = ApiRequest::string($payload, 'excerpt', 'opis');
        }
        if (array_key_exists('section_id', $payload) || array_key_exists('gdzial', $payload)) {
            $updates['gdzial'] = ApiRequest::int($payload, 'section_id', 'gdzial');
        }
        if (array_key_exists('status', $payload)) {
            $status = ApiRequest::string($payload, 'status');
            $updates['status'] = $status === '0' ? '0' : '1';
        }
        if (array_key_exists('published_at', $payload) || array_key_exists('czasp', $payload)) {
            $updates['czasp'] = ApiRequest::string($payload, 'published_at', 'czasp');
        }
        if (array_key_exists('image', $payload) || array_key_exists('foto', $payload)) {
            $updates['foto'] = ApiRequest::string($payload, 'image', 'foto');
        }

        $meta = ApiRequest::arrayValue($payload, 'meta');
        if ($meta !== []) {
            if (array_key_exists('title', $meta) || array_key_exists('tytul_meta', $meta)) {
                $updates['tytul_meta'] = ApiRequest::string($meta, 'title', 'tytul_meta');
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

        $result = \Db::update('posts', $updates, ['id' => $id]);
        \Db::close();
        if ($result === false) {
            ApiResponse::error('server_error', 'Nie udalo sie zaktualizowac wpisu.', 500, 0);
        }

        ContentSupport::flushTags(['posts', 'content', 'sitemap']);
        ContentSupport::audit('api.posts.update', 'post', (string) $id, ['fields' => array_keys($updates)]);

        $post = self::fetchPost($id);
        if ($post === null) {
            ApiResponse::error('server_error', 'Zaktualizowany wpis jest niedostepny.', 500, 0);
        }

        ApiResponse::send([
            'ok' => true,
            'data' => self::mapPost($post),
        ], 200, 0);
    }

    /** @return ?array<string, mixed> */
    private static function fetchPost(int $id): ?array
    {
        $row = \Db::fetch(\Db::select('posts', ['id' => $id], '*', null, '1'));
        \Db::close();

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function mapPost(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'title' => (string) ($row['nazwa'] ?? ''),
            'url' => (string) ($row['url'] ?? ''),
            'section_id' => (int) ($row['gdzial'] ?? 0),
            'status' => (string) ($row['status'] ?? '1'),
            'published_at' => (string) ($row['czasp'] ?? ''),
            'excerpt' => (string) ($row['opis'] ?? ''),
            'content_html' => (string) ($row['tresc'] ?? ''),
            'image' => (string) ($row['foto'] ?? ''),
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
