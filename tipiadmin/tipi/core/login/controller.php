<?php

global $infosite; 
global $index;  
global $login;  
global $parameters;  

$infosite['module'] = 'login';
$infosite['id_site'] = 0;
$infosite['name_site'] = 'Login';

//$login = new Login();
//print_r($infosite); 
// tu jeszcze możmy wpływnac na HEAD, METY i TREŚCi 

$login->CheckLogin();

switch($parameters[0])
{
		   case NULL:
			  include($index->framework($infosite));
			  break;
			case 'newpass':
			   $login->Send();
			  break;
			case 'reset':
			   // /tipiadmin/reset/<token>  -> formularz nowego hasla (GET)
			   // /tipiadmin/reset          + POST  -> zapis nowego hasla
			   if (isset($_SERVER['REQUEST_METHOD']) && strtoupper($_SERVER['REQUEST_METHOD']) === 'POST') {
				   $login->SetNewPassword();
			   } else {
				   include($index->framework($infosite));
			   }
			   break;
		   default:
			  include($index->framework($infosite));

}
