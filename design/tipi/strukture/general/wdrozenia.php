<?php
global $sky;

$data = isset($text) && method_exists($text, 'getData') ? $text->getData() : [];
$pageTitle = trim((string) ($data['name_site'] ?? 'Wdrożenia TIPIcms'));
$introHtml = (string) ($data['tresc'] ?? '');
$currentVersion = defined('TIPI_VERSION') ? TIPI_VERSION : '3.2.0';
$baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
$contactUrl = $baseUrl !== '' ? $baseUrl . '/kontakt' : '/kontakt';
$framework = new Framework();
$modernizeDesignImage = static function (string $path) use ($framework, $baseUrl): string {
	return $framework->modernizeAssetUrl(($baseUrl !== '' ? $baseUrl : '') . $path);
};

$cases = [
	[
		'title' => 'Lisy Białystok',
		'type' => 'klub sportowy',
		'url' => '/wdrozenia/lisy-bialystok',
		'image' => '/design/tipi/images/tipi_lisy.png',
		'alt' => 'Panel TIPIcms wykorzystywany przy wdrożeniu sportowym',
		'lead' => 'Serwis dla organizacji sportowej, w której aktualności, mecze, drużyny, zawodnicy i galerie muszą być prowadzone regularnie z panelu.',
		'items' => [
			'aktualności i komunikaty klubowe',
			'moduły sportowe dla meczów, terminarzy i składu',
			'galerie oraz materiały z wydarzeń',
			'panel przygotowany do pracy redakcyjnej po starcie',
		],
	],
	[
		'title' => 'Anvijoga',
		'type' => 'strona usług i wydarzeń',
		'url' => '/wdrozenia/anvijoga',
		'image' => '/design/tipi/images/tipi_anvijoga.png',
		'alt' => 'Zarządzanie treścią w panelu TIPIcms dla strony usługowej',
		'lead' => 'Wdrożenie dla marki zajęć i warsztatów, gdzie ważne są czytelna oferta, aktualne wydarzenia, zapisy oraz szybka edycja treści.',
		'items' => [
			'podstrony oferty i opis zajęć',
			'wydarzenia, warsztaty i terminarz',
			'formularze kontaktu lub zapisu',
			'galerie oraz relacje z aktywności',
		],
	],
	[
		'title' => 'Strona firmowa usługowa',
		'type' => 'scenariusz bez nazwy klienta',
		'url' => '/wdrozenia/strona-firmowa',
		'image' => '/design/tipi/images/dlakogojesttipicms.png',
		'alt' => 'Scenariusz strony firmowej usługowej na TIPIcms',
		'lead' => 'Typowe wdrożenie dla małej i średniej firmy usługowej: wizytówka, oferta, aktualności i kontakt, bez publikowania nazwy klienta.',
		'items' => [
			'strona główna, oferta i dane kontaktowe',
			'aktualności albo komunikaty firmowe',
			'formularz i podstawy SEO',
			'panel do samodzielnej edycji po szkoleniu',
		],
	],
];

foreach ($cases as &$case) {
	if (!empty($case['image'])) {
		$case['image'] = $modernizeDesignImage((string) $case['image']);
	}
}
unset($case);
?>

