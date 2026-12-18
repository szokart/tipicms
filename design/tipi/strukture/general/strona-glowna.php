<?php
global $sky;

$framework = new Framework();
$baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
$homeUrl = $baseUrl !== '' ? $baseUrl : '/';
$assetBaseUrl = $baseUrl !== '' ? $baseUrl : '';
$designImage = static function (string $path) use ($framework, $assetBaseUrl): string {
    return $framework->modernizeAssetUrl($assetBaseUrl . $path);
};
$contactUrl = $baseUrl !== '' ? $baseUrl . '/kontakt' : '/kontakt';
$featuresUrl = $baseUrl !== '' ? $baseUrl . '/mozliwosci' : '/mozliwosci';
$builderUrl = $baseUrl !== '' ? $baseUrl . '/content-builder' : '/content-builder';
$implementationsUrl = $baseUrl !== '' ? $baseUrl . '/wdrozenia' : '/wdrozenia';
$lisyUrl = $baseUrl !== '' ? $baseUrl . '/wdrozenia/lisy-bialystok' : '/wdrozenia/lisy-bialystok';
$anvijogaUrl = $baseUrl !== '' ? $baseUrl . '/wdrozenia/anvijoga' : '/wdrozenia/anvijoga';
$postsUrl = $baseUrl !== '' ? $baseUrl . '/aktualnosci' : '/aktualnosci';
$docsUrl = $baseUrl !== '' ? $baseUrl . '/dokumentacja' : '/dokumentacja';
$wordpressPostUrl = $postsUrl . '/wordpress-czy-tipicms-jaki-system-wybrac-do-strony-firmowej';
$functionsPostUrl = $postsUrl . '/tipicms-od-srodka-najwazniejsze-funkcje-systemu-zarzadzania-trescia';
$builderPostUrl = $postsUrl . '/content-builder-w-tipicms-budowanie-podstron-z-gotowych-sekcji';
$clubPostUrl = $postsUrl . '/jak-tipicms-wspiera-klub-sportowy-wdrozenie-lisybialystokpl';
$companyLandingUrl = $baseUrl !== '' ? $baseUrl . '/cms-dla-strony-firmowej' : '/cms-dla-strony-firmowej';
$clubLandingUrl = $baseUrl !== '' ? $baseUrl . '/strona-dla-klubu-sportowego' : '/strona-dla-klubu-sportowego';
$careLandingUrl = $baseUrl !== '' ? $baseUrl . '/strona-internetowa-z-opieka' : '/strona-internetowa-z-opieka';
$priceLandingUrl = $baseUrl !== '' ? $baseUrl . '/ile-kosztuje-strona-internetowa' : '/ile-kosztuje-strona-internetowa';
$localLandingUrl = $baseUrl !== '' ? $baseUrl . '/wdrozenie-strony-bialystok' : '/wdrozenie-strony-bialystok';
$definition = class_exists(\Tipi\Core\Seo\ProductIdentity::class)
    ? \Tipi\Core\Seo\ProductIdentity::definition()
    : 'TIPIcms to polski, lekki CMS (GPL-3.0) rozwijany przez SzokArt.';
$disambiguation = class_exists(\Tipi\Core\Seo\ProductIdentity::class)
    ? \Tipi\Core\Seo\ProductIdentity::disambiguation()
    : 'TIPIcms to niezależny polski system CMS SzokArt. Nie jest forkiem ani wersją TypiCMS (typicms.org, Laravel).';
$contactPhone = trim((string) Wind::getInfo('contact_phone'));
$contactPhoneHref = preg_replace('/\s+/', '', $contactPhone);

// Organization jest emitowany centralnie w Head/Seo (z telefonem/emailem/adresem).
// Tutaj zostaje tylko schema marketingowa Service + FAQPage zsynchronizowane z HTML.
$serviceSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Service',
    'serviceType' => 'Wdrożenie strony firmowej z CMS i opieką techniczną',
    'name' => 'TIPIcms - wdrożenia stron firmowych',
    'provider' => [
        '@type' => 'Organization',
        'name' => 'SzokArt Anna Mienko',
        'url' => $homeUrl,
    ],
    'areaServed' => 'PL',
    'url' => $homeUrl,
    'offers' => [
        '@type' => 'Offer',
        'priceCurrency' => 'PLN',
        'priceSpecification' => [
            '@type' => 'PriceSpecification',
            'price' => '500',
            'priceCurrency' => 'PLN',
            'valueAddedTaxIncluded' => false,
        ],
        'description' => 'Start wdrożenia od 500 zł netto, potem abonament z opieką techniczną.',
    ],
];

