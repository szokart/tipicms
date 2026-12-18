<?php

class Posts extends Text
{
    const TAB = 'posts';
    const TAB_GAL = 'gallery';
    const TABC = 'posts_comments';

    private function getWhereByDzial(int $dzial, bool $withStatus = true): array
    {
        $where = array(
            '__or' => array(
                array('gdzial' => $dzial),
                array('dzial' => array('operator' => 'FIND_IN_SET', 'value' => $dzial)),
                array('dzial' => array('operator' => 'LIKE', 'value' => '%@'.$dzial.'@%')),
            ),
        );

        if ($withStatus) {
            $where['status'] = '1';
        }

        return $where;
    }

    // Pobierz kolekcje RSS ///////////////////////// /////////////////////////////////////////////// //////////////////////////////////////
    public function getRss($k = null)
    {
        if ($k == null) {
            $k = 2;
        }
        $where = array('status' => '1');
        if ($k != 'all') {
            $where = $this->getWhereByDzial((int) $k);
        }

        try {
            $result = Db::select(self::TAB, $where, "*", "czasp DESC, id DESC", '0,20');
            while ($row = Db::fetch($result)) {
                $rowsy[] = $row;
            }
        } catch (Exception $e) {
            logger::addEvent(1, __FILE__, __LINE__, 'Błąd getRss (posts.class): '.$e);

            return false;
        }

        return $rowsy;
    }

    public function getSitemap()
    {
        global $sky;
        $sitemap = '';
        if (class_exists('ReadModels', false)) {
            $readRows = ReadModels::getPostSitemapRows();
            if ($readRows !== null) {
                foreach ($readRows as $itemx) {
                    $url = $this->getAdres($itemx['url_path'], (int) ($itemx['section_id'] ?? 0));

                    $sitemap .= '<url><loc>'.$url.'</loc><priority>0.80</priority>';
                    if (($itemx['image_path'] ?? '') != '') {
                        $sitemap .= '

				<image:image><image:loc>'.$this->getImg($itemx['image_path'], '').'</image:loc></image:image>';
                    }
                    $sitemap .= '</url>

			';
                }

                return $sitemap;
            }
        }

        $items_post = $this->getCollection(null, 1, 'ALL');

        foreach ($items_post as $itemx) {
            if ((int) ($itemx['seo_noindex'] ?? 0) === 1) {
                continue;
            }
            $url = $this->getAdres($itemx['url'], $itemx['gdzial']);

            $sitemap .= '<url><loc>'.$url.'</loc><priority>0.80</priority>';
            if ($itemx['foto'] != '') {
                $sitemap .= '

				<image:image><image:loc>'.$this->getImg($itemx['foto'], '').'</image:loc></image:image>';
            }
            $sitemap .= '</url>

			';
        }

        return $sitemap;
    }

    public function getCollect($dzial = null, $ilosc = 5)
    {
        if (class_exists('ReadModels', false)) {
            $readRows = ReadModels::getPostsListing($dzial === null ? null : (int) $dzial, 0, (int) $ilosc);
            if ($readRows !== null) {
                return $readRows;
            }
        }

        if ($dzial == null) {
            $result = Db::select(self::TAB, array('status' => '1'), "*", "czasp DESC, id DESC", "0, ".$ilosc);
        } else {
            $result = Db::select(self::TAB, $this->getWhereByDzial((int) $dzial), "*", "czasp DESC, id DESC", "0, ".$ilosc);
        }

        while ($row = Db::fetch($result)) {
            //logger::addEvent (1, __FILE__, __LINE__, 'są wyniki '.print_r($row, true));
            $rowsy[] = $row;
        }
        Db::close();

        return $rowsy;
    }

