<?php
global $parameters;
$sites = array('new', 'edit', 'dzialy', 'new_dzial', 'edit_dzial');
include(framework::getSwitchSite($parameters[1], $sites)); 