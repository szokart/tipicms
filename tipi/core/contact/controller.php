<?php

global $infosite; 
global $index;  
global $sky;

$text = new Contact();
$text->sendMail();

$infosite = $index->getDesign($infosite); //pobranie grafiki 
include($index->framework($infosite));