    // Pobierz kolekcje ///////////////////////// /////////////////////////////////////////////// ///////////////////////////////////////////////
    public function getCollection($szukaj = null, $all = 0, $ilosc = 6)
    {
        global $sky;
        global $infosite;
        global $parameters;
        $rowsy = array();
        $start = (!isset($parameters[1]) || $parameters[1] == null)
            ? 0
            : ((int) ($sky['artykuly']['ilosc'] ?? 0) * ((int) $parameters[1] - 1));

        if ($szukaj == null && class_exists('ReadModels', false)) {
            $readLimit = null;
            if ($ilosc !== 'ALL') {
                $readLimit = $all == 0 ? (int) ($sky['artykuly']['ilosc'] ?? $ilosc) : (int) $ilosc;
            }

            $readRows = ReadModels::getPostsListing(
                $all == 0 ? (int) ($infosite['id_site'] ?? 0) : null,
                (int) $start,
                $readLimit
            );
            if ($readRows !== null) {
                return $readRows;
            }
        }

        // if (is_numeric($sky['artykuly']['ilosc']) && is_numeric($parameters[1])) {
        //     $start = $sky['artykuly']['ilosc'] * ($parameters[1] - 1);
        // } else {
        //     $start = 0;
        // }

        //naprawa z starej wersji
        $limit = '0,'.$ilosc;
        if ($ilosc === 'ALL') {
            $limit = null;
        }
        $result = Db::select(self::TAB, array(
            'dzial' => array('operator' => 'LIKE', 'value' => '%@%'),
            'status' => 1,
        ), "*", "czasp DESC, id DESC", $limit);
        while ($row = Db::fetch($result)) {
            $gdzial = explode('@', $row['dzial']);
            $data['gdzial'] = $gdzial[1];
            if ($data['gdzial'] == 1) {
                $data['gdzial'] = $gdzial[3];
            }

            $data['dzial'] = str_replace('0,@', '@', $row['dzial']);
            $data['dzial'] = str_replace('@', '', $row['dzial']);

            $resultx = Db::update(self::TAB, $data, ['id' => (int) $row['id']]);
        }
        //naprawa z starej wersji


        try {
            if ($szukaj == null) {
                if ($all == 0) {
                    if (class_exists('ReadModels', false)) {
                        $readRows = ReadModels::getPostsListing((int) $infosite['id_site'], (int) $start, (int) $sky['artykuly']['ilosc']);
                        if ($readRows !== null) {
                            return $readRows;
                        }
                    }
                    $result = Db::select(self::TAB, $this->getWhereByDzial((int) $infosite['id_site']), "*", "czasp DESC, id DESC", $start.", ".$sky['artykuly']['ilosc']);
                } else {
                    $limit = $start.", ".$ilosc;
                    $readLimit = is_numeric($ilosc) ? (int) $ilosc : null;
                    if ($ilosc == 'ALL') {
                        $limit = null;
                    }
                    if (class_exists('ReadModels', false)) {
                        $readRows = ReadModels::getPostsListing(null, (int) $start, $readLimit);
                        if ($readRows !== null) {
                            return $readRows;
                        }
                    }
                    $result = Db::select(self::TAB, array('status' => '1'), "*", "czasp DESC, id DESC", $limit);
                }
            } else {
                $result = Db::select(self::TAB, array(
                    'status' => '1',
                    '__or' => array(
                        array('nazwa' => array('operator' => 'LIKE', 'value' => '%'.$szukaj.'%')),
                        array('tresc' => array('operator' => 'LIKE', 'value' => '%'.$szukaj.'%')),
                        array('tagi' => array('operator' => 'LIKE', 'value' => '%'.$szukaj.'%')),
                    ),
                ), "*", "czasp DESC, id DESC", $start.", ".$sky['artykuly']['ilosc']);
            }
            while ($row = Db::fetch($result)) {
                //logger::addEvent (1, __FILE__, __LINE__, 'są wyniki '.print_r($row, true));
                $rowsy[] = $row;
            }
            Db::close();

            return $rowsy;
        } catch (Exception $e) {
            logger::addEvent(1, __FILE__, __LINE__, 'Błąd getCollection (posts.class): '.$e);

            return false;
        }
    }

