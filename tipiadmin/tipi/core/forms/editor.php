<?php

use Tipi\Module\Forms\FormDefinition;

global $framework, $sky, $formList, $formDraft, $formError, $formId;

header('Cache-Control: no-store');
if (empty($user['id']) || ($user['access'] ?? '') !== Tipi::ADMIN_ACCESS_ALL) {
    http_response_code(403);
    return;
}

$formList = [];
$formError = '';
$formId = $_GET['id'] ?? '';
$formDraft = [
    'name' => 'Zapytanie ofertowe',
    'recipient' => '',
    'button' => 'Wyślij zapytanie',
    'success' => 'Dziękujemy za wysłanie zapytania.',
    'fields' => [
        'name' => ['type' => 'text', 'label' => 'Imię'],
        'email' => ['type' => 'email', 'label' => 'E-mail', 'required' => '1'],
        'message' => ['type' => 'textarea', 'label' => 'Opis zapytania', 'required' => '1'],
    ],
];
try {
    if (!CmsSettingsStore::isAvailable()) {
        throw new RuntimeException();
    }
    foreach (CmsSettingsStore::getScopeValues('forms') as $id => $json) {
        if (!preg_match('/^form_[a-f0-9]{16}$/D', (string) $id)) {
            continue;
        }
        $data = json_decode($json, true);
        if (!is_array($data)) {
            continue;
        }
        try {
            $definition = new FormDefinition($data);
        } catch (InvalidArgumentException $exception) {
            continue;
        }
        $formList[$id] = $definition->name;
        if ($formId === $id) {
            $formDraft = $definition->data();
            foreach ($definition->form()->fields() as $key => $field) {
                $formDraft['fields'][$key]['required'] = $field['required'] ? '1' : '';
                $formDraft['fields'][$key]['options'] = implode("\n", $field['options']);
            }
        }
    }
    if (!is_string($formId) || ($formId !== '' && !isset($formList[$formId]))) {
        http_response_code(404);
        return;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!keyform::validateKey($_POST)) {
            http_response_code(403);
            return;
        }
        $formDraft = is_array($_POST['definition'] ?? null) ? $_POST['definition'] : [];
        $definition = FormDefinition::fromPanel($formDraft);
        $id = $formId !== '' ? $formId : 'form_' . bin2hex(random_bytes(8));
        $meta = ['label' => $definition->name, 'is_public' => false];
        if (CmsSettingsStore::save($id, $definition->data(), $meta, 'forms') === false) {
            throw new RuntimeException();
        }
        tipi::setMsg('Zapisano formularz.');
        framework::Redirect('forms/?id=' . $id);
        return;
    }
} catch (InvalidArgumentException $exception) {
    $formError = $exception->getMessage();
} catch (Throwable $exception) {
    $formError = 'Nie udało się odczytać lub zapisać formularza. Sprawdź magazyn ustawień CMS.';
}
include($index->framework($infosite));
