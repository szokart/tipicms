<?php
global $parameters;
//include(framework::getEditNew($parameters[1])); 
$sites = array('edit', 'new', 'comments', 'team', 'team-edit', 'team-new', 'cup', 'cup-edit', 'cup-new', 'cup-structure');
include(framework::getSwitchSite($parameters[1], $sites));
