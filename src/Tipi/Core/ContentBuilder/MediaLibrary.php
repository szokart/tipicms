<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

use RuntimeException;

final class MediaLibrary
{
    private const MAX_FILE_SIZE = 10485760;
    private const MAX_DIMENSION = 12000;
    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/avif' => 'avif',
    ];

    public function __construct(private readonly string $rootDir)
    {
    }

    /**
     * @return array{items: list<array<string, mixed>>, page: int, limit: int, total: int, pages: int, filters: array{type: string, date: string}}
     */
    public function list(
        string $query = '',
        int $page = 1,
        int $limit = 24,
        string $type = 'all',
        string $date = 'all'
    ): array
    {
        $query = strtolower(trim($query));
        $page = max(1, $page);
        $limit = max(1, min(60, $limit));
        $type = in_array($type, ['all', 'jpg', 'png', 'gif', 'webp', 'avif'], true) ? $type : 'all';
        $date = in_array($date, ['all', 'day', 'week', 'month'], true) ? $date : 'all';
        $dateCutoff = ['day' => 86400, 'week' => 604800, 'month' => 2592000][$date] ?? 0;
        $items = [];

        foreach (['media/content', 'media/artykuly', 'media/galerie'] as $relativeRoot) {
            $directory = $this->path($relativeRoot);
            if (!is_dir($directory)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if (!$file->isFile() || !$this->isAllowedExtension($file->getFilename())) {
                    continue;
                }
                $normalizedPath = str_replace('\\', '/', $file->getPathname());
                if (str_contains($normalizedPath, '/mini/') || str_contains($normalizedPath, '/thumbnail/')
                    || str_contains($normalizedPath, '/_w/')) {
                    continue;
                }
                $name = $file->getFilename();
                if ($this->isGeneratedVariant($file) || ($query !== '' && !str_contains(strtolower($name), $query))) {
                    continue;
                }
                $extension = strtolower($file->getExtension());
                $normalizedType = in_array($extension, ['jpg', 'jpeg'], true) ? 'jpg' : $extension;
                if ($type !== 'all' && $normalizedType !== $type) {
                    continue;
                }
                if ($dateCutoff > 0 && $file->getMTime() < time() - $dateCutoff) {
                    continue;
                }

                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen(rtrim($this->rootDir, '/\\'))));
                $items[] = [
                    'name' => $name,
                    'url' => $this->urlForRelative($relative),
                    'size' => (int) $file->getSize(),
                    'type' => $normalizedType,
                    'modified_at' => date(DATE_ATOM, $file->getMTime()),
                ];
                if (count($items) >= 2000) {
                    break 2;
                }
            }
        }

        usort($items, static fn (array $a, array $b): int => strcmp($b['modified_at'], $a['modified_at']));
        $total = count($items);
        $offset = ($page - 1) * $limit;

        return [
            'items' => array_values(array_slice($items, $offset, $limit)),
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => max(1, (int) ceil($total / $limit)),
            'filters' => ['type' => $type, 'date' => $date],
        ];
    }

    /** @return array{count: int, locations: array<string, int>} */
    public function usage(string $url): array
    {
        $this->contentPathFromUrl($url, false);
        $locations = [];
        $total = 0;
        if (!class_exists('Db', false)) {
            return ['count' => 0, 'locations' => []];
        }

        foreach ([
            'cms_content_layouts' => 'published',
            'cms_content_drafts' => 'draft',
            'cms_content_revisions' => 'revision',
        ] as $table => $location) {
            $result = \Db::query('SELECT COUNT(*) AS total FROM `' . $table . '` WHERE `schema_json` LIKE ?', [
                '%' . json_encode($url, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '%',
            ]);
            if ($result === false) {
                throw new RuntimeException('Nie udalo sie bezpiecznie sprawdzic uzycia obrazu.');
            }
            $row = \Db::fetch($result);
            $count = (int) ($row['total'] ?? 0);
            if ($count > 0) {
                $locations[$location] = $count;
                $total += $count;
            }
        }

        return ['count' => $total, 'locations' => $locations];
    }

    /** @return array{url: string, deleted: true} */
    public function delete(string $url): array
    {
        $path = $this->contentPathFromUrl($url, true);
        $usage = $this->usage($url);
        if ($usage['count'] > 0) {
            throw new RuntimeException('Obraz jest uzywany w opublikowanej tresci, szkicu lub rewizji i nie moze zostac usuniety.');
        }
        if (!@unlink($path)) {
            throw new RuntimeException('Nie udalo sie usunac obrazu.');
        }

        $base = substr($path, 0, -(strlen(pathinfo($path, PATHINFO_EXTENSION)) + 1));
        foreach (['webp', 'avif'] as $extension) {
            $variant = $base . '.' . $extension;
            if ($variant !== $path && is_file($variant)) {
                @unlink($variant);
            }
        }

        return ['url' => $url, 'deleted' => true];
    }

    /**
     * @param array<string, mixed> $file
     *
     * @return array{name: string, url: string, size: int, width: int, height: int, variants: array<string, string>}
     */
    public function upload(array $file): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException($this->uploadError($error));
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new RuntimeException('Brak poprawnego pliku uploadu.');
        }
        if ($size <= 0 || $size > self::MAX_FILE_SIZE) {
            throw new RuntimeException('Obraz moze miec maksymalnie 10 MB.');
        }

        $imageInfo = @getimagesize($tmpName);
        if ($imageInfo === false || (int) $imageInfo[0] > self::MAX_DIMENSION || (int) $imageInfo[1] > self::MAX_DIMENSION) {
            throw new RuntimeException('Nieprawidlowy obraz albo zbyt duze wymiary.');
        }

        $mime = $this->detectMime($tmpName);
        if (!isset(self::MIME_EXTENSIONS[$mime])) {
            throw new RuntimeException('Niedozwolony format obrazu.');
        }

        $originalExtension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $extension = self::MIME_EXTENSIONS[$mime];
        if ($originalExtension === 'jpeg' && $extension === 'jpg') {
            $extension = 'jpeg';
        }
        if (!in_array($originalExtension, [$extension, 'jpg', 'jpeg'], true) && $mime === 'image/jpeg') {
            throw new RuntimeException('Rozszerzenie pliku nie pasuje do typu obrazu.');
        }
        if ($mime !== 'image/jpeg' && $originalExtension !== $extension) {
            throw new RuntimeException('Rozszerzenie pliku nie pasuje do typu obrazu.');
        }

        $relativeDir = 'media/content/' . date('Y/m');
        $directory = $this->path($relativeDir);
        $this->ensureDirectory($directory);
        $base = $this->safeBaseName(pathinfo((string) ($file['name'] ?? 'image'), PATHINFO_FILENAME));
        $storedName = $this->uniqueName($directory, $base, $extension);
        $target = $directory . DIRECTORY_SEPARATOR . $storedName;
        if (!@move_uploaded_file($tmpName, $target)) {
            throw new RuntimeException('Nie udalo sie zapisac obrazu.');
        }

        $relative = '/' . $relativeDir . '/' . rawurlencode($storedName);
        $variants = $this->createModernVariants($target, '/' . $relativeDir . '/' . pathinfo($storedName, PATHINFO_FILENAME));

        return [
            'name' => $storedName,
            'url' => $relative,
            'size' => (int) filesize($target),
            'width' => (int) $imageInfo[0],
            'height' => (int) $imageInfo[1],
            'variants' => $variants,
        ];
    }

    /** @return array<string, string> */
    private function createModernVariants(string $source, string $urlBase): array
    {
        $variants = [];
        $webpFile = $this->rootDir . str_replace('/', DIRECTORY_SEPARATOR, $urlBase . '.webp');
        $avifFile = $this->rootDir . str_replace('/', DIRECTORY_SEPARATOR, $urlBase . '.avif');
        if (class_exists('webp', false)) {
            $converter = new \webp();
            if ($converter->convertToWebp(['img_path' => $source, 'target_path' => $webpFile, 'max_width' => 1920, 'quality' => 85])) {
                $variants['webp'] = $urlBase . '.webp';
            }
            if ($converter->convertToAvif(['img_path' => $source, 'target_path' => $avifFile, 'max_width' => 1920, 'quality' => 70])) {
                $variants['avif'] = $urlBase . '.avif';
            }
        }

        return $variants;
    }

    private function ensureDirectory(string $directory): void
    {
        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Nie mozna utworzyc katalogu mediow.');
        }
        if (!is_writable($directory)) {
            throw new RuntimeException('Katalog mediow nie ma praw zapisu.');
        }

        $htaccess = $directory . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, "<FilesMatch \"\\.(php|phtml|phar|pl|py|jsp|asp|sh|cgi)$\">\nRequire all denied\n</FilesMatch>\n");
        }
    }

    private function detectMime(string $file): string
    {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = (string) @finfo_file($finfo, $file);
                if ($mime !== '') {
                    return strtolower($mime);
                }
            }
        }
        return strtolower((string) (is_array($imageInfo = @getimagesize($file)) ? $imageInfo['mime'] : ''));
    }

    private function safeBaseName(string $name): string
    {
        $name = strtolower(trim($name));
        $name = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: $name;
        $name = preg_replace('/[^a-z0-9_-]+/', '-', $name) ?? 'image';
        return trim($name, '-') ?: 'image';
    }

    private function uniqueName(string $directory, string $base, string $extension): string
    {
        $candidate = $base . '.' . $extension;
        $index = 1;
        while (is_file($directory . DIRECTORY_SEPARATOR . $candidate)) {
            $candidate = $base . '-' . $index . '.' . $extension;
            $index++;
        }
        return $candidate;
    }

    private function isAllowedExtension(string $name): bool
    {
        return in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'], true);
    }

    private function isGeneratedVariant(\SplFileInfo $file): bool
    {
        $name = $file->getFilename();
        $base = strtolower(pathinfo($name, PATHINFO_FILENAME));
        if (str_ends_with($base, '-thumb') || str_ends_with($base, '-full')) {
            return true;
        }
        $extension = strtolower($file->getExtension());
        if (!in_array($extension, ['webp', 'avif'], true)) {
            return false;
        }
        foreach (['jpg', 'jpeg', 'png', 'gif'] as $sourceExtension) {
            if (is_file($file->getPath() . DIRECTORY_SEPARATOR . $base . '.' . $sourceExtension)) {
                return true;
            }
        }
        return false;
    }

    private function path(string $relative): string
    {
        return rtrim($this->rootDir, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    }

    private function contentPathFromUrl(string $url, bool $mustExist): string
    {
        $path = rawurldecode((string) parse_url($url, PHP_URL_PATH));
        if (!str_starts_with($path, '/media/content/') || str_contains($path, "\0")) {
            throw new RuntimeException('Mozna usuwac tylko obrazy biblioteki Content Buildera.');
        }
        $segments = array_values(array_filter(explode('/', trim($path, '/')), static fn(string $segment): bool => $segment !== ''));
        if (in_array('..', $segments, true) || count($segments) < 4) {
            throw new RuntimeException('Nieprawidlowa sciezka obrazu.');
        }
        $candidate = $this->path(implode('/', $segments));
        $contentRoot = realpath($this->path('media/content'));
        $resolved = realpath($candidate);
        if ($contentRoot === false || ($mustExist && ($resolved === false || !is_file($resolved)))) {
            throw new RuntimeException('Obraz nie istnieje.');
        }
        $checkedPath = $resolved !== false ? $resolved : $candidate;
        if (!str_starts_with(strtolower($checkedPath), strtolower($contentRoot . DIRECTORY_SEPARATOR))) {
            throw new RuntimeException('Sciezka obrazu wykracza poza biblioteke.');
        }
        return $checkedPath;
    }

    private function urlForRelative(string $relative): string
    {
        $segments = array_values(array_filter(explode('/', trim(str_replace('\\', '/', $relative), '/')), static fn(string $segment): bool => $segment !== ''));
        return '/' . implode('/', array_map('rawurlencode', $segments));
    }

    private function uploadError(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Plik przekracza dozwolony rozmiar.',
            UPLOAD_ERR_PARTIAL => 'Upload pliku zostal przerwany.',
            UPLOAD_ERR_NO_FILE => 'Nie wybrano obrazu.',
            default => 'Blad uploadu obrazu.',
        };
    }
}
