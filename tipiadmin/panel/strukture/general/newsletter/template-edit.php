<?php

global $parameters;
global $newsletterModule;

$templateId = (int) ($parameters[2] ?? 0);
$template = $newsletterModule->getTemplate($templateId);
$title = $templateId > 0 ? 'Edycja szablonu newslettera' : 'Nowy szablon newslettera';
?>

<section class="content-header">
  <h1><?php echo $title; ?></h1>
</section>

<section class="content">
  <form method="post" action="<?php echo framework::getUrla('template-save'); ?>">
    <input type="hidden" name="keyform" value="<?php echo keyform::getKf(); ?>">
    <?php if ($templateId > 0): ?>
      <input type="hidden" name="id" value="<?php echo (int) $template['id']; ?>">
    <?php endif; ?>

    <div class="row">
      <div class="col-md-5">
        <div class="box box-warning">
          <div class="box-header with-border"><h3 class="box-title">Meta szablonu</h3></div>
          <div class="box-body">
            <div class="mb-3">
              <label for="newsletter-template-name">Nazwa</label>
              <input type="text" class="form-control" id="newsletter-template-name" name="name" required value="<?php echo htmlspecialchars((string) $template['name']); ?>">
            </div>
            <div class="mb-3">
              <label for="newsletter-template-subject">Temat</label>
              <input type="text" class="form-control" id="newsletter-template-subject" name="subject" required value="<?php echo htmlspecialchars((string) $template['subject']); ?>">
              <p class="form-text">Mozesz uzyc znacznikow: {{first_name}}, {{last_name}}, {{email}}, {{site_name}}, {{site_url}}.</p>
            </div>
            <div class="mb-3">
              <label for="newsletter-template-status">Status</label>
              <select class="form-control" id="newsletter-template-status" name="status">
                <?php foreach (['draft', 'active', 'archived'] as $status): ?>
                  <option value="<?php echo $status; ?>"<?php echo (($template['status'] ?? 'active') === $status) ? ' selected' : ''; ?>><?php echo htmlspecialchars($status); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="checkbox">
              <label>
                <input type="checkbox" name="is_default" value="1"<?php echo !empty($template['is_default']) ? ' checked' : ''; ?>>
                Ustaw jako domyslny szablon
              </label>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-7">
        <div class="box box-primary">
          <div class="box-header with-border"><h3 class="box-title">Tresc szablonu</h3></div>
          <div class="box-body">
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="editor">HTML</label>
                  <textarea class="form-control js-newsletter-preview-source" id="editor" name="body_html" rows="14" required><?php echo htmlspecialchars((string) ($template['body_html'] ?? '')); ?></textarea>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="newsletter-template-preview">Podglad live HTML</label>
                  <div id="newsletter-template-preview" class="js-newsletter-live-preview" style="min-height: 328px; max-height: 480px; overflow: auto; border: 1px solid #d2d6de; padding: 12px; background: #fff;"></div>
                  <p class="form-text">Podglad pokazuje aktualny HTML z edytora. Znaczniki typu {{first_name}} nie sa tutaj podmieniane.</p>
                </div>
              </div>
            </div>
            <div class="mb-3">
              <label for="newsletter-template-body-text">Tekst plain</label>
              <textarea class="form-control" id="newsletter-template-body-text" name="body_text" rows="8"><?php echo htmlspecialchars((string) ($template['body_text'] ?? '')); ?></textarea>
            </div>
          </div>
          <div class="box-footer">
            <button type="submit" class="btn btn-primary btn-flat">Zapisz szablon</button>
            <a href="<?php echo framework::getUrla('templates'); ?>" class="btn btn-outline-secondary btn-flat">Wroc do szablonow</a>
          </div>
        </div>
      </div>
    </div>
  </form>
</section>
