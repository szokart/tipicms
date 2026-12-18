<?php
$landing = [
	'eyebrow' => 'CMS dla firmy',
	'title' => 'CMS do strony firmowej bez WordPressa',
	'lead' => 'Strona firmowa z panelem, który klient ogarnia po szkoleniu: oferta, aktualności, kontakt i podstawy SEO, bez ekosystemu wtyczek.',
	'chips' => ['TIPIcms 3.2.0', 'strona + panel', 'start od 500 zł netto', 'GPL-3.0'],
	'updated' => '2026-08-18',
	'facts' => [
		'start wdrożenia od 500 zł netto',
		'dwa modele: abonament albo realizacja jednorazowa',
		'brak marketplace wtyczek i sklepu w rdzeniu',
		'nie jest to TypiCMS (Laravel)',
	],
	'sections' => [
		[
			'title' => 'Problem: strona, której nikt nie chce ruszać',
			'paragraphs' => [
				'Właściciel małej i średniej firmy usługowej zwykle nie potrzebuje ekosystemu wtyczek. Potrzebuje strony, na której sam zmieni ofertę, doda aktualność i nie będzie czekał na programistę przy każdej drobnej korekcie.',
				'WordPress bywa dobrym wyborem, gdy zespół zna ten ekosystem. Dla wizytówki, oferty i kontaktu częściej przeszkadza nadmiar opcji niż pomaga.',
			],
		],
		[
			'title' => 'Jak TIPIcms to rozwiązuje',
			'paragraphs' => [
				'TIPIcms to polski, lekki CMS rozwijany przez SzokArt: wdrożenie strony firmowej z prostym panelem, podstawami SEO i opieką techniczną.',
			],
			'list' => [
				'podstrony oferty, o firmie i kontakt z panelu,',
				'aktualności albo komunikaty bez osobnego bloga-kombajnu,',
				'Content Builder do landingów i stron kampanii,',
				'canonical, Open Graph, sitemap i schema od początku,',
				'szkolenie startowe, potem samodzielna edycja.',
			],
		],
		[
			'title' => 'Dowód',
			'paragraphs' => [
				'Publiczne przykłady to m.in. strona zajęć Anvijoga oraz scenariusz strony firmowej usługowej. Klub sportowy Lisy Białystok pokazuje, że ten sam rdzeń skaluje się o moduły, gdy pojawią się mecze i składy.',
			],
			'link' => '/wdrozenia',
			'link_label' => 'Zobacz wdrożenia TIPIcms',
		],
		[
			'title' => 'Cena i model',
			'paragraphs' => [
				'Start wdrożenia od 500 zł netto. Dalej: abonament START/STANDARD/PREMIUM (100 / 200 / 300 zł netto) z hostingiem i opieką albo realizacja jednorazowa bez hostingu. Ceny zawsze potwierdzić w kontakcie.',
			],
			'link' => '/ile-kosztuje-strona-internetowa',
			'link_label' => 'Zobacz widełki i modele współpracy',
		],
	],
	'faq' => [
		[
			'question' => 'Czy strona firmowa na TIPIcms zastępuje WordPressa?',
			'answer' => 'Dla wizytówki, oferty, aktualności i kontaktu tak, jeśli ważniejszy jest prosty panel niż marketplace wtyczek. Nie konkurujemy z WordPressem tam, gdzie potrzebny jest ogrom gotowych dodatków.',
		],
		[
			'question' => 'Czy mogę sam edytować ofertę?',
			'answer' => 'Tak. Po szkoleniu redaktor zmienia podstrony, aktualności i dane kontaktowe z panelu, bez edycji plików.',
		],
		[
			'question' => 'Czy TIPIcms to TypiCMS?',
			'answer' => 'Nie. TIPIcms to niezależny polski CMS SzokArt. TypiCMS to osobny projekt na Laravelu (typicms.org).',
		],
	],
	'cta' => [
		'title' => 'Wycena strony firmowej',
		'text' => 'Napisz cel strony, liczbę podstron i czy jest stary serwis. Na tej podstawie przygotujemy zakres TIPIcms.',
	],
];

include dirname(__DIR__) . '/partials/landing.php';
