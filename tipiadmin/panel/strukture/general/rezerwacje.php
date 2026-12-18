<?php

global $parameters;
$sites = array('general', 'special', 'doctor', 'service', 'kalendarz');
include(framework::getSwitchSite($parameters[1], $sites)); 