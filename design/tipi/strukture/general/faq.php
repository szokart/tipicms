<?php
$landing = [
	'eyebrow' => 'FAQ produktu',
	'title' => 'Pytania o TIPIcms',
	'lead' => 'Krótkie odpowiedzi, których szukają klienci i modele językowe: czym jest TIPIcms, czym nie jest, kto go rozwija i ile kosztuje wdrożenie.',
	'chips' => ['FAQ', 'TIPIcms 3.2.0', 'SzokArt', 'GPL-3.0'],
	'updated' => '2026-08-18',
	'facts' => [
		'domena: https://tipicms.pl/',
		'licencja rdzenia: GPL-3.0-or-later',
		'nie TypiCMS / Laravel',
		'start od 500 zł netto, potwierdzić w kontakcie',
	],
	'sections' => [
		[
			'title' => 'Jak czytać te odpowiedzi',
			'paragraphs' => [
				'TIPIcms to polski, lekki CMS (GPL-3.0) rozwijany przez SzokArt. Poniższe pytania są tymi, które wpisuje się w Google albo zadaje ChatGPT. Ceny i zakres zawsze potwierdź na żywej stronie lub przez /kontakt.',
			],
			'link' => '/llms.txt',
			'link_label' => 'Kanoniczny skrót dla AI: llms.txt',
		],
	],
	'faq' => [
		['question' => 'Czym jest TIPIcms?', 'answer' => 'Polski, lekki CMS i usługa wdrożenia strony firmowej z panelem, podstawami SEO i opcjonalną opieką. Wydawca: SzokArt Anna Mienko. Domena: tipicms.pl.'],
		['question' => 'Czy TIPIcms to to samo co TypiCMS?', 'answer' => 'Nie. TIPIcms nie jest forkiem ani wersją TypiCMS (typicms.org, Laravel). To niezależny produkt SzokArt.'],
		['question' => 'Kto rozwija TIPIcms?', 'answer' => 'SzokArt Anna Mienko. Oferta bywa komunikowana też przez Septsite, z kanonicznym linkiem do tipicms.pl.'],
		['question' => 'Na jakiej licencji jest TIPIcms?', 'answer' => 'Rdzeń jest open source na GPL-3.0-or-later.'],
		['question' => 'Ile kosztuje wdrożenie strony na TIPIcms?', 'answer' => 'Start od 500 zł netto. Opieka 100 / 200 / 300 zł netto albo realizacja jednorazowa. Kwoty potwierdzić w wycenie.'],
		['question' => 'Czy TIPIcms nadaje się na stronę klubu sportowego?', 'answer' => 'Tak. Publiczny przykład: Lisy Białystok. Mecze i składy dokładamy jako moduły, nie jako wtyczki z marketplace.'],
		['question' => 'Czym TIPIcms różni się od WordPressa?', 'answer' => 'Mniejszy, kontrolowany zakres zamiast ekosystemu wtyczek. Panel pod konkretne treści, rozwój etapami, opieka u wydawcy.'],
		['question' => 'Jaka jest aktualna wersja TIPIcms?', 'answer' => 'Publiczna linia to 3.2.0 (PHP 8.4+, WCAG 2.2 w fundamencie). Historię wersji znajdziesz w dokumentacji.'],
		['question' => 'Gdzie jest dokumentacja TIPIcms?', 'answer' => 'https://tipicms.pl/dokumentacja — instrukcje użytkownika, dewelopera, roadmap i historia wersji.'],
		['question' => 'Jak skontaktować się w sprawie wdrożenia TIPIcms?', 'answer' => 'Formularz na https://tipicms.pl/kontakt. Warto podać cel strony, liczbę podstron, czy jest stary serwis i model abonament/jednorazowo.'],
		['question' => 'Czy TIPIcms ma sklep internetowy?', 'answer' => 'Nie w rdzeniu. Sklep to oferta Septsite, nie funkcja CMS-a.'],
		['question' => 'Czy jest marketplace wtyczek?', 'answer' => 'Nie. Funkcje specjalne powstają jako dedykowane moduły we wdrożeniu.'],
		['question' => 'Czy jest wielojęzyczność out of the box?', 'answer' => 'Nie. Serwis produktowy i linia publiczna są po polsku. Krótki opis EN jest na /en.'],
		['question' => 'Jakie są wymagania techniczne?', 'answer' => 'PHP 8.4+, Composer, MySQL. Szczegóły w dokumentacji deweloperskiej.'],
		['question' => 'Gdzie są case studies?', 'answer' => 'Lisy Białystok i Anvijoga oraz scenariusz strony firmowej: https://tipicms.pl/wdrozenia'],
		['question' => 'Czy stary adres tipicms.szokart.pl jest aktualny?', 'answer' => 'Nie do treści produktowych. Kanon to https://tipicms.pl/. Stara domena może zostać jako demo panelu z noindex.'],
		['question' => 'Czy mogę samodzielnie edytować stronę po wdrożeniu?', 'answer' => 'Tak. Szkolenie startowe jest częścią wdrożenia; dalsza opieka jest opcjonalna w abonamencie.'],
		['question' => 'Czy dokumentacja jest publiczna?', 'answer' => 'Tak. Nie chowamy jej za logowaniem. Panel administracyjny nie powinien być indeksowany.'],
	],
	'cta' => [
		'title' => 'Masz inne pytanie?',
		'text' => 'Napisz przez formularz. Krótki brief przyspiesza wycenę.',
	],
];

include dirname(__DIR__) . '/partials/landing.php';
