<?php
global $parameters;
//include(framework::getEditNew($parameters[1])); 
$sites = array('edit', 'new', 'comments');
include(framework::getSwitchSite($parameters[1], $sites)); 