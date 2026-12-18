<?php
global $framework, $formList, $formDraft, $formError, $formId;
$escape = static fn($value) => htmlspecialchars(is_string($value) ? $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$rows = is_array($formDraft['fields'] ?? null) ? array_slice($formDraft['fields'], 0, 30, true) : [];
$types = ['text' => 'Tekst', 'email' => 'E-mail', 'textarea' => 'Dłuższa wiadomość', 'select' => 'Lista wyboru', 'checkbox' => 'Pole wyboru'];
$renderField = static function ($key, $field) use ($escape, $types) {
    $prefix = 'definition[fields][' . $escape($key) . ']';
    ?>
    <fieldset class="border rounded p-3 mb-3" data-field>
        <legend class="fs-6">Pole formularza</legend>
        <div class="row g-2 align-items-end">
            <label class="col-md-5">Etykieta
                <input class="form-control" required maxlength="200" name="<?= $prefix ?>[label]" value="<?= $escape($field['label'] ?? '') ?>">
            </label>
            <label class="col-md-3">Typ
                <select class="form-control" data-type name="<?= $prefix ?>[type]">
                    <?php foreach ($types as $type => $label): ?>
                        <option value="<?= $type ?>" <?= ($field['type'] ?? '') === $type ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="col-md-2"><input type="checkbox" name="<?= $prefix ?>[required]" value="1" <?= ($field['required'] ?? '') === '1' ? 'checked' : '' ?>> Wymagane</label>
            <div class="col-md-2"><button type="button" class="btn btn-outline-danger" data-remove>Usuń pole</button></div>
        </div>
        <label class="d-block mt-2" data-options>Opcje wyboru (po jednej w wierszu)
            <textarea class="form-control" rows="3" name="<?= $prefix ?>[options]"><?= $escape($field['options'] ?? '') ?></textarea>
        </label>
    </fieldset>
    <?php
};
?>
<section class="content-header">
    <h1>Formularze</h1>
    <a class="btn btn-default" href="<?= $escape($framework->getUrla()) ?>">Wróć do ustawień</a>
</section>
<section class="content">
    <div class="row">
        <nav class="col-md-3" aria-label="Zapisane formularze">
            <a class="btn btn-default mb-3" href="<?= $escape($framework->getUrla('forms/')) ?>">Nowy formularz</a>
            <?php foreach (is_array($formList) ? $formList : [] as $id => $name): ?>
                <a class="d-block mb-2" <?= $formId === $id ? 'aria-current="page"' : '' ?> href="<?= $escape($framework->getUrla('forms/?id=' . $id)) ?>"><?= $escape($name) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="col-md-9">
            <h2><?= $formId === '' ? 'Nowy formularz' : 'Edycja formularza' ?></h2>
            <p>Na stronie tekstowej w Content Builderze wybierz „+ Formularz”. Zmiany zapisane tutaj dotyczą wszystkich stron używających tego formularza.</p>
            <?php if ($formError !== ''): ?>
                <p class="alert alert-danger" role="alert"><?= $escape($formError) ?></p>
            <?php endif; ?>
            <form method="post" id="inquiry-editor">
                <input type="hidden" name="keyform" value="<?= $escape(keyform::getKf()) ?>">
                <?php foreach (['name' => ['Nazwa w panelu', 100], 'recipient' => ['E-mail odbiorcy', 254], 'button' => ['Tekst przycisku', 80], 'success' => ['Komunikat po wysłaniu', 500]] as $key => [$label, $limit]): ?>
                    <label class="d-block mb-3"><?= $label ?>
                        <input class="form-control" required type="<?= $key === 'recipient' ? 'email' : 'text' ?>" maxlength="<?= $limit ?>" name="definition[<?= $key ?>]" value="<?= $escape($formDraft[$key] ?? '') ?>">
                    </label>
                <?php endforeach; ?>
                <h3>Pola formularza</h3>
                <div data-fields>
                    <?php foreach ($rows as $key => $field) {
                        if (is_array($field) && is_string($key) && preg_match('/^[a-z][a-z0-9_]{0,39}$/D', $key)) {
                            $renderField($key, $field);
                        }
                    } ?>
                </div>
                <template id="field-template"><?php $renderField('__key__', []); ?></template>
                <button class="btn btn-default" type="button" data-add>Dodaj pole</button>
                <button class="btn btn-primary" type="submit">Zapisz formularz</button>
            </form>
        </div>
    </div>
</section>
<script src="<?= $escape($framework->getFi('inquiry-editor.js', 'js')) ?>" defer></script>
