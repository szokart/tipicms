<?php

declare(strict_types=1);

namespace Tipi\Module\Newsletter;

/**
 * import i eksport list kontaktowych newslettera.
 *
 * Klub dostaje listy sponsorow i mediow w arkuszach (Excel -> CSV), wiec
 * parser musi radzic sobie z BOM, separatorem ';' oraz polskimi naglowkami.
 */
final class ContactCsv
{
    /** Kanoniczne kolumny eksportu — kolejnosc ma znaczenie. */
    public const EXPORT_COLUMNS = [
        'email',
        'first_name',
        'last_name',
        'company',
        'outlet',
        'role',
        'phone',
        'groups',
        'status',
        'legal_basis',
        'consent_source',
        'consent_at',
        'notes',
    ];

    /** Naglowki rozpoznawane dla kazdej kolumny (lowercase, bez ogonkow). */
    private const HEADER_ALIASES = [
        'email' => ['email', 'e-mail', 'mail', 'adres', 'adres e-mail', 'adres email'],
        'first_name' => ['imie', 'first_name', 'firstname', 'name'],
        'last_name' => ['nazwisko', 'last_name', 'lastname', 'surname'],
        'company' => ['firma', 'company', 'organizacja', 'nazwa firmy', 'sponsor'],
        'outlet' => ['redakcja', 'outlet', 'media', 'medium', 'tytul', 'portal'],
        'role' => ['stanowisko', 'rola', 'role', 'funkcja', 'position'],
        'phone' => ['telefon', 'phone', 'tel', 'tel.', 'komorka'],
        'groups' => ['grupa', 'grupy', 'group', 'groups', 'lista', 'listy'],
        'status' => ['status'],
        'legal_basis' => ['podstawa', 'podstawa prawna', 'legal_basis', 'basis', 'podstawa przetwarzania'],
        'consent_source' => ['zrodlo', 'zrodlo zgody', 'source', 'consent_source', 'pozyskanie'],
        'consent_at' => ['data zgody', 'data_zgody', 'consent_at', 'data pozyskania', 'data'],
        'notes' => ['notatka', 'notatki', 'notes', 'uwagi', 'komentarz'],
    ];

    private const LEGAL_BASIS = ['consent', 'legitimate_interest', 'contract'];

    private const LEGAL_BASIS_ALIASES = [
        'zgoda' => 'consent',
        'consent' => 'consent',
        'uzasadniony interes' => 'legitimate_interest',
        'uzasadniony_interes' => 'legitimate_interest',
        'legitimate interest' => 'legitimate_interest',
        'legitimate_interest' => 'legitimate_interest',
        'umowa' => 'contract',
        'contract' => 'contract',
    ];

    private const STATUSES = ['active', 'pending', 'unsubscribed', 'bounced'];

    /**
     * @return array{
     *     delimiter: string,
     *     columns: array<string, int>,
     *     rows: list<array<string, mixed>>,
     *     errors: list<string>,
     *     skipped: int
     * }
     */
    public static function parse(string $csv): array
    {
        $csv = self::stripBom($csv);
        $csv = str_replace(["\r\n", "\r"], "\n", $csv);

        if (trim($csv) === '') {
            return [
                'delimiter' => ';',
                'columns' => [],
                'rows' => [],
                'errors' => ['Plik CSV jest pusty.'],
                'skipped' => 0,
            ];
        }

        $delimiter = self::detectDelimiter($csv);
        $lines = array_values(array_filter(
            explode("\n", $csv),
            static fn(string $line): bool => trim($line) !== ''
        ));

        $headerCells = str_getcsv((string) array_shift($lines), $delimiter, '"', '\\');
        $columns = self::mapHeader($headerCells);

        if (!isset($columns['email'])) {
            // Arkusz bez naglowka: pierwsza kolumna to e-mail, reszta po kolei.
            if (self::looksLikeEmail($headerCells[0] ?? '')) {
                array_unshift($lines, implode($delimiter, array_map('strval', $headerCells)));
                $columns = ['email' => 0, 'first_name' => 1, 'last_name' => 2, 'company' => 3, 'outlet' => 4];
            } else {
                return [
                    'delimiter' => $delimiter,
                    'columns' => $columns,
                    'rows' => [],
                    'errors' => [
                        'Nie znaleziono kolumny z adresem e-mail. '
                        . 'Naglowek musi zawierac "email" lub "adres e-mail".',
                    ],
                    'skipped' => 0,
                ];
            }
        }

        $errors = [];
        $rows = [];
        $seen = [];
        $skipped = 0;
        $lineNumber = 1;

        foreach ($lines as $line) {
            $lineNumber++;
            $cells = str_getcsv($line, $delimiter, '"', '\\');
            $email = strtolower(trim((string) ($cells[$columns['email']] ?? '')));

            if ($email === '') {
                $skipped++;
                continue;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Wiersz ' . $lineNumber . ': niepoprawny adres "' . $email . '".';
                $skipped++;
                continue;
            }

            if (isset($seen[$email])) {
                $errors[] = 'Wiersz ' . $lineNumber . ': adres ' . $email . ' powtarza sie w pliku (pominiety).';
                $skipped++;
                continue;
            }
            $seen[$email] = true;

            $rows[] = [
                'line' => $lineNumber,
                'email' => $email,
                'first_name' => self::cell($cells, $columns, 'first_name'),
                'last_name' => self::cell($cells, $columns, 'last_name'),
                'company' => self::cell($cells, $columns, 'company'),
                'outlet' => self::cell($cells, $columns, 'outlet'),
                'role' => self::cell($cells, $columns, 'role'),
                'phone' => self::cell($cells, $columns, 'phone'),
                'notes' => self::cell($cells, $columns, 'notes'),
                'groups' => self::splitGroups(self::cell($cells, $columns, 'groups')),
                'status' => self::normalizeStatus(self::cell($cells, $columns, 'status')),
                'legal_basis' => self::normalizeLegalBasis(self::cell($cells, $columns, 'legal_basis')),
                'consent_source' => self::cell($cells, $columns, 'consent_source'),
                'consent_at' => self::normalizeDate(self::cell($cells, $columns, 'consent_at')),
            ];
        }

        if ($rows === [] && $errors === []) {
            $errors[] = 'Plik nie zawiera zadnych adresow e-mail.';
        }

        return [
            'delimiter' => $delimiter,
            'columns' => $columns,
            'rows' => $rows,
            'errors' => $errors,
            'skipped' => $skipped,
        ];
    }

