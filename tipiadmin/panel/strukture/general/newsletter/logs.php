<?php

global $newsletterModule;

$event = (string) ($_GET['event'] ?? '');
$campaignId = (int) ($_GET['campaign_id'] ?? 0);
$logs = $newsletterModule->getLogs(['event' => $event, 'campaign_id' => $campaignId, 'limit' => 300]);
$campaigns = $newsletterModule->getCampaigns();
?>

<section class="content-header">
  <h1>Log wysylki <small>co i kiedy wyszlo, co sie nie udalo</small></h1>
</section>

<section class="content">
  <div class="row">
    <div class="col-md-12">
      <div class="box box-primary">
        <div class="box-header with-border"><h3 class="box-title">Filtr</h3></div>
        <div class="box-body">
          <form method="get" action="<?php echo framework::getUrla('logs'); ?>" class="row g-2">
            <div class="col-md-4">
              <select class="form-control" name="campaign_id">
                <option value="0">-- wszystkie kampanie --</option>
                <?php foreach ($campaigns as $campaign): ?>
                  <option value="<?php echo (int) $campaign['id']; ?>"<?php echo $campaignId === (int) $campaign['id'] ? ' selected' : ''; ?>><?php echo htmlspecialchars((string) $campaign['name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <select class="form-control" name="event">
                <?php
                $events = [
                    '' => '-- wszystkie zdarzenia --',
                    'errors' => 'tylko bledy i odbicia',
                    'sent' => 'wyslane',
                    'failed' => 'bledy',
                    'bounced' => 'odbicia',
                    'test' => 'wysylki testowe',
                    'queued' => 'kolejkowanie',
                    'cancelled' => 'anulowane',
                    'unsubscribed' => 'wypisy',
                ];
                ?>
                <?php foreach ($events as $value => $label): ?>
                  <option value="<?php echo $value; ?>"<?php echo $event === $value ? ' selected' : ''; ?>><?php echo $label; ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <button type="submit" class="btn btn-primary btn-flat"><i class="fa fa-search"></i> Pokaz</button>
              <a href="<?php echo framework::getUrla(''); ?>" class="btn btn-outline-secondary btn-flat">Wroc</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="box box-default">
        <div class="box-header with-border">
          <h3 class="box-title">Wpisy (<?php echo count($logs); ?>)</h3>
        </div>
        <div class="box-body table-responsive no-padding">
          <table class="table table-striped">
            <thead>
              <tr><th style="width:150px;">Kiedy</th><th style="width:110px;">Zdarzenie</th><th>Kampania</th><th>Adres</th><th>Szczegoly</th></tr>
            </thead>
            <tbody>
            <?php if ($logs === []): ?>
              <tr><td colspan="5"><span class="text-muted">Brak wpisow dla tego filtra.</span></td></tr>
            <?php else: ?>
              <?php foreach ($logs as $log): ?>
                <?php
                $logEvent = (string) ($log['event'] ?? '');
                $eventClass = match ($logEvent) {
                    'sent' => 'label-success',
                    'failed', 'bounced' => 'label-danger',
                    'test' => 'label-info',
                    'cancelled' => 'label-default',
                    default => 'label-primary',
                };
                ?>
                <tr>
                  <td><small><?php echo htmlspecialchars((string) ($log['created_at'] ?? '')); ?></small></td>
                  <td><span class="label <?php echo $eventClass; ?>"><?php echo htmlspecialchars($logEvent); ?></span></td>
                  <td><small><?php echo htmlspecialchars((string) ($log['campaign_name'] ?? '')); ?></small></td>
                  <td><small><?php echo htmlspecialchars((string) ($log['email'] ?? '')); ?></small></td>
                  <td><small><?php echo htmlspecialchars((string) ($log['message'] ?? '')); ?></small></td>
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
