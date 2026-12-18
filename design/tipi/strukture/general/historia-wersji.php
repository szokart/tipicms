<?php
$data = isset($text) && method_exists($text, 'getData') ? $text->getData() : [];
$pageTitle = trim((string) ($data['name_site'] ?? 'Historia wersji'));
$introHtml = (string) ($data['tresc'] ?? '');
$currentVersion = defined('TIPI_VERSION') ? TIPI_VERSION : '3.7.3';
?>

<div class="tipi-doc-page tipi-version-history-page">
	<header class="tipi-doc-hero tipi-doc-hero--roadmap">
		<span class="tipi-doc-eyebrow">Changelog produktu</span>
		<h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
		<p class="tipi-doc-lead">Najważniejsze zmiany w kolejnych liniach TIPIcms, zapisane z perspektywy wdrożenia i utrzymania systemu.</p>
		<div class="tipi-doc-meta">
			<span>Aktualna wersja: <?php echo htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8'); ?></span>
			<span>SemVer</span>
			<span>Upgrade</span>
			<span>Smoke test</span>
		</div>
		<nav class="tipi-doc-nav" aria-label="Dokumentacja TIPIcms">
			<a href="/dokumentacja">Dokumentacja</a>
			<a href="/dokumentacja/dla-uzytkownika">Dla użytkownika</a>
			<a href="/dokumentacja/dla-dewelopera">Dla dewelopera</a>
			<a href="/dokumentacja/roadmap">Roadmap</a>
			<a class="active" aria-current="page" href="/dokumentacja/historia-wersji">Historia wersji</a>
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
					<div><span class="tipi-version-status">Wydana</span><h2>Linia 3.6.x</h2></div>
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
					<div><span class="tipi-version-status">Wydana</span><h2>Wersja 3.5.0</h2></div>
					<span class="tipi-version-number">3.5</span>
				</div>
				<details class="tipi-doc-accordion">
					<summary>Zakres</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>poprawki bezpieczeństwa logowania i formularzy,</li>
						<li>edycja robots.txt i llms.txt w panelu,</li>
						<li>przygotowanie do PHP 8.5.</li>
					</ul></div></div>
				</details>
			</section>

			<section class="tipi-version-section" id="wersja-3-4-0">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Wydana</span><h2>Wersja 3.4.0</h2></div>
					<span class="tipi-version-number">3.4</span>
				</div>
				<details class="tipi-doc-accordion">
					<summary>Zakres</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>AI webmaster w panelu administracyjnym.</li>
					</ul></div></div>
				</details>
			</section>

			<section class="tipi-version-section" id="wersja-3-2-0">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Wydana</span><h2>Wersja 3.2.0</h2></div>
					<span class="tipi-version-number">3.2</span>
				</div>
				<details class="tipi-doc-accordion" open>
					<summary>Accessible Foundation (WCAG 2.2)</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>baza techniczna pod WCAG 2.2 A/AA: motyw referencyjny, panel i Content Builder,</li>
						<li>skip-link, landmarki, fokus, aria-current, formularze, lightbox, cookie, paginacja,</li>
						<li>walidator dostępności w builderze (P0/P1), bloki Download/Embed z metadanymi,</li>
						<li>bramka regresji php sky/cli/wcag32.php oraz dokumentacja Accessible Foundation,</li>
						<li>procedura UPGRADE-3.2.0 i smoke test wdrożeniowy.</li>
					</ul></div></div>
				</details>
			</section>

			<section class="tipi-version-section" id="wersja-3-1-0">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Wydana</span><h2>Wersja 3.1.0</h2></div>
					<span class="tipi-version-number">3.1</span>
				</div>
				<details class="tipi-doc-accordion">
					<summary>Breaking Data &amp; Panel</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>cutover danych legacy do kanonicznych tabel cms_settings, tipi_modules i blocks,</li>
						<li>migracja 0017 oraz preflight sky/cli/migrate31.php,</li>
						<li>instalator świeżych wdrożeń tworzący czysty schemat 3.1.0,</li>
						<li>REST API z zapisem i autoryzacją tokenem,</li>
						<li>paczka pilotażowa, procedura UPGRADE-3.1.0 i checklisty smoke testów.</li>
					</ul></div></div>
				</details>
			</section>

			<section class="tipi-version-section" id="wersja-3-0-0">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Wydana</span><h2>Wersja 3.0.0</h2></div>
					<span class="tipi-version-number">3.0</span>
				</div>
				<details class="tipi-doc-accordion" open>
					<summary>Breaking Runtime</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>PHP 8.4+ jako minimalny runtime,</li>
						<li>Composer jako jedyna ścieżka autoload,</li>
						<li>minimalny kontener DI dla usług core,</li>
						<li>tipi_admin_url() i tipi_admin_path() zamiast sztywnych ścieżek panelu,</li>
						<li>PHPStan level 6-7 na nowych warstwach PSR-4.</li>
					</ul></div></div>
				</details>
			</section>

			<section class="tipi-version-section" id="wersja-2-9-2">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Wydana</span><h2>Linia 2.9.x</h2></div>
					<span class="tipi-version-number">2.9</span>
				</div>
				<details class="tipi-doc-accordion">
					<summary>Frontend i panel w stronę Bootstrap 5</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>systemowy front przeniesiony na Bootstrap 5 i vanilla JavaScript,</li>
						<li>nowy shell panelu z responsywnym sidebarem i topbarem,</li>
						<li>kolejne moduły panelu oczyszczane z zależności od jQuery,</li>
						<li>rozszerzone testy cache, webhooks, backup i Content Buildera.</li>
					</ul></div></div>
				</details>
			</section>

			<section class="tipi-version-section" id="wersja-2-8-0">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Wydana</span><h2>Wersja 2.8.0</h2></div>
					<span class="tipi-version-number">2.8</span>
				</div>
				<details class="tipi-doc-accordion">
					<summary>Content Builder UX</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>nowe bloki: nagłówek, przycisk, odstęp, wideo i FAQ,</li>
						<li>presety sekcji: hero, tekst z obrazem, trzy karty, CTA i FAQ,</li>
						<li>undo/redo, skróty klawiaturowe i czytelniejszy drag-and-drop,</li>
						<li>rozwój bez zmiany schema_version dokumentu.</li>
					</ul></div></div>
				</details>
			</section>

			<section class="tipi-version-section" id="wersja-2-7-0">
				<div class="tipi-version-heading">
					<div><span class="tipi-version-status">Historia</span><h2>Linia 2.7.x</h2></div>
					<span class="tipi-version-number">2.7</span>
				</div>
				<details class="tipi-doc-accordion">
					<summary>Fundament produktu</summary>
					<div class="tipi-doc-body"><div class="tipi-doc-card"><ul>
						<li>SemVer, paczki upgrade i procedury rolloutowe,</li>
						<li>centralny head SEO, sitemap.xml, robots.txt i Open Graph,</li>
						<li>read modele, profiler, cache, backup i restore,</li>
						<li>Native Content Builder z draftem, preview, publish i rollbackiem,</li>
						<li>REST API read-only oraz webhooki z kolejką dostaw.</li>
					</ul></div></div>
				</details>
			</section>
		</div>

		<aside class="col-lg-4 tipi-doc-sidebar">
			<div class="tipi-doc-aside">
				<h2>Wersje</h2>
				<nav class="tipi-version-nav" aria-label="Historia wersji">
					<a href="#wersja-3-7-0"><strong>3.7.x</strong><span>aktualna</span></a>
					<a href="#wersja-3-6-0"><strong>3.6.x</strong><span>stabilizacja</span></a>
					<a href="#wersja-3-5-0"><strong>3.5.0</strong><span>wydana</span></a>
					<a href="#wersja-3-4-0"><strong>3.4.0</strong><span>wydana</span></a>
					<a href="#wersja-3-2-0"><strong>3.2.0</strong><span>wydana</span></a>
					<a href="#wersja-3-1-0"><strong>3.1.0</strong><span>wydana</span></a>
					<a href="#wersja-3-0-0"><strong>3.0.0</strong><span>wydana</span></a>
					<a href="#wersja-2-9-2"><strong>2.9.x</strong><span>wydana</span></a>
					<a href="#wersja-2-8-0"><strong>2.8.0</strong><span>wydana</span></a>
					<a href="#wersja-2-7-0"><strong>2.7.x</strong><span>historia</span></a>
				</nav>
			</div>
			<div class="tipi-doc-aside">
				<h2>Pełne procedury</h2>
				<p>Operacyjne szczegóły aktualizacji są w dokumentach UPGRADE oraz smoke testach w katalogu var/md.</p>
			</div>
		</aside>
	</div>
</div>
