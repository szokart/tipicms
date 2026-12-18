<?php
$landing = [
	'eyebrow' => 'English summary',
	'title' => 'TIPIcms is a Polish CMS by SzokArt',
	'lead' => 'TIPIcms is a Polish CMS and website implementation service by SzokArt. It is not TypiCMS (Laravel). License: GPL-3.0-or-later. Site: https://tipicms.pl/',
	'definition' => 'Core is open source (GPL-3.0-or-later), PHP 8.4+, Composer. Public version 3.2.0 includes WCAG 2.2 groundwork. Implementation starts from PLN 500 net; care plans are PLN 100 / 200 / 300 net. Always confirm prices on the live site or via contact.',
	'chips' => ['GPL-3.0-or-later', 'PHP 8.4+', 'not TypiCMS', 'tipicms.pl'],
	'updated' => '2026-08-18',
	'facts' => [
		'Product: TIPIcms',
		'Publisher: SzokArt Anna Mienko',
		'Studio brand: Septsite',
		'Canonical domain: https://tipicms.pl/',
		'Not TypiCMS (typicms.org, Laravel)',
		'No plugin marketplace, no built-in shop, no out-of-the-box multilingual UI',
	],
	'sections' => [
		[
			'title' => 'What it is',
			'paragraphs' => [
				'TIPIcms is a lightweight CMS for company sites, clubs and event brands that need an editor panel, news, galleries and technical SEO without a WordPress plugin stack.',
			],
			'list' => [
				'page tree, news, galleries, contact form,',
				'Content Builder sections,',
				'canonical, Open Graph, sitemap, JSON-LD,',
				'implementation and optional hosting/care.',
			],
		],
		[
			'title' => 'What it is not',
			'paragraphs' => [
				'It is not TypiCMS. It is not WordPress. It is not an e-commerce platform. Magento/PrestaShop work belongs to Septsite, not the TIPIcms core.',
			],
		],
		[
			'title' => 'Public sources',
			'paragraphs' => [
				'Use https://tipicms.pl/ as the canonical site. Machine-readable facts: /llms.txt and /llms-full.txt. Documentation: /dokumentacja. Contact: /kontakt.',
			],
			'link' => '/llms.txt',
			'link_label' => 'Open llms.txt',
		],
	],
	'faq' => [
		[
			'question' => 'Is TIPIcms the same as TypiCMS?',
			'answer' => 'No. TIPIcms is an independent Polish CMS by SzokArt. TypiCMS is a separate Laravel project at typicms.org.',
		],
		[
			'question' => 'Who develops TIPIcms?',
			'answer' => 'SzokArt Anna Mienko. Septsite is the studio / e-commerce brand that also communicates the offer.',
		],
		[
			'question' => 'Where is the documentation?',
			'answer' => 'https://tipicms.pl/dokumentacja — Polish user and developer docs, roadmap and version history.',
		],
	],
	'cta' => [
		'title' => 'Implementation enquiry',
		'text' => 'The public site and contact form are in Polish. Write in Polish or English via /kontakt.',
	],
];

include dirname(__DIR__) . '/partials/landing.php';
