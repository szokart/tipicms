<?php

declare(strict_types=1);

namespace Tipi\Module;

use RuntimeException;

/**
 * Wersjonowane kroki aktualizacji: <modul>/updates/<wersja>.php.
 *
 * Kazdy plik zwraca funkcje bez parametrow. Krok musi byc idempotentny,
 * bo po przerwanej aktualizacji moze zostac uruchomiony ponownie.
 */
final class UpdateSteps
{
    /** @return array<string, string> wersja => sciezka pliku, rosnaco */
    public static function pending(string $moduleDirectory, string $installed, string $target): array
    {
        $steps = [];
        foreach (glob(rtrim($moduleDirectory, '\\/') . '/updates/*.php') ?: [] as $file) {
            $version = basename($file, '.php');
            if (preg_match(ManifestValidator::SEMVER_PATTERN, $version) !== 1) {
                continue;
            }

            if (
                version_compare($version, VersionConstraint::pad($installed), '>')
                && version_compare($version, VersionConstraint::pad($target), '<=')
            ) {
                $steps[$version] = $file;
            }
        }

        uksort($steps, static fn (string $a, string $b): int => version_compare($a, $b));

        return $steps;
    }

    /**
     * Uruchamia kroki po kolei. Wersja jest zapisywana po kazdym udanym kroku.
     *
     * @param array<string, string> $steps
     * @param callable(string): void $persist
     * @return list<string> wykonane wersje
     */
    public static function run(array $steps, callable $persist): array
    {
        $applied = [];
        foreach ($steps as $version => $file) {
            $step = (static fn (string $path): mixed => require $path)($file);
            if (!is_callable($step)) {
                throw new RuntimeException('Plik ' . basename($file) . ' musi zwracac funkcje.');
            }

            $step();
            $persist($version);
            $applied[] = $version;
        }

        return $applied;
    }
}
