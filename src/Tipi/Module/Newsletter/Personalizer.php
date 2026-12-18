<?php

declare(strict_types=1);

namespace Tipi\Module\Newsletter;

/**
 * personalizacja tresci mailingu.
 *
 * Obok kanonicznych znacznikow
 * ({{first_name}}) obsluzone sa aliasy ({{imie}}, {{firma}}, {{redakcja}}),
 * pola wlasne ({{pole:nip}}) i wartosc zapasowa ({{imie|Szanowni Panstwo}}).
 */
final class Personalizer
{
    /** Znacznik: {{klucz}} albo {{klucz|wartosc zapasowa}}. */
    private const TOKEN_PATTERN = '~\{\{\s*([a-z0-9_:]+)\s*(?:\|([^}]*))?\}\}~i';

    /** Kanoniczne klucze kontekstu. */
    public const FIELDS = [
        'first_name',
        'last_name',
        'full_name',
        'email',
        'company',
        'outlet',
        'role',
        'phone',
        'site_name',
        'site_url',
        'unsubscribe_url',
        'confirm_url',
        'preferences_url',
    ];

    /** Alias polski/skrotowy -> klucz kanoniczny. */
    private const ALIASES = [
        'imie' => 'first_name',
        'nazwisko' => 'last_name',
        'imie_nazwisko' => 'full_name',
        'firma' => 'company',
        'organizacja' => 'company',
        'redakcja' => 'outlet',
        'medium' => 'outlet',
        'stanowisko' => 'role',
        'rola' => 'role',
        'telefon' => 'phone',
        'mail' => 'email',
        'nazwa_strony' => 'site_name',
        'strona' => 'site_url',
        'wypis' => 'unsubscribe_url',
        'wypis_url' => 'unsubscribe_url',
        'potwierdz' => 'confirm_url',
        'potwierdz_url' => 'confirm_url',
        'preferencje' => 'preferences_url',
    ];

    /**
     * Tokeny obslugiwane w podgladzie panelu — lista dla podpowiedzi UI.
     *
     * @return list<string>
     */
    public static function supportedTokens(): array
    {
        $tokens = [];
        foreach (self::FIELDS as $field) {
            $tokens[] = '{{' . $field . '}}';
        }
        foreach (array_keys(self::ALIASES) as $alias) {
            $tokens[] = '{{' . $alias . '}}';
        }
        $tokens[] = '{{pole:nazwa_pola}}';

        return $tokens;
    }

    /**
     * @param array<string, mixed> $context kanoniczne pola + 'custom' => array<string,mixed>
     */
    public static function render(string $template, array $context, bool $html = false): string
    {
        if ($template === '' || !str_contains($template, '{{')) {
            return $template;
        }

        $values = self::flatten($context);

        $result = preg_replace_callback(
            self::TOKEN_PATTERN,
            static function (array $matches) use ($values, $html): string {
                $key = strtolower(trim($matches[1]));
                $fallback = isset($matches[2]) ? trim($matches[2]) : '';
                $value = $values[self::canonicalKey($key)] ?? '';

                if ($value === '') {
                    return $fallback;
                }
                return $html ? htmlspecialchars($value, ENT_QUOTES, 'UTF-8') : $value;
            },
            $template
        );

        return is_string($result) ? $result : $template;
    }

    /**
     * Znaczniki uzyte w tresci, dla ktorych kontekst nie ma wartosci ani
     * wartosci zapasowej — panel ostrzega przed wyslaniem pustego "Witaj ,".
     *
     * @param array<string, mixed> $context
     * @return list<string>
     */
    public static function missingTokens(string $template, array $context): array
    {
        if (!str_contains($template, '{{')) {
            return [];
        }

        $values = self::flatten($context);
        $missing = [];

        $found = preg_match_all(self::TOKEN_PATTERN, $template, $matches, PREG_SET_ORDER);
        if ($found === false) {
            return [];
        }

        foreach ($matches as $match) {
            $key = strtolower(trim($match[1]));
            $fallback = isset($match[2]) ? trim($match[2]) : '';
            if ($fallback !== '') {
                continue;
            }

            if (($values[self::canonicalKey($key)] ?? '') === '' && !in_array($key, $missing, true)) {
                $missing[] = $key;
            }
        }

        return $missing;
    }

    /**
     * Kontekst z wiersza subskrybenta (lub pozycji kolejki).
     *
     * @param array<string, mixed> $row
     * @param array<string, string> $site 'site_name', 'site_url', 'unsubscribe_url', 'confirm_url', 'preferences_url'
     * @return array<string, mixed>
     */
    public static function contextFromRow(array $row, array $site = []): array
    {
        $firstName = trim((string) ($row['first_name'] ?? ''));
        $lastName = trim((string) ($row['last_name'] ?? ''));
        $fullName = trim($firstName . ' ' . $lastName);

        return [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'full_name' => $fullName,
            'email' => strtolower(trim((string) ($row['email'] ?? ''))),
            'company' => trim((string) ($row['company'] ?? '')),
            'outlet' => trim((string) ($row['outlet'] ?? '')),
            'role' => trim((string) ($row['role'] ?? '')),
            'phone' => trim((string) ($row['phone'] ?? '')),
            'site_name' => (string) ($site['site_name'] ?? ''),
            'site_url' => (string) ($site['site_url'] ?? ''),
            'unsubscribe_url' => (string) ($site['unsubscribe_url'] ?? ''),
            'confirm_url' => (string) ($site['confirm_url'] ?? ''),
            'preferences_url' => (string) ($site['preferences_url'] ?? ''),
            'custom' => self::decodeCustom($row['custom_fields'] ?? null),
        ];
    }

    /**
     * @param mixed $raw JSON z kolumny custom_fields albo gotowa tablica
     * @return array<string, string>
     */
    public static function decodeCustom(mixed $raw): array
    {
        if (is_array($raw)) {
            $decoded = $raw;
        } elseif (is_string($raw) && trim($raw) !== '') {
            $json = json_decode($raw, true);
            $decoded = is_array($json) ? $json : [];
        } else {
            return [];
        }

        $custom = [];
        foreach ($decoded as $key => $value) {
            if (is_scalar($value)) {
                $custom[strtolower(trim((string) $key))] = trim((string) $value);
            }
        }

        return $custom;
    }

    private static function canonicalKey(string $key): string
    {
        if (str_starts_with($key, 'pole:')) {
            return 'custom:' . substr($key, 5);
        }

        if (str_starts_with($key, 'custom:')) {
            return $key;
        }

        return self::ALIASES[$key] ?? $key;
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, string>
     */
    private static function flatten(array $context): array
    {
        $values = [];

        foreach ($context as $key => $value) {
            if ($key === 'custom') {
                continue;
            }
            if (is_scalar($value)) {
                $values[strtolower((string) $key)] = trim((string) $value);
            }
        }

        foreach (self::decodeCustom($context['custom'] ?? null) as $key => $value) {
            $values['custom:' . $key] = $value;
            // Pole wlasne dostepne tez bezposrednio, jesli nie koliduje z kanonicznym.
            if (!isset($values[$key])) {
                $values[$key] = $value;
            }
        }

        return $values;
    }
}
