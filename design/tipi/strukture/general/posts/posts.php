<?php 
$data = $posts->getData(); 
$items_post = $posts->getCollection();

if($data['tresc'] != '' and $data['tresc'] > 0 ){
	
	include_once("style/".$data['tresc'].".php");   
	
}else{
	
	include_once("style/default.php");  
}

?>




