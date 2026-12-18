<?php
global $parameters;

// Dostępne widoki dla modułu mecz
$sites = array('edit', 'new', 'live');
include(framework::getSwitchSite($parameters[1], $sites));
