<?php
global $sky;

$data = isset($text) && method_exists($text, 'getData') ? $text->getData() : [];
$pageTitle = trim((string) ($data['name_site'] ?? 'Wdrożenie Lisy Białystok'));
$introHtml = (string) ($data['tresc'] ?? '');
$currentVersion = defined('TIPI_VERSION') ? TIPI_VERSION : '3.2.0';
$baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
$contactUrl = $baseUrl !== '' ? $baseUrl . '/kontakt' : '/kontakt';
$framework = new Framework();
$caseImage = $framework->modernizeAssetUrl(($baseUrl !== '' ? $baseUrl : '') . '/design/tipi/images/tipi_lisy.png');
?>

<div class="tipi-doc-page tipi-case-study-page">
	<header class="tipi-doc-hero">
		<span class="tipi-doc-eyebrow">Case study sportowe</span>
		<h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
		<p class="tipi-doc-lead">Strona klubu sportowego na TIPIcms: aktualności, mecze, drużyny, zawodnicy, galerie i panel przygotowany do regularnej pracy redakcyjnej.</p>
		<div class="tipi-doc-meta">
			<span>TIPIcms <?php echo htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8'); ?></span>
			<span>klub sportowy</span>
			<span>moduły dedykowane</span>
			<span>aktualności i galerie</span>
		</div>
		<nav class="tipi-doc-nav" aria-label="Wdrożenia TIPIcms">
			<a href="/wdrozenia">Wdrożenia</a>
			<a class="active" aria-current="page" href="/wdrozenia/lisy-bialystok">Lisy Białystok</a>
			<a href="/wdrozenia/anvijoga">Anvijoga</a>
			<a href="/wdrozenia/strona-firmowa">Strona firmowa</a>
			<a href="/mozliwosci">Możliwości</a>
			<a href="/content-builder">Content Builder</a>
			<a href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Kontakt</a>
		</nav>
		<?php if ($introHtml !== '') { ?><div class="tipi-doc-intro"><?php echo Wind::popTresc($introHtml); ?></div><?php } ?>
	</header>

	<div class="row tipi-doc-main-row">
		<div class="col-lg-8">
			<details class="tipi-doc-accordion" open>
				<summary>1. Klient i kontekst</summary>
				<div class="tipi-doc-body">
					<figure class="tipi-capability-screen">
						<img loading="lazy" src="<?php echo htmlspecialchars($caseImage, ENT_QUOTES, 'UTF-8'); ?>" alt="Dashboard panelu TIPIcms jako zaplecze wdrożenia Lisy Białystok">
						<figcaption>Zaplecze do prowadzenia treści, aktualności i modułów sportowych.</figcaption>
					</figure>
					<p>Lisy Białystok to wdrożenie dla organizacji sportowej, która potrzebuje strony żyjącej rytmem sezonu. Serwis musi obsługiwać komunikaty, informacje o drużynie, mecze, galerie i treści publikowane przed oraz po wydarzeniach.</p>
					<p>Najważniejsza potrzeba nie polega na jednorazowym postawieniu wizytówki, tylko na przygotowaniu panelu, który ułatwia szybką aktualizację danych w trakcie sezonu.</p>
				</div>
			</details>

			<details class="tipi-doc-accordion" open>
				<summary>2. Cele projektu</summary>
				<div class="tipi-doc-body">
					<div class="tipi-doc-card">
						<ul>
							<li>uporządkować informacje o klubie, drużynach, meczach i zawodnikach,</li>
							<li>ułatwić publikację aktualności oraz relacji z wydarzeń,</li>
							<li>przygotować strukturę pod galerie i materiały sezonowe,</li>
							<li>ograniczyć ręczną edycję kodu przy zwykłych aktualizacjach,</li>
							<li>zostawić miejsce na dalszy rozwój modułów sportowych.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>3. Zastosowane rozwiązania</summary>
				<div class="tipi-doc-body">
					<p>Wdrożenie łączy standardowe funkcje TIPIcms z obszarami dopasowanymi do klubu sportowego. Aktualności i galerie pracują jako zaplecze komunikacji, a dedykowane moduły porządkują dane, które w zwykłym edytorze szybko stałyby się trudne do utrzymania.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>moduł aktualności dla komunikatów klubowych i relacji,</li>
							<li>galerie zdjęć przypisywane do wydarzeń i publikacji,</li>
							<li>struktura pod mecze, terminarz, składy i zawodników,</li>
							<li>podstrony informacyjne prowadzone z panelu,</li>
							<li>SEO dla kluczowych podstron i artykułów,</li>
							<li>możliwość rozbudowy o kolejne pola i widoki sezonowe.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>4. Efekt wdrożenia</summary>
				<div class="tipi-doc-body">
					<p>Strona staje się miejscem bieżącej komunikacji klubu, a nie tylko statyczną informacją kontaktową. Redakcja może publikować treści związane z sezonem, a rozwój systemu może iść w stronę kolejnych modułów bez przepisywania całego serwisu.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>szybsza publikacja informacji przed i po meczach,</li>
							<li>czytelniejszy podział treści dla kibiców, zawodników i partnerów,</li>
							<li>panel przygotowany do pracy przez osoby nietechniczne,</li>
							<li>podstawa pod dalsze funkcje sportowe i sezonowe.</li>
						</ul>
					</div>
					<p><a href="https://lisybialystok.pl/" rel="noopener" target="_blank">Zobacz stronę LisyBialystok.pl</a>.</p>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>5. Materiały do uzupełnienia</summary>
				<div class="tipi-doc-body">
					<p>Po przygotowaniu finalnych zrzutów ekranu warto dopiąć case study materiałami wizualnymi. Screeny powinny pokazywać realny serwis oraz panel bez danych prywatnych.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>strona główna desktop,</li>
							<li>strona główna mobile,</li>
							<li>widok aktualności,</li>
							<li>kalendarz albo mecze,</li>
							<li>drużyny i zawodnicy,</li>
							<li>galerie,</li>
							<li>panel wpisów,</li>
							<li>moduły sportowe w panelu.</li>
						</ul>
					</div>
				</div>
			</details>
		</div>

		<aside class="col-lg-4 tipi-doc-sidebar">
			<div class="tipi-doc-aside">
				<h2>Zakres</h2>
				<ul>
					<li>strona informacyjna klubu,</li>
					<li>aktualności i relacje,</li>
					<li>galerie,</li>
					<li>moduły sportowe,</li>
					<li>panel dla redakcji.</li>
				</ul>
			</div>

			<div class="tipi-doc-aside">
				<h2>Najważniejsza korzyść</h2>
				<p>Klub może prowadzić komunikację sezonową z jednego panelu, a dedykowane dane sportowe nie muszą być utrzymywane jako przypadkowy tekst na podstronach.</p>
			</div>

			<div class="tipi-doc-aside">
				<h2>Podobne projekty</h2>
				<p>Ten model sprawdza się przy klubach, akademiach, wydarzeniach cyklicznych i organizacjach, które regularnie publikują wyniki, relacje oraz galerie.</p>
			</div>

			<div class="tipi-doc-aside">
				<h2>CTA</h2>
				<p><a class="btn btn-common" href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Zapytaj o podobne wdrożenie</a></p>
			</div>
		</aside>
	</div>
</div>
