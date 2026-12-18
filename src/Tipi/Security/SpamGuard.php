<?php

declare(strict_types=1);

namespace Tipi\Security;

/** Jednorazowe tokeny, pola pułapki i filtry treści formularzy publicznych. */
final class SpamGuard
{
    /** Nazwa widocznego dla botow, a ukrytego dla ludzi pola-pulapki. */
    public const HONEYPOT_FIELD = 'kontakt_www';

    /** Pole wypełniane tokenem sesji. */
    public const TOKEN_FIELD = 'keysec';

    /** Alias zachowany dla kompatybilnosci ze starszymi szablonami. */
    public const JS_FIELD = self::TOKEN_FIELD;

    /** Klucz w $_SESSION, pod ktorym trzymamy wystawione tokeny. */
    private const SESSION_KEY = 'tipi_form_tokens';

    /** Minimalny czas miedzy pobraniem tokenu a wyslaniem formularza (s). */
    public const MIN_FILL_SECONDS = 3;

    /** Maksymalny czas waznosci tokenu (s) - 6 godzin. */
    private const MAX_TOKEN_AGE = 21600;

    /** Ile tokenow najwyzej trzymamy w jednej sesji. */
    private const MAX_TOKENS_PER_SESSION = 10;

    /** Prog punktowy heurystyk tresci, od ktorego wiadomosc jest odrzucana. */
    private const CONTENT_SCORE_LIMIT = 3;

    /**
     * Frazy typowe dla spamu marketingowego/SEO trafiajacego w formularze.
     * Dopasowanie bez uwzgledniania wielkosci liter, na imieniu i tresci.
     */
    private const SPAM_PHRASES = [
        'seo', 'backlink', 'link building', 'guest post', 'guest blogging',
        'ranking w google', 'pozycjonowanie stron', 'web design', 'website design',
        'mobile app', 'digital marketing', 'social media marketing',
        'crypto', 'bitcoin', 'forex', 'binary option', 'casino', 'kasyno online',
        'viagra', 'cialis', 'payday', 'loan offer', 'kredyt bez',
        'dear sir', 'dear madam', 'to the owner', 'i hope this email finds you',
        'unsubscribe', 'click here', 'telegram.me', 't.me/', 'whatsapp me',
        'increase your sales', 'boost your traffic', 'first page of google',
    ];

    /**
     * Sprawdza zgloszenie formularza.
     *
     * @param array<string,mixed> $post Surowe dane POST.
     * @param array<string,string> $fields Znormalizowane pola: imie, emailx, tel, tresc.
     * @return string|null Powod odrzucenia (do logu) albo null gdy zgloszenie jest czyste.
     */
    public static function inspect(array $post, array $fields, string $context = ''): ?string
    {
        // 1. Honeypot - pole ukryte w CSS. Czlowiek go nie widzi, bot wypelnia.
        $honeypot = trim((string) ($post[self::HONEYPOT_FIELD] ?? ''));
        if ($honeypot !== '') {
            return 'honeypot wypelniony';
        }

        // 2. Jednorazowy token formularza. Nie wystepuje
        //    w HTML strony, wiec samo sparsowanie formularza nie wystarcza.
        $tokenCheck = self::consumeToken((string) ($post[self::TOKEN_FIELD] ?? ''), $context);
        if ($tokenCheck !== null) {
            return $tokenCheck;
        }

        // 3. Proba wstrzykniecia naglowkow maila.
        foreach (['imie', 'emailx', 'tel'] as $key) {
            $value = (string) ($fields[$key] ?? '');
            if (preg_match('/[\r\n]|%0a|%0d|bcc:|cc:|content-type:/i', $value)) {
                return 'proba wstrzykniecia naglowkow w polu ' . $key;
            }
        }

        // 4. Heurystyki tresci.
        return self::checkContent($fields);
    }

    /**
     * Wystawia nowy jednorazowy token i zapisuje go w sesji.
     *
     * @return array{token: string, min: int} Token oraz minimalny czas wypelniania.
     */
    public static function issueToken(string $context = ''): array
    {
        self::startSession();

        $tokens = self::sessionTokens();
        $token = bin2hex(random_bytes(16));

        $tokens[$token] = [
            'issued_at' => time(),
            'fingerprint' => self::fingerprint($context),
        ];

        // Najstarsze tokeny wypadaja, zeby sesja nie rosla w nieskonczonosc.
        if (count($tokens) > self::MAX_TOKENS_PER_SESSION) {
            $tokens = array_slice($tokens, -self::MAX_TOKENS_PER_SESSION, null, true);
        }

        $_SESSION[self::SESSION_KEY] = $tokens;

        return ['token' => $token, 'min' => self::MIN_FILL_SECONDS];
    }

