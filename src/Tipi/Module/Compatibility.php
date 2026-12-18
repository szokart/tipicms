<?php

declare(strict_types=1);

namespace Tipi\Module;

/**
 * Kontrola wymagan i zaleznosci modulu przed instalacja, aktywacja i aktualizacja.
 */
final class Compatibility
{
    /**
     * @param array<string, mixed> $manifest
     * @param array<string, array{version: string, active: bool}> $installed
     * @param list<string>|null $extensions null = rozszerzenia biezacego PHP
     * @return list<string> komunikaty dla administratora; pusta lista = zgodny
     */
    public static function problems(
        array $manifest,
        string $tipicmsVersion,
        string $phpVersion,
        array $installed = [],
        ?array $extensions = null
    ): array {
        $problems = [];
        $requires = is_array($manifest['requires'] ?? null) ? $manifest['requires'] : [];

        $checks = ['tipicms' => ['TIPIcms', $tipicmsVersion], 'php' => ['PHP', $phpVersion]];
        foreach ($checks as $key => [$label, $current]) {
            $constraint = $requires[$key] ?? null;
            if (
                is_string($constraint) && $constraint !== ''
                && !VersionConstraint::satisfies($current, $constraint)
            ) {
                $problems[] = 'Wymaga ' . $label . ' ' . $constraint . ' (jest ' . $current . ').';
            }
        }

        $loaded = array_map('strtolower', $extensions ?? get_loaded_extensions());
        foreach ((array) ($requires['extensions'] ?? []) as $extension) {
            if (is_string($extension) && !in_array(strtolower($extension), $loaded, true)) {
                $problems[] = 'Brak rozszerzenia PHP: ' . $extension . '.';
            }
        }

        foreach (self::dependencies($manifest) as $module => $constraint) {
            $row = $installed[$module] ?? null;
            if ($row === null) {
                $problems[] = 'Wymaga modulu "' . $module . '".';
            } elseif (!$row['active']) {
                $problems[] = 'Wymaga aktywnego modulu "' . $module . '".';
            } elseif (!VersionConstraint::satisfies($row['version'], $constraint)) {
                $problems[] = 'Wymaga modulu "' . $module . '" ' . $constraint . ' (jest ' . $row['version'] . ').';
            }
        }

        return $problems;
    }

    /**
     * Obie dopuszczalne formy "depends" sprowadzone do mapy nazwa => warunek.
     *
     * @param array<string, mixed> $manifest
     * @return array<string, string>
     */
    public static function dependencies(array $manifest): array
    {
        $result = [];
        foreach ((array) ($manifest['depends'] ?? []) as $key => $value) {
            if (is_int($key)) {
                if (is_string($value) && $value !== '') {
                    $result[$value] = '*';
                }
                continue;
            }

            $result[$key] = is_string($value) && $value !== '' ? $value : '*';
        }

        return $result;
    }

    /**
     * Nazwy modulow, ktore zaleza od wskazanego.
     *
     * @param array<string, array<string, mixed>> $manifests
     * @return list<string>
     */
    public static function dependents(string $moduleName, array $manifests): array
    {
        $result = [];
        foreach ($manifests as $name => $manifest) {
            if ($name !== $moduleName && array_key_exists($moduleName, self::dependencies($manifest))) {
                $result[] = (string) $name;
            }
        }

        return $result;
    }
}
