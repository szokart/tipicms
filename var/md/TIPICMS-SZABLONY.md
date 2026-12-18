# TIPIcms — system szablonów

Powiązane: [moduły](TIPICMS-MODULY.md) · [API i punkty rozszerzeń](TIPICMS-API-I-ROZSZERZENIA.md)

Szablony to zwykłe pliki PHP. Nie ma silnika szablonów ani kompilacji.

## 1. Deklaracja motywu

Motyw to katalog `design/<nazwa>/`. Nie wymaga manifestu.

```
design/<nazwa>/
  framework/   układy strony (base.php, col1.php, col2-l.php, col2-r.php, col3.php, empty.php)
  strukture/   części strony: head.php, top.php, footer.php, general.php
  strukture/general/   widoki treści
  css/ js/ images/ fonts/ vendor/
```

- **Motyw aktywny** to ustawienie `design` serwisu.
- **Motyw bazowy** to `$sky['sky']['design']` w `sky/sky.php`. Brakujące pliki są brane stamtąd.
- `design/tipi/` jest motywem systemowym i aktualizacja go nadpisuje. Zmiany klienta trzymaj w `design/<klient>/` i kopiuj tylko te pliki, które zmieniasz.

## 2. Wybór układu (framework)

Pierwszy istniejący plik; w każdym kroku najpierw motyw aktywny, potem bazowy:

1. `framework/<adres-strony>.php`
2. `framework/<id-typu>.php`
3. `framework/<layout>.php` (układ wybrany dla strony)
4. `framework/base.php`

Listę układów w panelu deklaruje `sky/sky.php`:

```php
$sky['layout'][] = array('id' => 'col1', 'nazwa' => '1 kolumna');
```

Minimalny układ:

```php
<?php
global $infosite, $sky;
$framework = new Framework();
$blocks = new Blocks();
?>
<!DOCTYPE html>
<html lang="<?php echo e($sky['sky']['lang'] ?? 'pl'); ?>">
<head>
<?php include($framework->getSURL('head')); ?>
<?php $blocks->getBox(3); ?>
</head>
<body>
<a class="tipi-skip-link" href="#main">Przejdź do treści</a>
<?php include($framework->getSURL('top')); ?>
<main id="main" tabindex="-1">
<?php include($framework->getSURL('general')); ?>
</main>
<?php include($framework->getSURL('footer')); ?>
</body>
</html>
```

### Miejsca na boksy

Boks redaktor przypisuje w panelu, a układ wstawia go przez `$blocks->getBox(N)`. Deklaracja: `$sky['boxdest'][]` w `sky/sky.php`. Standard: 1 lewa kolumna, 2 prawa, 3 sekcja head, 4/5 nad i pod treścią, 6/7 nad i pod nagłówkiem, 8/9 nad i pod stopką, 99 własne.

## 3. Wybór widoku treści

`strukture/general.php` wywołuje `$framework->getGeneral($infosite)`. Kolejność w `strukture/general/`:

1. `<adres-strony>.php` — np. `/dokumentacja` → `dokumentacja.php`,
2. `<slug-z-nazwy>.php` — tylko dla typu `other` i strony głównej,
3. `<typ>.php` — np. `text.php`, `posts.php`,
4. `404.php`.

Strona statyczna na zamówienie: w panelu utwórz stronę typu `other`, dodaj plik o nazwie jej adresu. Bez kodu w rdzeniu.

## 4. Widoki modułów

Dla strony o typie modułu system szuka każdego pliku kolejno w:

1. `tipi/local/<moduł>/design/strukture/…`
2. `design/<aktywny>/strukture/…`
3. `design/<bazowy>/strukture/…`

Uwaga: widok wbudowany w moduł ma pierwszeństwo przed motywem. Aby motyw mógł go zmienić, moduł nie powinien dostarczać tego pliku albo widok modułu sam powinien dołączać plik z motywu.

Podwidoki typu (np. wpis i lista):

```php
include($framework->getGS('post'));   // strukture/general/<typ>/post.php
```

## 5. Dane i pomocniki w widoku

| Element | Użycie |
| --- | --- |
| `$infosite` | `id_site`, `name_site`, `url_site`, `typ_name`, `layout`, `tytul_meta`, `opis_meta`, `og_image`, `seo_noindex` |
| `$sky` | ustawienia serwisu, np. `$sky['sky']['base_url']`, `$sky['home_site']` |
| `e($wartosc)` | escapowanie HTML |
| `Wind::popTresc($html)` | treść z CMS ze shortcodami |
| `$blocks->getMenu()` | pozycje menu |
| `tipi::echoMsg()` | komunikaty po formularzu |
| `$framework->getCss('main.css')`, `getJs()`, `getImage()`, `getModernImage()`, `getFonts()`, `getVendor()` | adresy zasobów motywu |

`Framework::getSURL()` dla brakującego pliku zapisuje błąd w logu; sprawdź istnienie przez `$framework->fileExists('plik.php', 'strukture')`, gdy plik jest opcjonalny.

### Shortcody w treści

`[galeria=ID]`, `[galeria_pelna=ID]`, `[galeria_start=ID]`, `[icon=nazwa]`, `[newsletter_form]`, `[newsletter_form=kod]` oraz widgety `{{tag klucz="wartość"}}`.

### Wspólny landing

`strukture/partials/landing.php` przyjmuje tablicę `$landing` (`eyebrow`, `title`, `lead`, `definition`, `chips`, `nav`, `sections`, `facts`, `faq`, `cta`).

## 6. Zasady

- `isset()` / `is_array()` przed odczytem tablic i parametrów; bez `count()` na niepewnym typie.
- Każdą wartość z bazy lub adresu wypisuj przez `e()`. `Wind::popTresc()` tylko dla HTML redaktora.
- WCAG 2.2: link „Przejdź do treści”, jeden `<h1>`, `<label>` dla pól, widoczny fokus.
- Formularz publiczny: `keyform`, pole `observer` i ochrona antyspamowa — patrz [API i rozszerzenia](TIPICMS-API-I-ROZSZERZENIA.md#formularze-observer).
- Po zmianie widoków: `php sky/cli/cache.php --files --yes`.
