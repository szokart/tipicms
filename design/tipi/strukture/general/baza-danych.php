<?php
$data = isset($text) && method_exists($text, 'getData') ? $text->getData() : [];
$pageTitle = trim((string) ($data['name_site'] ?? 'Baza danych TIPIcms'));
$introHtml = (string) ($data['tresc'] ?? '');
$currentVersion = defined('TIPI_VERSION') ? TIPI_VERSION : '3.2.0';
?>

<div class="tipi-doc-page tipi-database-page">
	<header class="tipi-doc-hero tipi-doc-hero--database">
		<span class="tipi-doc-eyebrow">Dokumentacja techniczna</span>
		<h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
		<p class="tipi-doc-lead">Szczegółowy rozdział dla deweloperów: struktura danych, migracje i bezpieczne granice między warstwą core a modułami local.</p>
		<div class="tipi-doc-meta"><span>Wersja <?php echo htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8'); ?></span><span>Migracje SQL</span><span>Core + local</span></div>
		<nav class="tipi-doc-nav" aria-label="Dokumentacja TIPIcms">
			<a href="/dokumentacja">Dokumentacja</a>
			<a href="/dokumentacja/dla-uzytkownika">Dla użytkownika</a>
			<a href="/dokumentacja/dla-dewelopera">Dla dewelopera</a>
			<a href="/dokumentacja/roadmap">Roadmap</a>
			<a href="/dokumentacja/historia-wersji">Historia wersji</a>
			<a class="active" aria-current="page" href="/baza-danych">Baza danych</a>
		</nav>
		<?php if ($introHtml !== '') { ?><div class="tipi-doc-intro"><?php echo Wind::popTresc($introHtml); ?></div><?php } ?>
	</header>

	<div class="row tipi-doc-main-row">
		<div class="col-lg-8">
			<details class="tipi-doc-accordion" open>
				<summary>1. Jak zorganizowana jest baza TIPIcms</summary>
				<div class="tipi-doc-body">
					<p>Warstwa danych w TIPIcms jest podzielona na tabele core, zarządzane przez migracje systemowe, oraz tabele local, należące do modułów lub wdrożeń klienckich.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>tabele core obejmują między innymi users, sky, root, posts, posts_comments, gallery, redirect, router, cron, typ, typ_box, tipi_modules i cms_migrations,</li>
							<li>w nowszych wersjach dołączają do tego cms_settings, tabele read modeli, Content Builder oraz kolejka webhooków,</li>
							<li>tabele local to wszystko, co należy do konkretnego wdrożenia lub modułu biznesowego, na przykład liga, mecz, skład, bannery czy kalendarz.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>2. Najważniejsze tabele core</summary>
				<div class="tipi-doc-body">
					<div class="tipi-doc-card">
						<ul>
							<li>root przechowuje strukturę stron, adresy, layouty i meta dane,</li>
							<li>typ definiuje typy stron i wiąże routing z modułami,</li>
							<li>posts i posts_comments odpowiadają za treści wpisów i komentarze,</li>
							<li>gallery przechowuje dane galerii, a redirect i router wspierają routing i przekierowania,</li>
							<li>users obsługuje użytkowników panelu, a tipi_modules stanowi bazę pod registry i modułowość produktu,</li>
							<li>cms_content_layouts i cms_content_revisions przechowują aktywne układy, szkice, historię publikacji i rollback Content Buildera,</li>
							<li>cms_webhooks i cms_webhook_deliveries obsługują endpointy webhooków, kolejkę dostaw, retry i historię błędów HTTP,</li>
							<li>cms_migrations zapisuje historię wykonanych migracji i spina stan schematu z wersją systemu.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>3. cms_settings i nowa warstwa ustawień</summary>
				<div class="tipi-doc-body">
					<p>Klasa CmsSettingsStore korzysta z tabeli cms_settings jako nowoczesnego magazynu ustawień. Dzięki temu ustawienia nie muszą już być rozproszone wyłącznie po legacy sky i config.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>rekordy są rozdzielane przez scope, domyślnie core,</li>
							<li>odczyt może pobierać pojedyncze klucze albo cały zakres ustawień,</li>
							<li>zapis wspiera value, value_type, label i is_public, jeżeli kolumny istnieją w danym schemacie,</li>
							<li>typ wartości może być wykrywany automatycznie dla int, bool, text, json i password.</li>
						</ul>
					</div>
					<p>Praktycznie oznacza to, że nowe funkcje systemowe powinny preferować cms_settings, a starsze źródła traktować jako kompatybilnościowy fallback, jeżeli dana instalacja jeszcze ich potrzebuje.</p>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>4. Migracje schematu</summary>
				<div class="tipi-doc-body">
					<p>Migracje znajdują się w sky/core/migrations i są numerowane rosnąco według konwencji NNNN_short_description.sql.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>0001_create_migrations_table tworzy rejestr cms_migrations,</li>
							<li>kolejne migracje rozwijają bezpieczeństwo użytkowników, charset, ustawienia galerii, indeksy hot-path, timestamps, cms_settings, registry modułów, audit log, read models, Content Builder i webhooks,</li>
							<li>0014/0015 dodają fundament Content Buildera, a 0016 dodaje webhooks i kolejkę dostaw,</li>
							<li>2.7.5 REST API read-only nie wymaga nowej tabeli; korzysta z read modeli albo legacy tabel i dodaje jedynie warstwę odczytu HTTP,</li>
							<li>2.7.6 widgety Content Buildera nie wymagają migracji; definicje są ładowane z plików widgets.php w modułach core/local albo sky/local/widgets,</li>
							<li>2.8.0 rozwija edytor i zestaw bloków bez migracji; dokument zachowuje schema_version = 1, a istniejące treści nie wymagają konwersji,</li>
							<li>plik raz wydany nie powinien być modyfikowany, a poprawki trafiają do nowej migracji o wyższym numerze,</li>
							<li>migracje dotyczą wyłącznie tabel core, a nie tabel local projektów klienckich.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>5. Widgety Content Buildera w 2.7.6</summary>
				<div class="tipi-doc-body">
					<p>Wersja 2.7.6 dodaje modułowe bloki buildera bez dokładania nowych tabel. Dane strony nadal zapisują się w istniejącym dokumencie Content Buildera, a widget rozpoznawany jest po tagu i parametrach.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>blok buildera ma typ widget i przechowuje tag oraz params,</li>
							<li>schema pól edycyjnych pochodzi z WidgetRegistry i definicji modułu,</li>
							<li>w trybie WYSIWYG widget może być zapisany jako shortcode, na przykład {{recent_posts items="3"}},</li>
							<li>front renderuje shortcode po stronie serwera w Wind::processContent(),</li>
							<li>lokalne moduły mogą dodać własny widgets.php bez modyfikowania migracji core.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>6. Content Builder w 2.8.0 a baza danych</summary>
				<div class="tipi-doc-body">
					<p>Wersja 2.8.0 dodaje możliwości edytora, ale nie zmienia modelu danych. Nowe elementy są kolejnymi typami bloków w istniejącym dokumencie JSON.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>nowe typy heading, button, spacer, embed i faq zapisują konfigurację w istniejącej strukturze bloku,</li>
							<li>gotowe sekcje Hero, Tekst + obraz, 3 karty, CTA i FAQ tworzą standardowe wiersze, kolumny i bloki; nie są osobnymi rekordami bazy,</li>
							<li>Undo/Redo przechowuje historię wyłącznie w pamięci edytora i nie tworzy dodatkowych rewizji w bazie,</li>
							<li>publikacja, podgląd i rollback nadal korzystają z cms_content_layouts oraz cms_content_revisions,</li>
							<li>schema_version pozostaje równe 1, dlatego treści z wersji 2.7.x działają bez konwersji.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>7. Jak wykonywane są aktualizacje bazy</summary>
				<div class="tipi-doc-body">
					<p>Od linii 2.4.x aktualizator CLI potrafi skanować folder migracji, porównywać go z cms_migrations i wykonywać brakujące kroki w kontrolowanej kolejności.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>sky/cli/update.php potrafi bootstrapować rejestr migracji, liczyć pending migrations i wykonywać je dla wskazanej wersji,</li>
							<li>dla starszych środowisk nadal możliwe jest ręczne wykonanie migracji, ale docelowym trybem jest ścieżka CLI,</li>
							<li>przed operacjami ryzykownymi należy mieć backup bazy i materiałów klienta.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>8. Granica core versus local</summary>
				<div class="tipi-doc-body">
					<div class="tipi-doc-card">
						<ul>
							<li>core zarządza schematem wspólnym dla wszystkich wdrożeń i właśnie ten zakres obejmują migracje systemowe,</li>
							<li>local odpowiada za domenowe moduły konkretnego projektu i ich własne tabele,</li>
							<li>jeżeli zmiana dotyczy tylko jednego klienta, nie powinna trafić do migracji core bez wyraźnej potrzeby produktowej.</li>
						</ul>
					</div>
				</div>
			</details>
		</div>

		<aside class="col-lg-4 tipi-doc-sidebar">
			<div class="tipi-doc-aside">
				<h2>Najważniejsze obszary danych</h2>
				<ul>
					<li>root i typ dla struktury stron,</li>
					<li>posts, gallery i users dla danych treściowych i panelowych,</li>
					<li>cms_settings dla konfiguracji,</li>
					<li>cms_content_layouts i cms_content_revisions dla Content Buildera,</li>
					<li>cms_webhooks i cms_webhook_deliveries dla integracji zewnętrznych,</li>
					<li>widgets.php w modułach dla definicji widgetów buildera bez zmian schematu,</li>
					<li>bloki i presety 2.8.0 zapisane w dokumencie JSON bez nowych tabel,</li>
					<li>cms_migrations dla historii zmian schematu.</li>
				</ul>
			</div>

			<div class="tipi-doc-aside">
				<h2>Najważniejsze pliki</h2>
				<ol>
					<li>sky/core/cmssettings.php</li>
					<li>sky/cli/update.php</li>
					<li>sky/core/contentbuilder.php</li>
					<li>sky/core/webhooks.php</li>
					<li>sky/core/api.php</li>
					<li>src/Tipi/Core/ContentBuilder/WidgetRegistry.php</li>
					<li>src/Tipi/Core/ContentBuilder/WidgetBlock.php</li>
					<li>src/Tipi/Core/ContentBuilder/BlockRegistry.php</li>
					<li>sky/core/migrations/README.md</li>
					<li>sky/core/migrations/0013_read_models.sql</li>
					<li>sky/core/migrations/0016_webhooks.sql</li>
				</ol>
			</div>

			<div class="tipi-doc-aside">
				<h2>Praktyczna reguła</h2>
				<p>Jeżeli zmieniasz model danych całego produktu, myśl kategoriami migracji core. Jeżeli zmieniasz tylko logikę klienta lub pojedynczego modułu domenowego, trzymaj schemat po stronie local.</p>
			</div>
		</aside>
	</div>
</div>
