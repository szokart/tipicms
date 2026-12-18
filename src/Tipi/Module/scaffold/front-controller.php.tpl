<?php

global $infosite;
global $index;
global $sky;

require_once __DIR__ . '/{{name}}.class.php';
$module = new {{Class}}();
$items = $module->published();

$infosite = $index->getDesign($infosite);
include($index->framework($infosite));
