<?php

global $parameters;

$sites = array(
    'edit',
    'new',
    'group-edit',
    'group-new',
    'template-edit',
    'template-new',
    'campaign-edit',
    'campaign-new',
    'campaigns',
    'groups',
    'templates',
    'import',
    'report',
    'logs',
    'settings',
);
include(framework::getSwitchSite($parameters[1] ?? null, $sites));
