<?php
global $sky;

$data = isset($text) && method_exists($text, 'getData') ? $text->getData() : [];
$pageTitle = trim((string) ($data['name_site'] ?? 'Możliwości TIPIcms'));
$introHtml = (string) ($data['tresc'] ?? '');
$currentVersion = defined('TIPI_VERSION') ? TIPI_VERSION : '3.2.0';
$baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
$contactUrl = $baseUrl !== '' ? $baseUrl . '/kontakt' : '/kontakt';
$framework = new Framework();
$modernizeDesignImage = static function (string $path) use ($framework, $baseUrl): string {
    return $framework->modernizeAssetUrl(($baseUrl !== '' ? $baseUrl : '') . $path);
};

$faqItems = [
	[
		'question' => 'Czy TIPIcms ma sklep internetowy?',
		'answer' => 'Nie. Rdzeń TIPIcms nie jest platformą e-commerce. Sklep to osobna oferta Septsite, a nie funkcja CMS-a.',
	],
	[
		'question' => 'Czy mogę dokładac wtyczki jak w WordPressie?',
		'answer' => 'Nie ma marketplace wtyczek. Funkcje wykraczające poza standard dokładamy jako dedykowane moduły w ramach wdrożenia.',
	],
	[
		'question' => 'Czy TIPIcms jest wielojęzyczny out of the box?',
		'answer' => 'Nie. Publiczna linia produktu jest prowadzona po polsku. Wielojęzyczność nie jest dostarczana jako gotowa funkcja rdzenia.',
	],
	[
		'question' => 'Czy TIPIcms to TypiCMS?',
		'answer' => 'Nie. TIPIcms to niezależny polski CMS SzokArt. TypiCMS to osobny projekt na Laravelu (typicms.org).',
	],
];
$faqSchema = class_exists('Seo', false) ? Seo::faqPageJsonLd($faqItems) : null;

