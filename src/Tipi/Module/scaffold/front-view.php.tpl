<?php
global $infosite;

/** @var list<array<string, mixed>> $items */
$items = isset($items) && is_array($items) ? $items : [];
?>
<div class="container {{name}}">
    <h1><?php echo e($infosite['name_site'] ?? '{{title}}'); ?></h1>

    <?php if ($items === []) { ?>
        <p>Brak treści do wyświetlenia.</p>
    <?php } else { ?>
        <ul>
            <?php foreach ($items as $item) { ?>
                <li><?php echo e($item['name'] ?? ''); ?></li>
            <?php } ?>
        </ul>
    <?php } ?>
</div>
