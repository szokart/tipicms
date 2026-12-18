<?php
global $parameters; 
if($parameters[1] == NULL){  Head::getDefault('tabel'); }
if($parameters[1] == 'edit' or $parameters[1] == 'new'){ Head::getDefault('edit'); }