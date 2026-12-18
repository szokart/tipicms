<?php
/** @var {{Class}} $module */
$items = $module->all();
?>
<section class="content-header"><h1>{{title}}</h1></section>
<section class="content">
    <p><a class="btn btn-primary" href="<?php echo e(framework::getUrla('new')); ?>">Dodaj pozycję</a></p>

    <?php if ($items === []) { ?>
        <p>Brak pozycji. Dodaj pierwszą przyciskiem powyżej.</p>
    <?php } else { ?>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead><tr><th>Nazwa</th><th>Status</th><th>Akcje</th></tr></thead>
                <tbody>
                <?php foreach ($items as $item) { ?>
                    <tr>
                        <td><?php echo e($item['name'] ?? ''); ?></td>
                        <td><?php echo !empty($item['status']) ? 'Aktywna' : 'Ukryta'; ?></td>
                        <td>
                            <a class="btn btn-sm btn-info" href="<?php echo e(framework::getUrla('edit/' . (int) $item['id'])); ?>">Edytuj</a>
                            <form method="post" action="<?php echo e(framework::getUrla('del/' . (int) $item['id'])); ?>" class="d-inline"
                                  onsubmit="return confirm('Usunąć tę pozycję?');">
                                <input type="hidden" name="keyform" value="<?php echo e(keyform::getKf()); ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Usuń</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</section>
