<?php

//global $infosite;
global $sky;


header("HTTP/1.1 301 Moved Permanently");
header("Location: ".$sky['sky']['base_url']);
