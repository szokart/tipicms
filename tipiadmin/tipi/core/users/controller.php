<?php

global $infosite; 
global $index;  
global $parameters;  

$users= new Users();

$usersAction = $parameters[1] ?? null;
if ($usersAction === 'edit') {
    $infosite['name_site'] = 'Edycja użytkownika';
} elseif ($usersAction === 'new') {
    $infosite['name_site'] = 'Nowy użytkownik';
} else {
    $infosite['name_site'] = 'Użytkownicy';
}

switch($parameters[1]) 
{
		   case NULL:
			  include($index->framework($infosite));    
			  break;
			case 'save':
			   $users->Save();  
			  break;
			case 'del':
			   $users->Del();  
			  break; 
			 case 'logout':  
			   $users->LogOut(); 
			  break;
		   default:
			  include($index->framework($infosite)); 
			 
}