$faqItems = [
    [
        'question' => 'Ile trwa wdrożenie strony na TIPIcms?',
        'answer' => 'To zależy od zakresu i gotowości treści. Proste wdrożenia można uruchomić szybko, a większe projekty prowadzimy etapami, bez blokowania publikacji podstawowych sekcji.',
    ],
    [
        'question' => 'Czy po wdrożeniu mogę samodzielnie edytować stronę?',
        'answer' => 'Tak. Otrzymujesz panel administracyjny i szkolenie startowe, dzięki czemu samodzielnie aktualizujesz treść bez zależności od wykonawcy przy każdej drobnej zmianie.',
    ],
    [
        'question' => 'Czy można przenieść treść ze starej strony?',
        'answer' => 'Tak. Możemy przeprowadzić migrację treści, uporządkować strukturę serwisu i wykorzystać istniejące materiały tak, aby nowa wersja strony startowała szybciej.',
    ],
    [
        'question' => 'Co obejmuje opieka po starcie?',
        'answer' => 'W pakiecie abonamentowym masz hosting, aktualizacje, kopie zapasowe, monitoring oraz pulę wsparcia technicznego dopasowaną do wybranego planu.',
    ],
    [
        'question' => 'Czy TIPIcms pomaga w SEO?',
        'answer' => 'Tak. System daje dobre podstawy techniczne do publikacji treści, metadata, FAQ, Open Graph i dalszej rozbudowy serwisu pod widoczność w wyszukiwarce.',
    ],
    [
        'question' => 'Czy TIPIcms to to samo co TypiCMS?',
        'answer' => 'Nie. TIPIcms to niezależny polski CMS SzokArt na licencji GPL-3.0. Nie jest forkiem ani wersją TypiCMS (typicms.org, Laravel). Oficjalna domena produktu to tipicms.pl.',
    ],
    [
        'question' => 'Czym TIPIcms nie jest?',
        'answer' => 'Nie jest platformą sklepu internetowego, nie ma marketplace wtyczek i nie dostarcza wielojęzyczności out of the box. Sklep to oferta Septsite, a nie rdzeń TIPIcms.',
    ],
    [
        'question' => 'Jak zacząć współpracę?',
        'answer' => 'Najlepiej przez krótki kontakt z opisem celu strony, liczby podstron, materiałów i oczekiwań wobec dalszej opieki. Na tej podstawie przygotowujemy kierunek wdrożenia i wycenę.',
    ],
];

$faqSchema = class_exists('Seo', false)
    ? Seo::faqPageJsonLd($faqItems)
    : null;
?>

<div class="tipi-home-page tipi-home-page--verve">

<section class="tipi-home-hero" aria-label="Wprowadzenie">
    <div class="tipi-home-hero-bg" aria-hidden="true"></div>
    <div class="container">
        <div class="tipi-home-hero-copy">
            <p class="tipi-home-brand">TIPIcms</p>
            <h1>Nowoczesna strona firmowa z prostym panelem i elastycznym modelem współpracy</h1>
            <p class="tipi-home-lead"><?php echo htmlspecialchars($definition, ENT_QUOTES, 'UTF-8'); ?></p>
            <p class="tipi-home-disambiguation"><?php echo htmlspecialchars($disambiguation, ENT_QUOTES, 'UTF-8'); ?></p>
            <div class="tipi-home-actions">
                <a class="btn btn-common" href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Poproś o wycenę</a>
                <a class="btn btn-common btn-outline" href="#mozliwosci">Zobacz możliwości</a>
            </div>
        </div>

        <div class="tipi-home-hero-visual">
            <img alt="Dashboard panelu TIPIcms" fetchpriority="high" <?php echo $framework->responsiveImage($assetBaseUrl . '/design/tipi/images/home_tipicms.png', '(min-width: 992px) 50vw, 100vw'); ?>>
        </div>
    </div>
</section>

<section class="tipi-home-trust" aria-label="Kluczowe liczby">
    <div class="container">
        <div class="tipi-proof-strip">
            <div class="tipi-proof-item">
                <strong>od 500 zł</strong>
                <span>start w abonamencie</span>
            </div>
            <div class="tipi-proof-item">
                <strong>2 modele</strong>
                <span>abonamentowy lub jednorazowy</span>
            </div>
            <div class="tipi-proof-item">
                <strong>3 pakiety</strong>
                <span>opieki w abonamencie</span>
            </div>
            <div class="tipi-proof-item">
                <strong>open source</strong>
                <span>core rozwijany przez SzokArt</span>
            </div>
        </div>
    </div>
</section>

