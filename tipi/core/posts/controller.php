<?php

global $infosite;
global $index;
global $parameters;
global $sky;

$posts = new Posts();
$posts->saveComment();
//pobranie grafiki
// tu jeszcze możmy wpływnac na HEAD, METY i TREŚCi

// sprawdzanie czy jest to post //
$post = $posts->getPosts();
$infosite = $index->getDesign($infosite);

//print_r($infosite);

//echo '$infosite[\'layout\']'.$infosite['layout'].$sky['layout'];

if ($parameters[0] != 'str' && $parameters[0] != null) {
    if ($post['id'] != 0) {
        if ($post['tytul_meta'] != '') {
            $infosite['tytul_meta'] = $post['tytul_meta'];
        } else {
            $infosite['tytul_meta'] = $post['nazwa'].' - '.$infosite['tytul_meta'];
        }
        if ($post['slowa_meta'] != '') {
            $infosite['slowa_meta'] = $post['slowa_meta'];
        } else {
            $infosite['slowa_meta'] = $post['nazwa'].', '.$infosite['slowa_meta'];
        }
        if ($post['opis_meta'] != '') {
            $infosite['opis_meta'] = $post['opis_meta'];
        } else {
            $infosite['opis_meta'] = $post['nazwa'].' - '.$infosite['opis_meta'];
        }
        $infosite['seo_noindex'] = (int) ($post['seo_noindex'] ?? 0);
        $infosite['og_image'] = (string) ($post['og_image'] ?? '');
    } else {

        // Kod przed wyslaniem tresci: widok bledu laduje sie juz po naglowku strony.
        http_response_code(404);
        $infosite['typ_site'] = 6;
        $infosite['url_site'] = 'error';
        $infosite['layout'] = 'col1';
        $infosite['id_site'] = 0;
        $infosite['name_site'] = 'Błąd 404';
        $infosite['tytul_meta'] = '';
        $infosite['slowa_meta'] = '';
        $infosite['opis_meta'] = '';
        $infosite['typ_name'] = 'error';
        $infosite['uklad'] = '';
    }
}

include($index->framework($infosite));
