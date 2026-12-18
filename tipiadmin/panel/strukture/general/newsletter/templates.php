<?php

global $newsletterModule;

$templates = $newsletterModule->getTemplates();
$tokens = $newsletterModule->getSupportedTokens();
$kf = keyform::getKf();
?>

<section class="content-header">
  <h1>Szablony wiadomosci <small>powtarzalna tresc maili</small></h1>
</section>

<section class="content">
  <div class="row">
    <div class="col-md-8">
      <div class="box box-warning">
        <div class="box-header with-border">
          <h3 class="box-title">Szablony (<?php echo count($templates); ?>)</h3>
          <div class="box-tools float-end">
            <a href="<?php echo framework::getUrla('template-new'); ?>" class="btn btn-warning btn-sm tipi-btn-xs"><i class="fa fa-plus"></i> Nowy szablon</a>
          </div>
        </div>
        <div class="box-body table-responsive no-padding">
          <table class="table table-striped">
            <thead>
              <tr>
                <th>Nazwa</th>
                <th>Temat</th>
                <th>Status</th>
                <th>Zmieniony</th>
                <th style="width: 140px;">Akcje</th>
              </tr>
            </thead>
            <tbody>
            <?php if ($templates === []): ?>
              <tr><td colspan="5"><span class="text-muted">Brak szablonow. Dodaj pierwszy przyciskiem „Nowy szablon”.</span></td></tr>
            <?php else: ?>
              <?php foreach ($templates as $template): ?>
                <?php $templateId = (int) $template['id']; ?>
                <tr>
                  <td>
                    <strong><?php echo htmlspecialchars((string) $template['name']); ?></strong>
                    <?php if (!empty($template['is_default'])): ?>
                      <br><small class="text-success"><i class="fa fa-star"></i> domyslny</small>
                    <?php endif; ?>
                  </td>
                  <td><small><?php echo htmlspecialchars((string) $template['subject']); ?></small></td>
                  <td>
                    <?php
                    $status = (string) ($template['status'] ?? 'active');
                    $statusClass = match ($status) {
                        'active' => 'label-success',
                        'draft' => 'label-warning',
                        default => 'label-default',
                    };
                    $statusLabel = match ($status) {
                        'active' => 'aktywny',
                        'draft' => 'szkic',
                        'archived' => 'zarchiwizowany',
                        default => $status,
                    };
                    ?>
                    <span class="label <?php echo $statusClass; ?>"><?php echo htmlspecialchars($statusLabel); ?></span>
                  </td>
                  <td><small class="text-muted"><?php echo htmlspecialchars(substr((string) ($template['updated_at'] ?? ''), 0, 16)); ?></small></td>
                  <td>
                    <a href="<?php echo framework::getUrla('template-edit/' . $templateId); ?>" class="btn btn-sm tipi-btn-xs btn-info" title="Edytuj"><i class="fa fa-pencil"></i></a>

                    <form method="post" action="<?php echo framework::getUrla('template-del'); ?>" style="display:inline-block;margin:0;"
                          onsubmit="return confirm(<?php echo htmlspecialchars(json_encode('Usunac szablon "' . (string) $template['name'] . '"? Kampanie, ktore go uzywaja, strace tresc i trzeba bedzie wpisac ja recznie.', JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>);">
                      <input type="hidden" name="keyform" value="<?php echo $kf; ?>">
                      <input type="hidden" name="id" value="<?php echo $templateId; ?>">
                      <button type="submit" class="btn btn-sm tipi-btn-xs btn-danger" title="Usun"><i class="fa fa-trash"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="box-footer">
          <a href="<?php echo framework::getUrla('template-new'); ?>" class="btn btn-warning btn-flat"><i class="fa fa-plus"></i> Nowy szablon</a>
          <a href="<?php echo framework::getUrla('campaign-new'); ?>" class="btn btn-danger btn-flat"><i class="fa fa-paper-plane"></i> Nowa kampania z szablonu</a>
          <a href="<?php echo framework::getUrla(''); ?>" class="btn btn-outline-secondary btn-flat">Wroc do kontaktow</a>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="box box-info">
        <div class="box-header with-border"><h3 class="box-title">Znaczniki personalizacji</h3></div>
        <div class="box-body">
          <p style="margin-bottom:6px;">
            <?php foreach ($tokens as $token): ?>
              <code><?php echo htmlspecialchars($token); ?></code>
            <?php endforeach; ?>
          </p>
          <p style="margin:0;">
            Wartosc zapasowa po pionowej kresce: <code>{{imie|Szanowni Panstwo}}</code> — bez niej mail do kontaktu
            bez imienia zacznie sie od „Witaj ,”.<br>
            Pola wlasne kontaktu: <code>{{pole:nazwa}}</code>.
          </p>
        </div>
      </div>

      <div class="box box-default">
        <div class="box-header with-border"><h3 class="box-title">Dobre praktyki</h3></div>
        <div class="box-body">
          <ul style="padding-left:18px;margin:0;">
            <li><strong>Domyslny szablon</strong> podpowiada sie przy nowej kampanii.</li>
            <li>Szablon <strong>szkic</strong> i <strong>zarchiwizowany</strong> nie pojawia sie na liscie wyboru w kampanii.</li>
            <li>Link wypisu dopisujemy automatycznie — nie trzeba go wklejac do szablonu.</li>
            <li>Wersje tekstowa generujemy z HTML, jesli jej nie wpiszesz.</li>
            <li>Kampania moze nadpisac temat i tresc szablonu, bez zmiany samego szablonu.</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>