<section class="tipi-home-section" id="korzysci">
    <div class="container">
        <div class="tipi-home-section-head fadeInUp text-center wow">
            <span class="tipi-section-label">Korzyści</span>
            <h2>Co dostajesz z TIPIcms?</h2>
            <p>Nie dostajesz samego silnika. Dostajesz gotowe wdrożenie strony, uporządkowaną strukturę treści, podstawy SEO i możliwość dalszego rozwoju projektu. Hosting i stała opieka są dostępne w modelu abonamentowym.</p>
        </div>

        <div class="tipi-feature-grid">
            <article class="tipi-feature-tile fadeInUp wow">
                <span class="tipi-feature-tile-num" aria-hidden="true">01</span>
                <h3>Prosty panel do edycji treści</h3>
                <p>Samodzielnie zarządzasz podstronami, aktualnościami, galeriami i podstawowymi treściami bez proszenia programisty o każdą drobną zmianę.</p>
            </article>
            <article class="tipi-feature-tile fadeInUp wow">
                <span class="tipi-feature-tile-num" aria-hidden="true">02</span>
                <h3>Content Builder</h3>
                <p>Budujesz strony z gotowych sekcji, bloków tekstowych, przycisków, FAQ, wideo, kart i układów dopasowanych do nowoczesnych stron firmowych.</p>
            </article>
            <article class="tipi-feature-tile fadeInUp wow">
                <span class="tipi-feature-tile-num" aria-hidden="true">03</span>
                <h3>SEO od początku</h3>
                <p>Strona jest przygotowana pod podstawy widoczności: meta dane, Open Graph, sitemap, robots.txt, poprawną strukturę treści i dalszą optymalizację.</p>
            </article>
            <article class="tipi-feature-tile fadeInUp wow">
                <span class="tipi-feature-tile-num" aria-hidden="true">04</span>
                <h3>Opieka po starcie</h3>
                <p>Po wdrożeniu nie zostajesz sam. W pakiecie możesz mieć hosting, aktualizacje, backupy, monitoring oraz pulę wsparcia technicznego.</p>
            </article>
            <article class="tipi-feature-tile fadeInUp wow">
                <span class="tipi-feature-tile-num" aria-hidden="true">05</span>
                <h3>Rozwój bez przebudowy</h3>
                <p>Dodajesz kolejne funkcje, moduły, integracje i sekcje wtedy, kiedy projekt zaczyna ich naprawdę potrzebować.</p>
            </article>
            <article class="tipi-feature-tile fadeInUp wow">
                <span class="tipi-feature-tile-num" aria-hidden="true">06</span>
                <h3>Przewidywalny koszt</h3>
                <p>Wybierasz abonament z przewidywalnym kosztem miesięcznym albo jednorazową realizację wycenioną przed rozpoczęciem prac.</p>
            </article>
        </div>
    </div>
</section>

<section class="tipi-home-section tipi-home-section--muted" id="panel">
    <div class="container">
        <div class="row tipi-split-row">
            <div class="col-md-7 fadeInLeft wow">
                <figure class="tipi-media-frame">
                    <img alt="Dashboard panelu administracyjnego TIPIcms" loading="lazy" <?php echo $framework->responsiveImage($assetBaseUrl . '/design/tipi/images/home/tipi-panel-dashboard.png', '(min-width: 992px) 50vw, 100vw'); ?>>
                </figure>
            </div>
            <div class="col-md-5 fadeInRight wow">
                <div class="tipi-home-section-head tipi-home-section-head--left">
                    <span class="tipi-section-label">Panel</span>
                    <h2>Zobacz panel w praktyce</h2>
                    <p>Strona główna pokazuje realny kierunek pracy w TIPIcms: panel do codziennej edycji, Content Builder, publikację treści i galerie.</p>
                </div>
                <div class="tipi-step-list">
                    <div class="tipi-step-item">
                        <span>01</span>
                        <div>
                            <h3>Strony i treści</h3>
                            <p>Redaktor może pracować na podstronach, aktualnościach i opisach bez ręcznej edycji plików.</p>
                        </div>
                    </div>
                    <div class="tipi-step-item">
                        <span>02</span>
                        <div>
                            <h3>Content Builder</h3>
                            <p>Gotowe sekcje pozwalają składać landing page, strony ofertowe i dokumentację w powtarzalny sposób.</p>
                        </div>
                    </div>
                    <div class="tipi-step-item">
                        <span>03</span>
                        <div>
                            <h3>Galerie i aktualności</h3>
                            <p>System porządkuje zdjęcia, wpisy, opisy i publikację materiałów potrzebnych po starcie strony.</p>
                        </div>
                    </div>
                </div>
                <a class="btn btn-common" href="<?php echo htmlspecialchars($featuresUrl, ENT_QUOTES, 'UTF-8'); ?>">Zobacz możliwości panelu</a>
            </div>
        </div>
    </div>
</section>

<section class="tipi-home-cta-band">
    <div class="container">
        <div class="tipi-cta-band-inner fadeInUp wow">
            <div class="tipi-cta-band-copy">
                <h2>Strona, którą można rozwijać etapami</h2>
                <p>TIPIcms sprawdza się tam, gdzie strona ma być realnym narzędziem pracy: do prezentacji oferty, publikowania aktualności, budowania widoczności w Google i pozyskiwania zapytań.</p>
            </div>
            <a class="btn btn-common btn-light" href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Porozmawiaj o projekcie</a>
        </div>
    </div>
</section>

