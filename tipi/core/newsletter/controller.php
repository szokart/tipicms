<?php

global $infosite;
global $index;

$text = new Newsletter();
$text->handlePublicActions();

$infosite = $index->getDesign($infosite);
include($index->framework($infosite));