<?php

global $infosite; 
global $index;  
global $sky;

$gallery = new Gallery();

$infosite = $index->getDesign($infosite); //pobranie grafiki 
// tu jeszcze możmy wpływnac na HEAD, METY i TREŚCi 


include($index->framework($infosite));