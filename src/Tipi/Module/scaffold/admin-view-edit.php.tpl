<?php
global $parameters;

/** @var {{Class}} $module */
$isEdit = ($parameters[1] ?? '') === 'edit';
$item = $isEdit ? ($module->getData((int) ($parameters[2] ?? 0)) ?? []) : [];
?>
<section class="content-header"><h1><?php echo $isEdit ? 'Edycja pozycji' : 'Nowa pozycja'; ?></h1></section>
<section class="content">
    <form method="post" action="<?php echo e(framework::getUrla('save')); ?>">
        <input type="hidden" name="keyform" value="<?php echo e(keyform::getKf()); ?>">
        <input type="hidden" name="id" value="<?php echo (int) ($item['id'] ?? 0); ?>">

        <div class="mb-3">
            <label class="form-label" for="{{name}}-name">Nazwa</label>
            <input class="form-control" id="{{name}}-name" name="name" maxlength="255" required
                   value="<?php echo e($item['name'] ?? ''); ?>">
        </div>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="{{name}}-status" name="status" value="1"
                <?php echo !isset($item['status']) || !empty($item['status']) ? 'checked' : ''; ?>>
            <label class="form-check-label" for="{{name}}-status">Widoczna na stronie</label>
        </div>

        <button type="submit" class="btn btn-primary">Zapisz</button>
        <a class="btn btn-link" href="<?php echo e(framework::getUrla('')); ?>">Anuluj</a>
    </form>
</section>
