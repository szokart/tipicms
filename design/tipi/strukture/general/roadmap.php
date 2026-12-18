<?php
$data = isset($text) && method_exists($text, 'getData') ? $text->getData() : [];
$pageTitle = trim((string) ($data['name_site'] ?? 'Roadmap'));
$introHtml = (string) ($data['tresc'] ?? '');
$currentVersion = defined('TIPI_VERSION') ? TIPI_VERSION : '3.7.3';
?>

<div class="tipi-doc-page tipi-roadmap-page">
	<header class="tipi-doc-hero tipi-doc-hero--roadmap">
		<span class="tipi-doc-eyebrow">Plan rozwoju</span>
		<h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
		<p class="tipi-doc-lead">Po wspólnym newsletterze planujemy kreator formularzy, modernizację edytora i dodatkową ochronę panelu.</p>
		<div class="tipi-doc-meta">
			<span>Aktualna wersja: <?php echo htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8'); ?></span>
			<span>WCAG 2.2 A/AA</span>
			<span>PHP 8.4+</span>
			<span>PHP 8.5</span>
			<span>Bramka wcag32</span>
		</div>
		<nav class="tipi-doc-nav" aria-label="Dokumentacja TIPIcms">
			<a href="/dokumentacja">Dokumentacja</a>
			<a href="/dokumentacja/dla-uzytkownika">Dla użytkownika</a>
			<a href="/dokumentacja/dla-dewelopera">Dla dewelopera</a>
			<a class="active" aria-current="page" href="/dokumentacja/roadmap">Roadmap</a>
			<a href="/dokumentacja/historia-wersji">Historia wersji</a>
		</nav>
		<?php if ($introHtml !== '') { ?><div class="tipi-doc-intro"><?php echo Wind::popTresc($introHtml); ?></div><?php } ?>
	</header>

	<div class="row tipi-doc-main-row">
		<div class="col-lg-8">
			<section class="tipi-version-section tipi-version-section--current" id="wersja-3-7-0">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Aktualnie</span><h2>3.7.x — newsletter i standard modułów</h2></div>
					<span class="tipi-version-number">3.7</span>
				</div>
				<details class="tipi-doc-accordion" open>
					<summary>Co można ustawić w panelu</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>treść formularza zapisu, kolor przycisków i grupy odbiorców,</li>
						<li>szablony, personalizację, załączniki oraz tempo wysyłki,</li>
						<li>wysyłkę próbną i ponowienie nieudanych wiadomości po sprawdzeniu raportu.</li>
					</ul><p>Moduł jest opcjonalny. Aktualizacja istniejącej instalacji wymaga migracji newslettera i sprawdzenia poczty.</p></div></div>
				</details>
				<details class="tipi-doc-accordion">
					<summary>3.7.3 — poprawki po testach i zdjęcia w treści</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>mniejsze warianty zdjęć w Content Builderze i gotowe pliki WebP w treści,</li>
						<li>poprawiona instalacja modułu Skład,</li>
						<li>poprawka bloków na serwerach z MySQL 8.</li>
					</ul></div></div>
				</details>
				<details class="tipi-doc-accordion">
					<summary>3.7.2 — bezpieczniejsze moduły i lżejsze obrazy</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>akcje modułów w panelu zabezpieczone tokenem formularza,</li>
						<li>mniejsze warianty zdjęć dla telefonów i poprawione podawanie WebP,</li>
						<li>opis REST API w formacie OpenAPI oraz kolejne manifesty modułów.</li>
					</ul></div></div>
				</details>
				<details class="tipi-doc-accordion">
					<summary>3.7.1 — standard modułów</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>wspólny manifest modułu z kontrolą wersji i zależności,</li>
						<li>aktualizacje modułów krok po kroku i informacja o nowej wersji w panelu,</li>
						<li>generator szkieletu modułu i <a href="/dokumentacja/dla-dewelopera">rozszerzona dokumentacja dewelopera</a>.</li>
					</ul></div></div>
				</details>
			</section>

			<section class="tipi-version-section" id="wersja-3-6-0">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Zakończone</span><h2>3.6.x — poczta, sekrety i stabilizacja</h2></div>
					<span class="tipi-version-number">3.6</span>
				</div>
				<details class="tipi-doc-accordion">
					<summary>Zakres</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>aktualna biblioteka poczty i szyfrowane hasło SMTP,</li>
						<li>działanie na PHP 8.5 i testy przed każdym wdrożeniem,</li>
						<li>ponowna kontrola wypisów i ochrona kolejki przed równoległą wysyłką,</li>
						<li>poprawny kod 404 dla nieistniejących wpisów.</li>
					</ul></div></div>
				</details>
			</section>

			<section class="tipi-version-section" id="wersja-3-5-0">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Zakończone</span><h2>3.5.0 — bezpieczeństwo i PHP 8.5</h2></div>
					<span class="tipi-version-number">3.5</span>
				</div>
				<details class="tipi-doc-accordion">
					<summary>Zakres</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>wzmocnione logowanie i ochrona formularzy,</li>
						<li>edycja robots.txt i llms.txt z panelu,</li>
						<li>przygotowanie kodu do PHP 8.5.</li>
					</ul></div></div>
				</details>
			</section>

			<section class="tipi-version-section" id="wersja-3-4-0">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Zakończone</span><h2>3.4.0 — AI webmaster</h2></div>
					<span class="tipi-version-number">3.4</span>
				</div>
				<details class="tipi-doc-accordion">
					<summary>Zakres</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>połączenia z dostawcami AI i propozycje treści w panelu,</li>
						<li>szkice wpisów i podstron bez automatycznej publikacji.</li>
					</ul></div></div>
				</details>
			</section>

			<section class="tipi-version-section" id="wersja-3-2-0">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Zakończone</span><h2>3.2.0 — Accessible Foundation</h2></div>
					<span class="tipi-version-number">3.2</span>
				</div>
				<details class="tipi-doc-accordion" open>
					<summary>Cel linii 3.2.0</summary>
					<div class="tipi-doc-body">
						<p>Wersja 3.2.0 dostarcza bazę techniczną pod tworzenie serwisów zgodnych z WCAG 2.2 na poziomie A i AA. Dostępność jest częścią rdzenia produktu — motywu referencyjnego, panelu administracyjnego i Content Buildera.</p>
						<div class="tipi-doc-card">
							<ul>
								<li>motyw referencyjny design/tipi: skip-link, landmarki, fokus, aria-current, formularze, lightbox, cookie,</li>
								<li>panel administracyjny dostępny z klawiatury: auth, sidebar, combobox, podsumowanie błędów formularza,</li>
								<li>Content Builder z walidatorem dostępności (P0/P1), polem decorative i raportem przed publikacją,</li>
								<li>bramka regresji php sky/cli/wcag32.php oraz smoke test wdrożeniowy,</li>
								<li>dokumentacja Accessible Foundation: standard, checklisty, procedury testów i migracja motywu.</li>
							</ul>
						</div>
					</div>
				</details>
				<details class="tipi-doc-accordion">
					<summary>Co obejmuje wydanie</summary>
					<div class="tipi-doc-body">
						<div class="tipi-doc-card">
							<ul>
								<li>aktualizacja plikowa z 3.1.0 — bez migracji bazy danych,</li>
								<li>procedura UPGRADE-3.2.0 i paczka var/patches/v3.2.0/,</li>
								<li>referencyjne wdrożenie tipicms.pl jako baza do oceny i retestów,</li>
								<li>granice odpowiedzialności: rdzeń vs motyw klienta vs treść redakcyjna,</li>
								<li>moduły local i sportowe pozostają poza zakresem wydania core.</li>
							</ul>
						</div>
						<p>TIPIcms 3.2.0 zapewnia bazę techniczną Accessible Foundation — nie automatyczną zgodność WCAG każdej strony klienta bez audytu treści i motywu.</p>
					</div>
				</details>
			</section>

			<section class="tipi-version-section" id="wersja-3-1-0">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Zakończone</span><h2>3.1.0 — stabilizacja produktu</h2></div>
					<span class="tipi-version-number">3.1</span>
				</div>
				<details class="tipi-doc-accordion">
					<summary>Cel linii 3.1.0</summary>
					<div class="tipi-doc-body">
						<p>Linia 3.1.0 domknęła przejście z legacy danych i panelu do nowej bazy produktowej.</p>
						<div class="tipi-doc-card">
							<ul>
								<li>kanoniczny schemat danych bez zależności od dawnych tabel sky, config, typ i root_box,</li>
								<li>preflight oraz migracja danych dla aktualizacji z 3.0.0,</li>
								<li>panel administracyjny oparty na Bootstrap 5 i vanilla JavaScript,</li>
								<li>REST API z zapisem i autoryzacją tokenem,</li>
								<li>instalator tworzący pełny schemat 3.1.0 dla nowych wdrożeń.</li>
							</ul>
						</div>
					</div>
				</details>
			</section>

			<section class="tipi-version-section" id="wersja-3-0-0">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Zakończone</span><h2>3.0.0 - Breaking Runtime</h2></div>
					<span class="tipi-version-number">3.0</span>
				</div>
				<details class="tipi-doc-accordion">
					<summary>Zakres wydania</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>PHP 8.4+ jako minimalne środowisko uruchomieniowe,</li>
						<li>Composer jako jedyna ścieżka autoload,</li>
						<li>minimalny kontener DI dla usług core,</li>
						<li>usunięcie sztywnych ścieżek panelu na rzecz helperów tipi_admin_url() i tipi_admin_path(),</li>
						<li>przygotowanie bazy pod tor danych i panelu w 3.1.0.</li>
					</ul></div></div>
				</details>
			</section>

			<section class="tipi-version-section" id="wersja-2-9-2">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Zakończone</span><h2>2.9.2 - panel i dług techniczny</h2></div>
					<span class="tipi-version-number">2.9</span>
				</div>
				<details class="tipi-doc-accordion">
					<summary>Co zostało uporządkowane</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>nowy shell panelu administracyjnego,</li>
						<li>kolejne moduły panelu przeniesione w stronę vanilla JavaScript,</li>
						<li>testy cache, webhooks, backup i Content Buildera,</li>
						<li>mocniejsza warstwa src/Tipi nad legacy runtime.</li>
					</ul></div></div>
				</details>
			</section>

			<section class="tipi-version-section" id="wersja-2-8-0">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Zakończone</span><h2>2.8.0 - Content Builder UX</h2></div>
					<span class="tipi-version-number">2.8</span>
				</div>
				<details class="tipi-doc-accordion">
					<summary>Najważniejsze zmiany</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>nowe bloki i gotowe presety sekcji,</li>
						<li>undo/redo oraz wygodniejszy drag-and-drop,</li>
						<li>lepsze ustawienia wierszy i kolumn,</li>
						<li>rozwój bez migracji bazy i bez zmiany schema_version.</li>
					</ul></div></div>
				</details>
			</section>

			<section class="tipi-version-section" id="wersja-2-7-0">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Fundament</span><h2>2.7.x - baza produktu</h2></div>
					<span class="tipi-version-number">2.7</span>
				</div>
				<details class="tipi-doc-accordion">
					<summary>Co nadal stanowi fundament</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>SemVer, paczki upgrade i procedury rolloutowe,</li>
						<li>SEO head, sitemap, robots, Open Graph i read modele,</li>
						<li>Native Content Builder z draftem, preview, publish i rollbackiem,</li>
						<li>backup, restore, webhooki i REST API read-only.</li>
					</ul></div></div>
				</details>
			</section>

			<section class="tipi-version-section tipi-version-section--future" id="dalej">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Dalej</span><h2>Następne wydania</h2></div>
					<span class="tipi-version-number">3.8+</span>
				</div>
				<details class="tipi-doc-accordion" open>
					<summary>Kierunki rozwoju</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>3.8.0 — kreator formularzy z publikacją bez udziału programisty,</li>
						<li>3.9.0 — nowy edytor treści w panelu,</li>
						<li>4.0.0 — logowanie dwuetapowe i dodatkowa ochrona operacji w panelu,</li>
						<li>rozszerzenie API o kolejne obszary panelu,</li>
						<li>migracja motywów klientów do profilu Accessible Foundation,</li>
						<li>kolejne presety Content Buildera i lepsza biblioteka sekcji,</li>
						<li>materiały demo: screeny panelu, case studies i krótkie filmy,</li>
						<li>przyrostowe przenoszenie legacy sky/core do namespaced klas Tipi\Core.</li>
					</ul></div></div>
				</details>
			</section>
		</div>

		<aside class="col-lg-4 tipi-doc-sidebar">
			<div class="tipi-doc-aside">
				<h2>Oś roadmapy</h2>
				<nav class="tipi-version-nav" aria-label="Wersje roadmapy">
					<a href="#wersja-3-7-0"><strong>3.7.x</strong><span>aktualnie</span></a>
					<a href="#wersja-3-6-0"><strong>3.6.x</strong><span>stabilizacja</span></a>
					<a href="#wersja-3-5-0"><strong>3.5.0</strong><span>wydana</span></a>
					<a href="#wersja-3-4-0"><strong>3.4.0</strong><span>wydana</span></a>
					<a href="#wersja-3-2-0"><strong>3.2.0</strong><span>wydana</span></a>
					<a href="#wersja-3-1-0"><strong>3.1.0</strong><span>wydana</span></a>
					<a href="#wersja-3-0-0"><strong>3.0.0</strong><span>runtime</span></a>
					<a href="#wersja-2-9-2"><strong>2.9.2</strong><span>panel</span></a>
					<a href="#wersja-2-8-0"><strong>2.8.0</strong><span>builder</span></a>
					<a href="#wersja-2-7-0"><strong>2.7.x</strong><span>fundament</span></a>
					<a href="#dalej"><strong>3.8+</strong><span>kierunek</span></a>
				</nav>
			</div>

			<div class="tipi-doc-aside">
				<h2>Źródło operacyjne</h2>
				<p>Publiczna roadmapa jest skrótem. Szczegółowy tor WCAG 2.2 i stan etapów pozostaje w var/md/TIPICMS-WCAG-2.2-ROADMAP.md oraz var/md/roadmap.md.</p>
			</div>
		</aside>
	</div>
</div>
