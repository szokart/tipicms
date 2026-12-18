# TIPIcms — REST API, webhooki i punkty rozszerzeń

Powiązane: [moduły](TIPICMS-MODULY.md) · [system szablonów](TIPICMS-SZABLONY.md)

## 1. REST API

Podstawa: `https://twoja-domena.pl/api`. `GET /api` zwraca listę endpointów i wersję, a `GET /api/openapi.json` opis OpenAPI 3.1.

### Odczyt (publiczny)

| Metoda i ścieżka | Parametry |
| --- | --- |
| `GET /api/menu` | — |
| `GET /api/pages` | `limit` (domyślnie 20, maks. 100), `offset`, `include=content` |
| `GET /api/posts` | jak wyżej oraz `section=<id>` |

Odpowiedź listy: `{"data": [...], "meta": {...}, "source": "..."}`.

```sh
curl "https://twoja-domena.pl/api/posts?limit=5&include=content"
```

### Zapis (token)

| Metoda i ścieżka | Kod sukcesu |
| --- | --- |
| `POST /api/pages` | 201 |
| `PUT /api/pages/{id}` | 200 |
| `POST /api/posts` | 201 |
| `PUT /api/posts/{id}` | 200 |
| `PATCH /api/settings/{scope}/{key}` | 200 |

Token wygenerujesz w ustawieniach panelu (rotacja unieważnia poprzedni; w bazie jest tylko hash). Wysyłka: `Authorization: Bearer <token>` albo `X-TIPI-Api-Key: <token>`. Tylko przez HTTPS.

```sh
curl -X POST https://twoja-domena.pl/api/posts \
  -H "Authorization: Bearer $TIPI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"title":"Nowy wpis","content_html":"<p>Treść</p>","status":"0"}'
```

**Pola strony:** `title` (wymagane przy POST), `url`, `parent_id`, `content_html`, `layout`, `type`, `sort`, `in_menu`, `design`, `meta{title, description, keywords, noindex, og_image}`.

**Pola wpisu:** `title` (wymagane przy POST), `url`, `excerpt`, `content_html`, `image`, `section_id`, `dzial`, `author_id`, `sort`, `status`, `published_at`, `pin`, `meta{…}`.

**Ustawienie:** `{"value": ..., "meta": {"label": "...", "value_type": "...", "is_public": false}}`.

### Na co uważać

- Token daje pełne prawo zapisu treści i ustawień. Nie ma zakresów ani osobnych tożsamości. Traktuj go jak hasło administratora.
- `content_html` zapisuje się bez czyszczenia. Wysyłaj tylko zaufany HTML.
- Wpis bez `status` jest od razu opublikowany; do szkicu wyślij `"status": "0"`. Nowa strona domyślnie trafia do menu (`in_menu` = `1`).
- `PUT` z samym `title` generuje nowy adres z tytułu. Aby zachować adres, wyślij też obecne `url`.
- Zapis API nie tworzy szkicu Content Buildera ani rewizji.

### Błędy i limity

`{"error": {"code": "...", "message": "..."}}` — `unauthorized` 401, `forbidden` 403, `not_found` 404, `method_not_allowed` 405, `validation_error` 422, `rate_limited` 429 (z `Retry-After`), `server_error` 500.

Domyślnie 120 odczytów i 60 zapisów na minutę na IP i ścieżkę. Zmienne: `TIPI_API_RATE_LIMIT`, `TIPI_API_WRITE_RATE_LIMIT`, `TIPI_API_RATE_DECAY`.

Operacje zapisu trafiają do dziennika audytu (`api.pages.create`, `api.pages.update`, `api.posts.create`, `api.posts.update`, `api.settings.patch`).

**Moduły nie mogą jeszcze rejestrować własnych endpointów.** Trasy są zapisane w `src/Tipi/Api/ApiRouter.php`.

## 2. Webhooki (zdarzenia wychodzące)

Webhook ma URL, wzorzec zdarzenia (`content_builder.publish`, `content_builder.*` lub `*`), sekret, nagłówki, limit czasu i liczbę prób.

