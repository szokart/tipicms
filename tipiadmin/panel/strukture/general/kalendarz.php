<?php
global $parameters;
$sites = array('edit', 'new');
include(framework::getSwitchSite($parameters[1], $sites));
