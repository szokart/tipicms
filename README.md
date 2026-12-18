# TIPIcms

[![CI](https://github.com/szokart/tipicms/actions/workflows/ci.yml/badge.svg)](https://github.com/szokart/tipicms/actions/workflows/ci.yml)

> Open-source CMS for PHP 8.4+ with a visual Content Builder, modular architecture and REST API.
> TIPIcms is developed by SzokArt. It is not TypiCMS (Laravel). License: GPL-3.0-or-later. Site: https://tipicms.pl/

Polski, lekki CMS (GPL-3.0-or-later) rozwijany przez SzokArt: strona firmowa z prostym panelem, Content Builderem, podstawami SEO i dostępnością WCAG 2.2 w fundamencie, bez ekosystemu wtyczek WordPressa.

**To nie jest TypiCMS.** TIPIcms jest niezależnym produktem SzokArt. Nie jest forkiem ani wersją [TypiCMS](https://typicms.org/) (Laravel).

## Czym jest / czym nie jest

| Jest | Nie jest |
| --- | --- |
| CMS z panelem dla redaktora | marketplace wtyczek |
| moduły core + warstwa local na rozszerzenia | WordPress |
| REST API, webhooki, Content Builder | TypiCMS / Laravel CMS |
| GPL-3.0, PHP 8.4+, Composer | sklep w rdzeniu |
| strona firmowa, klub, wydarzenia | wielojęzyczność out of the box |

## Wersja

Aktualna wersja jest zapisana w pliku [VERSION](VERSION). Wydania stabilne publikujemy jako [GitHub Releases](https://github.com/szokart/tipicms/releases) z tagiem `vX.Y.Z`. Wydania testowe są oznaczone jako prerelease.

## Wymagania

- PHP 8.4 lub 8.5 z rozszerzeniami `mbstring`, `pdo`, `pdo_mysql`
- Composer 2
- MySQL / MariaDB
- serwer WWW z obsługą `.htaccess` (Apache) lub równoważnymi regułami przepisywania adresów

## Instalacja

```sh
git clone https://github.com/szokart/tipicms.git
cd tipicms
composer install --no-dev --prefer-dist --optimize-autoloader
cp sky/sky.sample.php sky/sky.php
```

1. Ustaw w `sky/sky.php` adres strony (`base_url`) i motyw (`design`, domyślnie `tipi`).
2. Utwórz pustą bazę danych i konto MySQL.
3. Otwórz w przeglądarce `https://twoja-domena.pl/install.php` i przejdź kreator. Instalator tworzy schemat, konto administratora i konfigurację w `sky/core/xml/`.
4. Po instalacji powstaje plik `.installed`, który blokuje ponowne uruchomienie instalatora. Usuń `install.php` z serwera produkcyjnego albo zablokuj do niego dostęp.

Katalogi `cache/`, `logs/`, `storage/` i `media/` muszą być zapisywalne przez PHP. Konfiguracji z hasłami (`sky/core/xml/`, `.env`) nie dodawaj do repozytorium.

## Aktualizacja

1. Zrób kopię plików i bazy danych.
2. Pobierz nowe wydanie (`git pull` albo paczka z Releases) i sprawdź sumę SHA-256 paczki.
3. Uruchom `composer install --no-dev --prefer-dist --optimize-autoloader` i `composer check-platform-reqs --no-dev`.
4. Zastosuj migracje rdzenia z `sky/core/migrations/` (opis w [README migracji](sky/core/migrations/README.md)).
5. Wyczyść cache w panelu i odśwież OPcache.

Zmiany własne trzymaj poza `design/tipi/`, `tipi/core/` i `tipiadmin/tipi/core/`, bo aktualizacja je nadpisuje. Na rozszerzenia jest warstwa `tipi/local/`, `tipiadmin/tipi/local/` i własny motyw `design/<nazwa>/`.

## Dla deweloperów

```sh
composer install
composer test    # PHPUnit
composer stan    # PHPStan
composer wcag    # kontrola regresji WCAG
php scripts/ci/check-php85.php
php scripts/ci/check-admin-url-literals.php
```

Te same kroki uruchamia CI na PHP 8.4 i 8.5 ([.github/workflows/ci.yml](.github/workflows/ci.yml)).

Dokumentacja w repozytorium: [budowanie modułów](var/md/TIPICMS-MODULY.md) · [system szablonów](var/md/TIPICMS-SZABLONY.md) · [API i rozszerzenia](var/md/TIPICMS-API-I-ROZSZERZENIA.md). Architektura (routing, core/local, API, webhooki, Content Builder): [dokumentacja dla dewelopera](https://tipicms.pl/dokumentacja/dla-dewelopera).

Jak zgłaszać zmiany: [CONTRIBUTING.md](CONTRIBUTING.md). Błędy bezpieczeństwa: [SECURITY.md](SECURITY.md).

## Kto stoi za projektem

- **Produkt:** TIPIcms
- **Wydawca:** SzokArt Anna Mienko
- **Pracownia:** [Septsite](https://septsite.pl/)
- **Strona projektu:** https://tipicms.pl/ · [dokumentacja](https://tipicms.pl/dokumentacja) · [FAQ](https://tipicms.pl/faq) · [English](https://tipicms.pl/en)

## Licencja

[GPL-3.0-or-later](LICENSE.md). Pakiet Composer: `tipicms/tipicms`. Biblioteki zewnętrzne zachowują własne licencje.

## Kontakt

Wdrożenia i wycena: https://tipicms.pl/kontakt
