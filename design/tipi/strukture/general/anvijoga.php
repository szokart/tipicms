<?php
global $sky;

$data = isset($text) && method_exists($text, 'getData') ? $text->getData() : [];
$pageTitle = trim((string) ($data['name_site'] ?? 'Wdrożenie Anvijoga'));
$introHtml = (string) ($data['tresc'] ?? '');
$currentVersion = defined('TIPI_VERSION') ? TIPI_VERSION : '3.2.0';
$baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
$contactUrl = $baseUrl !== '' ? $baseUrl . '/kontakt' : '/kontakt';
$framework = new Framework();
$caseImage = $framework->modernizeAssetUrl(($baseUrl !== '' ? $baseUrl : '') . '/design/tipi/images/tipi_anvijoga.png');
?>

<div class="tipi-doc-page tipi-case-study-page">
	<header class="tipi-doc-hero">
		<span class="tipi-doc-eyebrow">Case study usługowe</span>
		<h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
		<p class="tipi-doc-lead">Strona zajęć i warsztatów na TIPIcms: oferta, wydarzenia, zapisy, galerie oraz panel, który pozwala szybko aktualizować treści bez pracy w kodzie.</p>
		<div class="tipi-doc-meta">
			<span>TIPIcms <?php echo htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8'); ?></span>
			<span>strona usługowa</span>
			<span>warsztaty i wydarzenia</span>
			<span>formularze i galerie</span>
		</div>
		<nav class="tipi-doc-nav" aria-label="Wdrożenia TIPIcms">
			<a href="/wdrozenia">Wdrożenia</a>
			<a href="/wdrozenia/lisy-bialystok">Lisy Białystok</a>
			<a class="active" aria-current="page" href="/wdrozenia/anvijoga">Anvijoga</a>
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
						<img loading="lazy" src="<?php echo htmlspecialchars($caseImage, ENT_QUOTES, 'UTF-8'); ?>" alt="Panel TIPIcms wykorzystywany do publikacji treści strony Anvijoga">
						<figcaption>Zaplecze do prowadzenia oferty, wydarzeń, aktualności i galerii.</figcaption>
					</figure>
					<p>Anvijoga to wdrożenie dla marki usługowej, w której strona ma wspierać zapisy, prezentować zajęcia i porządkować informacje o warsztatach. Treści muszą być łatwe do zmiany, bo oferta i wydarzenia mogą zmieniać się częściej niż klasyczne podstrony firmowe.</p>
					<p>W takim projekcie ważne jest połączenie spokojnej, czytelnej komunikacji frontu z panelem, który pozwala aktualizować harmonogram, opisy i materiały wizualne bez angażowania programisty przy każdej korekcie.</p>
				</div>
			</details>

			<details class="tipi-doc-accordion" open>
				<summary>2. Cele projektu</summary>
				<div class="tipi-doc-body">
					<div class="tipi-doc-card">
						<ul>
							<li>przedstawić ofertę zajęć i warsztatów w czytelnej strukturze,</li>
							<li>ułatwić publikację aktualnych wydarzeń oraz zapisów,</li>
							<li>połączyć podstrony informacyjne z galeriami i relacjami,</li>
							<li>zapewnić szybką edycję opisów, terminów i CTA,</li>
							<li>zostawić miejsce na dalszy rozwój formularzy albo modułów wydarzeń.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>3. Zastosowane rozwiązania</summary>
				<div class="tipi-doc-body">
					<p>Wdrożenie wykorzystuje TIPIcms jako zaplecze do prowadzenia strony usługowej, gdzie najważniejsze są aktualne informacje, jasne przejście do kontaktu oraz możliwość rozwoju o funkcje dopasowane do organizacji warsztatów.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>podstrony oferty prowadzone z panelu,</li>
							<li>aktualności lub wydarzenia dla bieżącej komunikacji,</li>
							<li>CTA i formularze prowadzące do kontaktu albo zapisu,</li>
							<li>galerie zdjęć oraz materiały z wydarzeń,</li>
							<li>ustawienia SEO dla najważniejszych podstron,</li>
							<li>możliwość rozbudowy o terminarz, zapisy i pola dedykowane.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>4. Efekt wdrożenia</summary>
				<div class="tipi-doc-body">
					<p>Strona może pracować jako praktyczne centrum informacji o zajęciach, warsztatach i kontaktach. Osoba prowadząca serwis może aktualizować treści w panelu, a kolejne funkcje mogą być dodawane wtedy, kiedy pojawi się realna potrzeba.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>czytelniejsza prezentacja oferty i wydarzeń,</li>
							<li>szybsza aktualizacja terminów oraz opisów,</li>
							<li>łatwiejsze prowadzenie galerii i relacji,</li>
							<li>fundament pod dalsze formularze, zapisy i moduły.</li>
						</ul>
					</div>
					<p><a href="https://anvijoga.pl/" rel="noopener" target="_blank">Zobacz stronę AnviJoga.pl</a>.</p>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>5. Materiały do uzupełnienia</summary>
				<div class="tipi-doc-body">
					<p>Case study warto domknąć screenami pokazującymi rzeczywistą stronę oraz pracę w panelu. Materiały powinny być przygotowane osobno dla desktopu i mobile.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>strona główna desktop,</li>
							<li>strona główna mobile,</li>
							<li>oferta zajęć,</li>
							<li>warsztat albo wydarzenie,</li>
							<li>terminarz albo kalendarz,</li>
							<li>formularz zapisu,</li>
							<li>edycja wydarzenia w panelu,</li>
							<li>galeria wydarzenia.</li>
						</ul>
					</div>
				</div>
			</details>
		</div>

		<aside class="col-lg-4 tipi-doc-sidebar">
			<div class="tipi-doc-aside">
				<h2>Zakres</h2>
				<ul>
					<li>strona oferty zajęć,</li>
					<li>warsztaty i wydarzenia,</li>
					<li>formularze kontaktu lub zapisu,</li>
					<li>galerie i relacje,</li>
					<li>panel do aktualizacji treści.</li>
				</ul>
			</div>

			<div class="tipi-doc-aside">
				<h2>Najważniejsza korzyść</h2>
				<p>Właściciel strony może szybko aktualizować ofertę, terminy, zapisy i materiały, bez przebudowywania strony przy każdej zmianie w harmonogramie.</p>
			</div>

			<div class="tipi-doc-aside">
				<h2>Podobne projekty</h2>
				<p>Ten model pasuje do szkół, instruktorów, gabinetów, organizatorów warsztatów i lokalnych marek usługowych z cykliczną ofertą.</p>
			</div>

			<div class="tipi-doc-aside">
				<h2>CTA</h2>
				<p><a class="btn btn-common" href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Zapytaj o podobne wdrożenie</a></p>
			</div>
		</aside>
	</div>
</div>
