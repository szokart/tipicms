<?php

// plik instalacyjny modułu ////////// 
	

$q="
CREATE TABLE IF NOT EXISTS `{prefix}blocks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nazwa` varchar(255) NOT NULL,
  `typ` varchar(50) NOT NULL DEFAULT 'html',
  `tresc` longtext NOT NULL,
  `dest` int(11) NOT NULL DEFAULT 1,
  `strona` int(11) NOT NULL DEFAULT 0,
  `sort` int(11) NOT NULL,
  `status` set('0','1') NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1 ;
";

echo 'Install Boxy: ';
if(db::query($q)){ echo 'True'; }else{ echo 'False'; }