<div class="tipi-doc-page tipi-implementations-page">
	<header class="tipi-doc-hero">
		<span class="tipi-doc-eyebrow">Przykłady realizacji</span>
		<h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
		<p class="tipi-doc-lead">TIPIcms sprawdza się tam, gdzie strona ma być regularnie aktualizowana, rozwijana etapami i dopasowana do konkretnego sposobu pracy klienta.</p>
		<div class="tipi-doc-meta">
			<span>TIPIcms <?php echo htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8'); ?></span>
			<span>case studies</span>
			<span>dedykowane moduły</span>
			<span>panel po wdrożeniu</span>
		</div>
		<nav class="tipi-doc-nav" aria-label="Prezentacja TIPIcms">
			<a href="/">Strona główna</a>
			<a href="/mozliwosci">Możliwości</a>
			<a href="/content-builder">Content Builder</a>
			<a class="active" aria-current="page" href="/wdrozenia">Wdrożenia</a>
			<a href="/dokumentacja">Dokumentacja</a>
			<a href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Kontakt</a>
		</nav>
		<?php if ($introHtml !== '') { ?><div class="tipi-doc-intro"><?php echo Wind::popTresc($introHtml); ?></div><?php } ?>
	</header>

	<div class="row tipi-doc-main-row">
		<div class="col-lg-8">
			<details class="tipi-doc-accordion" open>
				<summary>1. Co pokazujemy w case studies</summary>
				<div class="tipi-doc-body">
					<p>Wdrożenia TIPIcms pokazujemy od strony praktycznej: jaki był cel projektu, jakie funkcje były potrzebne, jak wygląda codzienna praca w panelu i co warto przygotować przed podobnym startem.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>opis klienta i potrzeby przed wdrożeniem,</li>
							<li>cele projektu oraz zakres pierwszej wersji strony,</li>
							<li>zastosowane moduły, widoki i elementy panelu,</li>
							<li>efekt organizacyjny: prostsza publikacja i mniej pracy technicznej przy zwykłych aktualizacjach,</li>
							<li>lista screenów potrzebnych do uzupełnienia strony po publikacji.</li>
						</ul>
					</div>
				</div>
			</details>

			<?php foreach ($cases as $index => $case) { ?>
			<details class="tipi-doc-accordion" open>
				<summary><?php echo ($index + 2) . '. ' . htmlspecialchars($case['title'], ENT_QUOTES, 'UTF-8'); ?></summary>
				<div class="tipi-doc-body">
					<figure class="tipi-capability-screen">
						<img loading="lazy" src="<?php echo htmlspecialchars($case['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($case['alt'], ENT_QUOTES, 'UTF-8'); ?>">
						<figcaption><?php echo htmlspecialchars($case['type'], ENT_QUOTES, 'UTF-8'); ?></figcaption>
					</figure>
					<p><?php echo htmlspecialchars($case['lead'], ENT_QUOTES, 'UTF-8'); ?></p>
					<div class="tipi-doc-card">
						<ul>
							<?php foreach ($case['items'] as $item) { ?>
							<li><?php echo htmlspecialchars($item, ENT_QUOTES, 'UTF-8'); ?></li>
							<?php } ?>
						</ul>
					</div>
					<p><a href="<?php echo htmlspecialchars($case['url'], ENT_QUOTES, 'UTF-8'); ?>">Zobacz case study: <?php echo htmlspecialchars($case['title'], ENT_QUOTES, 'UTF-8'); ?></a></p>
				</div>
			</details>
			<?php } ?>

			<details class="tipi-doc-accordion">
				<summary>5. Jak wygląda podobne wdrożenie</summary>
				<div class="tipi-doc-body">
					<p>Najpierw ustalamy, jakie treści i funkcje są potrzebne na start, a które mogą wejść później. Dopiero potem dobieramy widoki, moduły, galerie, Content Builder i ewentualne integracje.</p>
					<div class="tipi-doc-card">
						<ol>
							<li>Ustalenie celu strony, struktury menu i listy typów treści.</li>
							<li>Przygotowanie widoków oraz podstawowych sekcji sprzedażowych lub informacyjnych.</li>
							<li>Dodanie modułów dedykowanych, jeżeli zwykła podstrona nie wystarcza.</li>
							<li>Wprowadzenie treści, screenów, galerii i danych SEO.</li>
							<li>Test publikacyjny, szkolenie z panelu i uruchomienie strony.</li>
						</ol>
					</div>
					<p><a href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Zapytaj o podobne wdrożenie</a>.</p>
				</div>
			</details>
		</div>

		<aside class="col-lg-4 tipi-doc-sidebar">
			<div class="tipi-doc-aside">
				<h2>Wdrożenia na start</h2>
				<nav class="tipi-version-nav" aria-label="Lista wdrożeń TIPIcms">
					<a href="/wdrozenia/lisy-bialystok"><strong>Lisy Białystok</strong><span>klub sportowy</span></a>
					<a href="/wdrozenia/anvijoga"><strong>Anvijoga</strong><span>zajęcia i warsztaty</span></a>
					<a href="/wdrozenia/strona-firmowa"><strong>Strona firmowa</strong><span>scenariusz usługowy</span></a>
				</nav>
			</div>

			<div class="tipi-doc-aside">
				<h2>Dla kogo</h2>
				<ul>
					<li>firmy usługowe z ofertą i aktualnościami,</li>
					<li>kluby oraz organizacje publikujące wydarzenia,</li>
					<li>projekty potrzebujące galerii i case studies,</li>
					<li>serwisy rozwijane etapami o dedykowane moduły.</li>
				</ul>
			</div>

			<div class="tipi-doc-aside">
				<h2>Meta SEO</h2>
				<p>Rekomendowany tytuł: Wdrożenia TIPIcms - przykłady stron i serwisów.</p>
				<p>Rekomendowany opis: Poznaj przykładowe wdrożenia TIPIcms dla firm, klubów i organizacji. Zobacz wykorzystane moduły, panel oraz efekty realizacji.</p>
			</div>

			<div class="tipi-doc-aside">
				<h2>Zapytaj o wdrożenie</h2>
				<p>Najlepiej zacząć od krótkiej listy potrzebnych podstron, typów treści i funkcji, które mają usprawnić codzienną pracę po starcie.</p>
				<p><a class="btn btn-common" href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Skontaktuj się</a></p>
			</div>
		</aside>
	</div>
</div>
