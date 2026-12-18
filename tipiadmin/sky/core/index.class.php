<?php

class Index
{
    private $design;
    private $infosite;
    private $desc_adres;
    private $strukture;
    private $parameters;
    private $sky;
    private $sf;

    // rodzielanie adresu url //
    private function getAdres($adres)
    {
        global $sky;

        // usuwamy z adresu naszą domenę //
        $adres = str_replace($sky['sky']['admin_url'], '', $adres);
        //wykulczenie ziennych GET
        $tabb_url = explode('?', substr($adres, 1)); //rozdzielenie według separatora /
        //rozdzielenie według separatora slasha //
        $tab_url = explode('/', $tabb_url[0]);

        $desc_adres = array();

        $ilosc = count($tab_url);
        for ($o = 0; $o < $ilosc ; $o++) {
            $tmp_taburl = null;
            $tmp_taburl = explode('.', $tab_url[$o]); // rodzieleni według kropki np. strona.html

            if ($tmp_taburl[0] != null and $tmp_taburl[0] != '') {
                $this->desc_adres[] = $tmp_taburl[0];
            }
        }
        if (is_array($this->desc_adres)) {
            if (count($this->desc_adres) == 0) {
                $this->desc_adres[0] = 'dashboard';
            }
        } else {
            $this->desc_adres[0] = 'dashboard';
        }

        return $this->desc_adres;
    }

    // podstawowe dane z root /////////////////////////////////////////////////////////////////////////////////////////////////////////////
    public function getInfosite()
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != 'off') {
            $actualURL = "https://".$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];
        } else {
            $actualURL = "http://".$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];
        }

        $desc_adres = $this->getAdres($actualURL);

        // Łączymy z bazą danych

        //pobieramy wszsytkie włączone typy

        if ($desc_adres[0] == '') {
            $desc_adres[0] = 'dashboard';
        }
        $result = Db::select('tipi_modules', ['status' => 'active', 'name' => $desc_adres[0]]);
        while ($row = Db::fetch($result)) {
            $this->infosite['id_site'] = (int) ($row['typ_id'] ?? $row['id']);
            $this->infosite['module'] = $row['name'];
            $this->infosite['url_site'] = $_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];
        }

        if (!isset($this->infosite['module']) || $this->infosite['module'] === '') {
            $this->infosite['id_site'] = 0;
            $this->infosite['module'] = 'dashboard';
            $this->infosite['url_site'] = $_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];
        }

        Db::close();

        return $this->infosite;
    }

    // Nazwa Typu ///////////////////////////////////////////////////////////////////////////////////////
    private function getTypName($id)
    {
        // Łączymy z bazą danych
        $result = Db::select('tipi_modules', ['typ_id' => (int) $id], 'name', null, '1');
        while ($row = Db::fetch($result)) {
            return $row['name'];
        }
        Db::close();
    }

    // instalacja framework ///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    public function framework($infosite)
    {
        global $sky;
        $folder = "panel/framework/";
        $module = isset($infosite['module']) && $infosite['module'] !== '' ? $infosite['module'] : 'dashboard';

        if (file_exists($folder.$module.".php")) {
            $this->sf = $folder.$module.".php"; // framework nazwy strony //
        } elseif (file_exists($folder."base.php")) {
            $this->sf = $folder."base.php";  // framework typu base //
        }

        return $this->sf;
    }

    // Menu Admin ///
    public function getMenu()
    {
        $menu = array();

        $result = Db::select('tipi_modules', ['status' => 'active'], '*', 'sort ASC, display_name ASC, name ASC');
        if ($result !== false) {
            while ($row = Db::fetch($result)) {
                if (!is_array($row) || !isset($row['name']) || $row['name'] === '') {
                    continue;
                }

                $sort = (int) ($row['sort'] ?? 0);
                $panelMenu = (string) ($row['panel_menu'] ?? '');
                if ($sort <= 0 && trim($panelMenu) === '') {
                    continue;
                }

                $menu[] = array(
                    'name' => $row['name'],
                    'menu' => isset($row['display_name']) && $row['display_name'] !== '' ? $row['display_name'] : ucfirst($row['name']),
                    'icon' => isset($row['icon']) && $row['icon'] !== '' ? $row['icon'] : 'fa-circle',
                    'submenu' => $panelMenu,
                );
            }
            Db::close();
        }

    //$actualURL = "http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

        // Różne wdrożenia mają różny schemat tabeli `typ`, więc próbujemy kolejnych wariantów.
        // Ostateczny fallback: panel ma zawsze pokazać przynajmniej Dashboard.
        if (empty($menu)) {
            $menu[] = array(
                'name' => 'dashboard',
                'menu' => 'Dashboard',
                'icon' => 'fa-house',
                'submenu' => '',
            );
        }

        return $menu;
    }

    // rodzinka stron ////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    private function getMenuFamily($id, $level)
    {
        $parents = $id;
        $tabfamily = array();
        if ($level > 0) {
            // Łączymy z bazą danych
            for ($o = 0;$o < ($level + 1);$o++) {
                //$result = Db::query("SELECT * FROM root WHERE id='$parents' ");
                $result = Db::select('root', ['id' => (int) $parents]);
                while ($row = Db::fetch($result)) {
                    $tabfamily[] = $row['id'];
                    $parents = $row['rodzic'];
                }
            }
            Db::close();
        }

        return $tabfamily;
    }

    // parametry /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    public function getParameters()
    {
        $tab = $this->getAdres($_SERVER['REQUEST_URI']);
        $this->parameters[0] = null;

        $ilosc = count($tab);
        for ($o = 1;$o < $ilosc;$o++) {
            $this->parameters[$o] = $tab[$o];
        }

        return $this->parameters;
    }
}