    /**
     * Eksport do CSV z separatorem ';' i BOM — Excel w polskiej lokalizacji
     * otwiera taki plik bez kreatora importu.
     *
     * @param list<array<string, mixed>> $rows
     */
    public static function export(array $rows, bool $withBom = true): string
    {
        $out = $withBom ? "\xEF\xBB\xBF" : '';
        $out .= implode(';', self::EXPORT_COLUMNS) . "\r\n";

        foreach ($rows as $row) {
            $cells = [];
            foreach (self::EXPORT_COLUMNS as $column) {
                $value = $row[$column] ?? '';
                if (is_array($value)) {
                    $value = implode('|', $value);
                }
                $cells[] = self::quote((string) $value);
            }
            $out .= implode(';', $cells) . "\r\n";
        }

        return $out;
    }

    /** @return list<string> */
    public static function splitGroups(string $value): array
    {
        if (trim($value) === '') {
            return [];
        }

        $parts = preg_split('~[|,;/]+~', $value) ?: [];
        $groups = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part !== '' && !in_array($part, $groups, true)) {
                $groups[] = $part;
            }
        }

        return $groups;
    }

    public static function normalizeLegalBasis(string $value): string
    {
        $value = self::deaccent(strtolower(trim($value)));
        if ($value === '') {
            return 'consent';
        }

        if (in_array($value, self::LEGAL_BASIS, true)) {
            return $value;
        }

        return self::LEGAL_BASIS_ALIASES[$value] ?? 'consent';
    }

    public static function normalizeStatus(string $value): string
    {
        $value = self::deaccent(strtolower(trim($value)));
        if ($value === '') {
            return 'active';
        }

        $aliases = [
            'aktywny' => 'active',
            'aktywna' => 'active',
            'oczekujacy' => 'pending',
            'wypisany' => 'unsubscribed',
            'odbicie' => 'bounced',
        ];

        $value = $aliases[$value] ?? $value;

        return in_array($value, self::STATUSES, true) ? $value : 'active';
    }

    public static function normalizeDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        // Format polski 16.11.2026 lub 16-11-2026 -> ISO.
        if (preg_match('~^(\d{1,2})[.\-](\d{1,2})[.\-](\d{4})$~', $value, $m) === 1) {
            $value = $m[3] . '-' . str_pad($m[2], 2, '0', STR_PAD_LEFT) . '-' . str_pad($m[1], 2, '0', STR_PAD_LEFT);
        }

        $timestamp = strtotime($value);

        return $timestamp === false ? null : date('Y-m-d H:i:s', $timestamp);
    }

    public static function detectDelimiter(string $csv): string
    {
        $firstLine = strtok($csv, "\n");
        if ($firstLine === false) {
            return ';';
        }

        $counts = [
            ';' => substr_count($firstLine, ';'),
            ',' => substr_count($firstLine, ','),
            "\t" => substr_count($firstLine, "\t"),
        ];

        arsort($counts);
        $best = array_key_first($counts);

        return ($best !== null && $counts[$best] > 0) ? (string) $best : ';';
    }

    /**
     * @param array<int, string|null> $headerCells
     * @return array<string, int>
     */
    private static function mapHeader(array $headerCells): array
    {
        $columns = [];

        foreach ($headerCells as $index => $cell) {
            $normalized = self::deaccent(strtolower(trim((string) $cell)));
            if ($normalized === '') {
                continue;
            }

            foreach (self::HEADER_ALIASES as $column => $aliases) {
                if (isset($columns[$column])) {
                    continue;
                }
                if (in_array($normalized, $aliases, true)) {
                    $columns[$column] = (int) $index;
                    break;
                }
            }
        }

        return $columns;
    }

    /**
     * @param array<int, string|null> $cells
     * @param array<string, int> $columns
     */
    private static function cell(array $cells, array $columns, string $column): string
    {
        if (!isset($columns[$column])) {
            return '';
        }

        return trim((string) ($cells[$columns[$column]] ?? ''));
    }

    private static function quote(string $value): string
    {
        $value = str_replace(["\r\n", "\r", "\n"], ' ', $value);

        if (strpbrk($value, ";\"") === false) {
            return $value;
        }

        return '"' . str_replace('"', '""', $value) . '"';
    }

    private static function looksLikeEmail(?string $value): bool
    {
        return filter_var(trim((string) $value), FILTER_VALIDATE_EMAIL) !== false;
    }

    private static function stripBom(string $value): string
    {
        return str_starts_with($value, "\xEF\xBB\xBF") ? substr($value, 3) : $value;
    }

    private static function deaccent(string $value): string
    {
        return str_replace(
            ['ą', 'ć', 'ę', 'ł', 'ń', 'ó', 'ś', 'ź', 'ż'],
            ['a', 'c', 'e', 'l', 'n', 'o', 's', 'z', 'z'],
            $value
        );
    }
}
