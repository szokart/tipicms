<?php 

$typy = Posts::getTypPostsStatic(); echo xform::addField(array(
'label'=>'Typ wyświetlania artykułów',  
'name'=>'tresc',
'value'=>$data['tresc'], 
'typ'=>'select', 
'values'=>$typy
));