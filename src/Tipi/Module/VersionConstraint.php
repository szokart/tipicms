<?php

declare(strict_types=1);

namespace Tipi\Module;

/**
 * Ograniczenia wersji w manifestach module.json.
 *
 * Obslugiwane: ">=3.7.0", ">", "<=", "<", "=", "!=", "^1.2.0", "~1.2.0", "*".
 * Kilka warunkow (spacja lub przecinek) musi byc spelnionych jednoczesnie.
 * Sama wersja ("3.7.0") oznacza minimum, zgodnie ze starszymi manifestami.
 */
final class VersionConstraint
{
    private const VERSION = '\d+(?:\.\d+){0,2}(?:-[0-9A-Za-z.]+)?';

    public static function isValid(string $constraint): bool
    {
        return self::parse($constraint) !== null;
    }

    public static function satisfies(string $version, string $constraint): bool
    {
        $conditions = self::parse($constraint);
        if ($conditions === null) {
            return false;
        }

        $version = self::pad($version);
        foreach ($conditions as [$operator, $required]) {
            if (!version_compare($version, $required, $operator)) {
                return false;
            }
        }

        return true;
    }

    /** Uzupelnia wersje do trzech czlonow, zeby "3.7" i "3.7.0" byly rowne. */
    public static function pad(string $version): string
    {
        $parts = explode('-', trim($version), 2);
        $numbers = explode('.', $parts[0]);
        while (count($numbers) < 3) {
            $numbers[] = '0';
        }

        return implode('.', $numbers) . (isset($parts[1]) ? '-' . $parts[1] : '');
    }

    /** @return list<array{0: '<'|'<='|'>'|'>='|'='|'!=', 1: string}>|null */
    private static function parse(string $constraint): ?array
    {
        $constraint = trim((string) preg_replace('/(>=|<=|!=|==|>|<|=|\^|~)\s+/', '$1', $constraint));
        if ($constraint === '') {
            return null;
        }

        $conditions = [];
        foreach (preg_split('/[\s,]+/', $constraint, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
            if ($part === '*') {
                continue;
            }

            if (preg_match('/^(>=|<=|!=|==|>|<|=|\^|~)?(' . self::VERSION . ')$/', $part, $match) !== 1) {
                return null;
            }

            $version = self::pad($match[2]);
            switch ($match[1]) {
                case '^':
                case '~':
                    $conditions[] = ['>=', $version];
                    $conditions[] = ['<', self::upperBound($match[1], $match[2])];
                    break;
                case '':
                    $conditions[] = ['>=', $version];
                    break;
                case '==':
                    $conditions[] = ['=', $version];
                    break;
                default:
                    $conditions[] = [$match[1], $version];
            }
        }

        return $conditions;
    }

    private static function upperBound(string $operator, string $version): string
    {
        $numbers = array_map('intval', explode('.', explode('-', $version, 2)[0]));
        $major = $numbers[0];
        $minor = $numbers[1] ?? 0;
        $patch = $numbers[2] ?? 0;

        if ($operator === '~') {
            // ~1.2.3 -> <1.3.0, ~1.2 -> <2.0.0
            return count($numbers) >= 3 ? $major . '.' . ($minor + 1) . '.0' : ($major + 1) . '.0.0';
        }

        if ($major > 0) {
            return ($major + 1) . '.0.0';
        }

        return $minor > 0 ? '0.' . ($minor + 1) . '.0' : '0.0.' . ($patch + 1);
    }
}
