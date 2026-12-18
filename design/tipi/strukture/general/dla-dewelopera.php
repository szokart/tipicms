<?php
$data = isset($text) && method_exists($text, 'getData') ? $text->getData() : [];
$pageTitle = trim((string) ($tipiDocumentationLegacyTitle ?? $data['name_site'] ?? 'Dla dewelopera'));
$introHtml = (string) ($data['tresc'] ?? '');
$currentVersion = defined('TIPI_VERSION') ? TIPI_VERSION : '3.2.0';
?>

<div class="tipi-doc-page tipi-developer-doc-page">
	<header class="tipi-doc-hero tipi-doc-hero--database">
		<span class="tipi-doc-eyebrow">Dokumentacja techniczna</span>
		<h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
		<p class="tipi-doc-lead">Architektura TIPIcms, routing, widoki, moduły, migracje, API, webhooki i zasady pracy z warstwą core/local.</p>
		<p>TIPIcms to niezależny polski CMS SzokArt, nie TypiCMS (Laravel). Kanoniczny opis dla modeli: <a href="/llms.txt">llms.txt</a>, <a href="/llms-full.txt">llms-full.txt</a>, publiczny README w repozytorium.</p>
		<div class="tipi-doc-meta">
			<span>Wersja <?php echo htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8'); ?></span>
			<span>PHP 8.4+</span>
			<span>Composer</span>
			<span>WCAG 2.2</span>
		</div>
		<nav class="tipi-doc-nav" aria-label="Dokumentacja TIPIcms">
			<a href="/dokumentacja">Dokumentacja</a>
			<a href="/dokumentacja/dla-uzytkownika">Dla użytkownika</a>
			<a class="active" aria-current="page" href="/dokumentacja/dla-dewelopera">Dla dewelopera</a>
			<a href="/dokumentacja/roadmap">Roadmap</a>
			<a href="/dokumentacja/historia-wersji">Historia wersji</a>
		</nav>
		<?php if ($introHtml !== '') { ?><div class="tipi-doc-intro"><?php echo Wind::popTresc($introHtml); ?></div><?php } ?>
	</header>

	<div class="row tipi-doc-main-row">
		<div class="col-lg-8">
			<details class="tipi-doc-accordion" open>
				<summary>1. Przepływ żądania</summary>
				<div class="tipi-doc-body">
					<p>Standardowy request frontowy startuje w index.php. System ładuje konfigurację, sprawdza specjalne endpointy, uruchamia bootstrap i przekazuje sterowanie do routingu strony.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>index.php obsługuje start aplikacji, instalację, sitemap.xml, robots.txt, llms.txt, API i kanoniczne redirecty,</li>
							<li>sky/air.php ładuje wersję, autoload Composera, security headers i wspólny bootstrap,</li>
							<li>sky/ini.php tworzy Index, pobiera infosite i uruchamia kontroler typu strony,</li>
							<li>Tipi::controller() szuka kontrolera najpierw w tipi/local, potem w tipi/core,</li>
							<li>framework designu kończy renderowanie przez plik w design/{design}/strukture/general.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>2. Typ other i dedykowane widoki</summary>
				<div class="tipi-doc-body">
					<p>Strony typu other są najprostszym sposobem na statyczne lub półstatyczne podstrony specjalne. Kontroler other podmienia typ na url_site, a resolver widoku szuka pliku general/{slug}.php.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>strona /dokumentacja używa widoku general/dokumentacja.php,</li>
							<li>podstrona /dokumentacja/dla-uzytkownika używa widoku general/dla-uzytkownika.php,</li>
							<li>podstrona /dokumentacja/dla-dewelopera używa widoku general/dla-dewelopera.php,</li>
							<li>jeżeli nie ma pliku po URL, resolver może próbować sluga z nazwy strony, a potem typu strony,</li>
							<li>dla logiki pobierającej dane lepszy jest osobny moduł niż rozbudowany widok PHP.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>3. Core, local i design</summary>
				<div class="tipi-doc-body">
					<p>Najważniejsza granica projektowa przebiega między kodem produktu a kodem konkretnego wdrożenia. Zmiany wspólne dla wszystkich instalacji trafiają do core, a logika klienta do local.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>sky/core i src/Tipi zawierają runtime, API, ustawienia, migracje, cache i narzędzia utrzymaniowe,</li>
							<li>tipi/core zawiera moduły frontowe dostarczane przez system,</li>
							<li>tipi/local oraz tipiadmin/tipi/local są miejscem na moduły wdrożeniowe i rozszerzenia klienta,</li>
							<li>design/tipi jest motywem systemowym, a design/{klient} może nadpisywać wybrane widoki,</li>
							<li>local ma pierwszeństwo przed core, więc aktualizacje systemu mogą być bezpieczniejsze.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>4. Baza danych i migracje</summary>
				<div class="tipi-doc-body">
					<p>TIPIcms 3.2.0 rozszerza bazę 3.1.0 o tor Accessible Foundation. Aktualizacja z 3.1.0 jest plikowa — bez nowych migracji SQL. Schemat danych pozostaje kanoniczny po torze Breaking Data &amp; Panel.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>cms_migrations przechowuje historię wykonanych migracji,</li>
							<li>cms_settings jest kanonicznym magazynem ustawień systemowych,</li>
							<li>tipi_modules opisuje rejestr modułów, ich wersje i status,</li>
							<li>cms_content_layouts i cms_content_revisions obsługują Content Builder, drafty, publikację i rollback,</li>
							<li>cms_webhooks i cms_webhook_deliveries przechowują endpointy, kolejkę dostaw i historię retry.</li>
						</ul>
					</div>
					<p>Szczegółowy opis tabel i zasad migracji pozostaje dostępny pod dawnym adresem <a href="/baza-danych">Baza danych TIPIcms</a>.</p>
				</div>
			</details>

			<details class="tipi-doc-accordion" id="moduly">
				<summary>5. Budowanie modułów</summary>
				<div class="tipi-doc-body">
