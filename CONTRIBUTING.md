# Jak współtworzyć TIPIcms

Dziękujemy za zainteresowanie projektem. Zgłoszenia błędów, pomysły i pull requesty są mile widziane.

## Zgłoszenia

- Błędy i propozycje zgłaszaj w [Issues](https://github.com/szokart/tipicms/issues). Podaj wersję z pliku `VERSION`, wersję PHP, kroki do odtworzenia i oczekiwany wynik.
- **Błędów bezpieczeństwa nie zgłaszaj publicznie.** Postępuj według [SECURITY.md](SECURITY.md).

## Pull requesty

1. Zrób fork i gałąź od `main`, np. `fix/opis-zmiany`.
2. Jedna zmiana na jeden pull request. Opisz, co zmieniasz i dlaczego.
3. Przed wysłaniem uruchom lokalnie:

   ```sh
   composer install
   composer test
   composer stan
   composer wcag
   php scripts/ci/check-php85.php
   php scripts/ci/check-admin-url-literals.php
   ```

4. CI musi przejść na PHP 8.4 i 8.5.

## Zasady kodu

- PHP 8.4+, `declare(strict_types=1);` w nowych plikach, kod klas w `src/` zgodnie z PSR-4.
- Nie wpisuj na sztywno adresu panelu `/tipiadmin/`. Używaj funkcji z `sky/core/admin_url.php`.
- Zmiany w bazie rdzenia tylko jako nowa migracja w `sky/core/migrations/` (kolejny numer, bez edycji istniejących).
- Widoki muszą zachować zgodność z WCAG 2.2 AA: etykiety pól, kontrast, obsługa klawiatury.
- Do nowej logiki dodaj test w `tests/Unit` lub `tests/Integration`.
- Moduły klientów i własne motywy należą do warstwy `local` oraz `design/<nazwa>/`, nie do rdzenia.
- Nie dodawaj danych osobowych, haseł, kluczy, zrzutów baz ani logów, także w testach i przykładach.

## Licencja

Wysyłając pull request, zgadzasz się na udostępnienie zmian na licencji [GPL-3.0-or-later](LICENSE.md).
