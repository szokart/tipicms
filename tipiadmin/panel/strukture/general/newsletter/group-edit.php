<?php

global $parameters;
global $newsletterModule;

$groupId = (int) ($parameters[2] ?? 0);
$group = $newsletterModule->getGroup($groupId);
$title = $groupId > 0 ? 'Edycja grupy newslettera' : 'Nowa grupa newslettera';
?>

<section class="content-header">
  <h1><?php echo $title; ?></h1>
</section>

<section class="content">
  <form method="post" action="<?php echo framework::getUrla('group-save'); ?>">
    <input type="hidden" name="keyform" value="<?php echo keyform::getKf(); ?>">
    <?php if ($groupId > 0): ?>
      <input type="hidden" name="id" value="<?php echo (int) $group['id']; ?>">
    <?php endif; ?>

    <div class="row">
      <div class="col-md-8">
        <div class="box box-primary">
          <div class="box-header with-border"><h3 class="box-title">Dane grupy</h3></div>
          <div class="box-body">
            <div class="mb-3">
              <label for="newsletter-group-name">Nazwa</label>
              <input type="text" class="form-control" id="newsletter-group-name" name="name" required value="<?php echo htmlspecialchars((string) $group['name']); ?>">
            </div>
            <div class="mb-3">
              <label for="newsletter-group-slug">Slug</label>
              <input type="text" class="form-control" id="newsletter-group-slug" name="slug" value="<?php echo htmlspecialchars((string) $group['slug']); ?>">
              <p class="form-text">Mozesz zostawic puste - slug zostanie utworzony automatycznie.</p>
            </div>
            <div class="mb-3">
              <label for="newsletter-group-description">Opis</label>
              <textarea class="form-control" id="newsletter-group-description" name="description" rows="5"><?php echo htmlspecialchars((string) ($group['description'] ?? '')); ?></textarea>
            </div>
            <div class="checkbox">
              <label>
                <input type="checkbox" name="status" value="1"<?php echo !empty($group['status']) ? ' checked' : ''; ?>>
                Grupa aktywna
              </label>
            </div>
          </div>
          <div class="box-footer">
            <button type="submit" class="btn btn-primary btn-flat">Zapisz</button>
            <a href="<?php echo framework::getUrla('groups'); ?>" class="btn btn-outline-secondary btn-flat">Wroc do grup</a>
          </div>
        </div>
      </div>
    </div>
  </form>
</section>
