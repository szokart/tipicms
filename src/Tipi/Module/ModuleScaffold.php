<?php

declare(strict_types=1);

namespace Tipi\Module;

use InvalidArgumentException;
use RuntimeException;

/**
 * Generuje szkielet modulu zgodnego ze standardem (schema 1).
 * Szablony plikow leza w katalogu scaffold/.
 */
final class ModuleScaffold
{
    private const RESERVED = [
        'aiwebmaster', 'bannery', 'blank', 'blocks', 'cache', 'contact', 'contentbuilder', 'core',
        'dashboard', 'db', 'error', 'framework', 'gallery', 'head', 'index', 'link', 'list', 'login',
        'modules', 'new', 'newcooking', 'observers', 'other', 'posts', 'settings', 'sites', 'text',
        'tipi', 'users', 'webhooks', 'wind', 'xform',
    ];

    /** Sciezka docelowa => plik szablonu. "{name}" w sciezce to nazwa modulu. */
    private const FILES = [
        'tipiadmin/tipi/local/{name}/module.json' => 'module.json.tpl',
        'tipiadmin/tipi/local/{name}/installer.php' => 'installer.php.tpl',
        'tipiadmin/tipi/local/{name}/controller.php' => 'admin-controller.php.tpl',
        'tipiadmin/tipi/local/{name}/{name}.class.php' => 'admin-class.php.tpl',
        'tipiadmin/panel/strukture/general/{name}.php' => 'admin-view-router.php.tpl',
        'tipiadmin/panel/strukture/general/{name}/index.php' => 'admin-view-index.php.tpl',
        'tipiadmin/panel/strukture/general/{name}/edit.php' => 'admin-view-edit.php.tpl',
        'tipi/local/{name}/controller.php' => 'front-controller.php.tpl',
        'tipi/local/{name}/{name}.class.php' => 'front-class.php.tpl',
        'tipi/local/{name}/design/strukture/general/{name}.php' => 'front-view.php.tpl',
    ];

    /**
     * @return array<string, string> sciezka wzgledem katalogu projektu => tresc
     */
    public static function files(string $name, string $displayName, string $tipicmsVersion): array
    {
        if (preg_match(ManifestValidator::NAME_PATTERN, $name) !== 1 || in_array($name, self::RESERVED, true)) {
            throw new InvalidArgumentException('Niedozwolona nazwa modulu: ' . $name);
        }

        $displayName = trim($displayName);
        if ($displayName === '' || preg_match('/^[\p{L}\p{N} ._-]{1,80}$/u', $displayName) !== 1) {
            throw new InvalidArgumentException('Tytul moze zawierac litery, cyfry, spacje oraz . _ - (do 80 znakow).');
        }

        $replacements = [
            '{{name}}' => $name,
            '{{Class}}' => ucfirst($name),
            '{{title}}' => $displayName,
            '{{tipicms}}' => VersionConstraint::pad($tipicmsVersion),
        ];

        $files = [];
        foreach (self::FILES as $path => $template) {
            $content = file_get_contents(__DIR__ . '/scaffold/' . $template);
            if ($content === false) {
                throw new RuntimeException('Brak szablonu: ' . $template);
            }

            $files[str_replace('{name}', $name, $path)] = strtr($content, $replacements);
        }

        return $files;
    }

    /**
     * Zapisuje szkielet. Nic nie nadpisuje: przy kolizji nie powstaje zaden plik.
     *
     * @param array<string, string> $files
     */
    public static function write(string $root, array $files): void
    {
        $root = rtrim($root, '\\/');
        foreach (array_keys($files) as $path) {
            if (file_exists($root . '/' . $path)) {
                throw new RuntimeException('Plik juz istnieje: ' . $path);
            }
        }

        foreach ($files as $path => $content) {
            $target = $root . '/' . $path;
            $directory = dirname($target);
            if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                throw new RuntimeException('Nie utworzono katalogu dla: ' . $path);
            }
            if (file_put_contents($target, $content) === false) {
                throw new RuntimeException('Nie zapisano pliku: ' . $path);
            }
        }
    }
}