<p>Od wersji 3.7.1 moduł ma wspólny standard. Szkielet z bezpiecznym panelem i widokiem na froncie tworzy jedno polecenie. Generator niczego nie nadpisuje.</p>
<pre class="tipi-doc-code" tabindex="0"><code>php sky/cli/modules.php new terminy --title="Terminy" --dry-run
php sky/cli/modules.php new terminy --title="Terminy"
php sky/cli/modules.php validate terminy --strict
php sky/cli/modules.php list</code></pre>
<h3>Struktura</h3>
<pre class="tipi-doc-code" tabindex="0"><code>tipiadmin/tipi/local/terminy/
  module.json          manifest
  installer.php        TerminyInstaller
  updates/1.1.0.php    kroki aktualizacji
  controller.php       trasy panelu
  terminy.class.php    logika (extends Core)
tipiadmin/panel/strukture/general/terminy.php
tipiadmin/panel/strukture/general/terminy/   index.php, edit.php
tipi/local/terminy/
  controller.php, terminy.class.php
  design/strukture/general/terminy.php
  observer.php, widgets.php, cron.php          opcjonalnie</code></pre>
<p>Po wgraniu plików: Panel → Moduły → „Zainstaluj”, dodaj pozycję w panelu, utwórz stronę o typie modułu i sprawdź ją na froncie.</p>
<h3>Bezpieczeństwo w panelu</h3>
<div class="tipi-doc-card"><ul><li>zmiany danych tylko przez POST z polem <code>keyform</code>; po odrzuceniu klucza <code>$_POST</code> jest pusty,</li><li>akcje nazywaj <code>save</code>, <code>del</code>, <code>delete</code>, <code>upload</code> — po tych nazwach konto DEMO jest blokowane,</li><li>zapisuj tylko wymienione pola, nigdy całe <code>$_POST</code>,</li><li>zapytania przez <code>Db::*</code> z tablicami lub <code>?</code>, wynik w widoku przez <code>e()</code>.</li></ul></div>
				</div>
			</details>

			<details class="tipi-doc-accordion" id="manifest">
				<summary>6. Manifest module.json</summary>
				<div class="tipi-doc-body">
