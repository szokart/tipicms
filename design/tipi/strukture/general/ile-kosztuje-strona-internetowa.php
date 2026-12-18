<?php
$landing = [
	'eyebrow' => 'Koszt strony 2026',
	'title' => 'Ile kosztuje strona internetowa?',
	'lead' => 'Widełki TIPIcms: start od 500 zł netto plus abonament 100–300 zł netto albo realizacja jednorazowa wyceniona przed pracą. Bez obietnic „strona za 99 zł z pozycjonowaniem w cenie”.',
	'chips' => ['2026', '500 zł start', 'abonament albo jednorazowo', 'potwierdzić w kontakcie'],
	'updated' => '2026-08-18',
	'facts' => [
		'start wdrożenia od 500 zł netto',
		'opieka 100 / 200 / 300 zł netto miesięcznie',
		'dwa modele współpracy',
		'ceny zawsze z zastrzeżeniem aktualnej wyceny',
	],
	'sections' => [
		[
			'title' => 'Z czego składa się koszt strony',
			'paragraphs' => [
				'Cena to nie tylko „zrobienie layoutu”. Dochodzą treści, panel, SEO techniczne, migracja ze starej strony, szkolenie i utrzymanie przez 12–24 miesiące.',
				'W 2026 r. tania strona bez opieki zwykle wraca jako koszt poprawek, hostingu i bezpieczeństwa.',
			],
			'ordered' => true,
			'list' => [
				'wdrożenie i konfiguracja CMS,',
				'przygotowanie struktury i podstaw SEO,',
				'hosting, backup, aktualizacje,',
				'czas redakcji i ewentualne moduły.',
			],
		],
		[
			'title' => 'Model abonamentowy TIPIcms',
			'paragraphs' => [
				'Niższy próg wejścia: od 500 zł netto na start, potem pakiet START, STANDARD albo PREMIUM. W pakiecie jest hosting i pula opieki. To model dla firm, które chcą przewidywalnego utrzymania.',
			],
			'link' => '/strona-internetowa-z-opieka',
			'link_label' => 'Zobacz, co jest w opiece',
		],
		[
			'title' => 'Realizacja jednorazowa',
			'paragraphs' => [
				'Jedna płatność za uzgodniony zakres, panel i szkolenie. Hosting nie jest w tej wycenie. Pasuje, gdy masz własne utrzymanie albo inny serwer.',
			],
		],
		[
			'title' => 'Czego nie obiecujemy',
			'paragraphs' => [
				'Nie sprzedajemy „pozycji w Google w cenie strony” ani sklepu w rdzeniu TIPIcms. Sklep to oferta Septsite. Widełki z tej strony trzeba potwierdzić, bo zakres (klub, migracja, moduły) zmienia wycenę.',
			],
		],
	],
	'faq' => [
		[
			'question' => 'Czy 500 zł to cena całej strony?',
			'answer' => 'To próg startu wdrożenia w modelu abonamentowym, nie obietnica kompletnego serwisu z modułami klubowymi. Docelowa kwota wynika z briefu.',
		],
		[
			'question' => 'Ile kosztuje utrzymanie przez 24 miesiące?',
			'answer' => 'W abonamencie: wpłata startowa plus 24 × wybrany pakiet. Przykład START: 500 zł + 24 × 100 zł netto, bez wliczania prac poza pulą. To orientacja, nie oferta wiążąca.',
		],
		[
			'question' => 'Czy mogę dostać stałą kwotę przed startem?',
			'answer' => 'Tak. Zakres, model i cena są ustalane przed pracą. Formularz na /kontakt zbiera brief właśnie po to.',
		],
	],
	'cta' => [
		'title' => 'Poproś o wycenę',
		'text' => 'Opisz cel, liczbę podstron, starą stronę i preferowany model. Odpowiemy konkretnym kierunkiem, nie ogólnikiem.',
	],
];

include dirname(__DIR__) . '/partials/landing.php';