    /** @param array<string, mixed> $post */
    public static function inspectNewsletter(array $post): ?string
    {
        if (!empty($post['website'])) {
            return 'wypełnione pole pułapki';
        }
        $token = $post[self::TOKEN_FIELD] ?? null;
        $error = self::consumeToken(is_string($token) ? $token : '');
        if ($error !== null) {
            return $error;
        }
        foreach (['first_name', 'last_name'] as $field) {
            $name = $post[$field] ?? '';
            if (!is_string($name) || mb_strlen($name) > 120 || preg_match('~https?:|www\.|://|@|<|>|\r|\n~i', $name)) {
                return 'nieprawidłowe dane kontaktu';
            }
            if (self::hasRandomToken($name)) {
                return 'losowy ciąg znaków';
            }
        }
        return null;
    }

    /**
     * Weryfikuje token i od razu go uniewaznia (jednorazowe uzycie).
     */
    private static function consumeToken(string $token, string $context = ''): ?string
    {
        if ($token === '' || !preg_match('/^[a-f0-9]{32}$/', $token)) {
            return 'brak lub nieprawidlowy token formularza';
        }

        self::startSession();
        $tokens = self::sessionTokens();

        if (!isset($tokens[$token])) {
            return 'token nieznany, przedawniony lub juz uzyty';
        }

        $entry = $tokens[$token];

        // Uniewaznienie przed dalszymi kontrolami: kazda proba zuzywa token,
        // wiec przechwycony token nie da sie odtworzyc ani uzyc dwa razy.
        unset($tokens[$token]);
        $_SESSION[self::SESSION_KEY] = $tokens;

        if (!hash_equals((string) ($entry['fingerprint'] ?? ''), self::fingerprint($context))) {
            return 'token wystawiony dla innej przegladarki';
        }

        $age = time() - (int) ($entry['issued_at'] ?? 0);

        if ($age < self::MIN_FILL_SECONDS) {
            return 'formularz wyslany po ' . $age . 's (za szybko)';
        }

        if ($age > self::MAX_TOKEN_AGE) {
            return 'token starszy niz ' . self::MAX_TOKEN_AGE . 's';
        }

        return null;
    }

    /**
     * Tokeny z sesji po usunieciu przedawnionych.
     *
     * @return array<string,array{issued_at:int,fingerprint:string}>
     */
    private static function sessionTokens(): array
    {
        $tokens = $_SESSION[self::SESSION_KEY] ?? [];

        if (!is_array($tokens)) {
            return [];
        }

        $now = time();
        $clean = [];

        foreach ($tokens as $token => $entry) {
            if (!is_string($token) || !is_array($entry)) {
                continue;
            }
            if ($now - (int) ($entry['issued_at'] ?? 0) > self::MAX_TOKEN_AGE) {
                continue;
            }
            $clean[$token] = [
                'issued_at' => (int) ($entry['issued_at'] ?? 0),
                'fingerprint' => (string) ($entry['fingerprint'] ?? ''),
            ];
        }

        return $clean;
    }

