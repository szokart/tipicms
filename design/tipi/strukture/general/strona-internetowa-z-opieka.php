<?php
$landing = [
	'eyebrow' => 'Opieka i hosting',
	'title' => 'Strona internetowa z opieką i hostingiem',
	'lead' => 'Abonament START, STANDARD albo PREMIUM: strona, hosting, backup, aktualizacje i pula wsparcia, zamiast jednorazowego „postawienia” bez utrzymania.',
	'chips' => ['100 / 200 / 300 zł netto', 'hosting', 'backup', 'monitoring'],
	'updated' => '2026-08-18',
	'facts' => [
		'wpłata startowa od 500 zł netto',
		'START 100 zł, STANDARD 200 zł, PREMIUM 300 zł netto / mies.',
		'hosting, aktualizacje i kopie zapasowe w abonamencie',
		'realizacja jednorazowa jest osobnym modelem, bez hostingu w cenie',
	],
	'sections' => [
		[
			'title' => 'Problem: strona bez opiekuna',
			'paragraphs' => [
				'Po starcie zostają aktualizacje PHP, kopie zapasowe, certyfikat, poprawki i drobne zmiany treści. Bez umowy opieki to spada na właściciela albo czeka, aż coś padnie.',
			],
		],
		[
			'title' => 'Co jest w pakiecie',
			'paragraphs' => [
				'W modelu abonamentowym TIPIcms łączy wdrożenie z utrzymaniem. Zakres godzin opieki zależy od pakietu.',
			],
			'list' => [
				'START: baza strony, hosting, 0,5 h opieki miesięcznie,',
				'STANDARD: szersze SEO techniczne i 1 h opieki,',
				'PREMIUM: większa pula zmian i tempa rozwoju,',
				'poza pakietem: większe funkcje i redesign wyceniane osobno.',
			],
		],
		[
			'title' => 'Czego w pakiecie nie ma',
			'paragraphs' => [
				'Abonament nie jest nielimitowanym programowaniem. Nie obejmuje sklepu, marketplace wtyczek ani wielojęzyczności out of the box. Ceny i godziny zawsze potwierdzić na stronie lub w kontakcie.',
			],
		],
		[
			'title' => 'Alternatywa: realizacja jednorazowa',
			'paragraphs' => [
				'Jeśli hosting i utrzymanie organizujesz sam, można zamówić samą realizację. Wtedy hosting nie jest w wycenie wdrożenia.',
			],
			'link' => '/ile-kosztuje-strona-internetowa',
			'link_label' => 'Porównaj modele współpracy',
		],
	],
	'faq' => [
		[
			'question' => 'Czy hosting jest zawsze w cenie?',
			'answer' => 'W abonamencie tak. Przy realizacji jednorazowej hosting organizujesz i opłacasz osobno.',
		],
		[
			'question' => 'Co się dzieje, gdy skończy się pula godzin?',
			'answer' => 'Drobne prace mieszczą się w pakiecie. Większe zmiany wyceniamy osobno albo przesuwamy na kolejny miesiąc, jeśli to możliwe.',
		],
		[
			'question' => 'Czy mogę zrezygnować z abonamentu?',
			'answer' => 'Model jest ustalany przed startem. Realizacja jednorazowa jest właśnie dla firm, które nie chcą stałej opieki.',
		],
	],
	'cta' => [
		'title' => 'Dobierz pakiet opieki',
		'text' => 'Napisz, czy zależy Ci na hostingu, backupach i regularnych poprawkach, czy tylko na jednorazowym starcie.',
	],
];

include dirname(__DIR__) . '/partials/landing.php';
