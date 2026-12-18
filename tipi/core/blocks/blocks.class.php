<?php
class Blocks
{
    const TAB = 'blocks';
    private static $tableExistsCache = array();

    private static function tableExists($table)
    {
        if (array_key_exists($table, self::$tableExistsCache)) {
            return self::$tableExistsCache[$table];
        }

        try {
            $config = Db::condane();
            $physicalTable = (string) ($config['prefix'] ?? '') . $table;
            // MySQL 8 nie przyjmuje parametru w SHOW TABLES LIKE.
            $result = Db::query(
                'SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1',
                array($physicalTable)
            );
            self::$tableExistsCache[$table] = $result !== false && Db::fetch($result) !== false;
            Db::close();
        } catch (Throwable $e) {
            self::$tableExistsCache[$table] = false;
        }

        return self::$tableExistsCache[$table];
    }

    public function getBox($poziom)
    {
        $collection = self::getCollection($poziom);

        if ($collection && count($collection) > 0) {
            foreach ($collection as $item) {
                $this->renderBlockItem($item);
            }
        }
    }

    private function renderBlockItem($item)
    {
        $id = (int) ($item['id'] ?? 0);
        $dest = (int) ($item['dest'] ?? 0);
        $type = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($item['typ'] ?? 'html'));
        if ($type === '') {
            $type = 'html';
        }

        $classes = array(
            'tipi-block',
            'tipi-block--'.$type,
            'tipi-block-dest-'.$dest,
        );

