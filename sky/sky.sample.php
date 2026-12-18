<?php
// Adres Strony ////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
$sky['sky']['base_url']="http://stronawwww.pl";

$sky['sky']['design']='base'; 
$sky['sky']['body'] = NULL; //zmienna dodatkowego atrybutu body//
$sky['sky']['lang'] = 'pl-PL'; // jezyk
$sky['sky']['base_hot']=$sky['sky']['base_url'].'/tipi';


// *** Logi błedów  *************************************************************************************************************************************************** //
$sky['logger']['datetime_format'] = 'd.m.Y H:i'; // Format dla daty i czasu zapisywanych w logach. Postać jak dla funkcji date. Znaczniki formatujące na php.net/date
$sky['logger']['logs_dir'] = 'sky/logs'; // Nazwa katalogu w którym będą przechowywane logi zdarzeń (bez końcowego ukośnika!)
// *** Artykuły *************************************************************************************************************************************************** //
$sky['artykuly']['ilosc']=10; // ilosc postów na stronę
$sky['artykuly']['shortopis']=150; // dlugosc krotkiego opsiu
// *** Blog/Wpisy *************************************************************************************************************************************************** //
$sky['ogl']['ilosc']=10; // ilosc postów na stronę
// *** Uklad Stron  ************************************************************************************************************************************************** //
$sky['layout'][]=array('id'=>'', 'nazwa'=>'globalny');
$sky['layout'][]=array('id'=>'col1', 'nazwa'=>'1 kolumna');
$sky['layout'][]=array('id'=>'col2-l', 'nazwa'=>'2 kolumny lewa');
$sky['layout'][]=array('id'=>'col2-r', 'nazwa'=>'2 kolumny prawa'); 
$sky['layout'][]=array('id'=>'col3', 'nazwa'=>'3 kolumny');
$sky['layout'][]=array('id'=>'empty', 'nazwa'=>'pusty');
// *** Box przeznaczenie  ************************************************************************************************************************************************** 
$sky['boxdest'][]=array('id'=>1, 'nazwa'=>'Lewa kolumna');
$sky['boxdest'][]=array('id'=>2, 'nazwa'=>'Prawa kolumna');
$sky['boxdest'][]=array('id'=>3, 'nazwa'=>'Sekcja Head');
$sky['boxdest'][]=array('id'=>4, 'nazwa'=>'Nad centralną kolumną');
$sky['boxdest'][]=array('id'=>5, 'nazwa'=>'Pod centralną kolumną');
$sky['boxdest'][]=array('id'=>6, 'nazwa'=>'Nad nagłowkiem');
$sky['boxdest'][]=array('id'=>7, 'nazwa'=>'Pod nagłowkiem'); 
$sky['boxdest'][]=array('id'=>8, 'nazwa'=>'Nad Stopką');
$sky['boxdest'][]=array('id'=>9, 'nazwa'=>'Pod Stopką');
$sky['boxdest'][]=array('id'=>99, 'nazwa'=>'Inne (własne)');