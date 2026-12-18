<?php
$data = isset($text) && method_exists($text, 'getData') ? $text->getData() : [];
$pageTitle = trim((string) ($data['name_site'] ?? 'Dla użytkownika'));
$introHtml = (string) ($data['tresc'] ?? '');
$currentVersion = defined('TIPI_VERSION') ? TIPI_VERSION : '3.2.0';
?>

<div class="tipi-doc-page tipi-user-doc-page">
	<header class="tipi-doc-hero">
		<span class="tipi-doc-eyebrow">Instrukcje panelu</span>
		<h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
		<p class="tipi-doc-lead">Praktyczny przewodnik po codziennej obsłudze treści, publikacji, galerii, SEO i Content Builderze.</p>
		<div class="tipi-doc-meta">
			<span>Wersja <?php echo htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8'); ?></span>
			<span>Redakcja treści</span>
			<span>SEO</span>
			<span>Galerie</span>
		</div>
		<nav class="tipi-doc-nav" aria-label="Dokumentacja TIPIcms">
			<a href="/dokumentacja">Dokumentacja</a>
			<a class="active" aria-current="page" href="/dokumentacja/dla-uzytkownika">Dla użytkownika</a>
			<a href="/dokumentacja/dla-dewelopera">Dla dewelopera</a>
			<a href="/dokumentacja/roadmap">Roadmap</a>
			<a href="/dokumentacja/historia-wersji">Historia wersji</a>
		</nav>
		<?php if ($introHtml !== '') { ?><div class="tipi-doc-intro"><?php echo Wind::popTresc($introHtml); ?></div><?php } ?>
	</header>

	<div class="row tipi-doc-main-row">
		<div class="col-lg-8">
			<details class="tipi-doc-accordion" open>
				<summary>1. Pierwsze logowanie i orientacja w panelu</summary>
				<div class="tipi-doc-body">
					<p>Po zalogowaniu sprawdź menu po lewej stronie, konto użytkownika oraz listę modułów dostępnych w aktualnym wdrożeniu. Zakres menu może się różnić między projektami, bo część modułów jest lokalna.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>używaj własnego konta, nie współdziel danych logowania,</li>
							<li>po pierwszym logowaniu zmień hasło, jeżeli dostałeś hasło tymczasowe,</li>
							<li>przed większą zmianą sprawdź, czy strona ma wersję roboczą albo możliwość podglądu,</li>
							<li>nie usuwaj treści, jeżeli wystarczy zmienić status publikacji.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>2. Dodawanie i edycja podstrony</summary>
				<div class="tipi-doc-body">
					<p>Podstrony są zarządzane w module Strony. Dla każdej podstrony ustaw nazwę widoczną w menu, adres URL, pozycję sortowania, status, layout oraz typ strony.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>dla zwykłej treści wybieraj typ strony zgodny z wdrożeniem, najczęściej treść albo other,</li>
							<li>dla stron specjalnych pilnuj adresu URL, bo może wybierać dedykowany widok w designie,</li>
							<li>uzupełnij meta title i meta description przed publikacją,</li>
							<li>jeżeli zmieniasz adres istniejącej strony, zapisz stary adres do przekierowania 301.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>3. Aktualności i artykuły</summary>
				<div class="tipi-doc-body">
					<p>Artykuł powinien mieć tytuł, datę publikacji, dział, status, zdjęcie główne i krótkie wprowadzenie. Treść można przygotować klasycznie albo w Content Builderze, jeżeli jest włączony dla wpisów.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>tytuł pisz dla człowieka, a nie jako ciąg słów kluczowych,</li>
							<li>dodaj zdjęcie główne w stałych proporcjach,</li>
							<li>jeżeli wpis ma galerię, najpierw przygotuj album w module Galeria,</li>
							<li>po publikacji otwórz wpis na froncie i sprawdź mobile.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>4. Galerie i opisy zdjęć</summary>
				<div class="tipi-doc-body">
					<p>Galerie służą nie tylko do przechowywania obrazów. Dobre tytuły, opisy i teksty alternatywne poprawiają użyteczność oraz SEO strony.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>twórz albumy tematyczne zamiast jednej wspólnej galerii,</li>
							<li>nazywaj zdjęcia konkretnie, na przykład Edycja sekcji Hero w Content Builderze TIPIcms,</li>
							<li>uzupełniaj tekst alternatywny prostym opisem tego, co widać,</li>
							<li>sortuj zdjęcia tak, aby pierwsze trzy dobrze streszczały album.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>5. Content Builder</summary>
				<div class="tipi-doc-body">
					<p>Content Builder pozwala budować podstrony z gotowych sekcji i bloków. Najbezpieczniej pracować od dużych sekcji do szczegółów: najpierw układ, potem teksty, obrazy i przyciski.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>dodaj sekcję z presetu, jeżeli odpowiada docelowemu układowi,</li>
							<li>zmieniaj kolejność sekcji przed dopracowaniem treści,</li>
							<li>korzystaj z podglądu desktop, tablet i telefon,</li>
							<li>publikuj dopiero po sprawdzeniu nagłówków, przycisków i odstępów.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>6. SEO i publikacja</summary>
				<div class="tipi-doc-body">
					<p>Przed publikacją każda ważna strona powinna mieć czytelny adres URL, meta title, meta description oraz logiczny nagłówek H1 w treści.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>adres URL zapisuj krótko i bez polskich znaków,</li>
							<li>meta title powinien mówić, czego dotyczy strona,</li>
							<li>meta description traktuj jak zachętę do kliknięcia w wynikach wyszukiwania,</li>
							<li>po zmianie adresu zawsze zgłoś potrzebę przekierowania starego URL-a.</li>
						</ul>
					</div>
				</div>
			</details>
		</div>

		<aside class="col-lg-4 tipi-doc-sidebar">
			<div class="tipi-doc-aside">
				<h2>Checklist publikacji</h2>
				<ul>
					<li>nazwa strony jest czytelna,</li>
					<li>adres URL jest docelowy,</li>
					<li>treść ma jeden główny nagłówek,</li>
					<li>obrazy mają tytuły i alty,</li>
					<li>strona działa na telefonie,</li>
					<li>CTA prowadzi we właściwe miejsce.</li>
				</ul>
			</div>

			<div class="tipi-doc-aside">
				<h2>Najczęstszy błąd</h2>
				<p>Zmiana adresu URL bez przekierowania może zerwać stare linki i wyniki z wyszukiwarki. Przy przebudowie treści zapisuj stare adresy do listy 301.</p>
			</div>
		</aside>
	</div>
</div>