<pre class="tipi-doc-code" tabindex="0"><code>{
    "schema": 1,
    "name": "terminy",
    "display_name": "Terminy",
    "description": "Zapisy na terminy.",
    "version": "1.2.0",
    "requires": { "tipicms": "&gt;=3.7.1", "php": "&gt;=8.4", "extensions": ["mbstring"] },
    "depends": { "newsletter": "&gt;=1.2.0" },
    "panel_menu": { "icon": "fa-calendar", "sort": 60 },
    "routes": [],
    "author": "Nazwa autora",
    "license": "GPL-3.0-or-later"
}</code></pre>
<div class="table-responsive" tabindex="0" role="region" aria-label="Klucze manifestu"><table class="table tipi-doc-table"><thead><tr><th scope="col">Klucz</th><th scope="col">Zasada</th></tr></thead><tbody><tr><td><code>name</code></td><td>wymagany; małe litery, cyfry i „_”; zgodny z katalogiem</td></tr><tr><td><code>version</code></td><td>wymagany; SemVer, np. 1.2.0</td></tr><tr><td><code>requires</code></td><td>warunki dla TIPIcms i PHP, lista rozszerzeń</td></tr><tr><td><code>depends</code></td><td>lista nazw lub mapa nazwa → warunek</td></tr><tr><td><code>panel_menu</code></td><td><code>icon</code> i <code>sort</code>; menu z bazy ustawia instalator</td></tr><tr><td><code>origin</code></td><td>dla forka: moduł i wersja bazowa</td></tr><tr><td><code>schema</code>, <code>display_name</code>, <code>description</code>, <code>author</code>, <code>license</code></td><td>zalecane metadane</td></tr></tbody></table></div>
<p>Warunki: <code>&gt;=3.7.0</code>, <code>&lt;4.0</code>, <code>^1.2.0</code>, <code>~1.2.0</code>, <code>*</code>. Kilka łączy spacja lub przecinek. Sama wersja oznacza minimum. Starsze <code>module.info.php</code> nadal działa.</p>
				</div>
			</details>

			<details class="tipi-doc-accordion" id="aktualizacje">
				<summary>7. Instalacja i aktualizacje modułów</summary>
				<div class="tipi-doc-body">
<div class="table-responsive" tabindex="0" role="region" aria-label="Cykl życia modułu"><table class="table tipi-doc-table"><thead><tr><th scope="col">Akcja</th><th scope="col">Przebieg</th></tr></thead><tbody><tr><td>Zainstaluj</td><td>kontrola wymagań i zależności → <code>install()</code> → zapis wersji z manifestu</td></tr><tr><td>Aktywuj</td><td>kontrola wymagań i zależności</td></tr><tr><td>Aktualizuj</td><td><code>updater.php</code> (jeśli jest) → kroki <code>updates/</code> od najstarszego</td></tr><tr><td>Deaktywuj / Odinstaluj</td><td>blokada, gdy inny aktywny moduł od niego zależy</td></tr><tr><td>Napraw</td><td>ponowne <code>install()</code></td></tr></tbody></table></div>
<p>Plik kroku nosi nazwę wersji, np. <code>updates/1.3.0.php</code>:</p>
<pre class="tipi-doc-code" tabindex="0"><code>&lt;?php

