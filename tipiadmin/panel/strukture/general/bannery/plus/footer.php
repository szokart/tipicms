<?php
global $parameters; 
if($parameters[1] == NULL){ 
$_SESSION['tab_col']=0;
$_SESSION['tab_sort']='desc';
Head::getDefault('tabel'); 
}
//if($parameters[1] == 'edit' or $parameters[1] == 'new'){ Head::getDefault('edit'); }