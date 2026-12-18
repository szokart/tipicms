<?php

global $newsletterModule;

$filters = [
    'group_id' => (int) ($_GET['group_id'] ?? 0),
    'status' => (string) ($_GET['status'] ?? ''),
    'search' => trim((string) ($_GET['search'] ?? '')),
    'limit' => 300,
];

$stats = $newsletterModule->getStats();
$subscribers = $newsletterModule->getSubscribers($filters);
$groups = $newsletterModule->getGroups();
$activeGroups = $newsletterModule->getActiveGroups();
$queueItems = $newsletterModule->getQueueItems(50);
$errorLogs = $newsletterModule->getLogs(['event' => 'errors', 'limit' => 25]);
$settings = $newsletterModule->getSettings();

$kf = keyform::getKf();
$hasFilter = $filters['group_id'] > 0 || $filters['status'] !== '' || $filters['search'] !== '';

/** Przycisk akcji wykonywanej przez POST + token + potwierdzenie. */
$actionButton = static function (string $action, int $id, string $label, string $icon, string $class, string $confirm) use ($kf): string {
    $html = '<form method="post" action="' . htmlspecialchars(framework::getUrla($action), ENT_QUOTES, 'UTF-8') . '"'
        . ' style="display:inline-block;margin:0;"'
        . ' onsubmit="return confirm(' . htmlspecialchars(json_encode($confirm, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') . ');">';
    $html .= '<input type="hidden" name="keyform" value="' . htmlspecialchars($kf, ENT_QUOTES, 'UTF-8') . '">';
    $html .= '<input type="hidden" name="id" value="' . $id . '">';
    $html .= '<button type="submit" class="btn btn-sm tipi-btn-xs ' . $class . '" title="' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '">';
    $html .= '<i class="fa ' . $icon . '"></i></button>';
    $html .= '</form>';

    return $html;
};
?>

<section class="content-header">
  <h1>Newsletter <small>kontakty, kampanie, kolejka wysylki</small></h1>
</section>

<section class="content">
  <div class="row">
    <div class="col-lg-2 col-6">
      <div class="small-box bg-aqua">
        <div class="inner">
          <h3><?php echo (int) $stats['subscribers_active']; ?></h3>
          <p>Aktywne kontakty</p>
        </div>
        <div class="icon"><i class="fa fa-envelope"></i></div>
        <div class="small-box-footer">
          z <?php echo (int) $stats['subscribers']; ?> w bazie
          (<?php echo (int) $stats['subscribers_pending']; ?> oczekuje,
          <?php echo (int) $stats['subscribers_unsubscribed']; ?> wypisanych)
        </div>
      </div>
    </div>
    <div class="col-lg-2 col-6">
      <div class="small-box bg-green">
        <div class="inner">
          <h3><?php echo (int) $stats['groups']; ?></h3>
          <p>Grupy</p>
        </div>
        <div class="icon"><i class="fa fa-users"></i></div>
        <a href="<?php echo framework::getUrla('groups'); ?>" class="small-box-footer">
          Zarzadzaj grupami <i class="fa fa-arrow-circle-right"></i>
        </a>
      </div>
    </div>
    <div class="col-lg-2 col-6">
      <div class="small-box bg-yellow">
        <div class="inner">
          <h3><?php echo (int) $stats['templates']; ?></h3>
          <p>Szablony</p>
        </div>
        <div class="icon"><i class="fa fa-file-text-o"></i></div>
        <a href="<?php echo framework::getUrla('templates'); ?>" class="small-box-footer">
          Zarzadzaj szablonami <i class="fa fa-arrow-circle-right"></i>
        </a>
      </div>
    </div>
    <div class="col-lg-2 col-6">
      <div class="small-box bg-purple">
        <div class="inner">
          <h3><?php echo (int) $stats['campaigns_total']; ?></h3>
          <p>Kampanie</p>
        </div>
        <div class="icon"><i class="fa fa-paper-plane"></i></div>
        <a href="<?php echo framework::getUrla('campaigns'); ?>" class="small-box-footer">
          Zarzadzaj kampaniami <i class="fa fa-arrow-circle-right"></i>
        </a>
      </div>
    </div>
    <div class="col-lg-2 col-6">
      <div class="small-box bg-red">
        <div class="inner">
          <h3><?php echo (int) $stats['queue_pending']; ?></h3>
          <p>W kolejce</p>
        </div>
        <div class="icon"><i class="fa fa-clock-o"></i></div>
        <div class="small-box-footer">bledow: <?php echo (int) $stats['queue_failed']; ?></div>
      </div>
    </div>
    <div class="col-lg-2 col-6">
      <div class="small-box bg-navy">
        <div class="inner">
          <h3><?php echo (int) $stats['sent_last_hour']; ?></h3>
          <p>Wyslane / godz.</p>
        </div>
        <div class="icon"><i class="fa fa-tachometer"></i></div>
        <div class="small-box-footer">
          limit: <?php echo (int) $settings['per_hour'] > 0 ? (int) $settings['per_hour'] : 'bez limitu'; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="box box-solid box-info">
        <div class="box-body">
          <a href="<?php echo framework::getUrla('campaigns'); ?>" class="btn btn-danger btn-flat"><i class="fa fa-paper-plane"></i> Kampanie</a>
          <a href="<?php echo framework::getUrla('groups'); ?>" class="btn btn-success btn-flat"><i class="fa fa-users"></i> Grupy</a>
          <a href="<?php echo framework::getUrla('templates'); ?>" class="btn btn-warning btn-flat"><i class="fa fa-file-text-o"></i> Szablony</a>
          <a href="<?php echo framework::getUrla('import'); ?>" class="btn btn-primary btn-flat"><i class="fa fa-upload"></i> Import kontaktow (CSV)</a>
          <a href="<?php echo framework::getUrla('logs'); ?>" class="btn btn-outline-secondary btn-flat"><i class="fa fa-list"></i> Log wysylki</a>
          <a href="<?php echo framework::getUrla('settings'); ?>" class="btn btn-outline-secondary btn-flat"><i class="fa fa-sliders"></i> Ustawienia mailingu</a>

          <form method="post" action="<?php echo framework::getUrla('repair'); ?>" style="display:inline-block;margin:0;"
                onsubmit="return confirm('Przeliczyc liczniki i usunac osierocone przypisania do grup?');">
            <input type="hidden" name="keyform" value="<?php echo $kf; ?>">
            <button type="submit" class="btn btn-flat btn-default"><i class="fa fa-wrench"></i> Napraw liczniki</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-7">
      <div class="box box-primary">
        <div class="box-header with-border">
          <h3 class="box-title">Kontakty<?php echo $hasFilter ? ' (filtr aktywny)' : ''; ?></h3>
          <div class="box-tools float-end">
            <a href="<?php echo framework::getUrla('new'); ?>" class="btn btn-primary btn-sm tipi-btn-xs"><i class="fa fa-plus"></i> Nowy kontakt</a>
          </div>
        </div>
        <div class="box-body">
          <form method="get" action="<?php echo framework::getUrla(''); ?>" class="row g-2">
            <div class="col-md-4">
              <input type="text" class="form-control" name="search" placeholder="e-mail, imie, firma, redakcja" value="<?php echo htmlspecialchars($filters['search']); ?>">
            </div>
            <div class="col-md-3">
              <select class="form-control" name="group_id">
                <option value="0">-- wszystkie listy --</option>
                <?php foreach ($groups as $group): ?>
                  <option value="<?php echo (int) $group['id']; ?>"<?php echo $filters['group_id'] === (int) $group['id'] ? ' selected' : ''; ?>><?php echo htmlspecialchars((string) $group['name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <select class="form-control" name="status">
                <option value="">-- kazdy status --</option>
                <?php foreach (['active' => 'aktywny', 'pending' => 'oczekuje potwierdzenia', 'unsubscribed' => 'wypisany', 'bounced' => 'odbicia'] as $value => $label): ?>
                  <option value="<?php echo $value; ?>"<?php echo $filters['status'] === $value ? ' selected' : ''; ?>><?php echo $label; ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-2">
              <button type="submit" class="btn btn-primary btn-flat"><i class="fa fa-search"></i> Filtruj</button>
            </div>
          </form>

          <form method="post" action="<?php echo framework::getUrla('export'); ?>" style="margin-top:10px;">
            <input type="hidden" name="keyform" value="<?php echo $kf; ?>">
            <input type="hidden" name="group_id" value="<?php echo $filters['group_id']; ?>">
            <input type="hidden" name="status" value="<?php echo htmlspecialchars($filters['status']); ?>">
            <input type="hidden" name="search" value="<?php echo htmlspecialchars($filters['search']); ?>">
            <button type="submit" class="btn btn-default btn-flat btn-sm"><i class="fa fa-download"></i> Eksportuj widoczne kontakty do CSV</button>
            <?php if ($hasFilter): ?>
              <a href="<?php echo framework::getUrla(''); ?>" class="btn btn-link btn-sm">wyczysc filtr</a>
            <?php endif; ?>
          </form>
        </div>
        <div class="box-body table-responsive no-padding">
          <table class="table table-striped">
            <thead>
              <tr>
                <th>E-mail</th>
                <th>Dane</th>
                <th>Listy</th>
                <th>Status</th>
                <th>Podstawa</th>
                <th style="width: 120px;">Akcje</th>
              </tr>
            </thead>
            <tbody>
            <?php if ($subscribers === []): ?>
              <tr><td colspan="6"><span class="text-muted">Brak kontaktow dla tego filtra.</span></td></tr>
            <?php else: ?>
              <?php foreach ($subscribers as $subscriber): ?>
                <?php $subscriberId = (int) $subscriber['id']; ?>
                <tr>
                  <td>
                    <strong><?php echo htmlspecialchars((string) $subscriber['email']); ?></strong>
                    <br><small class="text-muted">zrodlo: <?php echo htmlspecialchars((string) ($subscriber['source'] ?? 'admin')); ?></small>
                  </td>
                  <td>
                    <?php $name = trim((string) (($subscriber['first_name'] ?? '') . ' ' . ($subscriber['last_name'] ?? ''))); ?>
                    <?php echo $name !== '' ? htmlspecialchars($name) : '<span class="text-muted">-</span>'; ?>
                    <?php if (!empty($subscriber['company'])): ?>
                      <br><small><i class="fa fa-building-o"></i> <?php echo htmlspecialchars((string) $subscriber['company']); ?></small>
                    <?php endif; ?>
                    <?php if (!empty($subscriber['outlet'])): ?>
                      <br><small><i class="fa fa-newspaper-o"></i> <?php echo htmlspecialchars((string) $subscriber['outlet']); ?></small>
                    <?php endif; ?>
                  </td>
                  <td><small><?php echo htmlspecialchars((string) ($subscriber['group_names'] ?? '')); ?></small></td>
                  <td>
                    <?php
                    $subStatus = (string) ($subscriber['status'] ?? 'active');
                    $subClass = match ($subStatus) {
                        'active' => 'label-success',
                        'pending' => 'label-warning',
                        'bounced' => 'label-danger',
                        default => 'label-default',
                    };
                    ?>
                    <span class="label <?php echo $subClass; ?>"><?php echo htmlspecialchars($subStatus); ?></span>
                    <?php if ((int) ($subscriber['bounce_count'] ?? 0) > 0): ?>
                      <br><small class="text-danger">odbicia: <?php echo (int) $subscriber['bounce_count']; ?></small>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php
                    $basis = (string) ($subscriber['legal_basis'] ?? 'consent');
                    $basisLabel = match ($basis) {
                        'legitimate_interest' => 'uzasadniony interes',
                        'contract' => 'umowa',
                        default => 'zgoda',
                    };
                    ?>
                    <small><?php echo $basisLabel; ?></small>
                    <?php if (!empty($subscriber['consent_at'])): ?>
                      <br><small class="text-muted"
                                 title="<?php echo $basis === 'consent' ? 'data zgody' : 'data pozyskania kontaktu'; ?>">
                        <?php echo htmlspecialchars(substr((string) $subscriber['consent_at'], 0, 10)); ?>
                      </small>
                    <?php endif; ?>
                  </td>
                  <td>
                    <a href="<?php echo framework::getUrla('edit/' . $subscriberId); ?>" class="btn btn-sm tipi-btn-xs btn-info"><i class="fa fa-pencil"></i></a>
                    <?php echo $actionButton('del', $subscriberId, 'Usun', 'fa-trash', 'btn-danger', 'Usunac kontakt ' . (string) $subscriber['email'] . ' na stale? Historia wysylki do tego adresu zostanie w logu.'); ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-md-5">
      <div class="box box-primary">
        <div class="box-header with-border">
          <h3 class="box-title">Szybkie dodanie adresow</h3>
        </div>
        <form method="post" action="<?php echo framework::getUrla('save-bulk'); ?>">
          <div class="box-body">
            <input type="hidden" name="keyform" value="<?php echo $kf; ?>">

            <div class="mb-3">
              <label for="newsletter-emails">Adresy e-mail</label>
              <textarea class="form-control" id="newsletter-emails" name="emails" rows="5" placeholder="jan@example.com, anna@example.com&#10;lub kazdy adres w nowej linii"></textarea>
              <p class="form-text">Wiele adresow rozdzielonych przecinkiem, srednikiem lub nowa linia. Do wiekszych list uzyj <a href="<?php echo framework::getUrla('import'); ?>">importu CSV</a>.</p>
            </div>

            <div class="mb-3">
              <label>Przypisz do list</label>
              <?php if ($activeGroups === []): ?>
                <p class="text-muted">Brak aktywnych list.</p>
              <?php else: ?>
                <?php foreach ($activeGroups as $group): ?>
                  <div class="checkbox">
                    <label>
                      <input type="checkbox" name="group_ids[]" value="<?php echo (int) $group['id']; ?>">
                      <?php echo htmlspecialchars((string) $group['name']); ?>
                    </label>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>

            <div class="mb-3">
              <label for="newsletter-legal-basis">Podstawa przetwarzania</label>
              <select class="form-control" id="newsletter-legal-basis" name="legal_basis">
                <option value="consent">zgoda (newsletter, osoby prywatne)</option>
                <option value="legitimate_interest">uzasadniony interes (kontakty B2B: partnerzy, media)</option>
                <option value="contract">umowa</option>
              </select>
            </div>

            <div class="mb-3">
              <label for="newsletter-consent-source">Zrodlo pozyskania</label>
              <input type="text" class="form-control" id="newsletter-consent-source" name="consent_source" placeholder="np. formularz www, spotkanie 2026-10-02, baza prasowa">
            </div>

            <div class="checkbox">
              <label>
                <input type="checkbox" name="consent_granted" value="1" checked>
                Potwierdzam podstawe przetwarzania dla dodawanych adresow.
              </label>
            </div>

            <div class="mb-3">
              <label for="newsletter-notes">Notatka</label>
              <textarea class="form-control" id="newsletter-notes" name="notes" rows="2"></textarea>
            </div>
          </div>
          <div class="box-footer">
            <button type="submit" class="btn btn-primary btn-flat"><i class="fa fa-plus"></i> Dodaj adresy</button>
            <a href="<?php echo framework::getUrla('new'); ?>" class="btn btn-outline-secondary btn-flat">Pelny formularz kontaktu</a>
          </div>
        </form>
      </div>

      <?php if ($errorLogs !== []): ?>
      <div class="box box-danger">
        <div class="box-header with-border">
          <h3 class="box-title">Ostatnie bledy wysylki</h3>
          <div class="box-tools float-end">
            <a href="<?php echo framework::getUrla('logs'); ?>" class="btn btn-default btn-sm tipi-btn-xs">pelny log</a>
          </div>
        </div>
        <div class="box-body table-responsive no-padding">
          <table class="table table-striped">
            <thead>
              <tr><th>Kiedy</th><th>Adres</th><th>Powod</th></tr>
            </thead>
            <tbody>
            <?php foreach ($errorLogs as $log): ?>
              <tr>
                <td><small><?php echo htmlspecialchars((string) ($log['created_at'] ?? '')); ?></small></td>
                <td><small><?php echo htmlspecialchars((string) ($log['email'] ?? '')); ?></small></td>
                <td><small class="text-danger"><?php echo htmlspecialchars((string) ($log['message'] ?? '')); ?></small></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>

      <div class="box box-default">
        <div class="box-header with-border">
          <h3 class="box-title">Ostatnie pozycje kolejki</h3>
        </div>
        <div class="box-body table-responsive no-padding">
          <table class="table table-striped">
            <thead>
              <tr>
                <th>Kampania</th>
                <th>Adres</th>
                <th>Status</th>
                <th>Proby</th>
              </tr>
            </thead>
            <tbody>
            <?php if ($queueItems === []): ?>
              <tr><td colspan="4"><span class="text-muted">Kolejka jest pusta.</span></td></tr>
            <?php else: ?>
              <?php foreach ($queueItems as $queueItem): ?>
                <tr>
                  <td><small><?php echo htmlspecialchars((string) ($queueItem['campaign_name'] ?? '')); ?></small></td>
                  <td><small><?php echo htmlspecialchars((string) $queueItem['email']); ?></small></td>
                  <td>
                    <small><?php echo htmlspecialchars((string) $queueItem['status']); ?></small>
                    <?php if (!empty($queueItem['last_error'])): ?>
                      <br><small class="text-danger"><?php echo htmlspecialchars(mb_substr((string) $queueItem['last_error'], 0, 120)); ?></small>
                    <?php endif; ?>
                  </td>
                  <td><small><?php echo (int) ($queueItem['attempts'] ?? 0); ?></small></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>
