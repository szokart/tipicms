<?php

global $newsletterModule;

$settings = $newsletterModule->getSettings();
$stats = $newsletterModule->getStats();
$forms = array_column($newsletterModule->getForms(), null, 'id');
$form = $forms[(int) ($_GET['form_id'] ?? 0)] ?? reset($forms);
$selectedGroups = preg_split('/\D+/', (string) ($form['group_ids'] ?? '')) ?: [];
$escape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$kf = keyform::getKf();
$senderFromSmtp = (string) (Wind::getInfo('smtp_mail') ?: Wind::getInfo('smtp_from') ?: Wind::getInfo('site_email') ?: '');
$smtpHost = (string) (Wind::getInfo('smtp_host') ?: '');
$smtpPort = (string) (Wind::getInfo('smtp_port') ?: '');
?>

<section class="content-header">
  <h1>Ustawienia mailingu <small>limity wysyłki, nadawca, stopka</small></h1>
</section>

<section class="content">
  <div class="row">
    <div class="col-md-7">
      <div class="box box-primary">
        <div class="box-header with-border"><h3 class="box-title">Konfiguracja</h3></div>
        <form method="post" action="<?php echo framework::getUrla('settings-save'); ?>">
          <div class="box-body">
            <input type="hidden" name="keyform" value="<?php echo $kf; ?>">

            <h4>Formularz zapisu</h4>
            <?php if ($form): ?>
              <?php foreach ($forms as $option): ?>
                <a class="btn btn-sm <?php echo $option['id'] == $form['id'] ? 'btn-primary' : 'btn-default'; ?>"
                   href="<?php echo $escape(framework::getUrla('settings') . '?form_id=' . (int) $option['id']); ?>">
                  <?php echo $escape($option['name']); ?>
                </a>
              <?php endforeach; ?>
              <input type="hidden" name="form_id" value="<?php echo (int) $form['id']; ?>">
              <?php foreach ([
                'title' => 'Tytuł', 'description' => 'Opis', 'consent_label' => 'Treść zgody',
                'submit_label' => 'Przycisk zapisu', 'success_message' => 'Komunikat po zapisie',
                'error_message' => 'Komunikat o błędzie',
              ] as $key => $label): ?>
                <div class="mb-3">
                  <label for="form_<?php echo $key; ?>"><?php echo $label; ?></label>
                  <textarea class="form-control" rows="2" name="form_<?php echo $key; ?>" id="form_<?php echo $key; ?>"
                    <?php echo in_array($key, ['consent_label', 'submit_label'], true) ? 'required' : ''; ?>
                    maxlength="<?php echo ['title'=>255, 'consent_label'=>255, 'submit_label'=>100][$key] ?? 16000; ?>"><?php echo $escape($form[$key] ?? ''); ?></textarea>
                </div>
              <?php endforeach; ?>
              <fieldset>
                <legend>Grupy dla nowych zapisów</legend>
                <?php foreach ($newsletterModule->getActiveGroups() as $group): ?>
                  <label><input type="checkbox" name="form_groups[]" value="<?php echo (int) $group['id']; ?>"
                    <?php echo in_array((string) $group['id'], $selectedGroups, true) ? 'checked' : ''; ?>>
                    <?php echo $escape($group['name']); ?></label>
                <?php endforeach; ?>
              </fieldset>
            <?php endif; ?>
            <h4>Ustawienia wspólne dla wszystkich formularzy</h4>
            <label for="accent_color">Kolor przycisków</label>
            <input id="accent_color" type="color" name="accent_color" value="<?php echo $escape($settings['accent_color']); ?>">
            <div class="mb-3">
              <label for="confirm_subject">Temat wiadomości potwierdzającej zapis</label>
              <input class="form-control" id="confirm_subject" name="confirm_subject" maxlength="255" value="<?php echo $escape($settings['confirm_subject']); ?>">
              <label for="confirm_label">Przycisk potwierdzenia</label>
              <input class="form-control" id="confirm_label" name="confirm_label" maxlength="100" value="<?php echo $escape($settings['confirm_label']); ?>">
            </div>
            <hr>
            <h4>Limity wysyłki</h4>
            <div class="row">
              <div class="col-md-4">
                <div class="mb-3">
                  <label for="newsletter-per-run">Maks. maili na jeden przebieg crona</label>
                  <input type="number" class="form-control" id="newsletter-per-run" name="per_run" min="1" max="200" value="<?php echo (int) $settings['per_run']; ?>">
                </div>
              </div>
              <div class="col-md-4">
                <div class="mb-3">
                  <label for="newsletter-per-hour">Maks. maili na godzinę</label>
                  <input type="number" class="form-control" id="newsletter-per-hour" name="per_hour" min="0" max="5000" value="<?php echo (int) $settings['per_hour']; ?>">
                  <p class="form-text">0 = bez limitu.</p>
                </div>
              </div>
              <div class="col-md-4">
                <div class="mb-3">
                  <label for="newsletter-max-attempts">Prób na adres</label>
                  <input type="number" class="form-control" id="newsletter-max-attempts" name="max_attempts" min="1" max="10" value="<?php echo (int) $settings['max_attempts']; ?>">
                </div>
              </div>
            </div>
            <p class="text-muted">
              Limit godzinowy chroni skrzynkę nadawcy przed blokadą po stronie serwera pocztowego.
              W ostatniej godzinie wyszło: <strong><?php echo (int) $stats['sent_last_hour']; ?></strong> wiadomości.
            </p>

            <hr>
            <h4>Nadawca</h4>
            <div class="mb-3">
              <label for="newsletter-from-name">Nazwa nadawcy</label>
              <input type="text" class="form-control" id="newsletter-from-name" name="from_name"
                     placeholder="np. Nazwa firmy" value="<?php echo htmlspecialchars((string) $settings['from_name']); ?>">
            </div>
            <div class="mb-3">
              <label for="newsletter-reply-to">Domyślny Reply-To</label>
              <input type="email" class="form-control" id="newsletter-reply-to" name="reply_to" value="<?php echo htmlspecialchars((string) $settings['reply_to']); ?>">
              <p class="form-text">Adres, na który mają trafiać odpowiedzi odbiorców.</p>
            </div>

            <hr>
            <h4>Stopka i wypis</h4>
            <div class="mb-3">
              <label for="newsletter-footer">Stopka maila</label>
              <textarea class="form-control" id="newsletter-footer" name="footer_text" rows="4"
                        placeholder="Dane nadawcy: nazwa, adres, NIP, kontakt"><?php echo htmlspecialchars((string) $settings['footer_text']); ?></textarea>
              <p class="form-text">Dopisujemy ją razem z linkiem wypisu na końcu każdej wiadomości, która nie ma własnej stopki. Można używać znaczników, np. <code>{{site_name}}</code>.</p>
            </div>
            <div class="mb-3">
              <label for="newsletter-unsubscribe-mailto">Adres do wypisu mailem</label>
              <input type="email" class="form-control" id="newsletter-unsubscribe-mailto" name="unsubscribe_mailto" value="<?php echo htmlspecialchars((string) $settings['unsubscribe_mailto']); ?>">
              <p class="form-text">Trafia do nagłówka <code>List-Unsubscribe</code> obok linku. Opcjonalny, ale dobrze widziany przez Gmail.</p>
            </div>
            <div class="mb-3">
              <label for="newsletter-privacy-url">Link do polityki prywatności</label>
              <input type="text" class="form-control" id="newsletter-privacy-url" name="privacy_url" value="<?php echo htmlspecialchars((string) $settings['privacy_url']); ?>">
            </div>
          </div>
          <div class="box-footer">
            <button type="submit" class="btn btn-primary btn-flat"><i class="fa fa-save"></i> Zapisz ustawienia</button>
            <a href="<?php echo framework::getUrla(''); ?>" class="btn btn-outline-secondary btn-flat">Wróć</a>
          </div>
        </form>
      </div>
    </div>

    <div class="col-md-5">
      <div class="box box-info">
        <div class="box-header with-border"><h3 class="box-title">Stan konfiguracji poczty</h3></div>
        <div class="box-body">
          <table class="table table-condensed">
            <tbody>
              <tr>
                <td>Serwer SMTP</td>
                <td>
                  <?php if ($smtpHost !== ''): ?>
                    <code><?php echo htmlspecialchars($smtpHost . ($smtpPort !== '' ? ':' . $smtpPort : '')); ?></code>
                  <?php else: ?>
                    <span class="label label-danger">brak</span>
                  <?php endif; ?>
                </td>
              </tr>
              <tr>
                <td>Adres nadawcy</td>
                <td>
                  <?php if ($senderFromSmtp !== ''): ?>
                    <code><?php echo htmlspecialchars($senderFromSmtp); ?></code>
                  <?php else: ?>
                    <span class="label label-danger">brak</span>
                  <?php endif; ?>
                </td>
              </tr>
            </tbody>
          </table>
          <p class="text-muted" style="margin:0;">
            Adres nadawcy i hasło ustawia się w <strong>Ustawienia &rarr; Poczta SMTP</strong>, razem z przyciskiem
            <strong>Testuj SMTP</strong>. Domena może mieć DMARC w trybie strict, więc adres w polu From musi być
            skrzynką tej domeny — dlatego kampania może zmieniać tylko nazwę nadawcy i Reply-To.
          </p>
        </div>
      </div>

      <div class="box box-warning">
        <div class="box-header with-border"><h3 class="box-title">Cron kolejki</h3></div>
        <div class="box-body">
          <p>Kolejka rusza z zadania cron modułu. Na serwerze powinien być wpis uruchamiany <strong>co minutę</strong>:</p>
          <pre style="white-space:pre-wrap;">* * * * * /usr/bin/php <?php echo htmlspecialchars((string) (defined('ROOT_DIR') ? ROOT_DIR : '')); ?>sky/cron.php &gt;/dev/null 2&gt;&amp;1</pre>
          <p class="text-muted" style="margin:0;">
            Po aktualizacji sprawdź zachowany harmonogram zadania i limity powyżej.
            Na każdej instalacji uruchamiaj tylko jeden proces wysyłki.
          </p>
        </div>
      </div>
    </div>
  </div>
</section>
