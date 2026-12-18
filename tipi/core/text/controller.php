<?php

global $infosite;
global $index;
Wind::NotPar();

$text = new Text();

$infosite = $index->getDesign($infosite); //pobranie grafiki
//print_r($infosite);

// tu jeszcze możmy wpływnac na HEAD, METY i TREŚCi

include($index->framework($infosite));

//switch($parameters[0])
//{
//		   case NULL:
//			  include($framework->getGS('artykuly'));
//			  break;
//			case 'str':
//			   include($framework->getGS('artykuly'));
//			  break;
//		   default:
//			  include($framework->getGS('artykul'));
//
//}
