<?php
global $sky;

$data = isset($text) && method_exists($text, 'getData') ? $text->getData() : [];
$pageTitle = trim((string) ($data['name_site'] ?? 'Strona firmowa usługowa'));
$introHtml = (string) ($data['tresc'] ?? '');
$currentVersion = defined('TIPI_VERSION') ? TIPI_VERSION : '3.2.0';
$baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
$contactUrl = $baseUrl !== '' ? $baseUrl . '/kontakt' : '/kontakt';
$framework = new Framework();
$caseImage = $framework->modernizeAssetUrl(($baseUrl !== '' ? $baseUrl : '') . '/design/tipi/images/dlakogojesttipicms.png');
?>

<div class="tipi-doc-page tipi-case-study-page">
	<header class="tipi-doc-hero">
		<span class="tipi-doc-eyebrow">Scenariusz bez nazwy klienta</span>
		<h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
		<p class="tipi-doc-lead">Typowe wdrożenie TIPIcms dla małej i średniej firmy usługowej: wizytówka, oferta, aktualności i kontakt, z panelem do samodzielnej edycji po szkoleniu.</p>
		<div class="tipi-doc-meta">
			<span>TIPIcms <?php echo htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8'); ?></span>
			<span>strona firmowa</span>
			<span>oferta i aktualności</span>
			<span>NDA / bez nazwy</span>
		</div>
		<nav class="tipi-doc-nav" aria-label="Wdrożenia TIPIcms">
			<a href="/wdrozenia">Wdrożenia</a>
			<a href="/wdrozenia/lisy-bialystok">Lisy Białystok</a>
			<a href="/wdrozenia/anvijoga">Anvijoga</a>
			<a class="active" aria-current="page" href="/wdrozenia/strona-firmowa">Strona firmowa</a>
			<a href="/cms-dla-strony-firmowej">Landing firmowy</a>
			<a href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Kontakt</a>
		</nav>
		<?php if ($introHtml !== '') { ?><div class="tipi-doc-intro"><?php echo Wind::popTresc($introHtml); ?></div><?php } ?>
	</header>

	<div class="row tipi-doc-main-row">
		<div class="col-lg-8">
			<details class="tipi-doc-accordion" open>
				<summary>1. Kontekst bez publikowania marki</summary>
				<div class="tipi-doc-body">
					<figure class="tipi-capability-screen">
						<img loading="lazy" src="<?php echo htmlspecialchars($caseImage, ENT_QUOTES, 'UTF-8'); ?>" alt="Scenariusz strony firmowej usługowej prowadzonej w TIPIcms">
						<figcaption>Strona firmowa: oferta, aktualności i kontakt z panelu CMS.</figcaption>
					</figure>
					<p>Nie każdy klient zgadza się na publiczne case study z logo. Ten scenariusz opisuje powtarzalny zakres, który wdrażamy dla firm usługowych: warsztat, gabinet, biuro, instalator, kancelaria albo lokalna marka B2B.</p>
					<p>Cel pierwszej wersji jest prosty: strona, którą da się znaleźć, zrozumieć i zaktualizować, plus formularz zamiast samej wizytówki w social media.</p>
				</div>
			</details>

			<details class="tipi-doc-accordion" open>
				<summary>2. Zakres na start</summary>
				<div class="tipi-doc-body">
					<div class="tipi-doc-card">
						<ul>
							<li>strona główna z jasną ofertą i wezwaniem do kontaktu,</li>
							<li>2–6 podstron usług albo obszarów działania,</li>
							<li>aktualności albo komunikaty, jeśli firma coś publikuje,</li>
							<li>dane kontaktowe, mapa albo dojazd, formularz briefu,</li>
							<li>podstawy SEO: tytuły, opisy, canonical, Open Graph.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>3. Czego nie dokładamy na siłę</summary>
				<div class="tipi-doc-body">
					<p>W tym scenariuszu nie ma sklepu, marketplace wtyczek ani wielojęzyczności out of the box. Jeśli później potrzebny jest blog ekspercki albo landing kampanii, wchodzi Content Builder, a nie stos dodatków.</p>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>4. Efekt organizacyjny</summary>
				<div class="tipi-doc-body">
					<p>Po szkoleniu właściciel albo biuro zmienia godziny, cennik i ogłoszenia samodzielnie. Opieka abonamentowa trzyma hosting, backup i poprawki. Realizacja jednorazowa zostawia utrzymanie po stronie klienta.</p>
					<p><a href="/cms-dla-strony-firmowej">Zobacz landing CMS dla strony firmowej</a> albo <a href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">poproś o wycenę podobnego zakresu</a>.</p>
				</div>
			</details>
		</div>

		<aside class="col-lg-4 tipi-doc-sidebar">
			<div class="tipi-doc-aside">
				<h2>Powiązane</h2>
				<nav class="tipi-version-nav" aria-label="Powiązane strony">
					<a href="/cms-dla-strony-firmowej"><strong>CMS dla firmy</strong><span>landing sprzedażowy</span></a>
					<a href="/ile-kosztuje-strona-internetowa"><strong>Koszt strony</strong><span>widełki 2026</span></a>
					<a href="/wdrozenia/anvijoga"><strong>Anvijoga</strong><span>usługi i wydarzenia</span></a>
				</nav>
			</div>
			<div class="tipi-doc-aside">
				<h2>Zapytaj o podobny zakres</h2>
				<p>W briefie wystarczy: branża, liczba podstron, czy jest stara strona i model abonament/jednorazowo.</p>
				<p><a class="btn btn-common" href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Kontakt</a></p>
			</div>
		</aside>
	</div>
</div>
