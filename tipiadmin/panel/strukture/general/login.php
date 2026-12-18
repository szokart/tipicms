<?php

global $parameters;

if (!isset($parameters[0])) {
    $parameters[0] = null;
}

switch ($parameters[0]) {
           case null:
              include($framework->getGS('login'));
              break;
            case 'remind_password':
               include($framework->getGS('password'));
              break;
            case 'reset':
               include($framework->getGS('reset'));
              break;
           default:
              include($framework->getGS('login'));
        }