    /**
     * Odcisk przegladarki. Nie uzywamy adresu IP - w sieciach mobilnych
     * zmienia sie w trakcie wypelniania formularza i blokowalby ludzi.
     */
    private static function fingerprint(string $context): string
    {
        $agent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '-');
        return hash('sha256', $context === '' ? $agent : $agent . "\0" . $context);
    }

    /**
     * Sesja jest juz zwykle wystartowana w index.php. Nie ruszamy jej, gdy
     * naglowki poszly albo gdy kod leci z CLI (cron, testy jednostkowe) -
     * tam $_SESSION jest po prostu tablica w pamieci.
     */
    private static function startSession(): void
    {
        if (session_status() !== PHP_SESSION_NONE || PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        @session_start();
    }

    /**
     * @param array<string,string> $fields
     */
    private static function checkContent(array $fields): ?string
    {
        $imie = (string) ($fields['imie'] ?? '');
        $tresc = (string) ($fields['tresc'] ?? '');
        $haystack = mb_strtolower($imie . ' ' . $tresc, 'UTF-8');

        // Adres strony w polu imie i nazwisko to zawsze spam.
        if (preg_match('~https?://|www\.~i', $imie)) {
            return 'adres URL w polu imie';
        }

        // Losowy ciag znakow - charakterystyczny dla botow testujacych formularz
        // (np. imie "KYrrEJIhbzkZMnlic", tresc "CHEHQYalsRbwthIugy").
        if (self::hasRandomToken($imie)) {
            return 'losowy ciag znakow w polu imie';
        }

        if (self::hasRandomToken($tresc)) {
            return 'losowy ciag znakow w tresci';
        }

        $score = 0;

        // Liczymy CALE adresy, nie ich fragmenty. Wzorzec z osobnymi
        // alternatywami "https?://" i "www\." liczyl jeden adres
        // https://www.facebook.com/... jako dwa trafienia i odrzucal
        // prawdziwe zgloszenia z pojedynczym linkiem.
        $links = preg_match_all('~(?:https?://|www\.)\S+~iu', $tresc);
        if ($links >= 2) {
            return 'co najmniej 2 linki w tresci';
        }
        if ($links === 1) {
            $score += 2;
        }

        // BBCode w formularzu kontaktowym: [url], [url=...], [img], [b].
        if (preg_match('~\[/?(?:url|link|img|b|i)\b~i', $tresc)) {
            $score += 2;
        }

        foreach (self::SPAM_PHRASES as $phrase) {
            if (str_contains($haystack, $phrase)) {
                $score += 2;
                break;
            }
        }

        // Wiadomosc bez polskich znakow i bez polskich slow funkcyjnych - sama
        // w sobie nie przesadza, ale podbija wynik.
        if (
            !preg_match('/[ąćęłńóśźż]/u', $tresc)
            && !preg_match('/\b(jest|nie|czy|sie|dzien|dobry|prosze|chcialabym|chcialbym|zapisac)\b/iu', $tresc)
        ) {
            $score += 1;
        }

        // Czlowiek pisze zdaniami. Jedno slowo bez spacji to albo bot, albo
        // zgloszenie, w ktorym i tak nie ma zadnej tresci.
        if (mb_strlen($tresc, 'UTF-8') >= 10 && !preg_match('/\s/u', trim($tresc))) {
            $score += 2;
        }

        if (mb_strlen($tresc, 'UTF-8') < 15) {
            $score += 1;
        }

        // Imie i nazwisko bez spacji i dlugie - typowy losowy login bota.
        if (mb_strlen($imie, 'UTF-8') >= 14 && !preg_match('/\s/u', trim($imie))) {
            $score += 2;
        }

        if ($score >= self::CONTENT_SCORE_LIMIT) {
            return 'heurystyki tresci: ' . $score . ' pkt';
        }

        return null;
    }

    /**
     * Czy w tekscie wystepuje wyraz wygladajacy na losowy ciag liter.
     */
    private static function hasRandomToken(string $text): bool
    {
        foreach (preg_split('/[^\p{L}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            if (self::looksRandom((string) $word)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Heurystyka losowego ciagu liter. Dwa sygnaly, oba bardzo rzadkie
     * w prawdziwym tekscie:
     *   - co najmniej dwa przejscia mala -> wielka litera w jednym wyrazie
     *     ("CHEHQYalsRbwthIugy" ma "sR" i "hI"; "iPhone" czy "McDonald" maja jedno),
     *   - udzial samoglosek ponizej 20% przy dlugosci co najmniej 10 znakow
     *     (najdluzsze polskie wyrazy nie schodza ponizej ~28%).
     */
    private static function looksRandom(string $word): bool
    {
        $length = mb_strlen($word, 'UTF-8');

        if ($length < 8) {
            return false;
        }

        if (preg_match_all('/\p{Ll}\p{Lu}/u', $word) >= 2) {
            return true;
        }

        if ($length < 10) {
            return false;
        }

        $vowels = preg_match_all('/[aąeęioóuyAĄEĘIOÓUY]/u', $word);

        return $vowels / $length < 0.2;
    }
}
