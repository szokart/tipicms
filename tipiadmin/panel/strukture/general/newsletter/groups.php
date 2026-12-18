<?php

global $newsletterModule;

$groups = $newsletterModule->getGroups();
$kf = keyform::getKf();
?>

<section class="content-header">
  <h1>Grupy kontaktow <small>listy odbiorcow mailingu</small></h1>
</section>

<section class="content">
  <div class="row">
    <div class="col-md-8">
      <div class="box box-success">
        <div class="box-header with-border">
          <h3 class="box-title">Listy (<?php echo count($groups); ?>)</h3>
          <div class="box-tools float-end">
            <a href="<?php echo framework::getUrla('group-new'); ?>" class="btn btn-success btn-sm tipi-btn-xs"><i class="fa fa-plus"></i> Nowa grupa</a>
          </div>
        </div>
        <div class="box-body table-responsive no-padding">
          <table class="table table-striped">
            <thead>
              <tr>
                <th>Nazwa</th>
                <th>Slug</th>
                <th>Kontakty</th>
                <th>Status</th>
                <th style="width: 140px;">Akcje</th>
              </tr>
            </thead>
            <tbody>
            <?php if ($groups === []): ?>
              <tr>
                <td colspan="5">
                  <span class="text-muted">Dodaj pierwszą grupę za pomocą formularza obok.</span>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($groups as $group): ?>
                <?php $groupId = (int) $group['id']; ?>
                <tr>
                  <td>
                    <strong><?php echo htmlspecialchars((string) $group['name']); ?></strong>
                    <?php if (!empty($group['description'])): ?>
                      <br><small class="text-muted"><?php echo htmlspecialchars((string) $group['description']); ?></small>
                    <?php endif; ?>
                  </td>
                  <td><code><?php echo htmlspecialchars((string) $group['slug']); ?></code></td>
                  <td>
                    <a href="<?php echo framework::getUrla('') . '?group_id=' . $groupId; ?>" title="Pokaz kontakty z tej listy">
                      <?php echo (int) ($group['active_count'] ?? 0); ?> aktywnych
                    </a>
                    <br><small class="text-muted">wszystkich: <?php echo (int) ($group['subscribers_count'] ?? 0); ?></small>
                  </td>
                  <td>
                    <?php if (!empty($group['status'])): ?>
                      <span class="label label-success">Aktywna</span>
                    <?php else: ?>
                      <span class="label label-default">Wylaczona</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <a href="<?php echo framework::getUrla('group-edit/' . $groupId); ?>" class="btn btn-sm tipi-btn-xs btn-info" title="Edytuj"><i class="fa fa-pencil"></i></a>

                    <form method="post" action="<?php echo framework::getUrla('group-del'); ?>" style="display:inline-block;margin:0;"
                          onsubmit="return confirm(<?php echo htmlspecialchars(json_encode('Usunac liste "' . (string) $group['name'] . '"? Kontakty zostana w bazie, straca tylko przypisanie do tej listy.', JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>);">
                      <input type="hidden" name="keyform" value="<?php echo $kf; ?>">
                      <input type="hidden" name="id" value="<?php echo $groupId; ?>">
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
          <a href="<?php echo framework::getUrla(''); ?>" class="btn btn-outline-secondary btn-flat">Wroc do kontaktow</a>
          <a href="<?php echo framework::getUrla('import'); ?>" class="btn btn-default btn-flat"><i class="fa fa-upload"></i> Import kontaktow do listy</a>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="box box-primary">
        <div class="box-header with-border"><h3 class="box-title">Dodaj grupe</h3></div>
        <form method="post" action="<?php echo framework::getUrla('group-save'); ?>">
          <div class="box-body">
            <input type="hidden" name="keyform" value="<?php echo $kf; ?>">

            <div class="mb-3">
              <label for="newsletter-new-group-name">Nazwa</label>
              <input type="text" class="form-control" id="newsletter-new-group-name" name="name" required
                     placeholder="np. Klienci">
            </div>
            <div class="mb-3">
              <label for="newsletter-new-group-slug">Slug</label>
              <input type="text" class="form-control" id="newsletter-new-group-slug" name="slug">
              <p class="form-text">Mozesz zostawic puste — powstanie z nazwy.</p>
            </div>
            <div class="mb-3">
              <label for="newsletter-new-group-description">Opis</label>
              <textarea class="form-control" id="newsletter-new-group-description" name="description" rows="3"
                        placeholder="Komu wysylamy maile z tej listy i na jakiej podstawie"></textarea>
            </div>
            <div class="checkbox">
              <label>
                <input type="checkbox" name="status" value="1" checked>
                Grupa aktywna
              </label>
            </div>
            <p class="form-text">Tylko aktywne grupy mozna wybrac jako odbiorcow kampanii.</p>
          </div>
          <div class="box-footer">
            <button type="submit" class="btn btn-primary btn-flat"><i class="fa fa-plus"></i> Dodaj grupe</button>
          </div>
        </form>
      </div>

      <div class="box box-default">
        <div class="box-header with-border"><h3 class="box-title">Jak to dziala</h3></div>
        <div class="box-body">
          <ul style="padding-left:18px;margin:0;">
            <li>Kampanie wysyla sie do <strong>wybranych list</strong>, a nie do pojedynczych adresow.</li>
            <li>Liczy sie tylko kontakt o statusie <strong>aktywny</strong> — wypisani i odbicia sa pomijani.</li>
            <li>Kontakt moze byc na kilku listach; dostanie maila raz, nawet gdy kampania celuje w dwie jego listy.</li>
            <li>Usuniecie listy nie usuwa kontaktow.</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>