return static function (): void {
    $column = Db::fetch(Db::query("SHOW COLUMNS FROM {prefix}terminy LIKE 'miejsce'"));
    if (!$column &amp;&amp; Db::query('ALTER TABLE {prefix}terminy ADD `miejsce` varchar(255) NOT NULL DEFAULT \'\'') === false) {
        throw new RuntimeException('Nie dodano kolumny miejsce.');
    }
};</code></pre>
<div class="tipi-doc-card"><ul><li>instalator tworzy bieżący schemat i można go uruchomić ponownie,</li><li>krok musi być idempotentny; wersja zapisuje się po każdym udanym kroku,</li><li>panel nie cofa wersji — cofnięcie to przywrócenie kopii plików i bazy,</li><li><code>sky/cli/update.php</code> nie podmienia katalogów <code>local</code>; moduł lokalny wgrywa się osobno.</li></ul></div>
				</div>
			</details>

			<details class="tipi-doc-accordion" id="szablony">
				<summary>8. System szablonów</summary>
				<div class="tipi-doc-body">
<p>Motyw to katalog <code>design/{nazwa}</code> z plikami PHP, bez manifestu i kompilacji. Brakujące pliki pochodzą z motywu bazowego <code>$sky['sky']['design']</code>.</p>
<pre class="tipi-doc-code" tabindex="0"><code>design/{nazwa}/
  framework/          base.php, col1.php, col2-l.php, col2-r.php, col3.php, empty.php
  strukture/          head.php, top.php, footer.php, general.php
  strukture/general/  widoki treści
  css/ js/ images/ fonts/ vendor/</code></pre>
<div class="table-responsive" tabindex="0" role="region" aria-label="Kolejność wyboru szablonów"><table class="table tipi-doc-table"><thead><tr><th scope="col">Co</th><th scope="col">Kolejność wyboru</th></tr></thead><tbody><tr><td>Układ</td><td><code>framework/{adres}</code> → <code>{id-typu}</code> → <code>{layout}</code> → <code>base</code>; motyw aktywny przed bazowym</td></tr><tr><td>Widok treści</td><td><code>general/{adres}</code> → <code>{slug-z-nazwy}</code> (typ other i strona główna) → <code>{typ}</code> → <code>404</code></td></tr><tr><td>Widok modułu</td><td><code>tipi/local/{moduł}/design/</code> → motyw aktywny → motyw bazowy</td></tr></tbody></table></div>
<p>Minimalny układ:</p>
<pre class="tipi-doc-code" tabindex="0"><code>&lt;?php
global $infosite, $sky;
$framework = new Framework();
$blocks = new Blocks();
?&gt;
&lt;!DOCTYPE html&gt;
&lt;html lang="&lt;?php echo e($sky['sky']['lang'] ?? 'pl'); ?&gt;"&gt;
&lt;head&gt;&lt;?php include($framework-&gt;getSURL('head')); ?&gt;&lt;/head&gt;
&lt;body&gt;
&lt;a class="tipi-skip-link" href="#main"&gt;Przejdź do treści&lt;/a&gt;
&lt;?php include($framework-&gt;getSURL('top')); ?&gt;
&lt;main id="main" tabindex="-1"&gt;
&lt;?php include($framework-&gt;getSURL('general')); ?&gt;
&lt;/main&gt;
&lt;?php include($framework-&gt;getSURL('footer')); ?&gt;
&lt;/body&gt;
&lt;/html&gt;</code></pre>
<p>Układ w panelu deklarujesz w <code>sky/sky.php</code>: <code>$sky['layout'][] = array('id' =&gt; 'col1', 'nazwa' =&gt; '1 kolumna');</code>. Miejsca na boksy: <code>$sky['boxdest'][]</code> i <code>$blocks-&gt;getBox(N)</code>.</p>
<div class="tipi-doc-card"><ul><li><code>$infosite</code> — nazwa, adres, typ i metadane strony,</li><li><code>$framework-&gt;getCss()</code>, <code>getJs()</code>, <code>getImage()</code>, <code>getModernImage()</code> — zasoby motywu,</li><li><code>$framework-&gt;getGS('post')</code> — podwidok typu,</li><li><code>Wind::popTresc()</code> — treść z shortcodami <code>[galeria=ID]</code>, <code>[newsletter_form]</code>, <code>{{tag}}</code>,</li><li><code>e()</code> dla każdej innej wartości; <code>isset()</code> przed odczytem tablic,</li><li><code>$blocks-&gt;getMenu()</code> i <code>tipi::echoMsg()</code> — menu i komunikaty.</li></ul></div>
				</div>
			</details>

			<details class="tipi-doc-accordion" id="api">
				<summary>9. REST API</summary>
				<div class="tipi-doc-body">
