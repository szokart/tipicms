<?php 

$framework = new Framework(); 
//global $design;
//global $infosite;
?>
  <meta charset="utf-8">
  <meta NAME="ROBOTS" CONTENT="NOINDEX, NOFOLLOW"> 
  
  
  <title><?php echo htmlspecialchars((string) ($loginPageTitle ?? 'TIPI admin'), ENT_QUOTES, 'UTF-8'); ?></title>
  <link rel="shortcut icon" href="/favicon.ico">
  <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
  <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
  <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
  <link rel="manifest" href="/site.webmanifest">
  <!-- Tell the browser to be responsive to screen width -->
  <meta content="width=device-width, initial-scale=1" name="viewport">
  <!-- Bootstrap 5.3 -->
  <link rel="stylesheet" href="<?php echo $framework->getFi('bootstrap.min.css', 'bootstrap/css'); ?>"> 
  <link rel="stylesheet" href="<?php echo $framework->getFi('all.css', 'dist/css'); ?>">
  <link rel="stylesheet" href="<?php echo $framework->getFi('fontawesome.css', 'dist/css'); ?>">
  <link rel="stylesheet" href="<?php echo $framework->getFi('solid.css', 'dist/css'); ?>">

  <link rel="stylesheet" href="<?php echo $framework->getFi('admin-bootstrap5.css', 'dist/css'); ?>">
  <link rel="stylesheet" href="<?php echo $framework->getFi('tipi-admin-2.9.1.css', 'dist/css'); ?>">
