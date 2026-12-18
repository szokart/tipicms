<?php
$landing = [
	'eyebrow' => 'Klub i organizacja',
	'title' => 'Strona internetowa dla klubu sportowego',
	'lead' => 'Mecze, składy, galerie i komunikaty w jednym panelu, zamiast Excela, Facebooka i przypadkowych podstron.',
	'chips' => ['klub sportowy', 'mecze i składy', 'aktualności', 'galerie'],
	'updated' => '2026-08-18',
	'facts' => [
		'case study: Lisy Białystok',
		'moduły sportowe dokładane etapami',
		'redakcja w rytmie sezonu',
		'start od 500 zł netto, zakres indywidualny',
	],
	'sections' => [
		[
			'title' => 'Problem: Facebook nie jest stroną klubu',
			'paragraphs' => [
				'Klub potrzebuje aktualnych informacji o meczach, składach, naborze i galeriach. Facebook i arkusze sprawdzają się na chwilę, ale gubią historię, SEO i porządek danych.',
				'Rodzice, zawodnicy i sponsorzy szukają konkretów na stronie, a nie w wątku na fanpage.',
			],
		],
		[
			'title' => 'Jak TIPIcms to rozwiązuje',
			'paragraphs' => [
				'Rdzeń daje aktualności, galerie, podstrony i SEO. Dla klubu dokładamy moduły pod mecze, terminarz, składy i zawodników, zamiast wpychać to do edytora tekstu.',
			],
			'list' => [
				'komunikaty i relacje z wydarzeń,',
				'struktura pod mecze, terminarz i składy,',
				'galerie z treningów i spotkań,',
				'panel, który da się obsłużyć po szkoleniu,',
				'rozwój etapami: najpierw baza, potem statystyki albo zapisy.',
			],
		],
		[
			'title' => 'Dowód: Lisy Białystok',
			'paragraphs' => [
				'Wdrożenie LisyBialystok.pl pokazuje serwis sportowy prowadzony z panelu TIPIcms: aktualności, mecze, zawodnicy i galerie bez ręcznej edycji kodu przy każdej kolejce.',
			],
			'link' => '/wdrozenia/lisy-bialystok',
			'link_label' => 'Zobacz case study Lisy Białystok',
		],
		[
			'title' => 'Cena i model',
			'paragraphs' => [
				'Zakres klubu jest zwykle szerszy niż wizytówka firmy, więc wycena idzie od listy typów treści. Start od 500 zł netto dotyczy prostszego wejścia; moduły sportowe wyceniamy w briefie. Ceny potwierdzić w kontakcie.',
			],
			'link' => '/kontakt',
			'link_label' => 'Opisz potrzeby klubu',
		],
	],
	'faq' => [
		[
			'question' => 'Czy TIPIcms nadaje się na stronę klubu sportowego?',
			'answer' => 'Tak, jeśli klub potrzebuje aktualności, galerii i uporządkowanych danych meczowych. Funkcje sportowe dokładamy jako moduły, nie jako przypadkowe wtyczki.',
		],
		[
			'question' => 'Czy musimy mieć od razu statystyki i zapisy?',
			'answer' => 'Nie. Najpierw startujemy od treści, które muszą żyć w sezonie. Kolejne funkcje wchodzą, gdy klub naprawdę ich używa.',
		],
		[
			'question' => 'Czy TIPIcms to TypiCMS?',
			'answer' => 'Nie. To niezależny polski CMS SzokArt, nie fork TypiCMS (Laravel).',
		],
	],
	'cta' => [
		'title' => 'Wycena strony klubowej',
		'text' => 'Napisz, czy potrzebujesz meczów, składów, galerii i naboru. Na tej podstawie dobierzemy pierwszą wersję.',
	],
];

include dirname(__DIR__) . '/partials/landing.php';
