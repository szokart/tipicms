<?php

class Framework
{
    private $getff;
    private $levelmenu;

    private static function getFf($dest, $folder, $test = 0)
    {
        global $design;
        $getff = "../design/empty.php"; // domyślny fallback (względem katalogu tipiadmin)
        if (file_exists("panel/".$folder."/".$dest)) {
            $getff = "panel/".$folder."/".$dest;
        } else {
            if ($test == 0) {
                logger::addEvent(1, __FILE__, __LINE__, "Nie ma takiego pliku na serwerze - ".$folder."/".$dest);

                return $getff;
            }
        }

        return $getff;
    }

    public function getStrukture($strukture)
    {
        include(framework::getFf($strukture.'.php', 'strukture'));
    }

    // pobranie pliku z general na podstawie wywołanej strony //
    public static function getGS($strukture)
    {
        global $infosite;
        $module = isset($infosite['module']) && $infosite['module'] !== '' ? $infosite['module'] : 'dashboard';

        return framework::getFf($strukture.'.php', 'strukture/general/'.$module);
    }

    public static function getSURL($strukture, $test = 0)
    {
        $rezult = framework::getFf($strukture.'.php', 'strukture', $test);

        return $rezult;
    }

    public static function getFi($file, $desc = '')
    {
        return tipi_admin_url(framework::getFf($file, $desc));
    }

    public function getJs($js)
    {
        global $sky;

        return $sky['sky']['base_url'].'/'.framework::getFf($js, 'js');
    }

    public function getCss($css)
    {
        global $sky;

        return $sky['sky']['base_url'].'/'.framework::getFf($css, 'css');
    }

    public function getImage($image)
    {
        global $sky;

        return $sky['sky']['base_url'].'/'.framework::getFf($image, 'images');
    }

    // pobranie i/lub sprawdzenie general
    public static function getGeneral($infosite)
    {
        $module = isset($infosite['module']) && $infosite['module'] !== '' ? $infosite['module'] : 'dashboard';

        if (file_exists(framework::getSURL('general/'.$module, 1))) {
            $wynik = framework::getSURL('general/'.$module);
        } else {
            $wynik = framework::getSURL('general/404');
        }

        return $wynik;
    }

    // pobranie i/lub sprawdzenie general
    public function getColumn($infosite, $col)
    {
        if (file_exists(framework::getSURL('column-'.$col.'/'.$infosite['url_site'], 1))) {
            $wynik = framework::getSURL('column-'.$col.'/'.$infosite['url_site']);
        }

        return $wynik;
    }

    // przekirowanie na odpowiednią podstronę //
    public static function Redirect($redirect = null)
    {
        global $infosite;
        global $sky;

        if (class_exists('Tipi') && method_exists('Tipi', 'stashFormInputOnErrorRedirect')) {
            Tipi::stashFormInputOnErrorRedirect();
        }

        $redirect = $sky['sky']['admin_url'].'/'.$infosite['module'].'/'.$redirect;
        header('location: '.$redirect);
    }

    //akutalny adres
    public static function getUrla($urla = null, $tryb = null)
    {
        global $infosite;
        global $sky;

        if ($tryb == null) {
            return $sky['sky']['admin_url'].'/'.$infosite['module'].'/'.$urla;
        } else {
            return $infosite['module'].'/'.$urla;
        }
    }

    //zarządzanie stronami general//
    public static function getSwitchSite($param, $array, $root = '')
    {
        $site = 'index';

        foreach ($array as $item) {
            if ($param == $item) {
                $site = $item;
            }
            if ($param == 'new') {
                $site = 'edit';
            }
        }

        return framework::getGS($root.$site);
    }

    public static function getEditNew($param, $root = '')
    {
        $sites = array('edit', 'new');

        return framework::getSwitchSite($param, $sites, $root);
    }
}