$capabilities = [
	[
		'id' => 'zarzadzanie-stronami',
		'title' => 'Zarządzanie stronami',
		'image' => '/design/tipi/images/mozliwosci/strony.png',
		'alt' => 'Panel TIPIcms z widokiem zarządzania treścią',
		'lead' => 'TIPIcms pozwala uporządkować strukturę strony i prowadzić ją bez pracy na przypadkowych plikach. Redaktor zarządza podstronami z panelu, ustawia ich widoczność, kolejność, adres URL i podstawowe dane publikacyjne.',
		'description' => 'To dobry model dla firm, które chcą rozwijać serwis etapami: najpierw strona główna i oferta, później kolejne podstrony, sekcje kampanii, dokumentacja albo case studies.',
		'items' => [
			'dodawanie i edycja podstron z panelu administracyjnego,',
			'ustawianie widoczności w menu oraz kolejności pozycji,',
			'obsługa stron specjalnych typu other przez dedykowane widoki,',
			'kontrola statusu publikacji i adresu URL,',
			'możliwość łączenia klasycznej treści z Content Builderem,',
			'czytelna struktura dla większych serwisów i podstron kampanii.',
		],
		'link' => '/dokumentacja/dla-uzytkownika',
		'linkLabel' => 'Zobacz instrukcję edycji podstron',
	],
	[
		'id' => 'aktualnosci',
		'title' => 'Aktualności i artykuły',
		'image' => '/design/tipi/images/mozliwosci/artykuly.png',
		'alt' => 'Lista aktualności w panelu TIPIcms',
		'lead' => 'Moduł aktualności pomaga regularnie publikować wpisy, komunikaty, poradniki i materiały SEO. Każdy artykuł może mieć datę publikacji, dział, zdjęcie główne, status oraz własne ustawienia meta.',
		'description' => 'Dzięki temu strona nie jest jednorazową wizytówką, tylko miejscem, które można aktualizować i rozwijać pod widoczność w Google oraz bieżącą komunikację z klientami.',
		'items' => [
			'publikowanie aktualności, poradników i wpisów firmowych,',
			'przypisywanie działów, dat i zdjęć głównych,',
			'łączenie artykułów z galeriami zdjęć,',
			'ustawianie statusu szkicu lub publikacji,',
			'edycja meta title, meta description i przyjaznego adresu,',
			'możliwość budowania wpisów w Content Builderze, jeżeli jest włączony.',
		],
		'link' => '/dokumentacja/dla-uzytkownika',
		'linkLabel' => 'Zobacz instrukcję publikowania aktualności',
	],
	[
		'id' => 'galerie',
		'title' => 'Galerie',
		'image' => '/design/tipi/images/mozliwosci/galerie.png',
		'alt' => 'Najważniejsze możliwości TIPIcms pokazane jako panel funkcji',
		'lead' => 'Galerie w TIPIcms porządkują zdjęcia w albumy tematyczne, które mogą wspierać ofertę, relacje z wydarzeń, wdrożenia i dokumentację produktu. Dobrze opisane zdjęcia pomagają także w dostępności i SEO.',
		'description' => 'Albumy sprawdzają się zarówno na stronach firmowych, jak i w projektach wymagających częstych publikacji zdjęć: klubach sportowych, wydarzeniach, usługach lokalnych i portfolio.',
		'items' => [
			'tworzenie albumów tematycznych zamiast jednej wspólnej galerii,',
			'dodawanie tytułów, opisów i tekstów alternatywnych,',
			'sortowanie kolejności zdjęć w albumie,',
			'wykorzystanie galerii przy artykułach i case studies,',
			'przygotowanie miniatur do list i podglądów,',
			'możliwość rozbudowy widoku galerii pod konkretne wdrożenie.',
		],
		'link' => '/dokumentacja/dla-uzytkownika',
		'linkLabel' => 'Zobacz zasady pracy z galeriami',
	],
	[
		'id' => 'uzytkownicy',
		'title' => 'Użytkownicy i uprawnienia',
		'image' => '/design/tipi/images/mozliwosci/uprawnienia.png',
		'alt' => 'Zarządzanie użytkownikami w panelu TIPIcms',
		'lead' => 'Panel może obsługiwać więcej niż jedną osobę pracującą nad stroną. Administrator, redaktor i opiekun treści mogą mieć różne zadania, a zakres dostępu można dopasować do konkretnego wdrożenia.',
		'description' => 'To ważne przy stronach, które po starcie mają być utrzymywane przez zespół, klienta i opiekuna technicznego bez przekazywania jednego wspólnego konta.',
		'items' => [
			'zakładanie osobnych kont dla osób pracujących w panelu,',
			'rozdzielenie odpowiedzialności administratora i redaktora,',
			'bezpieczniejsza praca bez współdzielenia loginów,',
			'możliwość ograniczania dostępu do wybranych obszarów,',
			'czytelniejsza opieka nad treścią po wdrożeniu,',
			'podstawa do dalszego rozwoju ról w większych projektach.',
		],
		'link' => '/dokumentacja/dla-uzytkownika',
		'linkLabel' => 'Zobacz instrukcje dla użytkowników panelu',
	],
	[
		'id' => 'content-builder',
		'title' => 'Content Builder',
		'image' => '/design/tipi/images/mozliwosci/bulider.png',
		'alt' => 'Widok panelu TIPIcms przygotowany pod pracę z treścią',
		'lead' => 'Content Builder pozwala składać podstrony z gotowych sekcji bez pisania kodu. Redaktor może pracować na blokach takich jak Hero, tekst z obrazem, karty, CTA, FAQ albo embed.',
		'description' => 'Największa wartość buildera pojawia się przy stronach ofertowych i landing page, gdzie zwykły edytor tekstu jest zbyt ograniczony, a ręczne zmiany w kodzie byłyby zbyt wolne.',
		'items' => [
			'budowanie podstron z gotowych sekcji i presetów,',
			'zmiana kolejności bloków oraz układu treści,',
			'edycja nagłówków, opisów, przycisków, mediów i FAQ,',
			'podgląd przed publikacją,',
			'wersje robocze, publikacja i możliwość cofnięcia zmian,',
			'rozszerzanie o bloki dopasowane do konkretnego projektu.',
		],
		'link' => '/content-builder',
		'linkLabel' => 'Przejdź do strony Content Buildera',
	],
	[
		'id' => 'seo',
		'title' => 'SEO i publikacja',
		'image' => '/design/tipi/images/mozliwosci/seo.png',
		'alt' => 'Możliwości publikacji i SEO w TIPIcms',
		'lead' => 'TIPIcms daje redaktorowi kontrolę nad podstawowymi elementami publikacji: adresem URL, tytułem strony, opisem meta, statusem oraz strukturą treści. To fundament widoczności i porządku przy przebudowie serwisu.',
		'description' => 'System wspiera techniczne podstawy SEO, ale nie zastępuje dobrej strategii treści. Najlepszy efekt daje połączenie poprawnej struktury, regularnych publikacji i sensownie zaplanowanych podstron.',
		'items' => [
			'edycja przyjaznych adresów URL bez polskich znaków,',
			'uzupełnianie meta title i meta description,',
			'kontrola nagłówków oraz logicznej struktury treści,',
			'obsługa Open Graph, sitemap i robots.txt w ramach wdrożenia,',
			'oddzielenie szkicu od opublikowanej wersji,',
			'przygotowanie listy przekierowań 301 przy zmianach adresów.',
		],
		'link' => '/dokumentacja/dla-uzytkownika',
		'linkLabel' => 'Zobacz checklistę publikacji',
	],
	[
		'id' => 'integracje',
		'title' => 'Integracje',
		'image' => '/design/tipi/images/mozliwosci/integracje.png',
		'alt' => 'Logo TIPIcms jako symbol integracji systemu',
		'lead' => 'TIPIcms może być rozwijany o integracje potrzebne w konkretnym projekcie: od prostych formularzy i osadzeń po API, webhooki i wymianę danych z modułami zewnętrznymi.',
		'description' => 'Zakres integracji ustala się na etapie wdrożenia. Dzięki temu podstawowa strona pozostaje lekka, a dodatkowe połączenia powstają wtedy, gdy są realnie potrzebne.',
		'items' => [
			'formularze kontaktowe i zapytania z podstron ofertowych,',
			'osadzanie zewnętrznych materiałów, map, filmów lub formularzy,',
			'REST API dla wybranych danych systemu,',
			'webhooki reagujące na zdarzenia w systemie,',
			'możliwość połączenia z dedykowanymi modułami,',
			'rozbudowa integracji etapami bez przebudowy całej strony.',
		],
		'link' => '/dokumentacja/dla-dewelopera',
		'linkLabel' => 'Zobacz dokumentację API i webhooków',
	],
	[
		'id' => 'moduly',
		'title' => 'Dedykowane moduły',
		'image' => '/design/tipi/images/mozliwosci/moduly.png',
		'alt' => 'TIPIcms jako baza dla projektów rozwijanych modułowo',
		'lead' => 'Największą przewagą TIPIcms jest możliwość dopasowania systemu do wdrożenia. Strona może zacząć jako prosty serwis firmowy, a później otrzymać moduły wydarzeń, zapisów, zawodników, terminarzy, ofert albo katalogów.',
		'description' => 'Dedykowane moduły powstają tam, gdzie gotowy edytor treści nie wystarcza. Dzięki podziałowi na core i local funkcje klienta mogą rozwijać się bez mieszania ich z kodem wspólnym produktu.',
		'items' => [
			'moduły sportowe, wydarzeniowe, ofertowe albo katalogowe,',
			'własne pola, widoki i listy dopasowane do procesu klienta,',
			'frontowe podstrony generowane z danych modułu,',
			'panel administracyjny przygotowany pod codzienną obsługę,',
			'możliwość rozwoju funkcji po starcie projektu,',
			'oddzielenie kodu konkretnego wdrożenia od core systemu.',
		],
		'link' => '/wdrozenia',
		'linkLabel' => 'Zobacz przykładowe wdrożenia',
	],
];

