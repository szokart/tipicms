<?php
//global $parameters;
switch($parameters[0])
		{
		   case NULL:
			  include($framework->getGS('posts'));    
			  break;
			case 'str':
			   include($framework->getGS('posts'));   
			  break;  
		   default:
			  include($framework->getGS('post')); 
}


