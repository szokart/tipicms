<?php

global $infosite; 
global $index;  
global $parameters;  

$bannery = new Bannery();
 
switch($parameters[1]) 
{
		   case NULL:
			  include($index->framework($infosite));    
			  break;
			case 'save':
			   $bannery->Save();  
			  break;
			case 'del':
			   $bannery->Del();  
			  break; 
		   default:
			  include($index->framework($infosite)); 
			 
}