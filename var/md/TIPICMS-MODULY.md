# TIPIcms — budowanie modułów (standard `schema: 1`, od 3.7.1)

Powiązane: [system szablonów](TIPICMS-SZABLONY.md) · [API i punkty rozszerzeń](TIPICMS-API-I-ROZSZERZENIA.md)

## 1. Szybki start

```sh
php sky/cli/modules.php new terminy --title="Terminy" --dry-run   # lista plików
php sky/cli/modules.php new terminy --title="Terminy"             # zapis
php sky/cli/modules.php validate terminy --strict
```

Generator niczego nie nadpisuje. Po wgraniu plików:

1. Panel → Moduły → „Zainstaluj”.
2. Panel → `/tipiadmin/terminy` → dodaj pozycję.
3. Panel → Strony → utwórz stronę o typie modułu. Jej adres obsłuży `tipi/local/terminy/controller.php`.
4. Sprawdź stronę na froncie.

## 2. Struktura

```
tipiadmin/tipi/local/<nazwa>/            panel i cykl życia
  module.json                            manifest
  installer.php                          klasa <Nazwa>Installer
  updates/<wersja>.php                   kroki aktualizacji
  controller.php                         trasy panelu
  <nazwa>.class.php                      logika (extends Core)
tipiadmin/panel/strukture/general/<nazwa>.php     przełącznik widoków
tipiadmin/panel/strukture/general/<nazwa>/        index.php, edit.php
tipi/local/<nazwa>/                      front
  controller.php
  <nazwa>.class.php
  design/strukture/general/<nazwa>.php   widok domyślny
  observer.php                           opcjonalnie: obsługa formularzy
  widgets.php                            opcjonalnie: widgety Content Buildera
  cron.php                               opcjonalnie: zadanie w tle
```

`<Nazwa>` to nazwa modułu z wielką pierwszą literą (`terminy` → `TerminyInstaller`).

## 3. Manifest `module.json`

```json
{
    "schema": 1,
    "name": "terminy",
    "display_name": "Terminy",
    "description": "Zapisy na terminy.",
    "version": "1.2.0",
    "requires": {
        "tipicms": ">=3.7.1",
        "php": ">=8.4",
        "extensions": ["mbstring"]
    },
    "depends": { "newsletter": ">=1.2.0" },
    "panel_menu": { "icon": "fa-calendar", "sort": 60 },
    "routes": [],
    "author": "Nazwa autora",
    "license": "GPL-3.0-or-later",
    "homepage": "https://example.com",
    "origin": { "module": "kalendarz", "version": "1.0.0" }
}
```

| Klucz | Wymagany | Znaczenie |
| --- | --- | --- |
| `schema` | zalecany | Wersja standardu, liczba `1`. |
| `name` | tak | `^[a-z][a-z0-9_]*$`, identyczna z nazwą katalogu. |
| `version` | tak | SemVer `MAJOR.MINOR.PATCH`. |
| `display_name`, `description` | zalecane | Teksty w panelu. |
| `requires` | zalecany | Warunki dla `tipicms`, `php`, lista `extensions`. |
| `depends` | nie | Lista nazw `["liga"]` lub mapa `{"liga": ">=2.1.0"}`. |
| `panel_menu` | nie | `icon` (klasa Font Awesome), `sort` (liczba). |
| `routes` | nie | Lista informacyjna. Router jej nie czyta. |
| `author`, `license`, `homepage` | nie | Metadane. |
| `origin` | dla forka | Moduł i wersja, z której powstał fork. Fork ma własne `name`. |

`panel_menu` z manifestu jest wzorcem. Menu panelu czyta tabelę `tipi_modules`, więc wpis ustawia instalator.

### Warunki wersji

`>=3.7.0`, `>3.7.0`, `<=`, `<`, `=`, `!=`, `^1.2.0` (poniżej 2.0.0), `~1.2.0` (poniżej 1.3.0), `*`. Kilka warunków łączy spacja lub przecinek: `>=3.7, <4.0`. Sama wersja `3.7.0` znaczy „co najmniej”.

### Starsze moduły

`module.info.php` nadal działa. Gdy istnieje poprawny `module.json`, ma pierwszeństwo. Moduły bez manifestu pozostają obsługiwane przez dotychczasowy rejestr, bez kontroli zgodności.

## 4. Cykl życia

| Akcja w panelu | Co się dzieje |
| --- | --- |
| Zainstaluj | Kontrola `requires` i `depends` → `installer->install()` → zapis wersji z manifestu. |
| Aktywuj | Kontrola `requires` i `depends` → status `active`. |
| Deaktywuj / Odinstaluj | Blokada, gdy aktywny moduł od niego zależy. |
| Aktualizuj | Kontrola zgodności i wersji → `updater.php` (jeśli jest) → kroki `updates/`. |
| Napraw | Ponownie `installer->install()`. |

Instalator musi:

