<?php

global $infosite; 
global $index;  
global $parameters;  

$gallery = new Gallery();

switch($parameters[1]) 
{
		   case NULL:
			  include($index->framework($infosite));    
			  break;
			case 'save':
			   $gallery->Save();  
			  break;
			case 'del':
			   $gallery->Del();  
			  break; 
			case 'image':
				if($parameters[2]=='upload'){
					include('upload.php'); 
				}else{
					include($index->framework($infosite)); 
				}
			  break;
			// TIPIcms 2.2.1: ustawienia modulu Galeria
			case 'settings':
			   include($index->framework($infosite));
			   break;
			case 'savesettings':
			   $gallery->SaveSettings();
			   break;
			case 'regenerate':
			   $gallery->Regenerate();
			   break;
		   default:
			  include($index->framework($infosite)); 
			 
} 