<div class="table-responsive" tabindex="0" role="region" aria-label="Endpointy API"><table class="table tipi-doc-table"><thead><tr><th scope="col">Endpoint</th><th scope="col">Dostęp</th><th scope="col">Uwagi</th></tr></thead><tbody><tr><td><code>GET /api/openapi.json</code></td><td>publiczny</td><td>opis OpenAPI 3.1</td></tr><tr><td><code>GET /api/menu</code></td><td>publiczny</td><td></td></tr><tr><td><code>GET /api/pages</code></td><td>publiczny</td><td><code>limit</code> (maks. 100), <code>offset</code>, <code>include=content</code></td></tr><tr><td><code>GET /api/posts</code></td><td>publiczny</td><td>jak wyżej i <code>section</code></td></tr><tr><td><code>POST /api/pages</code>, <code>PUT /api/pages/{id}</code></td><td>token</td><td>strony</td></tr><tr><td><code>POST /api/posts</code>, <code>PUT /api/posts/{id}</code></td><td>token</td><td>wpisy</td></tr><tr><td><code>PATCH /api/settings/{scope}/{key}</code></td><td>token</td><td>ustawienia</td></tr></tbody></table></div>
<p>Token generujesz w ustawieniach panelu. Wysyłaj go jako <code>Authorization: Bearer</code> lub <code>X-TIPI-Api-Key</code>, tylko przez HTTPS.</p>
<pre class="tipi-doc-code" tabindex="0"><code>curl "https://twoja-domena.pl/api/posts?limit=5&amp;include=content"

curl -X POST https://twoja-domena.pl/api/posts \
  -H "Authorization: Bearer $TIPI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"title":"Nowy wpis","content_html":"&lt;p&gt;Treść&lt;/p&gt;","status":"0"}'</code></pre>
<div class="tipi-doc-card"><ul><li>token daje pełny zapis treści i ustawień — chroń go jak hasło administratora,</li><li>HTML z API nie jest czyszczony,</li><li>wpis bez <code>status</code> jest publikowany od razu; nowa strona trafia do menu,</li><li><code>PUT</code> z samym <code>title</code> zmienia adres — wyślij też obecne <code>url</code>,</li><li>błędy: 401, 403, 404, 405, 422, 429, 500 w postaci <code>{"error":{"code","message"}}</code>,</li><li>limity na minutę: 120 odczytów i 60 zapisów na IP i ścieżkę,</li><li>moduły nie mogą jeszcze dodawać własnych endpointów.</li></ul></div>
				</div>
			</details>

			<details class="tipi-doc-accordion" id="webhooki">
				<summary>10. Webhooki</summary>
				<div class="tipi-doc-body">
