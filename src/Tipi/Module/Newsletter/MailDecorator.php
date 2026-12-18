<?php

declare(strict_types=1);

namespace Tipi\Module\Newsletter;

/** Stopka i nagłówki newslettera. */
final class MailDecorator
{
    /**
     * Dokleja blok stopki z linkiem wypisu, jesli tresc jeszcze go nie ma.
     */
    public static function ensureUnsubscribeHtml(
        string $html,
        string $unsubscribeUrl,
        string $footerText = '',
        string $preferencesUrl = ''
    ): string {
        if ($unsubscribeUrl === '') {
            return $html;
        }

        if (self::containsUrl($html, $unsubscribeUrl)) {
            return $html;
        }

        $safeUrl = htmlspecialchars($unsubscribeUrl, ENT_QUOTES, 'UTF-8');
        $block = '<div style="margin-top:28px;padding-top:14px;border-top:1px solid #dddddd;'
            . 'font-size:12px;line-height:1.5;color:#777777;font-family:Arial,Helvetica,sans-serif;">';

        if (trim($footerText) !== '') {
            $block .= '<p style="margin:0 0 8px;">'
                . nl2br(htmlspecialchars(trim($footerText), ENT_QUOTES, 'UTF-8'))
                . '</p>';
        }

        $block .= '<p style="margin:0;">Nie chcesz więcej otrzymywać tych wiadomości? '
            . '<a href="' . $safeUrl . '" style="color:#777777;">Wypisz się</a>';

        if ($preferencesUrl !== '') {
            $block .= ' lub <a href="' . htmlspecialchars($preferencesUrl, ENT_QUOTES, 'UTF-8')
                . '" style="color:#777777;">zarządzaj zgodami</a>';
        }

        $block .= '.</p></div>';

        return self::injectBeforeBodyEnd($html, $block);
    }

    /**
     * Wersja tekstowa — AltBody. Klienci pocztowi bez HTML tez musza miec wypis.
     */
    public static function ensureUnsubscribeText(string $text, string $unsubscribeUrl): string
    {
        if ($unsubscribeUrl === '' || str_contains($text, $unsubscribeUrl)) {
            return $text;
        }

        $suffix = "\n\n---\nAby wypisać się z wysyłki, otwórz: " . $unsubscribeUrl;

        return rtrim($text) . $suffix;
    }

    /**
     * Czytelny tekst z HTML-a — zachowuje akapity i adresy linkow.
     */
    public static function htmlToText(string $html): string
    {
        $text = preg_replace('~<br\s*/?>~i', "\n", $html) ?? $html;
        $text = preg_replace('~</(p|div|li|tr|h[1-6])>~i', "\n\n", $text) ?? $text;
        $text = preg_replace('~<li[^>]*>~i', '- ', $text) ?? $text;
        $text = preg_replace_callback(
            '~<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>~is',
            static function (array $m): string {
                $label = trim(strip_tags($m[2]));
                $url = trim($m[1]);

                if ($label === '' || stripos($url, $label) === 0 || $label === $url) {
                    return $url;
                }

                return $label . ' (' . $url . ')';
            },
            $text
        ) ?? $text;

        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('~[ \t]+~', ' ', $text) ?? $text;
        $text = preg_replace('~\n{3,}~', "\n\n", $text) ?? $text;

        return trim($text);
    }

    /**
     * Naglowki wysylki masowej.
     *
     * @return array<string, string>
     */
    public static function bulkHeaders(
        string $unsubscribeUrl,
        string $unsubscribeMailto = '',
        string $campaignId = ''
    ): array {
        $headers = [
            'Precedence' => 'bulk',
            'Auto-Submitted' => 'auto-generated',
            'X-Mailer' => 'TIPIcms Newsletter',
        ];

        $targets = [];
        if ($unsubscribeUrl !== '') {
            $targets[] = '<' . $unsubscribeUrl . '>';
        }
        if ($unsubscribeMailto !== '') {
            $targets[] = '<mailto:' . $unsubscribeMailto . '?subject=unsubscribe>';
        }

        if ($targets !== []) {
            $headers['List-Unsubscribe'] = implode(', ', $targets);
        }

        // One-Click dziala tylko dla celu HTTPS obslugujacego POST.
        if ($unsubscribeUrl !== '' && str_starts_with(strtolower($unsubscribeUrl), 'https://')) {
            $headers['List-Unsubscribe-Post'] = 'List-Unsubscribe=One-Click';
        }

        if ($campaignId !== '') {
            $headers['X-Campaign-Id'] = $campaignId;
        }

        return $headers;
    }

    /**
     * Czy tresc ma juz link wypisu (token albo pelny URL)?
     */
    public static function containsUrl(string $html, string $url): bool
    {
        if ($url === '') {
            return false;
        }

        if (str_contains($html, $url)) {
            return true;
        }

        // HTML moze miec encjowany ampersand w query stringu.
        return str_contains($html, htmlspecialchars($url, ENT_QUOTES, 'UTF-8'))
            || str_contains($html, str_replace('&', '&amp;', $url));
    }

    private static function injectBeforeBodyEnd(string $html, string $block): string
    {
        if (stripos($html, '</body>') !== false) {
            $replaced = preg_replace('~</body>~i', $block . '</body>', $html, 1);

            return is_string($replaced) ? $replaced : $html . $block;
        }

        return $html . $block;
    }
}
