<?php

if (!defined('TIPI_SECURITY') && !defined('TIPIADMIN')) {
    define('TIPIADMIN', true);
}

return [
    'module_info' => [
        'name' => 'newsletter',
        'display_name' => 'Newsletter',
        'description' => 'Subskrybenci, grupy, szablony i kolejka wysylkowa newslettera.',
        'version' => '1.2.0',
        'author' => 'TIPIcms',
        'min_tipicms_version' => '3.7.0',
        'max_tipicms_version' => '3.99.99',
        'category' => 'marketing',
        'language' => 'pl',
        'updated' => '2026-12-16'
    ],
    'requirements' => [
        'php_version' => '8.4.0',
        'extensions' => ['pdo'],
        'classes' => ['Db', 'Tipi', 'Keyform'],
        'modules' => [],
    ],
    'files' => [
        'main_class' => 'newsletter.class.php',
        'controller' => 'controller.php',
        'installer' => 'installer.php'
    ],
    'features' => [
        'admin_panel' => true,
        'frontend_display' => true,
        'cron_jobs' => true,
        'blocks' => true,
        'caching' => false
    ]
];
