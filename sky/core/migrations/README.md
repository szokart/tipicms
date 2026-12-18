# TIPIcms - Migracje schematu bazy danych

Folder: `sky/core/migrations/`

## Konwencja nazewnictwa

`NNNN_short_description.sql`

- `NNNN` - 4-cyfrowy numer porzadkowy (zero-padded), monotonicznie rosnacy.
- `short_description` - lowercase + underscores, krotko opisuje migracje.

Przyklad: `0001_create_migrations_table.sql`, `0002_users_security_columns.sql`.

## Rejestr wykonanych migracji

Tabela `cms_migrations` (tworzona przez `0001_*`) zawiera:

| Kolumna | Typ | Opis |
|---|---|---|
| `migration` | `VARCHAR(191)` PK | Nazwa pliku bez `.sql` (np. `0001_create_migrations_table`). |
| `applied_at` | `DATETIME NOT NULL` | Czas wykonania migracji. |
| `tipicms_version` | `VARCHAR(20) NULL` | Wersja TIPIcms w ktorej migracja zostala dolaczona. |

## Zasady

1. Migracje sa **idempotentne na poziomie pliku** - po wykonaniu zapisuja sie do `cms_migrations` i nie sa uruchamiane ponownie.
2. Wewnatrz pliku uzywamy `IF NOT EXISTS` / `IF EXISTS` gdziekolwiek to mozliwe (CREATE/DROP TABLE, ADD/DROP INDEX).
3. **Nie modyfikujemy juz wydanej migracji**. Bledy poprawiamy nowa migracja z wyzszym numerem.
4. Dla operacji ryzykownych (konwersja charset, zmiana typu kolumny z danymi) dodajemy komentarz `-- @backup-required` na poczatku pliku - aktualizator wymusi backup przed uruchomieniem.
5. Migracje dotycza **wylacznie tabel core** TIPIcms. Tabele warstwy `tipi/local/*` (modulow klienta) sa zarzadzane przez ich wlasne installery (np. `tipiadmin/tipi/local/<modul>/installer.php`).

## Uruchamianie

- **Recznie** (do wersji 2.3.x): import pliku przez phpMyAdmin / mysql CLI w kolejnosci numerow, plus reczny `INSERT INTO cms_migrations`.
- **Automatycznie** (od 2.4.0): `php sky/cli/update.php --migrate` skanuje folder, porownuje z `cms_migrations` i wykonuje brakujace.

## Zakres core vs local

Tabele **core** TIPIcms (zarzadzane migracjami z tego folderu):
`users`, `sky`, `root`, `root_box`, `posts`, `posts_comments`, `gallery`, `redirect`, `router`, `cron`, `typ`, `typ_box`, `tipi_modules`, `cms_migrations`, `cms_read_model_state`, `cms_read_menu`, `cms_read_posts_listing`, `cms_read_gallery_listing`, `cms_read_sitemap`, `cms_content_layouts`, `cms_content_revisions`, `cms_content_drafts`.

Tabele **local** (modulowe, NIE zarzadzane przez core migrations):
wszystko poza powyzsza lista (np. `liga`, `mecz`, `sklad`, `bannery`, `kalendarz`, `staty`, `puchar*`).
