<?php

require_once __DIR__ . '/newsletter.class.php';

$newsletter = new Newsletter();
$newsletter->handleSubscribe();