<section class="tipi-home-section" id="mozliwosci">
    <div class="container">
        <div class="tipi-home-feature-list">
            <div class="tipi-split tipi-split--reverse">
                <div class="tipi-split-media fadeInLeft wow">
                    <figure class="tipi-media-frame">
                        <img alt="Najważniejsze możliwości systemu TIPIcms" class="tipi-feature-image" loading="lazy" <?php echo $framework->responsiveImage($assetBaseUrl . '/design/tipi/images/najwazniejszemozliwosci.png', '(min-width: 992px) 50vw, 100vw'); ?>>
                    </figure>
                </div>
                <div class="tipi-split-copy fadeInRight wow">
                    <span class="tipi-section-label">Dla kogo</span>
                    <h2>Dla firm, które chcą kontroli nad treścią i kosztem</h2>
                    <p>Dla firm i organizacji, które chcą mieć nowoczesną stronę, ale nie chcą tracić kontroli nad treścią, kosztami i dalszym rozwojem.</p>
                    <ul class="tipi-home-checklist">
                        <li>potrzebujesz strony firmowej z panelem CMS,</li>
                        <li>chcesz samodzielnie aktualizować treści,</li>
                        <li>planujesz publikować aktualności, galerie lub wpisy,</li>
                        <li>chcesz rozwijać stronę etapami,</li>
                        <li>zależy Ci na SEO, szybkości i stabilnym utrzymaniu,</li>
                        <li>szukasz jednej osoby lub zespołu do wdrożenia, opieki i dalszych zmian.</li>
                    </ul>
                    <div class="tipi-intent-links">
                        <a href="<?php echo htmlspecialchars($companyLandingUrl, ENT_QUOTES, 'UTF-8'); ?>">CMS dla strony firmowej</a>
                        <a href="<?php echo htmlspecialchars($clubLandingUrl, ENT_QUOTES, 'UTF-8'); ?>">Strona dla klubu</a>
                        <a href="<?php echo htmlspecialchars($careLandingUrl, ENT_QUOTES, 'UTF-8'); ?>">Strona z opieką</a>
                        <a href="<?php echo htmlspecialchars($priceLandingUrl, ENT_QUOTES, 'UTF-8'); ?>">Ile kosztuje strona</a>
                        <a href="<?php echo htmlspecialchars($localLandingUrl, ENT_QUOTES, 'UTF-8'); ?>">Wdrożenie Białystok</a>
                    </div>
                </div>
            </div>

            <div class="tipi-split">
                <div class="tipi-split-media fadeInLeft wow">
                    <figure class="tipi-media-frame">
                        <img alt="Dla kogo jest TIPIcms" class="tipi-feature-image" loading="lazy" <?php echo $framework->responsiveImage($assetBaseUrl . '/design/tipi/images/dlakogojesttipicms.png', '(min-width: 992px) 50vw, 100vw'); ?>>
                    </figure>
                </div>
                <div class="tipi-split-copy fadeInRight wow">
                    <span class="tipi-section-label">Rozwój</span>
                    <h2>TIPIcms rośnie razem z projektem</h2>
                    <p>Na początku może być prostą stroną firmową. Z czasem może rozwinąć się w większy serwis z aktualnościami, galeriami, dedykowanymi modułami, integracjami, API, webhookami i rozbudowanym Content Builderem.</p>
                    <h3>Rozwój TIPIcms</h3>
                    <p>Wersja <?php echo htmlspecialchars((string) tipi_version(), ENT_QUOTES, 'UTF-8'); ?> pozwala dopasować formularz newslettera i listy odbiorców w panelu. Kolejny planowany etap to kreator formularzy.</p>
                    <p><a href="/dokumentacja/roadmap">Zobacz plan rozwoju</a> · <a href="/dokumentacja/historia-wersji">Historia wersji</a></p>
                    <ul class="tipi-inline-tags">
                        <li>wdrożenie strony i panelu</li>
                        <li>podstawy SEO i Open Graph</li>
                        <li>szkolenie startowe</li>
                        <li>moduły, integracje i Content Builder</li>
                    </ul>
                </div>
            </div>

            <div class="tipi-split tipi-split--reverse" id="content-builder">
                <div class="tipi-split-media fadeInLeft wow">
                    <figure class="tipi-media-frame">
                        <img alt="Edycja treści w panelu TIPIcms" class="tipi-feature-image" loading="lazy" <?php echo $framework->responsiveImage($assetBaseUrl . '/design/tipi/images/home/bulider.png', '(min-width: 992px) 50vw, 100vw'); ?>>
                    </figure>
                </div>
                <div class="tipi-split-copy fadeInRight wow">
                    <span class="tipi-section-label">Content Builder</span>
                    <h2>Podstrony z gotowych sekcji</h2>
                    <p>Content Builder pozwala układać strony z powtarzalnych bloków: hero, tekst z obrazem, karty, FAQ, CTA i osadzone materiały. Dzięki temu redakcja nie musi za każdym razem zaczynać od pustego edytora.</p>
                    <ul class="tipi-inline-tags">
                        <li>sekcje ofertowe</li>
                        <li>kolejność bloków</li>
                        <li>podgląd przed publikacją</li>
                        <li>spójny układ treści</li>
                    </ul>
                    <div class="tipi-contact-strip">
                        <a href="<?php echo htmlspecialchars($builderUrl, ENT_QUOTES, 'UTF-8'); ?>">Zobacz stronę Content Buildera</a>
                    </div>
                </div>
            </div>

            <div class="tipi-split" id="wdrozenie">
                <div class="tipi-split-media fadeInLeft wow">
                    <div class="tipi-process-board">
                        <div class="tipi-process-step"><span>1</span><strong>Analiza celu i zakresu</strong></div>
                        <div class="tipi-process-step"><span>2</span><strong>Struktura strony i konfiguracja CMS</strong></div>
                        <div class="tipi-process-step"><span>3</span><strong>Publikacja, szkolenie i start</strong></div>
                        <div class="tipi-process-step"><span>4</span><strong>Przekazanie strony lub dalsza opieka</strong></div>
                    </div>
                </div>
                <div class="tipi-split-copy fadeInRight wow">
                    <span class="tipi-section-label">Wdrożenie</span>
                    <h2>Jak wygląda wdrożenie</h2>
                    <p>Zaczynamy od realnych potrzeb: jaka ma być struktura strony, jakie treści trzeba przygotować i co ma działać od pierwszego dnia. Na tej bazie uruchamiamy system, projektujemy układ treści i przygotowujemy panel do codziennej pracy.</p>
                    <p>Po wdrożeniu dostajesz działającą stronę i szkolenie. Możesz zakończyć współpracę na jednorazowej realizacji albo korzystać z dalszej opieki, hostingu, SEO i rozwoju funkcji w abonamencie.</p>
                    <div class="tipi-contact-strip">
                        <a href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Zapytaj o termin wdrożenia</a>
                        <?php if ($contactPhone !== '') { ?>
                        <span>lub zadzwoń: <a href="tel:<?php echo htmlspecialchars((string) $contactPhoneHref, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($contactPhone, ENT_QUOTES, 'UTF-8'); ?></a></span>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="tipi-home-section tipi-home-section--muted" id="wdrozenia">
    <div class="container">
        <div class="tipi-home-section-head fadeInUp text-center wow">
            <span class="tipi-section-label">Case studies</span>
            <h2>Przykładowe wdrożenia</h2>
            <p>TIPIcms jest bazą dla stron firmowych, usługowych i organizacyjnych. Pokazujemy klub sportowy, stronę zajęć oraz scenariusz wizytówki usługowej bez nazwy klienta.</p>
        </div>

        <div class="row">
            <div class="col-sm-4 fadeInUp wow">
                <article class="tipi-case-card">
                    <figure>
                        <img alt="Wdrożenie TIPIcms dla klubu sportowego Lisy Białystok" loading="lazy" <?php echo $framework->responsiveImage($assetBaseUrl . '/design/tipi/images/tipi_lisy.png', '(min-width: 992px) 50vw, 100vw'); ?>>
                    </figure>
                    <div class="tipi-case-body">
                        <span>klub sportowy</span>
                        <h3>Lisy Białystok</h3>
                        <p>Aktualności, mecze, terminarze, zawodnicy, galerie i treści redakcyjne prowadzone z panelu przygotowanego do regularnej pracy.</p>
                        <a href="<?php echo htmlspecialchars($lisyUrl, ENT_QUOTES, 'UTF-8'); ?>">Zobacz case study</a>
                    </div>
                </article>
            </div>
            <div class="col-sm-4 fadeInUp wow">
                <article class="tipi-case-card">
                    <figure>
                        <img alt="Wdrożenie TIPIcms dla strony zajęć i warsztatów Anvijoga" loading="lazy" <?php echo $framework->responsiveImage($assetBaseUrl . '/design/tipi/images/tipi_anvijoga.png', '(min-width: 992px) 50vw, 100vw'); ?>>
                    </figure>
                    <div class="tipi-case-body">
                        <span>zajęcia i warsztaty</span>
                        <h3>Anvijoga</h3>
                        <p>Strona usługowa z ofertą, wydarzeniami, formularzami, galeriami i treściami, które można szybko aktualizować po stronie klienta.</p>
                        <a href="<?php echo htmlspecialchars($anvijogaUrl, ENT_QUOTES, 'UTF-8'); ?>">Zobacz case study</a>
                    </div>
                </article>
            </div>
            <div class="col-sm-4 fadeInUp wow">
                <article class="tipi-case-card">
                    <figure>
                        <img alt="Scenariusz strony firmowej usługowej na TIPIcms" loading="lazy" <?php echo $framework->responsiveImage($assetBaseUrl . '/design/tipi/images/dlakogojesttipicms.png', '(min-width: 992px) 50vw, 100vw'); ?>>
                    </figure>
                    <div class="tipi-case-body">
                        <span>strona firmowa</span>
                        <h3>Scenariusz usługowy</h3>
                        <p>Wizytówka, oferta, aktualności i kontakt bez publikowania nazwy klienta. Powtarzalny zakres dla małej i średniej firmy.</p>
                        <a href="<?php echo htmlspecialchars($implementationsUrl . '/strona-firmowa', ENT_QUOTES, 'UTF-8'); ?>">Zobacz scenariusz</a>
                    </div>
                </article>
            </div>
            <div class="col-sm-12 fadeInUp text-center wow">
                <a class="btn btn-common btn-outline tipi-section-cta" href="<?php echo htmlspecialchars($implementationsUrl, ENT_QUOTES, 'UTF-8'); ?>">Zobacz wszystkie wdrożenia</a>
            </div>
        </div>
    </div>
</section>

<section class="tipi-home-section">
    <div class="container">
        <div class="tipi-home-section-head fadeInUp text-center wow">
            <span class="tipi-section-label">Porównanie</span>
            <h2>WordPress czy TIPIcms?</h2>
            <p>Nie chodzi o agresywne porównanie narzędzi. TIPIcms jest dobrym wyborem wtedy, gdy ważniejsze od dużego ekosystemu wtyczek są prosty panel, kontrolowany zakres i opieka nad wdrożeniem. <a href="<?php echo htmlspecialchars($wordpressPostUrl, ENT_QUOTES, 'UTF-8'); ?>">Czytaj porównanie WordPress czy TIPIcms</a>.</p>
        </div>

        <div class="tipi-compare-grid">
            <div class="tipi-compare-col fadeInLeft wow">
                <h3>WordPress bywa dobrym wyborem, gdy</h3>
                <ul>
                    <li>potrzebujesz gotowych wtyczek do wielu zewnętrznych scenariuszy,</li>
                    <li>zespół zna już ekosystem WordPressa i chce samodzielnie nim zarządzać,</li>
                    <li>akceptujesz większą odpowiedzialność za aktualizacje, motywy i dodatki.</li>
                </ul>
            </div>
            <div class="tipi-compare-col tipi-compare-col--accent fadeInRight wow">
                <h3>TIPIcms ma sens, gdy</h3>
                <ul>
                    <li>chcesz lekką stronę z panelem dopasowanym do faktycznych treści,</li>
                    <li>chcesz wybrać między jednorazowym wdrożeniem a hostingiem, aktualizacjami i wsparciem w abonamencie,</li>
                    <li>planujesz rozwijać serwis etapami bez dokładania przypadkowych rozszerzeń.</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="tipi-home-section tipi-home-section--muted">
    <div class="container">
        <div class="tipi-home-section-head fadeInUp text-center wow">
            <span class="tipi-section-label">Aktualności</span>
            <h2>Aktualności i rozwój systemu</h2>
            <p>TIPIcms jest rozwijany jako produkt: kolejne wersje porządkują panel, Content Builder, API, dokumentację i proces publikacji stron.</p>
        </div>

        <div class="tipi-news-grid">
            <a class="tipi-news-tile tipi-news-tile-link fadeInUp wow" href="<?php echo htmlspecialchars($functionsPostUrl, ENT_QUOTES, 'UTF-8'); ?>">
                <span>funkcje systemu</span>
                <h3>TIPIcms od środka</h3>
                <p>Najważniejsze funkcje CMS: strony, aktualności, galerie, SEO, panel i moduły rozwijane pod konkretne wdrożenia.</p>
            </a>
            <a class="tipi-news-tile tipi-news-tile-link fadeInUp wow" href="<?php echo htmlspecialchars($builderPostUrl, ENT_QUOTES, 'UTF-8'); ?>">
                <span>Content Builder</span>
                <h3>Budowanie podstron z sekcji</h3>
                <p>Jak builder pomaga tworzyć podstrony bez ręcznego składania HTML i bez rozbijania spójności projektu.</p>
            </a>
            <a class="tipi-news-tile tipi-news-tile-link fadeInUp wow" href="<?php echo htmlspecialchars($clubPostUrl, ENT_QUOTES, 'UTF-8'); ?>">
                <span>wdrożenia</span>
                <h3>TIPIcms dla klubu sportowego</h3>
                <p>Jak system porządkuje aktualności, mecze, składy i galerie na przykładzie wdrożenia Lisy Białystok.</p>
            </a>
        </div>

        <div class="tipi-news-actions fadeInUp wow">
            <a class="btn btn-common" href="<?php echo htmlspecialchars($postsUrl, ENT_QUOTES, 'UTF-8'); ?>">Przejdź do aktualności</a>
            <a class="btn btn-common btn-outline" href="<?php echo htmlspecialchars($docsUrl, ENT_QUOTES, 'UTF-8'); ?>">Zobacz dokumentację</a>
        </div>
    </div>
</section>

<section class="tipi-home-section tipi-pricing-section" id="pakiety">
    <div class="container">
        <div class="tipi-home-section-head fadeInUp text-center wow">
            <span class="tipi-section-label">Modele współpracy</span>
            <h2>Wybierz sposób realizacji</h2>
            <p>TIPIcms możesz zamówić w jednym z dwóch modeli: z abonamentem obejmującym hosting i opiekę albo jako jednorazową realizację bez hostingu.</p>
        </div>

        <div class="tipi-sales-models fadeInUp wow">
            <article class="tipi-sales-model tipi-sales-model--subscription">
                <div class="tipi-sales-model-label">Model 1</div>
                <h3>Abonamentowy</h3>
                <div class="tipi-sales-model-price"><strong>od 500 zł netto</strong><span>wpłaty startowej + wybrany pakiet</span></div>
                <p>Niższy koszt rozpoczęcia i stałe zaplecze techniczne po uruchomieniu strony.</p>
                <ul>
                    <li>realizacja i konfiguracja strony z panelem TIPIcms,</li>
                    <li>hosting, aktualizacje, backupy i monitoring,</li>
                    <li>miesięczna pula opieki zależna od pakietu,</li>
                    <li>możliwość dalszego rozwoju serwisu.</li>
                </ul>
                <a class="pricing-cta" href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Wybieram abonament</a>
            </article>

            <article class="tipi-sales-model tipi-sales-model--one-time">
                <div class="tipi-sales-model-label">Model 2</div>
                <h3>Realizacja jednorazowa</h3>
                <div class="tipi-sales-model-price"><strong>wycena indywidualna</strong><span>jedna płatność za uzgodniony zakres</span></div>
                <p>Gotowa strona przekazana po realizacji, bez zobowiązania do stałego abonamentu.</p>
                <ul>
                    <li>realizacja strony zgodnie z ustalonym zakresem,</li>
                    <li>panel TIPIcms i szkolenie z obsługi,</li>
                    <li>podstawowe SEO i przygotowanie do publikacji,</li>
                    <li>hosting nie jest objęty wyceną realizacji.</li>
                </ul>
                <a class="pricing-cta" href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Poproś o wycenę jednorazową</a>
            </article>
        </div>

        <div class="tipi-pricing-subhead fadeInUp text-center wow">
            <span class="tipi-section-label">Abonament</span>
            <h3>Wybierz pakiet opieki</h3>
            <p>Pakiety START, STANDARD i PREMIUM dotyczą modelu abonamentowego i zaczynają się po wpłacie startowej.</p>
        </div>

        <div class="tipi-hosting-included fadeInUp wow">
            <div>
                <span>Hosting TIPIcms w cenie</span>
                <h3>Nie musisz kupować osobnego hostingu</h3>
                <p>W ramach abonamentu zapewniamy hosting zoptymalizowany pod TIPIcms: 5 GB szybkiej przestrzeni NVMe z możliwością rozszerzenia, konfigurację, certyfikat SSL, kopie zapasowe, monitoring działania strony i bieżące utrzymanie środowiska.</p>
            </div>
            <a class="pricing-cta" href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Zapytaj o pakiet z hostingiem</a>
        </div>

        <div class="pricing-grid fadeInUp wow">
            <div class="pricing-card">
                <div class="pricing-tier">START</div>
                <h3>Pakiet START</h3>
                <div class="pricing-price"><span class="price-prefix">od</span> <span class="price-amount">100 zł</span> <span class="price-period">netto / mies.</span></div>
                <div class="pricing-note">Dla prostych stron firmowych i spokojnego wejścia.</div>
                <p class="pricing-desc">Dobry wybór, gdy chcesz wystartować szybko, utrzymać niski koszt i mieć bazową opiekę nad serwisem.</p>
                <div class="pricing-divider"></div>
                <div class="pricing-features">
                    <div class="pricing-feature"><div class="pricing-check">&#10003;</div><span>wdrożenie strony i panelu</span></div>
                    <div class="pricing-feature"><div class="pricing-check">&#10003;</div><span>dowolna liczba podstron i treści</span></div>
                    <div class="pricing-feature"><div class="pricing-check">&#10003;</div><span>aktualności, galerie i formularz kontaktowy</span></div>
                    <div class="pricing-feature"><div class="pricing-check">&#10003;</div><span>podstawowe SEO i Open Graph</span></div>
                    <div class="pricing-feature"><div class="pricing-check">&#10003;</div><span>hosting TIPIcms i utrzymanie</span></div>
                    <div class="pricing-feature"><div class="pricing-check">&#10003;</div><span>0,5 godziny opieki technicznej miesięcznie</span></div>
                </div>
                <a class="pricing-cta" href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Chcę wycenę START</a>
            </div>

            <div class="pricing-card featured pakiet_standard">
                <div class="pricing-badge">Najczęściej wybierany</div>
                <div class="pricing-tier">STANDARD</div>
                <h3>Pakiet STANDARD</h3>
                <div class="pricing-price"><span class="price-prefix">od</span> <span class="price-amount">200 zł</span> <span class="price-period">netto / mies.</span></div>
                <div class="pricing-note">Najlepszy balans kosztu i zakresu opieki.</div>
                <p class="pricing-desc">Dla firm, które chcą regularnie rozwijać stronę, publikować treści i mieć większy zapas wsparcia technicznego.</p>
                <div class="pricing-divider"></div>
                <div class="pricing-features">
                    <div class="pricing-feature"><div class="pricing-check">&#10003;</div><span>wszystko z pakietu START</span></div>
                    <div class="pricing-feature"><div class="pricing-check">&#10003;</div><span>SEO techniczne, schema i FAQ</span></div>
                    <div class="pricing-feature"><div class="pricing-check">&#10003;</div><span>większy zapas wsparcia do rozwoju serwisu</span></div>
                    <div class="pricing-feature"><div class="pricing-check">&#10003;</div><span>1 godzina opieki technicznej miesięcznie</span></div>
                </div>
                <a class="pricing-cta" href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Chcę wycenę STANDARD</a>
            </div>

            <div class="pricing-card">
                <div class="pricing-tier">PREMIUM</div>
                <h3>Pakiet PREMIUM</h3>
                <div class="pricing-price"><span class="price-prefix">od</span> <span class="price-amount">300 zł</span> <span class="price-period">netto / mies.</span></div>
                <div class="pricing-note">Dla stron, które mają rosnąć szybciej i szerzej.</div>
                <p class="pricing-desc">Opcja dla projektów wymagających większej elastyczności, indywidualnego tempa prac i stałej rozbudowy funkcji.</p>
                <div class="pricing-divider"></div>
                <div class="pricing-features">
                    <div class="pricing-feature"><div class="pricing-check">&#10003;</div><span>wszystko z pakietu STANDARD</span></div>
                    <div class="pricing-feature"><div class="pricing-check">&#10003;</div><span>szerszy zakres zmian i rozbudowy</span></div>
                    <div class="pricing-feature"><div class="pricing-check">&#10003;</div><span>indywidualnie ustalana pula wsparcia</span></div>
                </div>
                <a class="pricing-cta" href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Zapytaj o PREMIUM</a>
            </div>
        </div>

        <div class="tipi-pricing-note-card fadeInUp wow">
            <h3>Który model wybrać?</h3>
            <p>Abonament sprawdzi się, jeśli chcesz mieć hosting, aktualizacje i wsparcie w jednym miesięcznym pakiecie. Realizacja jednorazowa jest dla Ciebie, jeśli potrzebujesz gotowej strony i samodzielnie zapewniasz jej hosting oraz późniejsze utrzymanie.</p>
            <ul>
                <li>zakres, cena i model współpracy są ustalane przed startem,</li>
                <li>w abonamencie hosting i opieka są częścią wybranego pakietu,</li>
                <li>w realizacji jednorazowej hosting organizujesz i opłacasz osobno,</li>
                <li>w obu modelach stronę można później rozwijać o kolejne funkcje.</li>
            </ul>
        </div>
    </div>
</section>

<section class="tipi-home-section tipi-home-faq" id="faq">
    <div class="container">
        <div class="tipi-home-section-head fadeInUp text-center wow">
            <span class="tipi-section-label">FAQ</span>
            <h2>Najczęstsze pytania przed wdrożeniem</h2>
            <p>Dla pozostałych pytań — napisz lub zadzwoń. Chętnie przejdziemy przez zakres i model współpracy.</p>
        </div>

        <div class="tipi-faq-accordion fadeInUp wow">
            <?php foreach ($faqItems as $index => $faqItem) { ?>
            <details class="tipi-faq-item"<?php echo $index === 0 ? ' open' : ''; ?>>
                <summary><?php echo htmlspecialchars($faqItem['question'], ENT_QUOTES, 'UTF-8'); ?></summary>
                <div class="tipi-faq-answer">
                    <p><?php echo htmlspecialchars($faqItem['answer'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </details>
            <?php } ?>
        </div>
    </div>
</section>

<section class="tipi-home-final">
    <div class="container">
        <div class="tipi-final-inner fadeInUp wow">
            <div class="tipi-final-copy">
                <h2>Chcesz nową stronę albo uporządkować obecną?</h2>
                <p>Napisz, czego potrzebujesz: nowego wdrożenia, migracji treści, rozbudowy funkcji albo stałej opieki nad stroną. Na tej podstawie przygotujemy propozycję wdrożenia TIPIcms dopasowaną do Twojego projektu.</p>
            </div>
            <div class="tipi-final-actions">
                <a class="btn btn-common" href="<?php echo htmlspecialchars($contactUrl, ENT_QUOTES, 'UTF-8'); ?>">Skontaktuj się</a>
                <a class="btn btn-common btn-outline" href="#pakiety">Zobacz pakiety</a>
                <?php if ($contactPhone !== '') { ?>
                <a class="tipi-cta-phone" href="tel:<?php echo htmlspecialchars((string) $contactPhoneHref, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($contactPhone, ENT_QUOTES, 'UTF-8'); ?></a>
                <?php } ?>
            </div>
        </div>
    </div>
</section>

</div>

<script type="application/ld+json"><?php echo json_encode($serviceSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
<?php if (is_array($faqSchema)) { ?>
<script type="application/ld+json"><?php echo json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
<?php } ?>
