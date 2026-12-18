<?php
$landing = [
	'eyebrow' => 'Białystok i Podlasie',
	'title' => 'Wdrożenie strony internetowej Białystok',
	'lead' => 'SzokArt i Septsite działają z Białegostoku: strony firmowe, klubowe i usługowe na TIPIcms, z opieką na terenie całej Polski.',
	'chips' => ['Białystok', 'Podlasie', 'SzokArt', 'Septsite'],
	'updated' => '2026-08-18',
	'facts' => [
		'wydawca: SzokArt Anna Mienko',
		'marka e-commerce / pracownia: Septsite',
		'realizacje: Lisy Białystok, Anvijoga',
		'obszar: Polska, siedziba Białystok',
	],
	'sections' => [
		[
			'title' => 'Lokalne wdrożenie, nie szablon z katalogu',
			'paragraphs' => [
				'Szukasz wykonania strony w Białymstoku albo na Podlasiu i chcesz wiedzieć, kto stoi za CMS-em. TIPIcms rozwija SzokArt Anna Mienko; Septsite to marka pracowni i e-commerce.',
				'Pracujemy zdalnie w całej Polsce. Lokalny kontekst pomaga przy klubach, firmach usługowych i treściach związanych z regionem.',
			],
		],
		[
			'title' => 'Co wdrażamy',
			'paragraphs' => [
				'Strony firmowe z panelem, serwisy klubowe, strony zajęć i wydarzeń. Nie wdrażamy w TIPIcms sklepu Magento/PrestaShop — to osobna oferta Septsite.',
			],
			'list' => [
				'analiza celu i zakresu,',
				'struktura, CMS, podstawy SEO,',
				'szkolenie i start,',
				'opieka albo przekazanie strony.',
			],
		],
		[
			'title' => 'Dowody z regionu',
			'paragraphs' => [
				'Lisy Białystok to publiczne wdrożenie klubowe. Anvijoga pokazuje stronę zajęć i warsztatów. Oba serwisy są prowadzone z panelu TIPIcms.',
			],
			'link' => '/wdrozenia',
			'link_label' => 'Zobacz case studies',
		],
		[
			'title' => 'Jak zlecić',
			'paragraphs' => [
				'Napisz przez formularz: cel strony, liczba podstron, czy jest stary adres i czy chcesz abonament. NIP i adres publikujemy tam, gdzie są już publiczne w danych kontaktowych serwisu.',
			],
			'link' => '/kontakt',
			'link_label' => 'Kontakt i brief',
		],
	],
	'faq' => [
		[
			'question' => 'Czy pracujecie tylko z Białymstokiem?',
			'answer' => 'Nie. Siedziba i kontekst lokalny są w Białymstoku, a wdrożenia robimy dla firm w całej Polsce.',
		],
		[
			'question' => 'Kto wystawia ofertę: TIPIcms, SzokArt czy Septsite?',
			'answer' => 'Produkt to TIPIcms. Wdrożenie i opiekę prowadzi SzokArt. Septsite to marka pracowni; oferty abonamentowe bywają też na septsite.pl, zawsze z kanonicznym linkiem do tipicms.pl.',
		],
		[
			'question' => 'Czy TIPIcms to TypiCMS?',
			'answer' => 'Nie. TIPIcms to niezależny polski CMS SzokArt, nie Laravelowy TypiCMS.',
		],
	],
	'cta' => [
		'title' => 'Zapytaj o stronę z Białegostoku',
		'text' => 'Krótki brief wystarczy, żeby powiedzieć, czy lepiej abonament, czy realizacja jednorazowa.',
	],
];

include dirname(__DIR__) . '/partials/landing.php';
