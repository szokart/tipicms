<?php
http_response_code(404);
global $infosite; 
global $index;  

//$infosite = $index->getDesign($infosite); //pobranie grafiki 
include($index->framework($infosite));
