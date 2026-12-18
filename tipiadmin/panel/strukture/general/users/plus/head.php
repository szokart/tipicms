<?php

global $parameters;


$tabela = '
<link rel="stylesheet" href="'.framework::getFi('dataTables.bootstrap.css', 'plugins/datatables').'">

';  


switch($parameters[1])
		{
		   case NULL:
			 echo $tabela;   
			  break;       
		   default:
			 echo $tabela; 
		} 