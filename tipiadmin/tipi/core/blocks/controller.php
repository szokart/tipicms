<?php

global $infosite; 
global $index;  
global $parameters;  

$blocks = new Blocks();

switch($parameters[1]) 
{
		   case NULL:
			  include($index->framework($infosite));    
			  break;
			case 'save':
			   $blocks->Save();  
			  break;
			case 'del':
			   $blocks->Del();  
			  break; 
		   default:
			  include($index->framework($infosite)); 
			 
}