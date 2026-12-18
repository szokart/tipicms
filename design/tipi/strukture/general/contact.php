<?php
$data = $text->getData();
$contactAddress = trim((string) Wind::getInfo('contact_address'));
$contactPhone = trim((string) Wind::getInfo('contact_phone'));
$contactEmail = trim((string) Wind::getInfo('site_email'));
$contactNip = trim((string) Wind::getInfo('contact_nip'));
$contactRegon = trim((string) Wind::getInfo('contact_regon'));

$formData = array(
    'imie' => (string) ($_POST['imie'] ?? ''),
    'emailx' => (string) ($_POST['emailx'] ?? ''),
    'tel' => (string) ($_POST['tel'] ?? ''),
    'cel_strony' => (string) ($_POST['cel_strony'] ?? ''),
    'liczba_podstron' => (string) ($_POST['liczba_podstron'] ?? ''),
    'stara_strona' => (string) ($_POST['stara_strona'] ?? ''),
    'model_wspolpracy' => (string) ($_POST['model_wspolpracy'] ?? ''),
    'tresc' => (string) ($_POST['tresc'] ?? ''),
);
?>

<div class="row tipi-contact-page">
    <div class="col-md-6 col-sm-12">
        <div class="tipi-contact-intro">
            <h1 class="margin-bottom">Kontakt i wycena wdrożenia</h1>
            <p>Masz pytania o nową stronę, migrację obecnego serwisu, rozbudowę funkcji albo dalszą opiekę techniczną? Napisz, z jakim projektem startujesz i jaki efekt chcesz osiągnąć.</p>
            <p>Najlepiej opisz, ile podstron planujesz, jakie treści masz już gotowe, czy potrzebujesz aktualności, galerii, formularzy oraz czy interesuje Cię jednorazowy start czy model z abonamentem i rozwojem.</p>

            <?php if (!empty($data['tresc'])) { ?>
            <div class="tipi-contact-copy">
                <?php echo Wind::popTresc($data['tresc']); ?>
            </div>
            <?php } ?>
        </div>

        <div class="tipi-contact-card">
            <h2>Co warto przesłać w briefie</h2>
            <ul class="tipi-contact-list">
                <li>cel strony i główna grupa odbiorców,</li>
                <li>liczba sekcji lub podstron,</li>
                <li>informacje, czy trzeba przenieść treść ze starego serwisu,</li>
                <li>oczekiwania wobec SEO, bloga, galerii i formularzy,</li>
                <li>czy po starcie potrzebna będzie stała opieka techniczna.</li>
            </ul>
        </div>

        <div class="tipi-contact-card">
            <h2>Dane kontaktowe</h2>
            <?php if ($contactAddress !== '') { ?>
            <p><strong>Adres:</strong><br><?php echo nl2br(htmlspecialchars($contactAddress, ENT_QUOTES, 'UTF-8')); ?></p>
            <?php } ?>
            <?php if ($contactPhone !== '') { ?>
            <p><strong>Telefon:</strong> <a href="tel:<?php echo htmlspecialchars(preg_replace('/\s+/', '', $contactPhone), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($contactPhone, ENT_QUOTES, 'UTF-8'); ?></a></p>
            <?php } ?>
            <?php if ($contactEmail !== '') { ?>
            <p><strong>E-mail:</strong> <a href="mailto:<?php echo htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8'); ?></a></p>
            <?php } ?>
            <?php if ($contactNip !== '' || $contactRegon !== '') { ?>
            <p>
                <?php if ($contactNip !== '') { ?><strong>NIP:</strong> <?php echo htmlspecialchars($contactNip, ENT_QUOTES, 'UTF-8'); ?><br><?php } ?>
                <?php if ($contactRegon !== '') { ?><strong>REGON:</strong> <?php echo htmlspecialchars($contactRegon, ENT_QUOTES, 'UTF-8'); ?><?php } ?>
            </p>
            <?php } ?>
        </div>
    </div>

    <div class="col-md-6 col-sm-12">
        <div class="tipi-contact-card tipi-contact-form-card">
            <h2 class="margin-bottom">Formularz kontaktowy</h2>
            <p class="tipi-contact-form-note">Im bardziej konkretnie opiszesz potrzeby, tym szybciej przygotujemy sensowny kierunek wdrożenia i wycenę.</p>
            <?php
            if (isset($text) && method_exists($text, 'hasFormMessage') && $text->hasFormMessage()) {
                echo $text->renderFormMessage();
            } elseif (class_exists('tipi', false) && tipi::hasMessages()) {
                tipi::echoMsg();
            }
            ?>

            <form id="contact-form" method="post" action="">
                <?php echo keyform::renderKeyField(); ?>
                <div class="mb-3">
                    <label class="form-label" for="contact-imie">Imię i nazwisko (wymagane)</label>
                    <input id="contact-imie" type="text" name="imie" class="form-control" required="required" aria-required="true" autocomplete="name" placeholder="np. Jan Kowalski" value="<?php echo htmlspecialchars($formData['imie'], ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="contact-email">Adres e-mail (wymagane)</label>
                    <input id="contact-email" type="email" name="emailx" class="form-control" required="required" aria-required="true" autocomplete="email" placeholder="np. jan@firma.pl" value="<?php echo htmlspecialchars($formData['emailx'], ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="contact-tel">Telefon <span class="tipi-optional">(opcjonalnie)</span></label>
                    <input id="contact-tel" type="text" name="tel" class="form-control" autocomplete="tel" placeholder="np. +48 600 000 000" value="<?php echo htmlspecialchars($formData['tel'], ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="contact-cel">Cel strony <span class="tipi-optional">(brief)</span></label>
                    <input id="contact-cel" type="text" name="cel_strony" class="form-control" placeholder="np. strona firmowa, klub, zajęcia" value="<?php echo htmlspecialchars($formData['cel_strony'], ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="contact-podstrony">Liczba podstron <span class="tipi-optional">(szacunkowo)</span></label>
                    <input id="contact-podstrony" type="text" name="liczba_podstron" class="form-control" placeholder="np. 5–8" value="<?php echo htmlspecialchars($formData['liczba_podstron'], ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="contact-stara">Czy jest stara strona?</label>
                    <select id="contact-stara" name="stara_strona" class="form-control">
                        <option value=""<?php echo $formData['stara_strona'] === '' ? ' selected' : ''; ?>>Wybierz</option>
                        <option value="tak"<?php echo $formData['stara_strona'] === 'tak' ? ' selected' : ''; ?>>Tak, chcę przenieść treści</option>
                        <option value="nie"<?php echo $formData['stara_strona'] === 'nie' ? ' selected' : ''; ?>>Nie, start od nowa</option>
                        <option value="nie wiem"<?php echo $formData['stara_strona'] === 'nie wiem' ? ' selected' : ''; ?>>Jeszcze nie wiem</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="contact-model">Model współpracy</label>
                    <select id="contact-model" name="model_wspolpracy" class="form-control">
                        <option value=""<?php echo $formData['model_wspolpracy'] === '' ? ' selected' : ''; ?>>Wybierz</option>
                        <option value="abonament"<?php echo $formData['model_wspolpracy'] === 'abonament' ? ' selected' : ''; ?>>Abonament z hostingiem i opieką</option>
                        <option value="jednorazowo"<?php echo $formData['model_wspolpracy'] === 'jednorazowo' ? ' selected' : ''; ?>>Realizacja jednorazowa</option>
                        <option value="nie wiem"<?php echo $formData['model_wspolpracy'] === 'nie wiem' ? ' selected' : ''; ?>>Chcę rekomendację</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="contact-tresc">Treść wiadomości (wymagane)</label>
                    <textarea id="contact-tresc" name="tresc" class="form-control" rows="8" required="required" aria-required="true" placeholder="Napisz, czego dotyczy projekt: nowa strona, migracja, opieka techniczna, rozbudowa funkcji, planowany termin startu."><?php echo htmlspecialchars($formData['tresc'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>
                <div class="mb-3">
                    <input type="submit" class="btn btn-submit" value="Wyślij wiadomość">
                </div>
            </form>
        </div>
    </div>
</div>
