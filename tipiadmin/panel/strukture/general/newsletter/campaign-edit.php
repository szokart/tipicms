<?php

global $parameters;
global $newsletterModule;

$campaignId = (int) ($parameters[2] ?? 0);
$campaign = $newsletterModule->getCampaign($campaignId);
$targetFilter = $newsletterModule->getCampaignTargetFilter($campaign);
$templates = $newsletterModule->getActiveTemplates();
$groups = $newsletterModule->getGroups();
$subscribers = $newsletterModule->getActiveSubscribers();
$settings = $newsletterModule->getSettings();
$tokens = $newsletterModule->getSupportedTokens();
$title = $campaignId > 0 ? 'Edycja kampanii' : 'Nowa kampania';
$scheduledAt = !empty($campaign['scheduled_at']) ? date('Y-m-d\TH:i', strtotime((string) $campaign['scheduled_at'])) : '';
$kf = keyform::getKf();
$preview = $campaignId > 0 ? $newsletterModule->previewCampaign($campaignId) : null;
?>

<section class="content-header">
  <h1><?php echo $title; ?> <small>wysylka seryjna do wybranej listy</small></h1>
</section>

<section class="content">
  <?php if ($campaignId > 0): ?>
  <div class="row">
    <div class="col-md-12">
      <div class="box box-solid box-info">
        <div class="box-header with-border"><h3 class="box-title">Wysylka testowa</h3></div>
        <form method="post" action="<?php echo framework::getUrla('send-test'); ?>">
          <div class="box-body">
            <input type="hidden" name="keyform" value="<?php echo $kf; ?>">
            <input type="hidden" name="id" value="<?php echo $campaignId; ?>">
            <div class="row g-2 align-items-end">
              <div class="col-md-5">
                <label for="newsletter-test-email">Adres do testu</label>
                <input type="email" class="form-control" id="newsletter-test-email" name="test_email" required
                       value="<?php echo htmlspecialchars((string) (Wind::getInfo('site_email') ?: '')); ?>">
              </div>
              <div class="col-md-7">
                <button type="submit" class="btn btn-info btn-flat"><i class="fa fa-envelope-o"></i> Wyslij test</button>
                <span class="text-muted" style="margin-left:10px;">
                  Zapisz zmiany przed testem. Sprawdz skrzynke <strong>i folder Spam</strong>.
                  <?php if (!empty($campaign['test_sent_at'])): ?>
                    Ostatni test: <?php echo htmlspecialchars((string) $campaign['test_sent_at']); ?>.
                  <?php endif; ?>
                </span>
              </div>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($preview !== null && $preview['missing'] !== []): ?>
  <div class="row">
    <div class="col-md-12">
      <div class="alert alert-warning">
        <strong>Uwaga:</strong> w tresci sa znaczniki bez wartosci dla czesci odbiorcow:
        <code><?php echo htmlspecialchars(implode('}}, {{', $preview['missing'])); ?></code>.
        Dopisz wartosc zapasowa, np. <code>{{imie|Szanowni Panstwo}}</code>, zeby mail nie zaczynal sie od "Witaj ,".
      </div>
    </div>
  </div>
  <?php endif; ?>

  <form method="post" action="<?php echo framework::getUrla('campaign-save'); ?>">
    <input type="hidden" name="keyform" value="<?php echo $kf; ?>">
    <?php if ($campaignId > 0): ?>
      <input type="hidden" name="id" value="<?php echo (int) $campaign['id']; ?>">
    <?php endif; ?>

    <div class="row">
      <div class="col-md-5">
        <div class="box box-danger">
          <div class="box-header with-border"><h3 class="box-title">Ustawienia kampanii</h3></div>
          <div class="box-body">
            <div class="mb-3">
              <label for="newsletter-campaign-name">Nazwa (widoczna tylko w panelu)</label>
              <input type="text" class="form-control" id="newsletter-campaign-name" name="name" required value="<?php echo htmlspecialchars((string) $campaign['name']); ?>">
            </div>
            <div class="mb-3">
              <label for="newsletter-campaign-template">Szablon</label>
              <select class="form-control" id="newsletter-campaign-template" name="template_id">
                <option value="0">-- bez szablonu, tresc ponizej --</option>
                <?php foreach ($templates as $template): ?>
                  <?php $templateId = (int) $template['id']; ?>
                  <option value="<?php echo $templateId; ?>"<?php echo ((int) ($campaign['template_id'] ?? 0) === $templateId) ? ' selected' : ''; ?>><?php echo htmlspecialchars((string) $template['name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label for="newsletter-campaign-target-type">Kto dostanie maila</label>
              <select class="form-control" id="newsletter-campaign-target-type" name="target_type">
                <?php
                $targetLabels = [
                    'group' => 'wybrane listy (np. Uczestnicy, Partnerzy)',
                    'all' => 'wszystkie aktywne kontakty',
                    'subscriber' => 'wybrani pojedynczy odbiorcy',
                    'manual' => 'recznie wpisane adresy',
                ];
                ?>
                <?php foreach ($targetLabels as $targetType => $label): ?>
                  <option value="<?php echo $targetType; ?>"<?php echo (($campaign['target_type'] ?? 'manual') === $targetType) ? ' selected' : ''; ?>><?php echo $label; ?></option>
                <?php endforeach; ?>
              </select>
              <p class="form-text">Wysylka idzie tylko do kontaktow o statusie "aktywny".</p>
            </div>
            <div class="mb-3">
              <label for="newsletter-campaign-status">Status</label>
              <select class="form-control" id="newsletter-campaign-status" name="status">
                <?php foreach (['draft' => 'szkic', 'queued' => 'w kolejce', 'sending' => 'wysylka trwa', 'sent' => 'wyslana', 'cancelled' => 'wstrzymana'] as $status => $label): ?>
                  <option value="<?php echo $status; ?>"<?php echo (($campaign['status'] ?? 'draft') === $status) ? ' selected' : ''; ?>><?php echo $label; ?></option>
                <?php endforeach; ?>
              </select>
              <p class="form-text">Statusem zarzadzaja przyciski na liscie kampanii — rzadko trzeba go zmieniac recznie.</p>
            </div>
            <div class="mb-3">
              <label for="newsletter-campaign-scheduled">Zaplanuj wysylke na</label>
              <input type="datetime-local" class="form-control" id="newsletter-campaign-scheduled" name="scheduled_at" value="<?php echo htmlspecialchars($scheduledAt); ?>">
              <p class="form-text">Puste = wysylka startuje od razu po zakolejkowaniu.</p>
            </div>
          </div>
        </div>

        <div class="box box-info">
          <div class="box-header with-border"><h3 class="box-title">Nadawca i stopka</h3></div>
          <div class="box-body">
            <div class="mb-3">
              <label for="newsletter-campaign-from-name">Nazwa nadawcy</label>
              <input type="text" class="form-control" id="newsletter-campaign-from-name" name="from_name"
                     placeholder="<?php echo htmlspecialchars((string) ($settings['from_name'] !== '' ? $settings['from_name'] : 'np. Nazwa firmy')); ?>"
                     value="<?php echo htmlspecialchars((string) ($campaign['from_name'] ?? '')); ?>">
              <p class="form-text">Adres nadawcy jest brany z konfiguracji SMTP — wymaga tego DMARC domeny.</p>
            </div>
            <div class="mb-3">
              <label for="newsletter-campaign-reply-to">Odpowiedzi na adres (Reply-To)</label>
              <input type="email" class="form-control" id="newsletter-campaign-reply-to" name="reply_to"
                     value="<?php echo htmlspecialchars((string) ($campaign['reply_to'] ?? '')); ?>">
            </div>
            <div class="mb-3">
              <label for="newsletter-campaign-footer">Stopka maila</label>
              <textarea class="form-control" id="newsletter-campaign-footer" name="footer_text" rows="3"
                        placeholder="Puste = stopka z ustawien mailingu"><?php echo htmlspecialchars((string) ($campaign['footer_text'] ?? '')); ?></textarea>
              <p class="form-text">Link wypisu dopisujemy automatycznie, jesli nie ma go w tresci.</p>
            </div>
            <div class="mb-3">
              <label for="newsletter-campaign-attachments">Zalaczniki</label>
              <textarea class="form-control" id="newsletter-campaign-attachments" name="attachments" rows="2"
                        placeholder="media/oferta-sponsorska.pdf"><?php echo htmlspecialchars((string) ($campaign['attachments'] ?? '')); ?></textarea>
              <p class="form-text">
                Jedna sciezka na linie, wzgledem katalogu strony (dozwolone: <code>media/</code>, <code>files/</code>, <code>public/</code>).
                Dla duzych plikow lepiej wstawic link w tresci — zalaczniki obnizaja dostarczalnosc.
              </p>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-7">
        <div class="box box-primary">
          <div class="box-header with-border"><h3 class="box-title">Tresc wiadomosci</h3></div>
          <div class="box-body">
            <div class="mb-3">
              <label for="newsletter-campaign-subject-override">Temat</label>
              <input type="text" class="form-control" id="newsletter-campaign-subject-override" name="subject_override" value="<?php echo htmlspecialchars((string) ($campaign['subject_override'] ?? '')); ?>">
              <p class="form-text">Puste = temat z szablonu.</p>
            </div>
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="editor">Tresc HTML</label>
                  <textarea class="form-control js-newsletter-preview-source" id="editor" name="body_html_override" rows="12"><?php echo htmlspecialchars((string) ($campaign['body_html_override'] ?? '')); ?></textarea>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="newsletter-campaign-preview">Podglad</label>
                  <div id="newsletter-campaign-preview" class="js-newsletter-live-preview" style="min-height: 286px; max-height: 480px; overflow: auto; border: 1px solid #d2d6de; padding: 12px; background: #fff;"></div>
                  <p class="form-text">Znaczniki nie sa tu podmieniane — do tego sluzy wysylka testowa.</p>
                </div>
              </div>
            </div>
            <div class="mb-3">
              <label for="newsletter-campaign-body-text">Wersja tekstowa</label>
              <textarea class="form-control" id="newsletter-campaign-body-text" name="body_text_override" rows="6"><?php echo htmlspecialchars((string) ($campaign['body_text_override'] ?? '')); ?></textarea>
              <p class="form-text">Puste = generujemy automatycznie z HTML. Wersja tekstowa poprawia dostarczalnosc.</p>
            </div>

            <div class="callout callout-info">
              <h4>Znaczniki personalizacji</h4>
              <p style="margin-bottom:6px;">
                <?php foreach ($tokens as $token): ?>
                  <code><?php echo htmlspecialchars($token); ?></code>
                <?php endforeach; ?>
              </p>
              <p style="margin:0;">
                Wartosc zapasowa po pionowej kresce: <code>{{imie|Szanowni Panstwo}}</code>.
                Pola wlasne kontaktu: <code>{{pole:nazwa}}</code>.
              </p>
            </div>
          </div>
          <div class="box-footer">
            <button type="submit" class="btn btn-primary btn-flat"><i class="fa fa-save"></i> Zapisz kampanie</button>
            <a href="<?php echo framework::getUrla('campaigns'); ?>" class="btn btn-outline-secondary btn-flat">Wroc do kampanii</a>
            <?php if ($campaignId > 0): ?>
              <a href="<?php echo framework::getUrla('report/' . $campaignId); ?>" class="btn btn-default btn-flat"><i class="fa fa-bar-chart"></i> Raport kampanii</a>
            <?php endif; ?>
          </div>
        </div>

        <div class="box box-success">
          <div class="box-header with-border"><h3 class="box-title">Odbiorcy</h3></div>
          <div class="box-body">
            <div class="mb-3">
              <label>Listy</label>
              <?php if ($groups === []): ?>
                <p class="text-muted">Brak list kontaktow.</p>
              <?php else: ?>
                <?php foreach ($groups as $group): ?>
                  <?php $groupId = (int) $group['id']; ?>
                  <div class="checkbox">
                    <label>
                      <input type="checkbox" name="group_ids[]" value="<?php echo $groupId; ?>"<?php echo in_array($groupId, $targetFilter['group_ids'], true) ? ' checked' : ''; ?>>
                      <?php echo htmlspecialchars((string) $group['name']); ?>
                      <small class="text-muted">(<?php echo (int) ($group['active_count'] ?? 0); ?> aktywnych)</small>
                    </label>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
            <div class="mb-3">
              <label for="newsletter-campaign-subscribers">Pojedynczy odbiorcy</label>
              <select class="form-control" id="newsletter-campaign-subscribers" name="subscriber_ids[]" multiple size="8">
                <?php foreach ($subscribers as $subscriber): ?>
                  <?php $subscriberId = (int) $subscriber['id']; ?>
                  <option value="<?php echo $subscriberId; ?>"<?php echo in_array($subscriberId, $targetFilter['subscriber_ids'], true) ? ' selected' : ''; ?>><?php echo htmlspecialchars((string) $subscriber['email']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label for="newsletter-campaign-manual-emails">Reczne adresy</label>
              <textarea class="form-control" id="newsletter-campaign-manual-emails" name="manual_emails" rows="4" placeholder="jan@example.com, anna@example.com"><?php echo htmlspecialchars((string) $targetFilter['manual_emails']); ?></textarea>
              <p class="form-text">Adresy wpisane recznie nie maja tokenu wypisu — uzywaj ich tylko do wysylek jednorazowych.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </form>

  <?php if ($campaignId > 0): ?>
  <div class="row">
    <div class="col-md-12">
      <div class="box box-solid box-default">
        <div class="box-body">
          <form method="post" action="<?php echo framework::getUrla('queue'); ?>" style="display:inline-block;margin:0;"
                onsubmit="return confirm('Zakolejkowac kampanie? Wiadomosci zostana wyslane do wszystkich odbiorcow tej kampanii.');">
            <input type="hidden" name="keyform" value="<?php echo $kf; ?>">
            <input type="hidden" name="id" value="<?php echo $campaignId; ?>">
            <button type="submit" class="btn btn-success btn-flat"><i class="fa fa-play"></i> Zakolejkuj wysylke</button>
          </form>

          <form method="post" action="<?php echo framework::getUrla('cancel'); ?>" style="display:inline-block;margin:0;"
                onsubmit="return confirm('Wstrzymac kampanie i anulowac pozycje czekajace w kolejce?');">
            <input type="hidden" name="keyform" value="<?php echo $kf; ?>">
            <input type="hidden" name="id" value="<?php echo $campaignId; ?>">
            <button type="submit" class="btn btn-warning btn-flat"><i class="fa fa-pause"></i> Wstrzymaj kampanie</button>
          </form>

          <form method="post" action="<?php echo framework::getUrla('queue-clear'); ?>" style="display:inline-block;margin:0;"
                onsubmit="return confirm('Usunac z kolejki pozycje niewyslane tej kampanii?');">
            <input type="hidden" name="keyform" value="<?php echo $kf; ?>">
            <input type="hidden" name="id" value="<?php echo $campaignId; ?>">
            <button type="submit" class="btn btn-default btn-flat"><i class="fa fa-eraser"></i> Wyczysc kolejke</button>
          </form>

          <form method="post" action="<?php echo framework::getUrla('campaign-copy'); ?>" style="display:inline-block;margin:0;"
                onsubmit="return confirm('Utworzyc kopie tej kampanii jako nowy szkic? Nic nie zostanie wyslane.');">
            <input type="hidden" name="keyform" value="<?php echo $kf; ?>">
            <input type="hidden" name="id" value="<?php echo $campaignId; ?>">
            <button type="submit" class="btn btn-default btn-flat"><i class="fa fa-copy"></i> Duplikuj kampanie</button>
          </form>

          <?php if ((string) ($campaign['status'] ?? '') === 'sent'): ?>
            <p class="text-muted" style="margin:10px 0 0;">
              Ta kampania zostala wyslana, wiec nie da sie jej zakolejkowac ponownie — jej kolejka jest historia wysylki.
              Zeby wyslac te sama tresc jeszcze raz albo do innej listy, uzyj <strong>Duplikuj kampanie</strong>.
            </p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>
</section>
