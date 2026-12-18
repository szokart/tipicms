<?php

declare(strict_types=1);

namespace Tipi\Admin;

use InvalidArgumentException;
use RuntimeException;

/**
 * Edycja publicznych plików tekstowych z katalogu głównego serwisu.
 *
 * Obsługiwane są wyłącznie pliki z listy FILES. Przed każdym zapisem
 * poprzednia wersja trafia do var/backups/seo-files.
 */
final class SeoFileEditor
{
    public const FILES = ['robots.txt', 'llms.txt', 'llms-full.txt'];

    public const MAX_BYTES = 262144;

    public function __construct(private readonly string $rootDir)
    {
    }

    public function read(string $name): string
    {
        $path = $this->path($name);
        if (!is_file($path)) {
            return '';
        }

        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('Nie można odczytać pliku ' . $name . '.');
        }

        return $content;
    }

    /**
     * @return array{content:string, exists:bool, modified:?int, hash:string, writable:bool, has_backup:bool}
     */
    public function status(string $name): array
    {
        $path = $this->path($name);
        $exists = is_file($path);
        $content = $this->read($name);
        $modified = $exists ? filemtime($path) : false;

        return [
            'content' => $content,
            'exists' => $exists,
            'modified' => $modified === false ? null : $modified,
            'hash' => hash('sha256', $content),
            'writable' => $exists ? is_writable($path) : is_writable(rtrim($this->rootDir, '/\\')),
            'has_backup' => is_file($this->backupPath($name)),
        ];
    }

    /**
     * @param string $expectedHash skrót treści, którą widział redaktor
     */
    public function save(string $name, string $content, string $expectedHash): void
    {
        $content = $this->normalize($content);
        $current = $this->read($name);

        if (!hash_equals(hash('sha256', $current), $expectedHash)) {
            throw new RuntimeException('Plik ' . $name . ' zmienił się od otwarcia formularza. Porównaj treść i zapisz ponownie.');
        }

        if (is_file($this->path($name))) {
            $this->writeBackup($name, $current);
        }

        $this->write($this->path($name), $content);
    }

    public function restore(string $name): void
    {
        $backup = $this->backupPath($name);
        $previous = is_file($backup) ? file_get_contents($backup) : false;
        if ($previous === false) {
            throw new RuntimeException('Brak poprzedniej wersji pliku ' . $name . '.');
        }

        // Obecna treść staje się kopią, więc przywrócenie można cofnąć.
        $this->writeBackup($name, $this->read($name));
        $this->write($this->path($name), $previous);
    }

    /**
     * @return list<string> ostrzeżenia dla redaktora (nie blokują zapisu)
     */
    public static function warnings(string $name, string $content): array
    {
        if ($name !== 'robots.txt' || trim($content) === '') {
            return [];
        }

        $warnings = [];
        $agents = [];
        $readingAgents = false;
        foreach (preg_split('/\R/', $content) ?: [] as $line) {
            $line = trim((string) preg_replace('/#.*$/', '', $line));
            if (preg_match('/^User-agent\s*:\s*(.+)$/i', $line, $matches) === 1) {
                $agents = $readingAgents ? [...$agents, $matches[1]] : [$matches[1]];
                $readingAgents = true;
                continue;
            }
            if ($line === '') {
                continue;
            }
            $readingAgents = false;
            if (in_array('*', $agents, true) && preg_match('/^Disallow\s*:\s*\/\*?$/i', $line) === 1) {
                $warnings[] = 'Reguła „Disallow: /” dla „User-agent: *” blokuje indeksowanie całej strony.';
                break;
            }
        }

        if (preg_match('/^Sitemap\s*:/mi', $content) !== 1) {
            $warnings[] = 'Brak linii „Sitemap:” z adresem mapy strony.';
        }

        return $warnings;
    }

    private function normalize(string $content): string
    {
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }
        $content = str_replace(["\r\n", "\r"], "\n", $content);

        if (strlen($content) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Plik może mieć najwyżej ' . (self::MAX_BYTES / 1024) . ' KB.');
        }
        if (str_contains($content, "\0") || preg_match('//u', $content) !== 1) {
            throw new InvalidArgumentException('Treść musi być tekstem w UTF-8.');
        }

        $content = rtrim($content);

        return $content === '' ? '' : $content . "\n";
    }

    private function path(string $name): string
    {
        if (!in_array($name, self::FILES, true)) {
            throw new InvalidArgumentException('Tego pliku nie można edytować z panelu.');
        }

        $path = rtrim($this->rootDir, '/\\') . '/' . $name;
        if (is_link($path)) {
            throw new RuntimeException('Plik ' . $name . ' jest dowiązaniem - edytuj go na serwerze.');
        }

        return $path;
    }

    private function backupPath(string $name): string
    {
        return rtrim($this->rootDir, '/\\') . '/var/backups/seo-files/' . $name . '.bak';
    }

    private function writeBackup(string $name, string $content): void
    {
        $path = $this->backupPath($name);
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Nie można utworzyć katalogu kopii var/backups/seo-files.');
        }

        $this->write($path, $content);
    }

    private function write(string $path, string $content): void
    {
        if (@file_put_contents($path, $content, LOCK_EX) !== strlen($content)) {
            throw new RuntimeException('Nie można zapisać pliku ' . basename($path) . '. Sprawdź uprawnienia na serwerze.');
        }
    }
}