    // Pobierz kolekcje Szukaj //////////////////// /////////////////////////////////////////////// ///////////////////////////////////////////////
    public function getCollectionSerch($szukaj = null, $all = 0, $ilosc = 50, $parameter = 0)
    {
        global $sky;
        global $infosite;
        global $parameters;

        if ($parameter == null) {
            $start = 0;
        } else {
            $start = $sky['artykuly']['ilosc'] * ($parameter - 1);
        }
        try {
            if ($szukaj == null) {
                if ($all == 0) {
                    $result = Db::select(self::TAB, $this->getWhereByDzial((int) $infosite['id_site']), "*", "czasp DESC, id DESC", $start.", ".$sky['artykuly']['ilosc']);
                } else {
                    $limit = $start.", ".$ilosc;
                    if ($ilosc == 'ALL') {
                        $limit = null;
                    }
                    $result = Db::select(self::TAB, array('status' => '1'), "*", "czasp DESC, id DESC", $limit);
                }
            } else {
                $result = Db::select(self::TAB, array(
                    'status' => '1',
                    '__or' => array(
                        array('nazwa' => array('operator' => 'LIKE', 'value' => '%'.$szukaj.'%')),
                        array('tresc' => array('operator' => 'LIKE', 'value' => '%'.$szukaj.'%')),
                        array('tagi' => array('operator' => 'LIKE', 'value' => '%'.$szukaj.'%')),
                    ),
                ), "*", "czasp DESC, id DESC", $start.", ".$sky['artykuly']['ilosc']);
            }
            while ($row = Db::fetch($result)) {
                //logger::addEvent (1, __FILE__, __LINE__, 'są wyniki '.print_r($row, true));
                $rowsy[] = $row;
            }
            Db::close();

            return $rowsy;
        } catch (Exception $e) {
            logger::addEvent(1, __FILE__, __LINE__, 'Błąd getCollection (posts.class): '.$e);

            return false;
        }
    }

    // pobieramy opis ilość komentarzy /////////////////////////
    public function getComments($id)
    {
        global $sky;
        $ilosc = 0;

        $result = Db::select(self::TABC, array('ida' => (int) $id, 'rodzic' => 0), "id", "id ASC");
        while ($row = Db::fetch($result)) {
            $ilosc++;

            $resultx = Db::select(self::TABC, array('rodzic' => (int) $row['id']), "id", "id ASC");
            while ($rowx = Db::fetch($resultx)) {
                $ilosc++;
            }
        }

        if ($ilosc < 5) {
            if ($ilosc == 1) {
                $ilkom = $ilosc.' komentarz';
            }
            if ($ilosc > 1) {
                $ilkom = $ilosc.' komentarze';
            }
        } else {
            $ilkom = $ilosc.' komentarzy';
        }

        if ($ilosc == 0) {
            $ilkom = 'brak komentarzy';
        }

        return $ilkom;
    }

    // Pobierz Komentarze ///////////////////////// /////////////////////////////////////////////// ///////////////////////////////////////////////
    public function getTrescComments($id)
    {
        $result = Db::select(self::TABC, array('ida' => (int) $id, 'rodzic' => 0), "*", "id ASC");
        while ($row = Db::fetch($result)) {
            $rowsy[] = $row;
        }

        return $rowsy;
    }

    // Pobierz PodKomentarze ///////////////////////// /////////////////////////////////////////////// ///////////////////////////////////////////////
    public function getPodComments($id)
    {
        $result = Db::select(self::TABC, array('rodzic' => (int) $id), "*", "id ASC");
        while ($row = Db::fetch($result)) {
            $rowsy[] = $row;
        }

        return $rowsy;
    }

    // pobierz adres do artykułu /////////////////////////////////////////////////////////////////////////////////////////////////////////////
    public function getAdres($url, $dzial = null)
    {
        global $sky;
        //global $infosite;

        $adres = null;
        $adresurl = null;

        $result = Db::select('root', array('id' => (int) $dzial));
        while ($row = Db::fetch($result)) {
            $adresurl = $row['url'];
        }
        Db::close();

        $adres = $sky['sky']['base_url'].'/'.$adresurl.'/'.$url;

        return $adres;
    }

