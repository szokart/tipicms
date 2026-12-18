<?php
global $parameters;
include(framework::getSwitchSite($parameters[1] ?? null, ['edit', 'new']));