Zdarzenia emitowane przez rdzeń: `content_builder.publish`, `content_builder.rollback`, `content_builder.media_upload`, `content_builder.media_delete`. Zapisy przez REST API nie emitują webhooków.

Żądanie: POST z JSON `{"event", "created_at", "tipicms_version", "data"}` oraz nagłówkami `X-TIPI-Event`, `X-TIPI-Delivery`, `X-TIPI-Signature`. Weryfikacja u odbiorcy:

```php
$body = (string) file_get_contents('php://input');
$expected = 'sha256=' . hash_hmac('sha256', $body, $secret);
if (!hash_equals($expected, $_SERVER['HTTP_X_TIPI_SIGNATURE'] ?? '')) {
    http_response_code(401);
    exit;
}
```

Dostawa może się powtórzyć, więc odbiorca powinien pamiętać `X-TIPI-Delivery`.

Kolejkę trzeba przetwarzać: `php sky/cli/webhooks.php --process`. Adresy prywatne są blokowane (test lokalny: `TIPI_WEBHOOK_ALLOW_PRIVATE=1`).

Emisja z modułu:

```php
require_once ROOT_DIR . 'sky/core/webhooks.php';
TipiWebhooks::dispatch('terminy.created', ['id' => $id]);
```

## 3. Punkty rozszerzeń modułu

TIPIcms nie ma ogólnego systemu hooków (`add_action`). Są konkretne miejsca podłączenia.

### Widgety Content Buildera

`tipi/local/<moduł>/widgets.php` zwraca definicje. Widget działa w builderze i jako `{{tag}}` w treści.

```php
<?php

return [[
    'tag' => 'terminy',
    'label' => 'Najbliższe terminy',
    'params' => [
        ['name' => 'items', 'type' => 'int', 'label' => 'Liczba', 'default' => '5', 'max' => 20],
    ],
    'render' => static function (array $params): string {
        $rows = Db::fetchAll(Db::select('terminy', ['status' => 1], '*', 'id DESC', (string) max(1, (int) $params['items'])));
        $html = '';
        foreach ($rows as $row) {
            $html .= '<li>' . e($row['name'] ?? '') . '</li>';
        }

        return $html === '' ? '' : '<ul>' . $html . '</ul>';
    },
]];
```

Typy parametrów: `text`, `int`, `bool`, `select` (z `options`). Renderer sam escapuje dane z bazy.

### Formularze (observer)

Formularz wysyła `observer=<moduł>` oraz `keyform`. System ładuje `tipi/local/<moduł>/observer.php` przed kontrolerem strony.

```php
<form method="post">
    <input type="hidden" name="keyform" value="<?php echo e(keyform::getKf()); ?>">
    <input type="hidden" name="observer" value="terminy">
    <label for="email">E-mail</label>
    <input id="email" name="email" type="email" required>
    <button type="submit">Wyślij</button>
</form>
```

Observer działa na każdej stronie, która wyśle to pole, więc sam sprawdza metodę, dane i nadużycia (`Tipi\Security\SpamGuard`, `Tipi\Security\RateLimiter`).

### Cron

Plik `tipi/local/<moduł>/cron.php` uruchamia `php sky/cron.php`, gdy w tabeli `cron` jest aktywne zadanie dla modułu. Tabela ma dwa warianty schematu; wzór rejestracji: `tipiadmin/tipi/core/newsletter/installer.php`. Zadanie musi znosić powtórne uruchomienie.

### Pozostałe

| Potrzeba | Miejsce |
| --- | --- |
| Pozycja w menu panelu | `tipi_modules` (`sort`, `icon`, `panel_menu`) |
| Typ strony | `tipi_modules.typ_id` i `site_type = 1` |
| Widok na froncie | [szablony](TIPICMS-SZABLONY.md#4-widoki-modułów) |
| Audyt | `Tipi\Admin\AuditLog::record($event, $entity, $id, $context)` |
| Cache | `\Tipi\Cache::remember()` i `\Tipi\Cache::flushTags()` |
| Mapa witryny | metoda `getSitemap()` klasy `{Modul}` (moduł aktywny) |
