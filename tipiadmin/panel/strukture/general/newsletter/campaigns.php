<?php

global $newsletterModule;

$campaigns = $newsletterModule->getCampaigns();
$stats = $newsletterModule->getStats();
$settings = $newsletterModule->getSettings();
$kf = keyform::getKf();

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
  <h1>Kampanie <small>wysylki seryjne do list kontaktow</small></h1>
</section>

<section class="content">
  <div class="row">
    <div class="col-md-12">
      <div class="box box-solid box-info">
        <div class="box-body">
          <a href="<?php echo framework::getUrla('campaign-new'); ?>" class="btn btn-danger btn-flat"><i class="fa fa-paper-plane"></i> Nowa kampania</a>

          <form method="post" action="<?php echo framework::getUrla('process-queue'); ?>" style="display:inline-block;margin:0;"
                onsubmit="return confirm('Uruchomic wysylke kolejki teraz? Wiadomosci zostana wyslane do odbiorcow.');">
            <input type="hidden" name="keyform" value="<?php echo $kf; ?>">
            <button type="submit" class="btn btn-flat btn-success"><i class="fa fa-play"></i> Wyslij kolejke teraz</button>
          </form>

          <a href="<?php echo framework::getUrla('logs'); ?>" class="btn btn-outline-secondary btn-flat"><i class="fa fa-list"></i> Log wysylki</a>

          <span class="text-muted" style="margin-left:10px;">
            W kolejce: <strong><?php echo (int) $stats['queue_pending']; ?></strong>,
            bledow: <strong><?php echo (int) $stats['queue_failed']; ?></strong>,
            wyslane w ostatniej godzinie: <strong><?php echo (int) $stats['sent_last_hour']; ?></strong>
            <?php if ((int) $settings['per_hour'] > 0): ?>
              z limitu <?php echo (int) $settings['per_hour']; ?>
            <?php endif; ?>
          </span>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="box box-danger">
        <div class="box-header with-border">
          <h3 class="box-title">Lista kampanii (<?php echo count($campaigns); ?>)</h3>
        </div>
        <div class="box-body table-responsive no-padding">
          <table class="table table-striped">
            <thead>
              <tr>
                <th>Nazwa</th>
                <th>Odbiorcy</th>
                <th>Status</th>
                <th>Kolejka</th>
                <th style="width: 240px;">Akcje</th>
              </tr>
            </thead>
            <tbody>
            <?php if ($campaigns === []): ?>
              <tr><td colspan="5"><span class="text-muted">Brak kampanii. Zacznij od „Nowa kampania”.</span></td></tr>
            <?php else: ?>
              <?php foreach ($campaigns as $campaign): ?>
                <?php $campaignId = (int) $campaign['id']; ?>
                <tr>
                  <td>
                    <strong><?php echo htmlspecialchars((string) $campaign['name']); ?></strong>
                    <?php if (!empty($campaign['template_name'])): ?>
                      <br><small class="text-muted">szablon: <?php echo htmlspecialchars((string) $campaign['template_name']); ?></small>
                    <?php endif; ?>
                    <?php if (!empty($campaign['scheduled_at'])): ?>
                      <br><small class="text-muted">plan: <?php echo htmlspecialchars((string) $campaign['scheduled_at']); ?></small>
                    <?php endif; ?>
                  </td>
                  <td><small><?php echo htmlspecialchars($newsletterModule->describeCampaignTarget($campaign)); ?></small></td>
                  <td>
                    <?php
                    $status = (string) ($campaign['status'] ?? 'draft');
                    $statusClass = match ($status) {
                        'sent' => 'label-success',
                        'sending' => 'label-primary',
                        'queued' => 'label-warning',
                        'cancelled' => 'label-danger',
                        default => 'label-default',
                    };
                    $statusLabel = match ($status) {
                        'sent' => 'wyslana',
                        'sending' => 'wysylka trwa',
                        'queued' => 'w kolejce',
                        'cancelled' => 'wstrzymana',
                        default => 'szkic',
                    };
                    ?>
                    <span class="label <?php echo $statusClass; ?>"><?php echo htmlspecialchars($statusLabel); ?></span>
                  </td>
                  <td>
                    <small>razem: <?php echo (int) ($campaign['queue_items_total'] ?? 0); ?></small><br>
                    <small>wyslane: <?php echo (int) ($campaign['queue_sent'] ?? 0); ?></small><br>
                    <small>czeka: <?php echo (int) ($campaign['queue_pending'] ?? 0); ?></small>
                    <?php if ((int) ($campaign['queue_failed'] ?? 0) > 0): ?>
                      <br><small class="text-danger">bledy: <?php echo (int) $campaign['queue_failed']; ?></small>
                    <?php endif; ?>
                  </td>
                  <td>
                    <a href="<?php echo framework::getUrla('campaign-edit/' . $campaignId); ?>" class="btn btn-sm tipi-btn-xs btn-info" title="Edytuj"><i class="fa fa-pencil"></i></a>
                    <a href="<?php echo framework::getUrla('report/' . $campaignId); ?>" class="btn btn-sm tipi-btn-xs btn-primary" title="Raport"><i class="fa fa-bar-chart"></i></a>
                    <?php if ($status !== 'sent'): ?>
                      <?php echo $actionButton('queue', $campaignId, 'Zakolejkuj', 'fa-play', 'btn-success', 'Zakolejkowac kampanie "' . (string) $campaign['name'] . '"? Wiadomosci trafia do wszystkich odbiorcow tej kampanii.'); ?>
                    <?php endif; ?>
                    <?php echo $actionButton('campaign-copy', $campaignId, 'Duplikuj kampanie', 'fa-copy', 'btn-default', 'Utworzyc kopie kampanii "' . (string) $campaign['name'] . '" jako nowy szkic? Nic nie zostanie wyslane.'); ?>
                    <?php if (in_array($status, ['queued', 'sending'], true)): ?>
                      <?php echo $actionButton('cancel', $campaignId, 'Wstrzymaj', 'fa-pause', 'btn-warning', 'Wstrzymac kampanie i anulowac pozycje czekajace w kolejce?'); ?>
                    <?php endif; ?>
                    <?php if ((int) ($campaign['queue_failed'] ?? 0) > 0): ?>
                      <?php echo $actionButton('queue-retry', $campaignId, 'Ponow bledy', 'fa-refresh', 'btn-default', 'Ponowic wysylke dla pozycji z bledem?'); ?>
                    <?php endif; ?>
                    <?php if ((int) ($campaign['queue_items_total'] ?? 0) > 0): ?>
                      <?php echo $actionButton('queue-clear', $campaignId, 'Wyczysc kolejke', 'fa-eraser', 'btn-default', 'Usunac z kolejki pozycje niewyslane tej kampanii?'); ?>
                    <?php endif; ?>
                    <?php echo $actionButton('campaign-del', $campaignId, 'Usun', 'fa-trash', 'btn-danger', 'Usunac kampanie "' . (string) $campaign['name'] . '" wraz z jej kolejka? Tej operacji nie da sie cofnac.'); ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="box-footer">
          <small class="text-muted">
            Wyslanej kampanii nie da sie zakolejkowac ponownie — jej kolejka jest historia wysylki.
            Zeby wyslac te sama tresc do innej listy, uzyj <strong>Duplikuj kampanie</strong> (ikona kopii).
          </small>
        </div>
      </div>
    </div>
  </div>
</section>