    // zdjęcie //////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    public function getImg($foto, $typ = null)
    {
        global $sky;

        if ($typ == 'mini') {
            $fotourl = $sky['sky']['base_url'].'/media/artykuly/mini/'.$foto;
        } else {
            $fotourl = $sky['sky']['base_url'].'/media/artykuly/'.$foto;
        }

        return $fotourl;
    }

    public function getImgAuthor($author)
    {
        global $sky;

        $author = $sky['sky']['base_url'].'/'.'media/'.Wind::CreoLink($author).'.jpg';

        return $author;
    }

    // Przetwórz opis  ///////////////////////// /////////////////////////////////////////////// ///////////////////////////////////////////////
    public function getShortOpis($tresci)
    {
        global $sky;

        $tresci = str_replace('{skladniki}', '', $tresci);
        $tresci = str_replace('{przepis}', '', $tresci);

        $word = explode(' ', substr($tresci, $sky['artykuly']['shortopis']));
        $tresci = strip_tags(substr($tresci, 0, $sky['artykuly']['shortopis']).$word[0]);
        Wind::popTresc($tresci);

        return $tresci;
    }

    // Pobierz kolekcje ///////////////////////// /////////////////////////////////////////////// ///////////////////////////////////////////////
    public function getPosts()
    {
        global $parameters;
        global $infosite;
        //$parameters[0] = str_replace('.html', '', $parameters[0]);
        $post['id'] = 0;

        //$result = Db::query("SELECT * FROM ".self::TAB." WHERE url='".$parameters[0]."' ");
        $result = Db::select(self::TAB, array('url' => (string) $parameters[0]));
        while ($row = Db::fetch($result)) {
            $post = $row;
            if (class_exists('ContentBuilder', false)) {
                $post['tresc'] = ContentBuilder::render(
                    'post',
                    (int) ($row['id'] ?? 0),
                    (string) ($row['tresc'] ?? '')
                );
            }
        }

        if ($post['id'] == 0) {
            $resultx = Db::select('redirect', array('url' => (string) $parameters[0]));
            while ($rowx = Db::fetch($resultx)) {
                $result = Db::select(self::TAB, array('id' => (int) $rowx['subid']));
                while ($row = Db::fetch($result)) {
                    $redirect = str_replace($parameters[0], $row['url'], $infosite['current']);
                    header("HTTP/1.1 301 Moved Permanently");
                    header("Location: ".$redirect);
                    exit();
                }
            }
        }

        Db::close();

        return $post;
    }

    // system podstron ///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    public function getPodstrony()
    {
        if (isset($_GET['s'])) {
            if ($_GET['s'] != null) {
                echo self::getPodstronySzukaj();
            } else {
                echoself::getPodstronyPodstawowy();
            }
        } else {
            echo self::getPodstronyPodstawowy();
        }
    }

