<?php

global $infosite; 
global $index;  
global $parameters;  

$posts = new Posts();
$posts->setTab('posts');
$posts->setName('Artykuł');

$postsAction = $parameters[1] ?? null;
if ($postsAction === 'edit') {
    $infosite['name_site'] = 'Edycja artykułu';
} elseif ($postsAction === 'new') {
    $infosite['name_site'] = 'Nowy artykuł';
} elseif ($postsAction === 'comments') {
    $infosite['name_site'] = 'Komentarze';
} else {
    $infosite['name_site'] = 'Artykuły';
}

switch($parameters[1]) 
{
		   case NULL:
			  include($index->framework($infosite));    
			  break;
			case 'save':
			   $posts->Save();  
			  break;
			case 'del':
			   $posts->Del();  
			  break; 
			case 'del_comments':
			   $posts->Del_comments();  
			  break; 
			case 'builder-media':
			   include dirname(__DIR__) . '/contentbuilder/media.php';
			  break;
			case 'builder-preview':
			   include dirname(__DIR__) . '/contentbuilder/preview.php';
			  break;
			case 'builder-draft':
			   include dirname(__DIR__) . '/contentbuilder/draft.php';
			  break;
			case 'builder-revision':
			   include dirname(__DIR__) . '/contentbuilder/revision.php';
			  break;
		   default:
			  include($index->framework($infosite)); 
			 
}