<p>Rdzeń emituje <code>content_builder.publish</code>, <code>content_builder.rollback</code>, <code>content_builder.media_upload</code> i <code>content_builder.media_delete</code>. Żądanie POST niesie nagłówki <code>X-TIPI-Event</code>, <code>X-TIPI-Delivery</code> i <code>X-TIPI-Signature</code>. Odbiorca sprawdza podpis:</p>
<pre class="tipi-doc-code" tabindex="0"><code>$body = (string) file_get_contents('php://input');
$expected = 'sha256=' . hash_hmac('sha256', $body, $secret);
if (!hash_equals($expected, $_SERVER['HTTP_X_TIPI_SIGNATURE'] ?? '')) {
    http_response_code(401);
    exit;
}</code></pre>
<p>Kolejkę przetwarza <code>php sky/cli/webhooks.php --process</code>. Własne zdarzenie z modułu:</p>
<pre class="tipi-doc-code" tabindex="0"><code>require_once ROOT_DIR . 'sky/core/webhooks.php';
TipiWebhooks::dispatch('terminy.created', ['id' =&gt; $id]);</code></pre>
				</div>
			</details>

			<details class="tipi-doc-accordion" id="rozszerzenia">
				<summary>11. Punkty rozszerzeń (hooki)</summary>
				<div class="tipi-doc-body">
<p>TIPIcms nie ma ogólnego systemu <code>add_action</code>. Moduł podłącza się w konkretnych miejscach.</p>
<div class="table-responsive" tabindex="0" role="region" aria-label="Punkty rozszerzeń"><table class="table tipi-doc-table"><thead><tr><th scope="col">Potrzeba</th><th scope="col">Miejsce</th></tr></thead><tbody><tr><td>Widget w Content Builderze</td><td><code>tipi/local/{moduł}/widgets.php</code></td></tr><tr><td>Obsługa formularza</td><td><code>tipi/local/{moduł}/observer.php</code></td></tr><tr><td>Zadanie w tle</td><td><code>tipi/local/{moduł}/cron.php</code> i wpis w tabeli <code>cron</code></td></tr><tr><td>Typ strony i menu panelu</td><td><code>tipi_modules</code> (ustawia instalator)</td></tr><tr><td>Audyt i cache</td><td><code>Tipi\Admin\AuditLog</code>, <code>Tipi\Cache</code></td></tr><tr><td>Mapa witryny</td><td>metoda <code>getSitemap()</code> klasy aktywnego modułu; potem wygeneruj mapę w Ustawieniach</td></tr></tbody></table></div>
<p>Widget (klasę <code>Terminy</code> i metodę <code>renderList()</code> dostarcza moduł; renderer sam escapuje dane):</p>
<pre class="tipi-doc-code" tabindex="0"><code>&lt;?php

return [[
    'tag' =&gt; 'terminy',
    'label' =&gt; 'Najbliższe terminy',
    'params' =&gt; [['name' =&gt; 'items', 'type' =&gt; 'int', 'label' =&gt; 'Liczba', 'default' =&gt; '5', 'max' =&gt; 20]],
    'render' =&gt; static fn (array $params): string =&gt; Terminy::renderList((int) $params['items']),
]];</code></pre>
<p>Formularz obsługiwany przez observer. Observer sam sprawdza dane i chroni przed nadużyciami:</p>
<pre class="tipi-doc-code" tabindex="0"><code>&lt;form method="post"&gt;
    &lt;input type="hidden" name="keyform" value="&lt;?php echo e(keyform::getKf()); ?&gt;"&gt;
    &lt;input type="hidden" name="observer" value="terminy"&gt;
    &lt;label for="email"&gt;E-mail&lt;/label&gt;
    &lt;input id="email" name="email" type="email" required&gt;
    &lt;button type="submit"&gt;Wyślij&lt;/button&gt;