    private function getPodstronyPodstawowy()
    {
        global $infosite;
        global $parameters;
        global $sky;

        //print_r($parameters);

        if (!isset($parameters[1])) {
            $parameters[1] = 0;
        }

    

        $result = Db::select(self::TAB, $this->getWhereByDzial((int) $infosite['id_site']), "*", "czasp DESC, id DESC");
        $iloscpostow = Db::returnedRows($result);
        $podstrony = null;
        if ($iloscpostow > $sky['artykuly']['ilosc']) {
            $podstrony = '
            <!-- Post Pagination -->
            <nav class="post-pagination" aria-label="Paginacja wpisow">
            <ul class="pagination pagination--condensed pagination--lg justify-content-center">';

            $tab_as = explode("/str/", $sky['sky']['current']);
            $adresurl = $tab_as[0];

            if ($adresurl == $sky['sky']['base_url'].'/') {
                $adresurl = $adresurl.'index';
            }

            //czy glowna
            $czysg = 0;
            if ($infosite['url_site'] == 'index') {
                $czysg = 1;
            }

            $iloscpodstron = ceil(($iloscpostow / $sky['artykuly']['ilosc']) - 1);


            if ($iloscpostow == 1 or $iloscpodstron < ($parameters[1] - 1)) {
                framework::Redirect($adresurl, '301');
            }

            if ($iloscpodstron > 0) {
                $odliczod = $parameters[1] - 3;
                $prev = $parameters[1] - 1;
                $next = $parameters[1] + 1;
                if ($next == 1) {
                    $next = 2;
                }

                if ($odliczod <= 0) {
                    $odliczod = 1;
                }

                if ($parameters[0] != null) {
                    if ($prev == 1) {
                        if ($czysg == 1) {
                            //$podstrony .= '<li><a class="prePost" href="'.$sky['sky']['base_url'].'"><i class="ion-ios-arrow-back"></i></a></li>';

                            //$podstrony .= '<a class="pull-left" href="'.$sky['sky']['base_url'].'"><i class="ion-ios-arrow-back"></i></a>';
                            //$podstrony .= '<a class="prev page-numbers" href="'.$sky['sky']['base_url'].'"> < </a>';
                        } else {
                            //$podstrony .= '<li><a class="prePost" href="'.$adresurl.'"><i class="ion-ios-arrow-back"></i></a></li>';
                            //$podstrony .= '<a class="pull-left" href="'.$adresurl.'"><i class="ion-ios-arrow-back"></i></a>';
                          //$podstrony .= '<a class="prev page-numbers" href="'.$adresurl.'"> < </a>';
                        }
                    } else {
                        //$podstrony .= '<li><a class="prePost" href="'.$adresurl.'/str/'.$prev.'"><i class="ion-ios-arrow-back"></i></a></li>';
                        //$podstrony .= '<a class="pull-left" href="'.$adresurl.'/str/'.$prev.'"><i class="ion-ios-arrow-back"></i></a>';
                        //$podstrony .= '<a class="prev page-numbers" href="'.$adresurl.'/str/'.$prev.'"> < </a>';
                    }
                }

                if ($odliczod > 1) {
                    $podstrony .= '<li class="page-item"><a class="page-link" href="'.$adresurl.'">1</a></li>';
                    //$podstrony .= '<li><a href="'.$adresurl.'">1</a></li>';
                    $podstrony .= '<li class="page-item"><span class="page-link">...</span></li>';

                    //$podstrony .= ' <a class="page-numbers" href="'.$adresurl.'">1</a>';

                    //<span class='page-numbers current'>1</span>
                }

                for ($o = $odliczod; $o < ($odliczod + 6); $o++) {
                    if ($o == 1) {
                        if ($czysg == 1) {
                            //$podstrony .= '<li ';
                            if ($parameters[1] == $o || $parameters[0] == null) {
                                //$podstrony .=  'class="active"';
                                //$podstrony .= ' <span class="page-numbers current">1</span>';
                                $podstrony .= '<li class="page-item active" aria-current="page"><span class="page-link">1</span></li>';
                            } else {
                                //$podstrony .= ' <a class="page-numbers" href="'.$sky['sky']['base_url'].'">1</a>';
                                $podstrony .= '<li class="page-item"><a class="page-link" href="'.$adresurl.'">1</a></li>';
                            }
                            //$podstrony .= '><a href="'.$sky['sky']['base_url'].'" class="str';
                        } else {
                            //$podstrony .= '<li ';
                            if ($parameters[1] == $o || $parameters[0] == null) {
                                //$podstrony .=  'class="active"';
                                //$podstrony .= ' <span class="page-numbers current">1</span>';
                                $podstrony .= '<li class="page-item active" aria-current="page"><span class="page-link">1</span></li>';
                            } else {
                                //$podstrony .= ' <a class="page-numbers" href="'.$adresurl.'">1</a>';
                                $podstrony .= '<li class="page-item"><a class="page-link" href="'.$adresurl.'">1</a></li>';
                            }
                            //$podstrony .= '><a href="'.$adresurl.'.html" class="str';
                        }

                        //$podstrony .= '" >1</a></li>';
                    } else {
                        //$podstrony .= '<li ';
                        if ($parameters[1] == $o) {
                            //$podstrony .=  'class="active"';
                            //$podstrony .= ' <span class="page-numbers current">'.$o.'</span>';
                            $podstrony .= '<li class="page-item active" aria-current="page"><span class="page-link">'.$o.'</span></li>';
                        } else {
                            //$podstrony .= ' <a class="page-numbers" href="'.$adresurl.'/str/'.$o.'">'.$o.'</a>';
                            $podstrony .= '<li class="page-item"><a class="page-link" href="'.$adresurl.'/str/'.$o.'">'.$o.'</a></li>';
                        }
                        //		$podstrony .= '<a href="'.$adresurl.'/str/'.$o.'" class="str';
//		$podstrony .= '" >'.$o.'</a></li>';
                    }

                    if (($iloscpodstron + 1) == $o) {
                        break;
                    }
                }
                if ($iloscpodstron > ($odliczod + 6) and $o < $iloscpodstron) {
                    //$podstrony .= '<li><a>...</a></li>';
                }

                if ($iloscpodstron > 1 and ($odliczod + 6) < $iloscpodstron) {
                    //$podstrony .= '<li><a href="'.$adresurl.'/str/'.($iloscpodstron+1).'" class="str"  >'.($iloscpodstron+1).'</a></li>';
                }

                //if($iloscpostow>$sky['artykuly']['ilosc']){ $podstrony .= '<a href="'.$adresurl.'/str/'.$next.'" class="next" ><span> Następna >></span></a>'; }
                //if (($parameters[1] - 1) < $iloscpodstron) {
                //$podstrony .= '<a class="pull-right" href="'.$adresurl.'/str/'.$next.'"><i class="ion-ios-arrow-forward"></i></a>';
                //$podstrony .= '<a class="next page-numbers" href="'.$adresurl.'/str/'.$next.'"> > </a>';
                //}

                $podstrony .= '</ul></nav><!-- Post Pagination / End -->';
            }
        }

        return $podstrony;
        //return $iloscpostow;
    }
    // system podstron szukaj  ///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    public function getPodstronySzukaj($szukaj = null, $parameter = 0)
    {
        global $infosite;
        global $parameters;
        global $sky;

        $result = Db::select(self::TAB, array(
            'status' => '1',
            '__or' => array(
                array('nazwa' => array('operator' => 'LIKE', 'value' => '%'.$szukaj.'%')),
                array('tresc' => array('operator' => 'LIKE', 'value' => '%'.$szukaj.'%')),
                array('tagi' => array('operator' => 'LIKE', 'value' => '%'.$szukaj.'%')),
            ),
        ), "*", "czasp DESC, id DESC");
        $iloscpostow = Db::returnedRows($result);
        $podstrony = null;
        if ($iloscpostow > $sky['artykuly']['ilosc']) {
            $podstrony = '<div class="fiore-pagination"> <nav class="navigation pagination" role="navigation"><h2 class="screen-reader-text">Podstrony</h2>

	<div class="nav-links">';

            $tab_as = explode("&", $sky['sky']['current']);
            $adresurl = $tab_as[0];

            if ($adresurl == $sky['sky']['base_url'].'/') {
                $adresurl = $adresurl.'index';
            }

            //czy glowna
            $czysg = 0;
            if ($infosite['url_site'] == 'index') {
                $czysg = 1;
            }

            $iloscpodstron = ceil(($iloscpostow / $sky['artykuly']['ilosc']) - 1);

            if ($iloscpostow == 1 or $iloscpodstron < ($parameter - 1)) {
                framework::Redirect($adresurl, '301');
            }

            if ($iloscpodstron > 0) {
                $odliczod = $parameter - 3;
                $prev = $parameter - 1;
                $next = $parameter + 1;
                if ($next == 1) {
                    $next = 2;
                }

                if ($odliczod <= 0) {
                    $odliczod = 1;
                }

                if ($parameter != 1) {
                    if ($prev == 1) {
                        if ($czysg == 1) {
                            $podstrony .= '<a class="prev page-numbers" href="'.$sky['sky']['base_url'].'&p=1"> < </a>';
                        } else {
                            $podstrony .= '<a class="prev page-numbers" href="'.$adresurl.'&p=1"> < </a>';
                        }
                    } else {
                        $podstrony .= '<a class="prev page-numbers" href="'.$adresurl.'&p='.$prev.'"> < </a>';
                    }
                }

                if ($odliczod > 1) {
                    $podstrony .= ' <a class="page-numbers" href="'.$adresurl.'&p=1">1</a>';
                }

                for ($o = $odliczod; $o < ($odliczod + 6); $o++) {
                    if ($o == 1) {
                        if ($czysg == 1) {
                            if ($parameter == $o or $parameter == null) {
                                $podstrony .= ' <span class="page-numbers current">1</span>';
                            } else {
                                $podstrony .= ' <a class="page-numbers" href="'.$sky['sky']['base_url'].'&p=1">1</a>';
                            }
                        } else {
                            if ($parameter == $o or $parameter == null) {
                                $podstrony .= ' <span class="page-numbers current">1</span>';
                            } else {
                                $podstrony .= ' <a class="page-numbers" href="'.$adresurl.'&p=1">1</a>';
                            }
                        }
                    } else {
                        if ($parameter == $o) {
                            $podstrony .= ' <span class="page-numbers current">'.$o.'</span>';
                        } else {
                            $podstrony .= ' <a class="page-numbers" href="'.$adresurl.'&p='.$o.'">'.$o.'</a>';
                        }
                    }

                    if (($iloscpodstron + 1) == $o) {
                        break;
                    }
                }

                if ($iloscpodstron > ($odliczod + 6) and $o < $iloscpodstron) {
                }

                if ($iloscpodstron > 1 and ($odliczod + 6) < $iloscpodstron) {
                }
                if (($parameter - 1) < $iloscpodstron) {
                    $podstrony .= '<a class="next page-numbers" href="'.$adresurl.'&p='.$next.'"> > </a>';
                }

                $podstrony .= '</div></nav></div>';
            }
        }

        return $podstrony;
        //return $iloscpostow;
    }

