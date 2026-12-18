<?php

global $infosite;
global $index;
global $parameters;
global $framework;

$infosite['module'] = '{{name}}';
$infosite['name_site'] = '{{title}}';

require_once __DIR__ . '/{{name}}.class.php';
$module = new {{Class}}();
$module->setTab('{{name}}');
$module->setName('{{title}}');
$module->setRedirect('');

// Zapis i usuwanie wyłącznie POST. Obserwator czyści $_POST bez poprawnego keyform.
$isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !empty($_POST);

switch ($parameters[1] ?? null) {
    case 'save':
    case 'del':
        if (!$isPost) {
            tipi::setMsg('Operacja wymaga wysłania formularza', 0);
            framework::Redirect('');
            break;
        }
        if ($parameters[1] === 'del') {
            $module->Del();
        } else {
            $module->Save();
        }
        break;
    default:
        if ($isPost) {
            $module->Save();
            break;
        }
        include($index->framework($infosite));
}
