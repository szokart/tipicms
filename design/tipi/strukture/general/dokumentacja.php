<?php
$data = isset($text) && method_exists($text, 'getData') ? $text->getData() : [];
$pageTitle = trim((string) ($data['name_site'] ?? 'Dokumentacja TIPIcms'));
$introHtml = (string) ($data['tresc'] ?? '');
$currentVersion = defined('TIPI_VERSION') ? TIPI_VERSION : '3.2.0';
?>

<div class="tipi-doc-page tipi-documentation-page">
	<header class="tipi-doc-hero">
		<span class="tipi-doc-eyebrow">Centrum wiedzy</span>
		<h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
		<p class="tipi-doc-lead">Instrukcje obsługi panelu, materiały dla deweloperów oraz plan rozwoju systemu w jednym miejscu.</p>
		<p>TIPIcms to niezależny polski system CMS SzokArt. Nie jest forkiem ani wersją TypiCMS (typicms.org, Laravel). Kanoniczny opis dla modeli językowych: <a href="/llms.txt">llms.txt</a> i <a href="/llms-full.txt">llms-full.txt</a>.</p>
		<div class="tipi-doc-meta">
			<span>Aktualna wersja: <?php echo htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8'); ?></span>
			<span>Panel administracyjny</span>
			<span>Content Builder</span>
			<span>Dostępność WCAG 2.2</span>
		</div>
		<nav class="tipi-doc-nav" aria-label="Dokumentacja TIPIcms">
			<a class="active" aria-current="page" href="/dokumentacja">Dokumentacja</a>
			<a href="/dokumentacja/dla-uzytkownika">Dla użytkownika</a>
			<a href="/dokumentacja/dla-dewelopera">Dla dewelopera</a>
			<a href="/dokumentacja/roadmap">Roadmap</a>
			<a href="/dokumentacja/historia-wersji">Historia wersji</a>
		</nav>
		<?php if ($introHtml !== '') { ?><div class="tipi-doc-intro"><?php echo Wind::popTresc($introHtml); ?></div><?php } ?>
	</header>

	<div class="row tipi-doc-main-row">
		<div class="col-lg-8">
			<details class="tipi-doc-accordion" open>
				<summary>1. Dla użytkownika panelu</summary>
				<div class="tipi-doc-body">
					<p>Ta część dokumentacji jest przeznaczona dla redaktorów, właścicieli stron i osób, które na co dzień aktualizują treści w TIPIcms.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>pierwsze logowanie i podstawowa orientacja w panelu,</li>
							<li>dodawanie i edycja podstron, aktualności oraz galerii,</li>
							<li>obsługa Content Buildera bez pisania kodu,</li>
							<li>ustawienia SEO: adres URL, tytuł strony, opis i status publikacji,</li>
							<li>bezpieczna praca z użytkownikami i uprawnieniami.</li>
						</ul>
					</div>
					<p><a href="/dokumentacja/dla-uzytkownika">Przejdź do instrukcji dla użytkownika</a></p>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>2. Dla dewelopera</summary>
				<div class="tipi-doc-body">
					<p>Dokumentacja techniczna opisuje strukturę projektu, routing, widoki, warstwę core/local, migracje, Content Builder, API i webhooki.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>jak request przechodzi przez index.php, sky/ini.php, kontroler typu i widok designu,</li>
							<li>kiedy wystarczy plik w designie, a kiedy potrzebny jest moduł,</li>
							<li>jak bezpiecznie rozdzielać zmiany core od zmian local,</li>
							<li>gdzie znajdują się migracje, read modele, ustawienia, webhooks i registry modułów,</li>
							<li>jak rozszerzać Content Builder o bloki, presety i widgety modułowe.</li>
						</ul>
					</div>
					<p><a href="/dokumentacja/dla-dewelopera">Przejdź do dokumentacji deweloperskiej</a></p>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>3. Rozwój systemu</summary>
				<div class="tipi-doc-body">
					<p>Roadmap i historia wersji pokazują, co zostało już dostarczone, jaki jest aktualny baseline oraz które obszary są planowane jako kolejne.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>wersja 3.2.0 dostarcza Accessible Foundation pod WCAG 2.2 A/AA: motyw, panel i Content Builder,</li>
							<li>wersja 3.1.0 domknęła tor Breaking Data &amp; Panel oraz instalator dla czystych wdrożeń,</li>
							<li>wersja 3.0.0 wprowadziła runtime PHP 8.4 i Composer-only autoload,</li>
							<li>linie 2.9.x i 2.8.x uporządkowały front, panel oraz Content Builder,</li>
							<li>linia 2.7.x dostarczyła fundamenty produktu: SemVer, API read-only, webhooks, backup i builder.</li>
						</ul>
					</div>
					<p><a href="/dokumentacja/roadmap">Zobacz roadmap</a> albo <a href="/dokumentacja/historia-wersji">historię wersji</a>.</p>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>4. Jak korzystać z dokumentacji</summary>
				<div class="tipi-doc-body">
					<p>Zaczynaj od roli, w której pracujesz. Redaktor powinien wejść w instrukcje użytkownika, deweloper w część techniczną, a osoba planująca wdrożenie w roadmapę i historię wersji.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>dla prostych prac redakcyjnych używaj instrukcji krok po kroku,</li>
							<li>dla zmian w kodzie sprawdzaj najpierw granicę core/local,</li>
							<li>dla aktualizacji wersji korzystaj z dokumentów UPGRADE i checklist smoke testów,</li>
							<li>dla nowych funkcji sprawdzaj, czy istnieje już wzorzec w module core albo local.</li>
						</ul>
					</div>
				</div>
			</details>
		</div>

		<aside class="col-lg-4 tipi-doc-sidebar">
			<div class="tipi-doc-aside">
				<h2>Źródła kanoniczne</h2>
				<ul>
					<li><a href="/llms.txt">llms.txt</a></li>
					<li><a href="/llms-full.txt">llms-full.txt</a></li>
					<li><a href="/en">English summary</a></li>
					<li><a href="/faq">FAQ produktu</a></li>
				</ul>
			</div>

			<div class="tipi-doc-aside">
				<h2>Szybki wybór</h2>
				<ul>
					<li><a href="/dokumentacja/dla-uzytkownika">Instrukcje panelu</a></li>
					<li><a href="/dokumentacja/dla-dewelopera">Architektura i moduły</a></li>
					<li><a href="/dokumentacja/roadmap">Plan rozwoju</a></li>
					<li><a href="/dokumentacja/historia-wersji">Zmiany w wersjach</a></li>
				</ul>
			</div>

			<div class="tipi-doc-aside">
				<h2>Meta SEO</h2>
				<p>Rekomendowany tytuł: Dokumentacja TIPIcms - instrukcje dla użytkowników i deweloperów.</p>
				<p>Rekomendowany opis: Dokumentacja TIPIcms zawiera instrukcje obsługi panelu, Content Buildera, galerii, SEO oraz materiały techniczne o API, webhookach i modułach.</p>
			</div>

			<div class="tipi-doc-aside">
				<h2>Standard treści</h2>
				<p>Strona dokumentacji ma prowadzić do konkretnych obszarów, a nie mieszać instrukcji redakcyjnych z detalami technicznymi na jednym ekranie.</p>
			</div>
		</aside>
	</div>
</div>