    public function getNameDzialu($id)
    {
        $dzial = '';
        if (is_array($id)) {
            $tabdzialow = explode(',', $id);
            $ilosc = count($tabdzialow);
            for ($o = 0; $o < $ilosc; $o++) {
                if ($o > 0) {
                    $dzial .= ', ';
                }
                $dzial .= $row['nazwa'];
            }
        } else {
            $result = Db::select('root', array('typ' => '4', 'id' => (int) $id));
            while ($row = Db::fetch($result)) {
                $dzial = $row['nazwa'];
            }
        }

        return 	$dzial;
    }

    // Zapisywanie odwiedzin ///////////////////////// /////////////////////////////////////////////// //////////////////////////////////
    public function AddViews($id)
    {
        Db::updatePlus('posts', 'views', ' + 1 ', "id='".$id."'");
    }

    // Zapisywanie Komentarza ///////////////////////// /////////////////////////////////////////////// //////////////////////////////////
    public function saveComment()
    {
        $comment = null;
        if (isset($_GET['comment'])) {
            $comment = $_GET['comment'];
        }
        if ($comment == 'send') {
            $data = $_POST;
            if ($data['autor'] != '' && $data['email'] != '' && $data['komentarz'] != '') {
                global $sky;

                $data['ipx'] = $_SERVER['REMOTE_ADDR'];
                $data['datax'] = date("d-m-Y");
                $data['godz'] = date("H:i:s");
                $data['new'] = 1;

                $komentarz = nl2br($data['komentarz']);

                $test = explode('href=', $komentarz);

                if (count($test) < 2) {
                    $result = Db::insert('posts_comments', $data);
                    tipi::setMsg('Dodano komentarz');
                }

                framework::Redirect($data['cururl']);
            }
        }
    }
}