        echo '<div class="'.htmlspecialchars(implode(' ', $classes), ENT_QUOTES, 'UTF-8').'" data-block-id="'.$id.'" data-block-dest="'.$dest.'">';
        echo (string) ($item['tresc'] ?? '');
        echo '</div>';
    }

    public function getAnalytics($id = '')
    {
        $return = null;

        if ($id != '') {
            $return = "<script>
		  (function(i,s,o,g,r,a,m){i['GoogleAnalyticsObject']=r;i[r]=i[r]||function(){
		  (i[r].q=i[r].q||[]).push(arguments)},i[r].l=1*new Date();a=s.createElement(o),
		  m=s.getElementsByTagName(o)[0];a.async=1;a.src=g;m.parentNode.insertBefore(a,m)
		  })(window,document,'script','https://www.google-analytics.com/analytics.js','ga');

		  ga('create', '".$id."', 'auto');
		  ga('send', 'pageview');

		</script>";
        }

        return $return;
    }

    public function getCustomBox($id)
    {
        if (!self::tableExists(self::TAB)) {
            return;
        }

        $result = Db::select(self::TAB, array('id' => (int) $id)) ;
        while ($row = Db::fetch($result)) {
            $this->renderBlockItem($row);
        }
        Db::close();
    }

    // Pobranie kolekcji dla kolumny //////////////////////////////////////////////////////////////////////////////////////////////
    public function getCollection($poziom)
    {
        global $infosite;
        $rowsy = array();

        if (!self::tableExists(self::TAB)) {
            return $rowsy;
        }

        $result = Db::select(self::TAB, array(
            'dest' => (int) $poziom,
            'status' => '1',
            '__or' => array(
                array('strona' => (int) ($infosite['id_site'] ?? 0)),
                array('strona' => 0),
            ),
        ), 'id,nazwa,typ,tresc,dest,strona,sort,status', 'sort ASC, id DESC') ;

        while ($row = Db::fetch($result)) {
            $row['_source'] = self::TAB;
            $rowsy[] = $row;
        }
        Db::close();

        return $rowsy;
    }

    // Box /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    public function boxNormal($idbox)
    {
        $rowsy = null;

        if (!self::tableExists(self::TAB)) {
            return $rowsy;
        }

        $result = Db::select(self::TAB, array('id' => (int) $idbox));
        while ($row = Db::fetch($result)) {
            $rowsy = $row;
        }
        Db::close();

        return $rowsy;
    }

    private function getArrayMenu()
    {
        if (class_exists('MenuRegistry')) {
            return MenuRegistry::getTree();
        }

        $step = 0;
        $menu = array();

        $result = Db::select('root', array('in_menu' => array('1', '3')), "*", "rodzic ASC, sort ASC, id");
        while ($row = Db::fetch($result)) {
            $surl = '';
            if ($row['typ'] == 5) {
                $surl = $row['tresc'];
            }
            $parent = $row['rodzic'];
            $menu[$parent][] = array('id' => $row['id'], 'url' => $row['url'], 'typ' => $row['typ'], 'nazwa' => $row['nazwa'], 'surl' => $surl);
            $step++;
        }
        Db::close();

        return $menu;
    }

    public function getSmallMenu()
    {
        if (class_exists('MenuRegistry')) {
            return MenuRegistry::getTopLevel();
        }

        $menu = array();

        $result = Db::select('root', array('in_menu' => array('1', '3'), 'rodzic' => '0'), "*", "sort ASC, id");
        while ($row = Db::fetch($result)) {
            $surl = '';
            if ($row['typ'] == 5) {
                $surl = $row['tresc'];
            }
            $menu[] = array('id' => $row['id'], 'url' => $row['url'], 'typ' => $row['typ'], 'nazwa' => $row['nazwa'], 'surl' => $surl);
        }
        Db::close();

        return $menu;
    }

    public function getMenu()
    {
        $arrayMenu = $this->getArrayMenu();
        $menu = $this->getBulitMenu($arrayMenu);

        return $menu;
    }

    // Menu /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    private function getBulitMenu($arrayMenu, $menu = '', $rodzic = 0, $urlparents = null)
    {
        global $infosite;
        global $sky;
        $array = null;

        if (isset($arrayMenu[$rodzic])) {
            $array = $arrayMenu[$rodzic];
        }

        if ($urlparents != null) {
            $urlparents = $urlparents.'/';
        }

        if (is_array($array) || is_object($array)) {
            foreach ($array as $item) {
                $url = $sky['sky']['base_url'].'/'.$urlparents.$item['url'];
                if ($item['typ'] == 5) {
                    $url = $item['surl'];
                }
                if ($sky['home_site'] == $item['id']) {
                    $url = $sky['sky']['base_url'];
                }

                $dd = 0;
                if (isset($arrayMenu[$item['id']])) {
                    $dd = 1;
                }
                $isCurrent = (int) ($infosite['id_site'] ?? 0) === (int) $item['id'];
                $family = is_array($infosite['family'] ?? null) ? array_map('intval', $infosite['family']) : array();
                $isActive = $isCurrent || in_array((int) $item['id'], $family, true);
                $safeUrl = e($url);
                $safeName = e($item['nazwa'] ?? '');
                $submenuId = 'tipi-submenu-'.(int) $item['id'];

                $menu .= '<li class="';
                if ($isActive) {
                    $menu .= 'active';
                }
                if ($dd == 1) {
                    $menu .= ' dropdown drop-down-left';
                    if ($isActive) {
                        $menu .= ' open';
                    }
                }
                $menu .= '">';
                if ($dd == 1) {
                    $menu .= '<a href="'.$safeUrl.'" class="titel-menu-left"';
                } else {
                    $menu .= '<a href="'.$safeUrl.'"';
                }
                if ($isCurrent) {
                    $menu .= ' aria-current="page"';
                }
                $menu .= '>';
                $menu .= $safeName;
                $menu .= '</a>';
                if ($dd == 1) {
                    $expanded = $isActive ? 'true' : 'false';
                    $menu .= ' <button type="button" class="mobile-menu-child-drop-down" aria-label="Rozwin podmenu" aria-controls="'.$submenuId.'" aria-expanded="'.$expanded.'"><i class="fa fa-angle-down mobile-fa" aria-hidden="true"></i></button> ';
                }
                if ($dd == 1) {
                    $menu .= '<ul id="'.$submenuId.'" class="dropdown-menu">';
                    $menu = $this->getBulitMenu($arrayMenu, $menu, $item['id'], $item['url']);
                    $menu .= '</ul>';
                }
                $menu .= '</li>';
            }
        }

        return $menu;
    }

    public function getSitemap()
    {
        global $sky;
        $sitemap = '';
        if (class_exists('ReadModels', false)) {
            $readRows = ReadModels::getRootSitemapRows();
            if ($readRows !== null) {
                foreach ($readRows as $row) {
                    $url = $sky['sky']['base_url'].'/'.$row['url_path'];
                    if ($sky['home_site'] == $row['source_id']) {
                        $url = $sky['sky']['base_url'];
                    }

                    $sitemap .= '<url><loc>'.$url.'</loc><priority>'.$row['priority'].'</priority></url>
				';
                }

                return $sitemap;
            }
        }

        $result = Db::select('root', array('in_menu' => array('1', '3')), "*", "rodzic ASC, sort ASC, id");
        while ($row = Db::fetch($result)) {
            if ($row['typ'] != 5 && (int) ($row['seo_noindex'] ?? 0) !== 1) {
                $url = $sky['sky']['base_url'].'/'.$row['url'];
                if ($sky['home_site'] == $row['id']) {
                    $url = $sky['sky']['base_url'];
                }
                $poziom = '1.00';
                //if($row['poziom'] == 1){ $poziom = '0.80';}

                $sitemap .= '<url><loc>'.$url.'</loc><priority>'.$poziom.'</priority></url>
				';
            }
        }
        Db::close();

        return $sitemap;
    }
}
