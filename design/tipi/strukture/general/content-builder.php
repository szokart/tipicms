<?php
global $sky;

$data = isset($text) && method_exists($text, 'getData') ? $text->getData() : [];
$pageTitle = trim((string) ($data['name_site'] ?? 'Content Builder w TIPIcms'));
$introHtml = (string) ($data['tresc'] ?? '');
$currentVersion = defined('TIPI_VERSION') ? TIPI_VERSION : '3.2.0';
$baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
$contactUrl = $baseUrl !== '' ? $baseUrl . '/kontakt' : '/kontakt';
?>

<div class="tipi-doc-page tipi-content-builder-page">
	<header class="tipi-doc-hero">
		<span class="tipi-doc-eyebrow">Budowanie podstron bez kodu</span>
		<h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
		<p class="tipi-doc-lead">Content Builder pozwala tworzy&cacute; podstrony z gotowych sekcji, zmienia&cacute; ich kolejno&sacute;&cacute;, korzysta&cacute; z podgl&aogon;du i publikowa&cacute; tre&sacute;ci bez pisania kodu.</p>
		<div class="tipi-doc-meta">
			<span>TIPIcms <?php echo htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8'); ?></span>
			<span>gotowe sekcje</span>
			<span>podgl&aogon;d przed publikacj&aogon;</span>
			<span>historia wersji</span>
		</div>
		<nav class="tipi-doc-nav" aria-label="Prezentacja TIPIcms">
			<a href="/">Strona g&lstrok;&oacute;wna</a>
			<a href="/mozliwosci">Mo&zdot;liwo&sacute;ci</a>
			<a class="active" aria-current="page" href="/content-builder">Content Builder</a>
			<a href="/wdrozenia">Wdro&zdot;enia</a>
			<a href="/dokumentacja">Dokumentacja</a>
			<a href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Kontakt</a>
		</nav>
		<?php if ($introHtml !== '') { ?><div class="tipi-doc-intro"><?php echo Wind::popTresc($introHtml); ?></div><?php } ?>
	</header>

	<div class="row tipi-doc-main-row">
		<div class="col-lg-8">
			<details class="tipi-doc-accordion" open>
				<summary>1. Co robi Content Builder</summary>
				<div class="tipi-doc-body">
					<p>Content Builder jest warstw&aogon; edycji tre&sacute;ci dla stron, kt&oacute;re maj&aogon; by&cacute; bardziej elastyczne ni&zdot; zwyk&lstrok;y edytor tekstu. Redaktor sk&lstrok;ada podstron&eogon; z sekcji, ustawia kolejno&sacute;&cacute; blok&oacute;w, uzupe&lstrok;nia teksty, przyciski i media, a nast&eogon;pnie sprawdza efekt przed publikacj&aogon;.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>budowanie landing page, stron ofertowych, dokumentacji i podstron kampanii,</li>
							<li>praca na gotowych uk&lstrok;adach bez r&eogon;cznego sk&lstrok;adania HTML,</li>
							<li>porz&aogon;dek w tre&sacute;ci dzi&eogon;ki powtarzalnym sekcjom i presetom,</li>
							<li>mo&zdot;liwo&sacute;&cacute; rozwoju o bloki dopasowane do konkretnego wdro&zdot;enia.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion" open>
				<summary>2. Proces budowy podstrony krok po kroku</summary>
				<div class="tipi-doc-body">
					<p>Praca w builderze zaczyna si&eogon; od struktury, a dopiero potem przechodzi do detali. Dzi&eogon;ki temu strona szybciej osi&aogon;ga logiczny uk&lstrok;ad i &lstrok;atwiej oceni&cacute;, czego brakuje przed publikacj&aogon;.</p>
					<div class="tipi-doc-card">
						<ol>
							<li>Utw&oacute;rz albo otw&oacute;rz podstron&eogon; w panelu TIPIcms.</li>
							<li>Dodaj pierwsz&aogon; sekcj&eogon;, najcz&eogon;&sacute;ciej Hero albo uk&lstrok;ad tekst z obrazem.</li>
							<li>Dobierz kolejne bloki: karty, CTA, FAQ, embed lub sekcj&eogon; informacyjn&aogon;.</li>
							<li>Ustaw kolejno&sacute;&cacute; sekcji metod&aogon; drag-and-drop.</li>
							<li>Uzupe&lstrok;nij teksty, linki, obrazy, alty i ustawienia SEO strony.</li>
							<li>Sprawd&zacute; podgl&aogon;d, popraw mobile i dopiero wtedy opublikuj zmian&eogon;.</li>
						</ol>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>3. Dost&eogon;pne bloki i presety</summary>
				<div class="tipi-doc-body">
					<p>Podstawowy zestaw blok&oacute;w pokrywa najcz&eogon;stsze potrzeby strony firmowej. Presety przyspieszaj&aogon; start, ale pozostawiaj&aogon; miejsce na indywidualne tre&sacute;ci, przyciski i kolejno&sacute;&cacute; sekcji.</p>
					<div class="tipi-doc-card">
						<ul>
							<li><strong>Hero</strong> - pierwsza sekcja z nag&lstrok;&oacute;wkiem, opisem i g&lstrok;&oacute;wnym CTA.</li>
							<li><strong>Tekst + obraz</strong> - opis us&lstrok;ugi, procesu albo funkcji z materia&lstrok;em wizualnym.</li>
							<li><strong>Trzy karty</strong> - szybkie pokazanie korzy&sacute;ci, etap&oacute;w lub wariant&oacute;w oferty.</li>
							<li><strong>CTA</strong> - wyr&oacute;&zdot;nione wezwanie do kontaktu, zapytania albo przej&sacute;cia dalej.</li>
							<li><strong>FAQ</strong> - odpowiedzi na najcz&eogon;stsze pytania przed wdro&zdot;eniem.</li>
							<li><strong>Embed</strong> - osadzenie zewn&eogon;trznego materia&lstrok;u, mapy, filmu albo formularza.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>4. Podgl&aogon;d i publikacja</summary>
				<div class="tipi-doc-body">
					<p>Builder rozdziela prac&eogon; robocz&aogon; od publikacji. Redaktor mo&zdot;e przygotowa&cacute; uk&lstrok;ad, sprawdzi&cacute; go przed pokazaniem u&zdot;ytkownikom i dopiero po akceptacji opublikowa&cacute; wersj&eogon; na stronie.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>podgl&aogon;d pomaga sprawdzi&cacute; nag&lstrok;&oacute;wki, przyciski, odst&eogon;py i kolejno&sacute;&cacute; sekcji,</li>
							<li>przed publikacj&aogon; warto przejrze&cacute; stron&eogon; na desktopie i telefonie,</li>
							<li>status publikacji pozwala oddzieli&cacute; szkic od wersji widocznej publicznie,</li>
							<li>po zmianach nale&zdot;y sprawdzi&cacute; linki CTA, formularze i podstawowe dane SEO.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>5. Historia wersji i bezpieczne zmiany</summary>
				<div class="tipi-doc-body">
					<p>Wdro&zdot;enia TIPIcms wykorzystuj&aogon; histori&eogon; tre&sacute;ci buildera, szkice i publikacj&eogon; kontrolowan&aogon; z panelu. To ogranicza ryzyko przypadkowej utraty gotowego uk&lstrok;adu podczas wi&eogon;kszych zmian redakcyjnych.</p>
					<div class="tipi-doc-card">
						<ul>
							<li>wersja robocza pozwala przygotowa&cacute; zmian&eogon; bez natychmiastowej publikacji,</li>
							<li>historia u&lstrok;atwia sprawdzenie, co zmieni&lstrok;o si&eogon; mi&eogon;dzy kolejnymi zapisami,</li>
							<li>rollback pomaga wr&oacute;ci&cacute; do wcze&sacute;niejszej wersji, je&zdot;eli nowy uk&lstrok;ad wymaga korekty,</li>
							<li>dla wa&zdot;nych podstron warto ustali&cacute; prosty proces akceptacji przed publikacj&aogon;.</li>
						</ul>
					</div>
				</div>
			</details>

			<details class="tipi-doc-accordion">
				<summary>6. Przyk&lstrok;adowa gotowa podstrona</summary>
				<div class="tipi-doc-body">
					<p>Typowa podstrona przygotowana w Content Builderze może powstać bez projektowania każdego elementu od zera. Scenariusz „oferta + FAQ + CTA w 20 minut” wygląda tak:</p>
					<div class="tipi-doc-card">
						<ol>
							<li>Hero z jasnym komunikatem i przyciskiem kontaktowym.</li>
							<li>Krótka sekcja wyjaśniająca problem albo potrzebę klienta.</li>
							<li>Trzy karty z najważniejszymi korzyściami oferty.</li>
							<li>FAQ redukujące najczęstsze wątpliwości przed kontaktem.</li>
							<li>Końcowe CTA prowadzące do formularza albo strony kontaktowej.</li>
						</ol>
					</div>
					<p><a href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Zapytaj o wdrożenie strony z Content Builderem</a>.</p>
				</div>
			</details>
		</div>

		<aside class="col-lg-4 tipi-doc-sidebar">
			<div class="tipi-doc-aside">
				<h2>Najwa&zdot;niejsze zastosowania</h2>
				<ul>
					<li>strony ofertowe i landing page,</li>
					<li>podstrony produktowe,</li>
					<li>case studies i wdro&zdot;enia,</li>
					<li>dokumentacja dla u&zdot;ytkownik&oacute;w,</li>
					<li>sekcje kampanii SEO.</li>
				</ul>
			</div>

			<div class="tipi-doc-aside">
				<h2>Bloki na start</h2>
				<ul>
					<li>Hero</li>
					<li>Tekst + obraz</li>
					<li>Trzy karty</li>
					<li>CTA</li>
					<li>FAQ</li>
					<li>Embed</li>
				</ul>
			</div>

			<div class="tipi-doc-aside">
				<h2>Przed publikacj&aogon;</h2>
				<ul>
					<li>sprawd&zacute; kolejno&sacute;&cacute; sekcji,</li>
					<li>uzupe&lstrok;nij teksty alternatywne obraz&oacute;w,</li>
					<li>przetestuj przyciski i formularze,</li>
					<li>ustaw meta title oraz meta description,</li>
					<li>obejrzyj podgl&aogon;d na telefonie.</li>
				</ul>
			</div>

			<div class="tipi-doc-aside">
				<h2>Meta SEO</h2>
				<p>Rekomendowany tytu&lstrok;: Content Builder w TIPIcms - budowanie stron z gotowych sekcji.</p>
				<p>Rekomendowany opis: Content Builder w TIPIcms pozwala tworzy&cacute; podstrony z gotowych sekcji, zmienia&cacute; ich kolejno&sacute;&cacute;, korzysta&cacute; z podgl&aogon;du i publikowa&cacute; tre&sacute;ci bez pisania kodu.</p>
			</div>

			<div class="tipi-doc-aside">
				<h2>Zapytaj o wdro&zdot;enie</h2>
				<p>Je&zdot;eli strona ma mie&cacute; indywidualne sekcje, modu&lstrok;y albo gotowy proces redakcyjny, Content Builder mo&zdot;na dopasowa&cacute; do konkretnego wdro&zdot;enia.</p>
				<p><a class="btn btn-common" href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Skontaktuj si&eogon;</a></p>
			</div>
		</aside>
	</div>
</div>
