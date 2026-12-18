<?php

global $parameters;
global $newsletterModule;

$campaignId = (int) ($parameters[2] ?? 0);
$report = $newsletterModule->getCampaignReport($campaignId);
$kf = keyform::getKf();
?>

<section class="content-header">
  <h1>Raport kampanii
    <?php if ($report !== null): ?>
      <small><?php echo htmlspecialchars((string) ($report['campaign']['name'] ?? '')); ?></small>
    <?php endif; ?>
  </h1>
</section>

<section class="content">
<?php if ($report === null): ?>
  <div class="alert alert-warning">Nie znaleziono kampanii o tym identyfikatorze.</div>
  <a href="<?php echo framework::getUrla('campaigns'); ?>" class="btn btn-primary btn-flat">Wroc do kampanii</a>
<?php else: ?>
  <?php
  $counts = $report['counts'];
  $total = max(1, (int) $counts['total']);
  $sentPercent = (int) round(((int) $counts['sent'] / $total) * 100);
  ?>

  <div class="row">
    <div class="col-lg-2 col-6">
      <div class="small-box bg-green">
        <div class="inner"><h3><?php echo (int) $counts['sent']; ?></h3><p>Wyslane</p></div>
        <div class="icon"><i class="fa fa-check"></i></div>
        <div class="small-box-footer"><?php echo $sentPercent; ?>% z <?php echo (int) $counts['total']; ?></div>
      </div>
    </div>
    <div class="col-lg-2 col-6">
      <div class="small-box bg-yellow">
        <div class="inner"><h3><?php echo (int) $counts['pending'] + (int) $counts['processing']; ?></h3><p>W kolejce</p></div>
        <div class="icon"><i class="fa fa-clock-o"></i></div>
        <div class="small-box-footer"><?php echo htmlspecialchars((string) $report['estimate']['label']); ?></div>
      </div>
    </div>
    <div class="col-lg-2 col-6">
      <div class="small-box bg-red">
        <div class="inner"><h3><?php echo (int) $counts['failed']; ?></h3><p>Bledy</p></div>
        <div class="icon"><i class="fa fa-exclamation-triangle"></i></div>
      </div>
    </div>
    <div class="col-lg-2 col-6">
      <div class="small-box bg-maroon">
        <div class="inner"><h3><?php echo (int) $counts['bounced']; ?></h3><p>Odbicia</p></div>
        <div class="icon"><i class="fa fa-reply"></i></div>
      </div>
    </div>
    <div class="col-lg-2 col-6">
      <div class="small-box bg-gray">
        <div class="inner"><h3><?php echo (int) $counts['cancelled']; ?></h3><p>Anulowane</p></div>
        <div class="icon"><i class="fa fa-ban"></i></div>
      </div>
    </div>
    <div class="col-lg-2 col-6">
      <div class="small-box bg-aqua">
        <div class="inner"><h3><?php echo (int) $counts['total']; ?></h3><p>Odbiorcy</p></div>
        <div class="icon"><i class="fa fa-users"></i></div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="box box-solid box-default">
        <div class="box-body">
          <p style="margin-bottom:10px;">
            <strong>Odbiorcy:</strong> <?php echo htmlspecialchars((string) $report['target']); ?><br>
            <strong>Status kampanii:</strong> <?php echo htmlspecialchars((string) ($report['campaign']['status'] ?? '')); ?>
            <?php if (!empty($report['campaign']['scheduled_at'])): ?>
              &middot; <strong>plan:</strong> <?php echo htmlspecialchars((string) $report['campaign']['scheduled_at']); ?>
            <?php endif; ?>
            <?php if (!empty($report['first_sent_at'])): ?>
              &middot; <strong>pierwszy mail:</strong> <?php echo htmlspecialchars((string) $report['first_sent_at']); ?>
            <?php endif; ?>
            <?php if (!empty($report['last_sent_at'])): ?>
              &middot; <strong>ostatni mail:</strong> <?php echo htmlspecialchars((string) $report['last_sent_at']); ?>
            <?php endif; ?>
          </p>

          <a href="<?php echo framework::getUrla('campaign-edit/' . $campaignId); ?>" class="btn btn-info btn-flat"><i class="fa fa-pencil"></i> Edytuj kampanie</a>

          <?php if ((int) $counts['failed'] > 0): ?>
            <form method="post" action="<?php echo framework::getUrla('queue-retry'); ?>" style="display:inline-block;margin:0;"
                  onsubmit="return confirm('Ponowic wysylke dla pozycji z bledem?');">
              <input type="hidden" name="keyform" value="<?php echo $kf; ?>">
              <input type="hidden" name="id" value="<?php echo $campaignId; ?>">
              <button type="submit" class="btn btn-default btn-flat"><i class="fa fa-refresh"></i> Ponow bledy</button>
            </form>
          <?php endif; ?>

          <?php if ((int) $counts['pending'] > 0 || (int) $counts['processing'] > 0): ?>
            <form method="post" action="<?php echo framework::getUrla('cancel'); ?>" style="display:inline-block;margin:0;"
                  onsubmit="return confirm('Wstrzymac kampanie i anulowac pozycje czekajace w kolejce?');">
              <input type="hidden" name="keyform" value="<?php echo $kf; ?>">
              <input type="hidden" name="id" value="<?php echo $campaignId; ?>">
              <button type="submit" class="btn btn-warning btn-flat"><i class="fa fa-pause"></i> Wstrzymaj</button>
            </form>
          <?php endif; ?>

          <a href="<?php echo framework::getUrla('campaigns'); ?>" class="btn btn-outline-secondary btn-flat">Wroc do kampanii</a>
        </div>
      </div>
    </div>
  </div>

  <?php if ($report['error_groups'] !== []): ?>
  <div class="row">
    <div class="col-md-12">
      <div class="box box-danger">
        <div class="box-header with-border"><h3 class="box-title">Przyczyny bledow</h3></div>
        <div class="box-body table-responsive no-padding">
          <table class="table table-striped">
            <thead><tr><th style="width:90px;">Ile</th><th>Komunikat serwera</th></tr></thead>
            <tbody>
            <?php foreach ($report['error_groups'] as $group): ?>
              <tr>
                <td><strong><?php echo (int) ($group['cnt'] ?? 0); ?></strong></td>
                <td><small><?php echo htmlspecialchars((string) ($group['last_error'] ?? '')); ?></small></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="row">
    <div class="col-md-7">
      <div class="box box-primary">
        <div class="box-header with-border"><h3 class="box-title">Odbiorcy kampanii</h3></div>
        <div class="box-body table-responsive no-padding" style="max-height:600px;overflow:auto;">
          <table class="table table-striped">
            <thead>
              <tr><th>Adres</th><th>Kontakt</th><th>Status</th><th>Proby</th><th>Wyslano</th></tr>
            </thead>
            <tbody>
            <?php if ($report['items'] === []): ?>
              <tr><td colspan="5"><span class="text-muted">Kampania nie byla jeszcze kolejkowana.</span></td></tr>
            <?php else: ?>
              <?php foreach ($report['items'] as $item): ?>
                <tr>
                  <td><small><?php echo htmlspecialchars((string) $item['email']); ?></small></td>
                  <td>
                    <small>
                      <?php
                      $who = trim((string) (($item['first_name'] ?? '') . ' ' . ($item['last_name'] ?? '')));
                      echo $who !== '' ? htmlspecialchars($who) : '<span class="text-muted">-</span>';
                      ?>
                      <?php if (!empty($item['company'])): ?><br><?php echo htmlspecialchars((string) $item['company']); ?><?php endif; ?>
                      <?php if (!empty($item['outlet'])): ?><br><?php echo htmlspecialchars((string) $item['outlet']); ?><?php endif; ?>
                    </small>
                  </td>
                  <td>
                    <?php
                    $itemStatus = (string) ($item['status'] ?? '');
                    $itemClass = match ($itemStatus) {
                        'sent' => 'label-success',
                        'failed' => 'label-danger',
                        'pending' => 'label-warning',
                        'processing' => 'label-primary',
                        default => 'label-default',
                    };
                    ?>
                    <span class="label <?php echo $itemClass; ?>"><?php echo htmlspecialchars($itemStatus); ?></span>
                    <?php if (!empty($item['last_error'])): ?>
                      <br><small class="text-danger"><?php echo htmlspecialchars(mb_substr((string) $item['last_error'], 0, 160)); ?></small>
                    <?php endif; ?>
                  </td>
                  <td><small><?php echo (int) ($item['attempts'] ?? 0); ?></small></td>
                  <td><small><?php echo htmlspecialchars((string) ($item['sent_at'] ?? '')); ?></small></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-md-5">
      <div class="box box-default">
        <div class="box-header with-border"><h3 class="box-title">Log kampanii</h3></div>
        <div class="box-body table-responsive no-padding" style="max-height:600px;overflow:auto;">
          <table class="table table-striped">
            <thead><tr><th>Kiedy</th><th>Zdarzenie</th><th>Szczegoly</th></tr></thead>
            <tbody>
            <?php if ($report['logs'] === []): ?>
              <tr><td colspan="3"><span class="text-muted">Brak wpisow.</span></td></tr>
            <?php else: ?>
              <?php foreach ($report['logs'] as $log): ?>
                <tr>
                  <td><small><?php echo htmlspecialchars((string) ($log['created_at'] ?? '')); ?></small></td>
                  <td><small><?php echo htmlspecialchars((string) ($log['event'] ?? '')); ?></small></td>
                  <td>
                    <small>
                      <?php if (!empty($log['email'])): ?><?php echo htmlspecialchars((string) $log['email']); ?><br><?php endif; ?>
                      <?php echo htmlspecialchars((string) ($log['message'] ?? '')); ?>
                    </small>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
</section>