- tworzyć **bieżący** schemat (kroki `updates/` nie są po instalacji uruchamiane),
- dać się uruchomić ponownie bez utraty danych (`CREATE TABLE IF NOT EXISTS`, sprawdzanie kolumn),
- zarejestrować moduł w `tipi_modules`; dla typu strony ustawić `typ_id`,
- udostępniać `install()`, `uninstall(bool $removeData)`, `getErrors()`, `getSuccess()`.

Wzór: plik `installer.php` z generatora.

## 5. Aktualizacje

Podnieś `version` i dodaj plik o nazwie tej wersji, np. `updates/1.3.0.php`:

```php
<?php

return static function (): void {
    $column = Db::fetch(Db::query("SHOW COLUMNS FROM {prefix}terminy LIKE 'miejsce'"));
    if (!$column && Db::query('ALTER TABLE {prefix}terminy ADD `miejsce` varchar(255) NOT NULL DEFAULT \'\'') === false) {
        throw new RuntimeException('Nie dodano kolumny miejsce.');
    }
};
```

- Uruchamiane są kroki z zakresu `(zainstalowana, manifest]`, rosnąco (`1.2.0` przed `1.10.0`).
- Wersja zapisuje się po każdym udanym kroku. Błąd (wyjątek) zatrzymuje aktualizację, a ponowienie rusza od nieudanego kroku.
- Krok musi być idempotentny. `ALTER TABLE` w MySQL nie cofa się transakcją.
- Pliki starsze niż zainstalowana wersja są odrzucane (brak automatycznego cofania). Cofnięcie = przywrócenie kopii plików i bazy.
- Wydanie bez zmian w bazie: utwórz katalog `updates/` z pustym krokiem (`return static function (): void {};`).
- Starszy `updater.php` z metodą `updateToLatest()` nadal działa i uruchamia się przed krokami.

### Wdrożenie

`sky/cli/update.php` nie podmienia `tipi/local/` ani `tipiadmin/tipi/local/`. Pliki modułu lokalnego wgrywa się osobno. Potem: kopia bazy → Panel → Moduły → „Aktualizuj” → `php sky/cli/cache.php --files --yes`.

## 6. Panel

Adres `/tipiadmin/<nazwa>/<akcja>/<id>` → `$parameters[1]` to akcja, `$parameters[2]` to identyfikator.

Zasady bezpieczeństwa:

- Operacje zmieniające dane przyjmuj tylko przez POST z polem `keyform` (`keyform::getKf()`). Obserwator panelu czyści `$_POST` bez poprawnego klucza, więc sprawdzaj `!empty($_POST)`.
- Używaj standardowych nazw akcji: `save`, `del`, `delete`, `upload`. Po tych nazwach konto DEMO jest blokowane także dla GET.
- Zapisuj tylko jawnie wymienione pola. Nie przekazuj całego `$_POST` do `Saving()`.
- W SQL używaj `Db::select/insert/update/delete` z tablicami lub zapytań z `?`. Prefiks tabel: `{prefix}`.
- W widokach escapuj przez `e()`. W bloku JavaScript użyj `json_encode`.

## 7. Front

`tipi/local/<nazwa>/controller.php` przygotowuje dane i na końcu wywołuje:

```php
$infosite = $index->getDesign($infosite);
include($index->framework($infosite));
```

Kontroler jest ładowany wewnątrz metody, więc zmienne globalne deklaruj przez `global`. Zmienne lokalne kontrolera są widoczne w widoku. Parametry adresu: `$parameters[0]`, `$parameters[1]`… Widok można nadpisać w motywie — patrz [szablony](TIPICMS-SZABLONY.md#4-widoki-modułów).

**Mapa witryny:** Generator `sitemap.xml` w panelu (Ustawienia) wywołuje `getSitemap()` każdego aktywnego modułu, jeśli klasa `{Modul}` z `tipi/local/{modul}/` ma taką metodę. Zwraca ona fragment XML, np. `<url><loc>/adres</loc><priority>0.50</priority></url>`. Po zmianie treści wygeneruj mapę ponownie.

## 8. Test i przegląd przed wydaniem

```sh
php sky/cli/modules.php validate <nazwa> --strict
php -l <każdy nowy plik>
composer test
```

Na kopii serwisu: instalacja → „Napraw” → aktualizacja z poprzedniej wersji → deaktywacja i aktywacja → odinstalowanie z zachowaniem danych → ponowna instalacja.

## 9. Instrukcja dla asystenta AI

1. Zacznij od `php sky/cli/modules.php new`; nie kopiuj starych modułów jako wzorca bezpieczeństwa.
2. Pracuj w osobnej kopii. Nie zmieniaj rdzenia ani innych modułów `local` bez zlecenia.
3. Do każdej zmiany schematu dodaj krok `updates/` i uzupełnij instalator.
4. Oddaj: zmiany kodu, migrację, testy, listę plików do wdrożenia i sposób cofnięcia.
5. Instalacja na produkcji dopiero po przeglądzie i próbie na kopii.
