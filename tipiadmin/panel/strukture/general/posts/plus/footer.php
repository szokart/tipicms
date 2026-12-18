<?php
global $parameters;
if ($parameters[1] == null) {
    $_SESSION['tab_col']=0;
    $_SESSION['tab_sort']='desc';
    Head::getDefault('tabel');
}

if ($parameters[1] == 'comments') {
    $_SESSION['tab_col']=0;
    $_SESSION['tab_sort']='desc';
    Head::getDefault('tabel');
}

if ($parameters[1] == 'edit' or $parameters[1] == 'new') {
    Head::getDefault('edit');
}
