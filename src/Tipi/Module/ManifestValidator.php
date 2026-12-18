<?php

declare(strict_types=1);

namespace Tipi\Module;

/**
 * Walidacja standardu module.json (schema 1).
 *
 * Bledy oznaczaja manifest niezgodny ze standardem, ostrzezenia - zalecenia.
 * Specyfikacja: var/md/TIPICMS-MODULY.md
 */
final class ManifestValidator
{
    public const SCHEMA_VERSION = 1;
    public const NAME_PATTERN = '/^[a-z][a-z0-9_]*$/';
    public const SEMVER_PATTERN = '/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.]+)?$/';

    private const KNOWN_KEYS = [
        'schema', 'name', 'display_name', 'description', 'version', 'requires', 'depends',
        'panel_menu', 'routes', 'author', 'license', 'homepage', 'origin',
    ];

    /**
     * @param array<mixed> $manifest
     * @return array{errors: list<string>, warnings: list<string>}
     */
    public static function validate(array $manifest, string $directoryName): array
    {
        $errors = [];
        $warnings = [];

        if (isset($manifest['schema']) && $manifest['schema'] !== self::SCHEMA_VERSION) {
            $errors[] = 'schema: obslugiwana jest tylko wartosc ' . self::SCHEMA_VERSION . ' (liczba).';
        } elseif (!isset($manifest['schema'])) {
            $warnings[] = 'schema: dodaj "schema": ' . self::SCHEMA_VERSION . '.';
        }

        $name = $manifest['name'] ?? null;
        if (!is_string($name) || preg_match(self::NAME_PATTERN, $name) !== 1) {
            $errors[] = 'name: wymagane, male litery, cyfry i "_", pierwszy znak to litera.';
        } elseif ($name !== $directoryName) {
            $errors[] = 'name: musi byc zgodne z nazwa katalogu "' . $directoryName . '".';
        }

        $version = $manifest['version'] ?? null;
        if (!is_string($version) || preg_match(self::SEMVER_PATTERN, $version) !== 1) {
            $errors[] = 'version: wymagane w formacie SemVer, np. 1.2.0.';
        }

        foreach (['display_name', 'description'] as $key) {
            if (!isset($manifest[$key]) || !is_string($manifest[$key]) || trim($manifest[$key]) === '') {
                $warnings[] = $key . ': uzupelnij tekst widoczny w panelu.';
            }
        }

        self::validateRequires($manifest['requires'] ?? null, $errors, $warnings);
        self::validateDepends($manifest['depends'] ?? [], is_string($name) ? $name : '', $errors);
        self::validatePanelMenu($manifest['panel_menu'] ?? [], $errors);

        if (isset($manifest['routes']) && !is_array($manifest['routes'])) {
            $errors[] = 'routes: musi byc lista.';
        }

        if (isset($manifest['origin'])) {
            $origin = $manifest['origin'];
            if (!is_array($origin) || !is_string($origin['module'] ?? null) || !is_string($origin['version'] ?? null)) {
                $errors[] = 'origin: dla forka podaj "module" i "version" (wersja bazowa).';
            }
        }

        foreach (array_keys($manifest) as $key) {
            if (!in_array((string) $key, self::KNOWN_KEYS, true)) {
                $warnings[] = 'Nieznany klucz "' . $key . '" - jest ignorowany.';
            }
        }

        return ['errors' => $errors, 'warnings' => $warnings];
    }

    /**
     * Sprawdza manifest i pliki aktualizacji w katalogu modulu.
     *
     * @return array{errors: list<string>, warnings: list<string>}
     */
    public static function validateDirectory(string $directory): array
    {
        $directory = rtrim($directory, '\\/');
        $path = $directory . '/module.json';
        if (!is_file($path)) {
            return ['errors' => ['Brak pliku module.json.'], 'warnings' => []];
        }

        $manifest = json_decode((string) file_get_contents($path), true);
        if (!is_array($manifest)) {
            return ['errors' => ['module.json: niepoprawny JSON (' . json_last_error_msg() . ').'], 'warnings' => []];
        }

        $result = self::validate($manifest, basename($directory));

        if (!is_file($directory . '/installer.php')) {
            $result['warnings'][] = 'Brak installer.php - modulu nie da sie zainstalowac z panelu.';
        }

        $target = is_string($manifest['version'] ?? null) ? $manifest['version'] : '';
        foreach (glob($directory . '/updates/*.php') ?: [] as $file) {
            $step = basename($file, '.php');
            if (preg_match(self::SEMVER_PATTERN, $step) !== 1) {
                $result['errors'][] = 'updates/' . basename($file) . ': nazwa pliku musi byc wersja, np. 1.2.0.php.';
            } elseif ($target !== '' && version_compare($step, $target, '>')) {
                $result['errors'][] = 'updates/' . basename($file) . ': krok nowszy niz version w manifescie.';
            }
        }

        return $result;
    }

    /**
     * @param list<string> $errors
     * @param list<string> $warnings
     */
    private static function validateRequires(mixed $requires, array &$errors, array &$warnings): void
    {
        if ($requires === null) {
            $warnings[] = 'requires: podaj minimum "tipicms" i "php".';

            return;
        }

        if (!is_array($requires)) {
            $errors[] = 'requires: musi byc obiektem.';

            return;
        }

        foreach (['tipicms', 'php'] as $key) {
            if (!isset($requires[$key])) {
                $warnings[] = 'requires.' . $key . ': brak warunku wersji.';
            } elseif (!is_string($requires[$key]) || !VersionConstraint::isValid($requires[$key])) {
                $errors[] = 'requires.' . $key . ': niepoprawny warunek wersji.';
            }
        }

        if (isset($requires['extensions'])) {
            $extensions = $requires['extensions'];
            if (!is_array($extensions) || array_filter($extensions, 'is_string') !== $extensions) {
                $errors[] = 'requires.extensions: musi byc lista nazw rozszerzen PHP.';
            }
        }
    }

    /** @param list<string> $errors */
    private static function validateDepends(mixed $depends, string $name, array &$errors): void
    {
        if (!is_array($depends)) {
            $errors[] = 'depends: musi byc lista nazw lub obiektem {"modul": "warunek"}.';

            return;
        }

        foreach ($depends as $key => $value) {
            $module = is_int($key) ? $value : $key;
            $constraint = is_int($key) ? '*' : $value;

            if (!is_string($module) || preg_match(self::NAME_PATTERN, $module) !== 1) {
                $errors[] = 'depends: niepoprawna nazwa modulu.';
                continue;
            }

            if ($module === $name) {
                $errors[] = 'depends: modul nie moze zalezec od samego siebie.';
            }

            if (!is_string($constraint) || !VersionConstraint::isValid($constraint)) {
                $errors[] = 'depends.' . $module . ': niepoprawny warunek wersji.';
            }
        }
    }

    /** @param list<string> $errors */
    private static function validatePanelMenu(mixed $menu, array &$errors): void
    {
        if (!is_array($menu)) {
            $errors[] = 'panel_menu: musi byc obiektem.';

            return;
        }

        $icon = $menu['icon'] ?? 'fa-circle';
        if (!is_string($icon) || preg_match('/^[a-z0-9 -]+$/i', $icon) !== 1) {
            $errors[] = 'panel_menu.icon: podaj klase ikony, np. "fa-trophy".';
        }

        if (isset($menu['sort']) && !is_int($menu['sort'])) {
            $errors[] = 'panel_menu.sort: musi byc liczba.';
        }
    }
}
