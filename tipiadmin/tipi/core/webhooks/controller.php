<?php

global $infosite;
global $index;
global $parameters;
global $framework;

$infosite['module'] = 'webhooks';
$infosite['id_site'] = $infosite['id_site'] ?? 0;
$infosite['name_site'] = 'Webhooks';

$webhooks = new Webhooks();
$action = $parameters[1] ?? null;

switch ($action) {
    case null:
        include($index->framework($infosite));
        break;
    case 'save':
        $webhooks->Save();
        break;
    case 'delete':
        $webhooks->Delete((int) ($parameters[2] ?? 0));
        break;
    case 'retry':
        $webhooks->Retry((int) ($parameters[2] ?? 0));
        break;
    case 'process':
        $webhooks->ProcessQueue();
        break;
    default:
        include($index->framework($infosite));
        break;
}