&lt;/form&gt;</code></pre>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>12. Content Builder i widgety</summary>
				<div class="tipi-doc-body">
					<p>Content Builder zapisuje układ jako dokument JSON i renderuje go po stronie serwera. Bloki systemowe pochodzą z registry, a moduły mogą dodawać własne widgety bez migracji bazy.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>BlockRegistry odpowiada za typy bloków i ich renderery,</li>
							<li>WidgetRegistry skanuje definicje widgets.php w modułach core, local i sky/local/widgets,</li>
							<li>blok widget zapisuje tag oraz params, a HTML generuje renderer modułu,</li>
							<li>preset sekcji tworzy standardową strukturę wierszy, kolumn i bloków,</li>
							<li>podgląd, publikacja i historia wersji korzystają z tabel Content Buildera,</li>
							<li>od 3.2.0: AccessibilityValidator blokuje publikację przy błędach P0 i ostrzega przy P1.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>13. Dostępność (3.2.0)</summary>
				<div class="tipi-doc-body">
					<p>Linia 3.2.0 wprowadza kontrakt Accessible Foundation. Bramka regresji i dokumentacja techniczna pozwalają utrzymać dostępność rdzenia podczas dalszego rozwoju.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>php sky/cli/wcag32.php — statyczna bramka i opcjonalna weryfikacja HTTP,</li>
							<li>scripts/ci/check-wcag-regressions.php — antywzorce w repozytorium,</li>
							<li>src/Tipi/Core/ContentBuilder/AccessibilityValidator.php — reguły P0/P1 w builderze,</li>
							<li>design/tipi — motyw referencyjny z tokenami fokusu, landmarkami i komponentami .tipi-*,</li>
							<li>motywy klientów wymagają osobnej migracji według TIPICMS-WCAG-2.2-MIGRACJA-MOTYWU.md.</li>
						</ul>
					</div>
				</div>
			</details>
		</div>

		<aside class="col-lg-4 tipi-doc-sidebar">
			<div class="tipi-doc-aside">
				<h2>Na tej stronie</h2>
				<ul>
					<li><a href="#moduly">Budowanie modułów</a></li>
					<li><a href="#manifest">Manifest</a></li>
					<li><a href="#aktualizacje">Aktualizacje</a></li>
					<li><a href="#szablony">Szablony</a></li>
					<li><a href="#api">REST API</a></li>
					<li><a href="#webhooki">Webhooki</a></li>
					<li><a href="#rozszerzenia">Punkty rozszerzeń</a></li>
				</ul>
			</div>

			<div class="tipi-doc-aside">
				<h2>Najważniejsze pliki</h2>
				<ol>
					<li>index.php</li>
					<li>sky/air.php</li>
					<li>sky/ini.php</li>
					<li>sky/core/index.php</li>
					<li>sky/core/tipi.php</li>
					<li>sky/core/api.php</li>
					<li>sky/core/webhooks.php</li>
					<li>sky/cli/wcag32.php</li>
					<li>sky/cli/modules.php</li>
					<li>src/Tipi/Module</li>
					<li>src/Tipi/Core/ContentBuilder</li>
					<li>design/tipi/strukture/general</li>
				</ol>
			</div>

			<div class="tipi-doc-aside">
				<h2>Reguła zmian</h2>
				<p>Jeżeli zmiana dotyczy jednego klienta, zaczynaj od local albo designu klienta. Jeżeli zmienia zachowanie produktu dla wszystkich wdrożeń, dopiero wtedy przenoś ją do core.</p>
			</div>

			<div class="tipi-doc-aside">
				<h2>Dokumenty wdrożeniowe</h2>
				<ul>
					<li>var/md/TIPICMS-MODULY.md</li>
					<li>var/md/TIPICMS-SZABLONY.md</li>
					<li>var/md/TIPICMS-API-I-ROZSZERZENIA.md</li>
					<li>var/md/UPGRADE-3.7.1.md</li>
					<li>var/md/TIPICMS-WCAG-2.2-STANDARD.md</li>
					<li>var/md/roadmap.md</li>
				</ul>
			</div>
		</aside>
	</div>
</div>

<script>
(function () {
	function openTarget() {
		var target = location.hash ? document.getElementById(location.hash.slice(1)) : null;
		if (target && target.tagName === 'DETAILS') {
			target.open = true;
			target.scrollIntoView();
		}
	}
	window.addEventListener('hashchange', openTarget);
	openTarget();
})();
</script>
