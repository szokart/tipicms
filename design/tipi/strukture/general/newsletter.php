<?php
$data = $text->getData();
?>

<div class="row">
    <div class="col-md-6 col-sm-12">
        <h1 class="margin-bottom"><?php echo htmlspecialchars((string) ($data['name_site'] ?? 'Newsletter'), ENT_QUOTES, 'UTF-8'); ?></h1>
        <?php echo Wind::popTresc((string) ($data['tresc'] ?? '')); ?>
    </div>

    <div class="col-md-6 col-sm-12">
        <?php echo $text->renderForm('default'); ?>
    </div>
</div>