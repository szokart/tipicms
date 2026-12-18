<?php

global $parameters;

$sites = array('edit', 'new', 'image', 'settings');
include(framework::getSwitchSite($parameters[1], $sites)); 

//switch($parameters[1])
//		{
//		   case NULL:
//			  include(framework::getGS('index'));    
//			  break;
//			case 'edit':
//			   include(framework::getGS('edit'));   
//			  break;
//			case 'new':
//			   include(framework::getGS('edit'));   
//			  break;
//			case 'image':
//			   include(framework::getGS('image'));   
//			  break;
//		   default:
//			  include(framework::getGS('index'));   
//}