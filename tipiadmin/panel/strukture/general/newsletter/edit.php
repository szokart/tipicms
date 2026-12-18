<?php

global $parameters;
global $newsletterModule;

$subscriberId = (int) ($parameters[2] ?? 0);
$subscriber = $newsletterModule->getSubscriber($subscriberId);
$groups = $newsletterModule->getActiveGroups();
$selectedGroupIds = $subscriberId > 0 ? $newsletterModule->getSubscriberGroupIds($subscriberId) : [];
$title = $subscriberId > 0 ? 'Edycja kontaktu' : 'Nowy kontakt';
$customFields = $newsletterModule->formatCustomFields($subscriber['custom_fields'] ?? null);
?>

<section class="content-header">
  <h1><?php echo $title; ?></h1>
</section>

<section class="content">
  <form method="post" action="<?php echo framework::getUrla('save'); ?>">
    <input type="hidden" name="keyform" value="<?php echo keyform::getKf(); ?>">
    <?php if ($subscriberId > 0): ?>
      <input type="hidden" name="id" value="<?php echo (int) $subscriber['id']; ?>">
    <?php endif; ?>

    <div class="row">
      <div class="col-md-6">
        <div class="box box-primary">
          <div class="box-header with-border"><h3 class="box-title">Dane kontaktu</h3></div>
          <div class="box-body">
            <div class="mb-3">
              <label for="subscriber-email">E-mail</label>
              <input type="email" class="form-control" id="subscriber-email" name="email" required value="<?php echo htmlspecialchars((string) $subscriber['email']); ?>">
            </div>
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="subscriber-first-name">Imie <small class="text-muted">{{imie}}</small></label>
                  <input type="text" class="form-control" id="subscriber-first-name" name="first_name" value="<?php echo htmlspecialchars((string) ($subscriber['first_name'] ?? '')); ?>">
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="subscriber-last-name">Nazwisko <small class="text-muted">{{nazwisko}}</small></label>
                  <input type="text" class="form-control" id="subscriber-last-name" name="last_name" value="<?php echo htmlspecialchars((string) ($subscriber['last_name'] ?? '')); ?>">
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="subscriber-company">Firma <small class="text-muted">{{firma}}</small></label>
                  <input type="text" class="form-control" id="subscriber-company" name="company" value="<?php echo htmlspecialchars((string) ($subscriber['company'] ?? '')); ?>">
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="subscriber-outlet">Redakcja <small class="text-muted">{{redakcja}}</small></label>
                  <input type="text" class="form-control" id="subscriber-outlet" name="outlet" value="<?php echo htmlspecialchars((string) ($subscriber['outlet'] ?? '')); ?>">
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="subscriber-role">Stanowisko <small class="text-muted">{{stanowisko}}</small></label>
                  <input type="text" class="form-control" id="subscriber-role" name="role" value="<?php echo htmlspecialchars((string) ($subscriber['role'] ?? '')); ?>">
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="subscriber-phone">Telefon</label>
                  <input type="text" class="form-control" id="subscriber-phone" name="phone" value="<?php echo htmlspecialchars((string) ($subscriber['phone'] ?? '')); ?>">
                </div>
              </div>
            </div>
            <div class="mb-3">
              <label for="subscriber-status">Status</label>
              <select class="form-control" id="subscriber-status" name="status">
                <?php foreach (['active' => 'aktywny — dostaje wysylki', 'pending' => 'oczekuje potwierdzenia zapisu', 'unsubscribed' => 'wypisany', 'bounced' => 'odbicia — adres nie dziala'] as $status => $label): ?>
                  <option value="<?php echo $status; ?>"<?php echo (($subscriber['status'] ?? 'active') === $status) ? ' selected' : ''; ?>><?php echo $label; ?></option>
                <?php endforeach; ?>
              </select>
              <?php if ((int) ($subscriber['bounce_count'] ?? 0) > 0): ?>
                <p class="form-text text-danger">Odbicia tego adresu: <?php echo (int) $subscriber['bounce_count']; ?>.</p>
              <?php endif; ?>
            </div>
            <div class="mb-3">
              <label for="subscriber-custom-fields">Pola wlasne</label>
              <textarea class="form-control" id="subscriber-custom-fields" name="custom_fields" rows="4"
                        placeholder="nip = 1234567890&#10;miasto = Bialystok"><?php echo htmlspecialchars($customFields); ?></textarea>
              <p class="form-text">Jedna para <code>klucz = wartosc</code> na linie. W tresci maila uzyj <code>{{pole:nip}}</code>.</p>
            </div>
            <div class="mb-3">
              <label for="subscriber-notes">Notatka</label>
              <textarea class="form-control" id="subscriber-notes" name="notes" rows="3"><?php echo htmlspecialchars((string) ($subscriber['notes'] ?? '')); ?></textarea>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-6">
        <div class="box box-info">
          <div class="box-header with-border"><h3 class="box-title">Listy</h3></div>
          <div class="box-body">
            <?php if ($groups === []): ?>
              <p class="text-muted">Brak aktywnych list.</p>
            <?php else: ?>
              <?php foreach ($groups as $group): ?>
                <?php $groupId = (int) $group['id']; ?>
                <div class="checkbox">
                  <label>
                    <input type="checkbox" name="group_ids[]" value="<?php echo $groupId; ?>"<?php echo in_array($groupId, $selectedGroupIds, true) ? ' checked' : ''; ?>>
                    <?php echo htmlspecialchars((string) $group['name']); ?>
                  </label>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <div class="box box-warning">
          <div class="box-header with-border"><h3 class="box-title">Zgoda i RODO</h3></div>
          <div class="box-body">
            <div class="mb-3">
              <label for="subscriber-legal-basis">Podstawa przetwarzania</label>
              <select class="form-control" id="subscriber-legal-basis" name="legal_basis">
                <?php
                $bases = [
                    'consent' => 'zgoda (newsletter, osoby prywatne)',
                    'legitimate_interest' => 'uzasadniony interes (kontakt B2B: partner, media)',
                    'contract' => 'umowa',
                ];
                ?>
                <?php foreach ($bases as $value => $label): ?>
                  <option value="<?php echo $value; ?>"<?php echo (($subscriber['legal_basis'] ?? 'consent') === $value) ? ' selected' : ''; ?>><?php echo $label; ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <?php $isConsentBasis = (string) ($subscriber['legal_basis'] ?? 'consent') === 'consent'; ?>

            <div class="checkbox">
              <label>
                <input type="checkbox" name="consent_granted" value="1"<?php echo !empty($subscriber['consent_granted']) ? ' checked' : ''; ?>>
                Podstawa przetwarzania jest potwierdzona
              </label>
            </div>

            <?php if (!$isConsentBasis): ?>
              <p class="form-text">
                Przy uzasadnionym interesie nie zapisujemy zgody ani jej IP — liczy sie data i zrodlo pozyskania
                ogolnodostepnego adresu. Pole IP zostaje puste celowo.
              </p>
            <?php endif; ?>

            <div class="mb-3">
              <label for="subscriber-consent-source">Zrodlo pozyskania</label>
              <input type="text" class="form-control" id="subscriber-consent-source" name="consent_source"
                     placeholder="np. formularz www, spotkanie 2026-10-02, baza prasowa"
                     value="<?php echo htmlspecialchars((string) ($subscriber['consent_source'] ?? '')); ?>">
            </div>

            <div class="mb-3">
              <label for="subscriber-consent-label">Tresc zgody / klauzuli</label>
              <input type="text" class="form-control" id="subscriber-consent-label" name="consent_label" value="<?php echo htmlspecialchars((string) ($subscriber['consent_label'] ?? '')); ?>">
            </div>
            <div class="mb-3">
              <label for="subscriber-consent-text">Opis / uzasadnienie</label>
              <textarea class="form-control" id="subscriber-consent-text" name="consent_text" rows="4"><?php echo htmlspecialchars((string) ($subscriber['consent_text'] ?? '')); ?></textarea>
            </div>

            <?php if ($subscriberId > 0): ?>
              <table class="table table-condensed">
                <tbody>
                  <tr><td>Zrodlo wpisu</td><td><code><?php echo htmlspecialchars((string) ($subscriber['source'] ?? 'admin')); ?></code></td></tr>
                  <tr>
                    <td><?php echo $isConsentBasis ? 'Data zgody' : 'Data pozyskania'; ?></td>
                    <td><?php echo htmlspecialchars((string) ($subscriber['consent_at'] ?? '-')); ?></td>
                  </tr>
                  <tr>
                    <td>IP zgody</td>
                    <td>
                      <?php if ($isConsentBasis): ?>
                        <?php echo htmlspecialchars((string) ($subscriber['consent_ip'] ?? '-')); ?>
                      <?php else: ?>
                        <span class="text-muted">nie dotyczy (uzasadniony interes)</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                  <tr><td>Potwierdzenie zapisu</td><td><?php echo htmlspecialchars((string) ($subscriber['confirmed_at'] ?? '-')); ?></td></tr>
                  <tr><td>Wypis</td><td><?php echo htmlspecialchars((string) ($subscriber['unsubscribed_at'] ?? '-')); ?></td></tr>
                  <tr><td>Ostatnia wysylka</td><td><?php echo htmlspecialchars((string) ($subscriber['last_sent_at'] ?? '-')); ?></td></tr>
                </tbody>
              </table>
            <?php endif; ?>
          </div>
          <div class="box-footer">
            <button type="submit" class="btn btn-primary btn-flat"><i class="fa fa-save"></i> Zapisz</button>
            <a href="<?php echo framework::getUrla(''); ?>" class="btn btn-outline-secondary btn-flat">Wroc do listy</a>
          </div>
        </div>
      </div>
    </div>
  </form>
</section>
