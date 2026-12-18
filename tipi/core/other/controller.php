<?php

global $infosite; 
global $index;  

if($infosite['typ_name'] == 'other' ){ $infosite['typ_name']=$infosite['url_site']; }

$infosite = $index->getDesign($infosite); //pobranie grafiki 
//print_r($infosite);
include($index->framework($infosite));