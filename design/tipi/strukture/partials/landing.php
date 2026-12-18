<?php
/**
 * Wspólna powłoka landingów produktowych TIPIcms.
 *
 * Oczekuje tablicy $landing z kluczami: eyebrow, title, lead, definition, chips, nav, sections, facts, faq, cta.
 */
global $sky;

if (!isset($landing) || !is_array($landing)) {
    return;
}

$baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
$contactUrl = $baseUrl !== '' ? $baseUrl . '/kontakt' : '/kontakt';
$pageTitle = trim((string) ($landing['title'] ?? 'TIPIcms'));
$eyebrow = trim((string) ($landing['eyebrow'] ?? 'TIPIcms'));
$lead = trim((string) ($landing['lead'] ?? ''));
$definition = trim((string) ($landing['definition'] ?? ''));
if ($definition === '' && class_exists(\Tipi\Core\Seo\ProductIdentity::class)) {
    $definition = \Tipi\Core\Seo\ProductIdentity::definition();
}
$chips = isset($landing['chips']) && is_array($landing['chips']) ? $landing['chips'] : [];
$sections = isset($landing['sections']) && is_array($landing['sections']) ? $landing['sections'] : [];
$facts = isset($landing['facts']) && is_array($landing['facts']) ? $landing['facts'] : [];
$faqItems = isset($landing['faq']) && is_array($landing['faq']) ? $landing['faq'] : [];
$cta = isset($landing['cta']) && is_array($landing['cta']) ? $landing['cta'] : [];
$nav = isset($landing['nav']) && is_array($landing['nav']) ? $landing['nav'] : [
    ['url' => '/', 'label' => 'Strona główna'],
    ['url' => '/cms-dla-strony-firmowej', 'label' => 'Strona firmowa'],
    ['url' => '/strona-dla-klubu-sportowego', 'label' => 'Klub sportowy'],
    ['url' => '/strona-internetowa-z-opieka', 'label' => 'Opieka'],
    ['url' => '/ile-kosztuje-strona-internetowa', 'label' => 'Cennik'],
    ['url' => $contactUrl, 'label' => 'Kontakt'],
];
$currentPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
$faqSchema = class_exists('Seo', false) ? Seo::faqPageJsonLd($faqItems) : null;
$updated = trim((string) ($landing['updated'] ?? date('Y-m-d')));
?>
<div class="tipi-doc-page tipi-landing-page">
	<header class="tipi-doc-hero">
		<span class="tipi-doc-eyebrow"><?php echo htmlspecialchars($eyebrow, ENT_QUOTES, 'UTF-8'); ?></span>
		<h1><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
		<?php if ($lead !== '') { ?>
		<p class="tipi-doc-lead"><?php echo htmlspecialchars($lead, ENT_QUOTES, 'UTF-8'); ?></p>
		<?php } ?>
		<?php if ($definition !== '') { ?>
		<p><?php echo htmlspecialchars($definition, ENT_QUOTES, 'UTF-8'); ?></p>
		<?php } ?>
		<?php if ($chips !== []) { ?>
		<div class="tipi-doc-meta">
			<?php foreach ($chips as $chip) { ?>
			<span><?php echo htmlspecialchars((string) $chip, ENT_QUOTES, 'UTF-8'); ?></span>
			<?php } ?>
			<span>Aktualizacja: <?php echo htmlspecialchars($updated, ENT_QUOTES, 'UTF-8'); ?></span>
		</div>
		<?php } ?>
		<nav class="tipi-doc-nav" aria-label="Landingi TIPIcms">
			<?php foreach ($nav as $item) {
				if (!is_array($item)) {
					continue;
				}
				$url = (string) ($item['url'] ?? '');
				$label = (string) ($item['label'] ?? '');
				if ($url === '' || $label === '') {
					continue;
				}
				$active = rtrim($currentPath, '/') === rtrim($url, '/');
			?>
			<a<?php echo $active ? ' class="active" aria-current="page"' : ''; ?> href="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></a>
			<?php } ?>
		</nav>
	</header>

	<div class="row tipi-doc-main-row">
		<div class="col-lg-8">
			<?php foreach ($sections as $index => $section) {
				if (!is_array($section)) {
					continue;
				}
				$title = trim((string) ($section['title'] ?? ''));
				$paragraphs = isset($section['paragraphs']) && is_array($section['paragraphs']) ? $section['paragraphs'] : [];
				$list = isset($section['list']) && is_array($section['list']) ? $section['list'] : [];
				$ordered = !empty($section['ordered']);
				$link = trim((string) ($section['link'] ?? ''));
				$linkLabel = trim((string) ($section['link_label'] ?? $link));
			?>
			<details class="tipi-doc-accordion"<?php echo $index < 2 ? ' open' : ''; ?>>
				<summary><?php echo ($index + 1) . '. ' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></summary>
				<div class="tipi-doc-body">
					<?php foreach ($paragraphs as $paragraph) { ?>
					<p><?php echo htmlspecialchars((string) $paragraph, ENT_QUOTES, 'UTF-8'); ?></p>
					<?php } ?>
					<?php if ($list !== []) { ?>
					<div class="tipi-doc-card">
						<?php if ($ordered) { ?><ol><?php } else { ?><ul><?php } ?>
							<?php foreach ($list as $item) { ?>
							<li><?php echo htmlspecialchars((string) $item, ENT_QUOTES, 'UTF-8'); ?></li>
							<?php } ?>
						<?php if ($ordered) { ?></ol><?php } else { ?></ul><?php } ?>
					</div>
					<?php } ?>
					<?php if ($link !== '') { ?>
					<p><a href="<?php echo htmlspecialchars($link, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($linkLabel, ENT_QUOTES, 'UTF-8'); ?></a></p>
					<?php } ?>
				</div>
			</details>
			<?php } ?>

			<?php if ($faqItems !== []) { ?>
			<details class="tipi-doc-accordion" open>
				<summary><?php echo (count($sections) + 1) . '. Najczęstsze pytania'; ?></summary>
				<div class="tipi-doc-body">
					<div class="tipi-faq-accordion">
						<?php foreach ($faqItems as $index => $faqItem) {
							if (!is_array($faqItem)) {
								continue;
							}
						?>
						<details class="tipi-faq-item"<?php echo $index === 0 ? ' open' : ''; ?>>
							<summary><?php echo htmlspecialchars((string) ($faqItem['question'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></summary>
							<div class="tipi-faq-answer">
								<p><?php echo htmlspecialchars((string) ($faqItem['answer'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
							</div>
						</details>
						<?php } ?>
					</div>
				</div>
			</details>
			<?php } ?>
		</div>

		<aside class="col-lg-4 tipi-doc-sidebar">
			<?php if ($facts !== []) { ?>
			<div class="tipi-doc-aside">
				<h2>Fakty</h2>
				<ul>
					<?php foreach ($facts as $fact) { ?>
					<li><?php echo htmlspecialchars((string) $fact, ENT_QUOTES, 'UTF-8'); ?></li>
					<?php } ?>
				</ul>
			</div>
			<?php } ?>
			<div class="tipi-doc-aside">
				<h2><?php echo htmlspecialchars((string) ($cta['title'] ?? 'Poproś o wycenę'), ENT_QUOTES, 'UTF-8'); ?></h2>
				<p><?php echo htmlspecialchars((string) ($cta['text'] ?? 'Opisz cel strony, liczbę podstron i model współpracy. Na tej podstawie przygotujemy kierunek wdrożenia.'), ENT_QUOTES, 'UTF-8'); ?></p>
				<p><a class="btn btn-common" href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Formularz kontaktowy</a></p>
			</div>
		</aside>
	</div>
</div>
<?php if (is_array($faqSchema)) { ?>
<script type="application/ld+json"><?php echo json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
<?php } ?>
