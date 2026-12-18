<?php

declare(strict_types=1);

namespace Tipi\Admin;

use RuntimeException;
use Tipi\Core\ContentBuilder\Document;
use Throwable;

final class AiContentCreator
{
    /** @return array{id:int, url:string} */
    public function create(string $target, string $title, string $text, int $parentId = 0): array
    {
        $title = trim($title);
        $text = trim($text);
        if (!in_array($target, ['post', 'page', 'page_builder'], true)) {
            throw new RuntimeException('Wybierz rodzaj treści.');
        }
        $titleLength = function_exists('mb_strlen') ? mb_strlen($title, 'UTF-8') : strlen($title);
        if ($title === '' || $titleLength > 180 || $text === '' || strlen($text) > 25000) {
            throw new RuntimeException('Podaj tytuł do 180 znaków i treść do 25 000 bajtów.');
        }
        if (str_contains($title, '<') || str_contains($title, '>')) {
            throw new RuntimeException('Tytuł nie może zawierać kodu HTML.');
        }

        $slug = self::slug($title);
        if ($target === 'post') {
            $id = $this->createPost($title, $slug, $text);
            $this->invalidate(['posts', 'content', 'sitemap']);
            return ['id' => $id, 'url' => tipi_admin_url('posts/edit/' . $id)];
        }

        $id = $this->createPage($title, $slug, $text, $parentId, $target === 'page_builder');
        $this->invalidate(['sites', 'menu', 'pages', 'routing', 'content', 'sitemap']);
        return ['id' => $id, 'url' => tipi_admin_url('sites/edit/' . $id)];
    }

    public static function htmlFromText(string $text): string
    {
        $parts = preg_split('/\R{2,}/u', trim($text)) ?: [];
        $html = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            if (preg_match('/^#{1,4}\s+(.+)$/us', $part, $match) === 1 && !str_contains($part, "\n")) {
                $html[] = '<h2>' . htmlspecialchars(trim($match[1]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h2>';
            } else {
                $html[] = '<p>' . nl2br(htmlspecialchars($part, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '</p>';
            }
        }
        return implode("\n", $html);
    }

    /** @return array<string, mixed> */
    public static function builderDocument(string $text): array
    {
        $blocks = [];
        foreach (preg_split('/\R{2,}/u', trim($text)) ?: [] as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            if (preg_match('/^(#{1,4})\s+(.+)$/us', $part, $match) === 1 && !str_contains($part, "\n")) {
                $blocks[] = [
                    'type' => 'heading',
                    'level' => 'h' . min(4, max(2, strlen($match[1]))),
                    'text' => trim($match[2]),
                ];
            } else {
                $blocks[] = ['type' => 'text', 'content' => self::htmlFromText($part)];
            }
        }

        return Document::normalize(['rows' => [['columns' => [['width' => 12, 'blocks' => $blocks]]]]]);
    }

    private function createPost(string $title, string $slug, string $text): int
    {
        $saved = \Db::insert('posts', [
            'nazwa' => $title,
            'url' => $slug,
            'opis' => '',
            'tresc' => self::htmlFromText($text),
            'slowa_meta' => '',
            'opis_meta' => '',
            'status' => '0',
            'seo_noindex' => 1,
            'autor' => (int) ($_SESSION['tipi_admin_user_id'] ?? 0),
            'czasp' => date('Y-m-d H:i:s'),
        ]);
        $id = $saved === false ? 0 : (int) \Db::lastInsertId();
        if ($id <= 0) {
            throw new RuntimeException('Nie udało się utworzyć nieopublikowanego wpisu.');
        }
        return $id;
    }

    private function createPage(string $title, string $slug, string $text, int $parentId, bool $builder): int
    {
        $type = \Db::fetch(\Db::select('tipi_modules', ['name' => 'text', 'status' => 'active'], 'typ_id', null, '1'));
        $typeId = is_array($type) ? (int) ($type['typ_id'] ?? 0) : 0;
        if ($typeId <= 0 || !class_exists('ContentBuilder', false)) {
            throw new RuntimeException('Edytor stron nie jest dostępny.');
        }

        $parentPath = '';
        $level = 0;
        if ($parentId > 0) {
            $parent = \Db::fetch(\Db::select('root', ['id' => $parentId], 'path, url, poziom', null, '1'));
            if (!is_array($parent) || (int) ($parent['poziom'] ?? 0) >= 4) {
                throw new RuntimeException('Wybierz istniejącą podstronę nadrzędną o dopuszczalnej głębokości.');
            }
            $parentPath = trim((string) ($parent['path'] ?: ($parent['url'] ?? '')), '/');
            $level = (int) $parent['poziom'] + 1;
        }
        $path = ($parentPath === '' ? '' : $parentPath . '/') . $slug;
        if (strlen($path) > 255) {
            throw new RuntimeException('Adres podstrony byłby zbyt długi. Wybierz inną stronę nadrzędną.');
        }

        if (!\Db::beginTransaction()) {
            throw new RuntimeException('Nie udało się rozpocząć zapisu strony.');
        }
        try {
            $saved = \Db::insert('root', [
                'nazwa' => $title,
                'url' => $slug,
                'path' => $path,
                'tresc' => '',
                'tresc_b' => '',
                'tytul_meta' => $title,
                'slowa_meta' => '',
                'opis_meta' => '',
                'seo_noindex' => 1,
                'rodzic' => $parentId,
                'poziom' => $level,
                'typ' => $typeId,
                'in_menu' => '0',
            ]);
            $id = $saved === false ? 0 : (int) \Db::lastInsertId();
            if ($id <= 0) {
                throw new RuntimeException('Nie udało się utworzyć strony.');
            }

            $html = self::htmlFromText($text);
            $document = $builder ? self::builderDocument($text) : Document::normalize([
                'rows' => [['columns' => [['width' => 12, 'blocks' => [['type' => 'text', 'content' => $html]]]]]],
            ]);
            \ContentBuilder::saveDraft('page', $id, 0, [
                'mode' => $builder ? 'builder' : 'wysiwyg',
                'profile' => 'bootstrap_5',
                'document' => $document,
            ]);
            if (!\Db::commit()) {
                throw new RuntimeException('Nie udało się zatwierdzić szkicu strony.');
            }
            return $id;
        } catch (Throwable $exception) {
            \Db::rollback();
            throw $exception;
        }
    }

    private static function slug(string $title): string
    {
        $polish = strtr($title, ['ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n', 'ó' => 'o', 'ś' => 's', 'ź' => 'z', 'ż' => 'z']);
        $ascii = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $polish) : $polish;
        $base = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', is_string($ascii) ? $ascii : $polish));
        return substr(trim($base, '-') ?: 'tresc', 0, 80) . '-' . bin2hex(random_bytes(8));
    }

    /** @param list<string> $tags */
    private function invalidate(array $tags): void
    {
        try {
            if (class_exists('ReadModels', false)) {
                \ReadModels::markDirtyForTags($tags);
            }
            \Tipi\Cache::flushTags($tags);
        } catch (Throwable) {
            // Cache odświeży się po kolejnym zapisie lub wygaśnięciu.
        }
    }
}