foreach ($capabilities as &$capability) {
	if (!empty($capability['image'])) {
		$capability['image'] = $modernizeDesignImage((string) $capability['image']);
	}
}
unset($capability);
?>

<div class="tipi-doc-page tipi-capabilities-page">
	<header class="tipi-doc-hero">
		<span class="tipi-doc-eyebrow">Funkcje systemu</span>
		<h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
		<p class="tipi-doc-lead">TIPIcms łączy prosty panel redakcyjny, Content Builder, aktualności, galerie, SEO, integracje i dedykowane moduły w jednym lekkim systemie do rozwijania stron internetowych. Nie jest to TypiCMS (Laravel) i nie zastępuje platformy sklepowej.</p>
		<div class="tipi-doc-meta">
			<span>TIPIcms <?php echo htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8'); ?></span>
			<span>strony i treści</span>
			<span>Content Builder</span>
			<span>SEO i integracje</span>
		</div>
		<nav class="tipi-doc-nav" aria-label="Prezentacja TIPIcms">
			<a href="/">Strona główna</a>
			<a class="active" aria-current="page" href="/mozliwosci">Możliwości</a>
			<a href="/content-builder">Content Builder</a>
			<a href="/wdrozenia">Wdrożenia</a>
			<a href="/dokumentacja">Dokumentacja</a>
			<a href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Kontakt</a>
		</nav>
		<?php if ($introHtml !== '') { ?><div class="tipi-doc-intro"><?php echo Wind::popTresc($introHtml); ?></div><?php } ?>
	</header>

	<div class="row tipi-doc-main-row">
		<div class="col-lg-8">
			<?php foreach ($capabilities as $index => $capability) { ?>
			<details class="tipi-doc-accordion" id="<?php echo htmlspecialchars($capability['id'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo $index === 0 ? 'open' : ''; ?>>
				<summary><?php echo ($index + 1) . '. ' . htmlspecialchars($capability['title'], ENT_QUOTES, 'UTF-8'); ?></summary>
				<div class="tipi-doc-body">
					<figure class="tipi-capability-screen">
						<img loading="lazy" src="<?php echo htmlspecialchars($capability['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($capability['alt'], ENT_QUOTES, 'UTF-8'); ?>">
						<figcaption><?php echo htmlspecialchars($capability['alt'], ENT_QUOTES, 'UTF-8'); ?></figcaption>
					</figure>
					<p><?php echo htmlspecialchars($capability['lead'], ENT_QUOTES, 'UTF-8'); ?></p>
					<p><?php echo htmlspecialchars($capability['description'], ENT_QUOTES, 'UTF-8'); ?></p>
					<div class="tipi-doc-card">
						<ul>
							<?php foreach ($capability['items'] as $item) { ?>
							<li><?php echo htmlspecialchars($item, ENT_QUOTES, 'UTF-8'); ?></li>
							<?php } ?>
						</ul>
					</div>
					<p><a href="<?php echo htmlspecialchars($capability['link'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($capability['linkLabel'], ENT_QUOTES, 'UTF-8'); ?></a></p>
				</div>
			</details>
			<?php } ?>

			<details class="tipi-doc-accordion" id="zakres">
				<summary><?php echo (count($capabilities) + 1) . '. Jest / nie ma'; ?></summary>
				<div class="tipi-doc-body">
					<p>Żeby nie obiecywać funkcji spoza produktu: TIPIcms jest CMS-em i usługą wdrożenia strony, a nie uniwersalną platformą do wszystkiego.</p>
					<div class="tipi-table-wrap">
						<table class="tipi-table">
							<caption>Zakres TIPIcms</caption>
							<thead>
								<tr><th>Jest</th><th>Nie ma w rdzeniu</th></tr>
							</thead>
							<tbody>
								<tr><td>strony, aktualności, galerie, formularz, SEO</td><td>sklep internetowy / Magento / PrestaShop</td></tr>
								<tr><td>Content Builder z gotowych sekcji</td><td>marketplace wtyczek</td></tr>
								<tr><td>moduły dopasowane do wdrożenia (np. klub)</td><td>wielojęzyczność out of the box</td></tr>
								<tr><td>hosting i opieka w modelu abonamentowym</td><td>związek z TypiCMS (Laravel)</td></tr>
							</tbody>
						</table>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion" id="faq">
				<summary><?php echo (count($capabilities) + 2) . '. Najczęstsze pytania'; ?></summary>
				<div class="tipi-doc-body">
					<div class="tipi-faq-accordion">
						<?php foreach ($faqItems as $index => $faqItem) { ?>
						<details class="tipi-faq-item"<?php echo $index === 0 ? ' open' : ''; ?>>
							<summary><?php echo htmlspecialchars($faqItem['question'], ENT_QUOTES, 'UTF-8'); ?></summary>
							<div class="tipi-faq-answer">
								<p><?php echo htmlspecialchars($faqItem['answer'], ENT_QUOTES, 'UTF-8'); ?></p>
							</div>
						</details>
						<?php } ?>
					</div>
				</div>
			</details>
		</div>
			<div class="tipi-doc-aside">
				<h2>Obszary strony</h2>
				<nav class="tipi-version-nav" aria-label="Obszary możliwości TIPIcms">
					<?php foreach ($capabilities as $capability) { ?>
					<a href="#<?php echo htmlspecialchars($capability['id'], ENT_QUOTES, 'UTF-8'); ?>"><strong><?php echo htmlspecialchars($capability['title'], ENT_QUOTES, 'UTF-8'); ?></strong><span>funkcja</span></a>
					<?php } ?>
				</nav>
			</div>

			<div class="tipi-doc-aside">
				<h2>Dla kogo</h2>
				<p>TIPIcms sprawdza się przy stronach, które mają być regularnie aktualizowane, rozwijane etapami i utrzymywane bez ciężkiego zaplecza wtyczek.</p>
				<ul>
					<li>strony firmowe i usługowe,</li>
					<li>serwisy z aktualnościami,</li>
					<li>projekty z galeriami i wydarzeniami,</li>
					<li>wdrożenia z modułami dedykowanymi,</li>
					<li>strony wymagające prostego panelu dla klienta.</li>
				</ul>
			</div>

			<div class="tipi-doc-aside">
				<h2>Meta SEO</h2>
				<p>Rekomendowany tytuł: Możliwości TIPIcms - strony, aktualności, galerie, SEO i integracje.</p>
				<p>Rekomendowany opis: Zobacz, jakie funkcje oferuje TIPIcms: zarządzanie stronami, aktualnościami, galeriami, SEO, Content Builderem, API i modułami dedykowanymi.</p>
			</div>

			<div class="tipi-doc-aside">
				<h2>Zapytaj o wdrożenie</h2>
				<p>Jeżeli potrzebujesz strony z panelem, Content Builderem albo dedykowanym modułem, najlepiej zacząć od zakresu treści i funkcji potrzebnych na start.</p>
				<p><a class="btn btn-common" href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Skontaktuj się</a></p>
			</div>
		</aside>
	</div>
</div>
<?php if (is_array($faqSchema)) { ?>
<script type="application/ld+json"><?php echo json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
<?php } ?>
