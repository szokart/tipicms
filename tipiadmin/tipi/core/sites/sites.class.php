<?php

class Sites
{
    private $level;
    private ?array $levelmenu = null;
    private ?array $typ = null;
    const TAB = 'root';

    private function flushCacheTags(array $tags): void
    {
        if (class_exists('ReadModels', false)) {
            ReadModels::markDirtyForTags($tags);
        }

        try {
            \Tipi\Cache::flushTags($tags);
        } catch (\Throwable $e) {
            if (class_exists('logger')) {
                logger::addEvent(2, __FILE__, __LINE__, 'Sites cache flush warning: ' . $e->getMessage());
            }
        }
    }

    // Pobranie danych
    public function getData($id)
    {

    //$result = Db::query("SELECT * FROM root WHERE id='$id' ");
        $result = Db::select(self::TAB, ['id' => (int) $id]);
        while ($row = Db::fetch($result)) {
            return $row;
        }
        Db::close();
    }

    // Usuwanie /////////////////////////////////////////////// ///////////////////////////////////////////////
    public function Del()
    {
        global $parameters;

        $siteId = (int) ($parameters[2] ?? 0);
        if ($siteId <= 0) {
            framework::Redirect();
        }

        $result = Db::delete(self::TAB, ['id' => $siteId]);
        $result = Db::delete(self::TAB, ['rodzic' => $siteId]);
        Db::close();
        $this->flushCacheTags(['sites', 'menu', 'pages', 'routing', 'content', 'sitemap']);

        tipi::setMsg('Strona została usunięta');
        framework::Redirect();
    }

    // Zapisywanie do Bazy
    public function Save()
    {
        $data = $_POST;
        $builderPayload = class_exists('ContentBuilder', false)
            ? ContentBuilder::extractPayload($data)
            : ['enabled' => false, 'mode' => 'wysiwyg', 'document' => []];
        if (($builderPayload['enabled'] ?? false) && ($builderPayload['mode'] ?? '') === 'builder'
            && class_exists(\Tipi\Core\ContentBuilder\AccessibilityValidator::class, false)) {
            \Tipi\Core\ContentBuilder\AccessibilityValidator::assertPublishable($builderPayload['document']);
        }
        $data['id'] = $data['id'] ?? null;
        $data['urlnew'] = $data['urlnew'] ?? '';
        $data['nazwa'] = $data['nazwa'] ?? '';
        $data['rodzic'] = $data['rodzic'] ?? 0;
        $data['typ'] = $data['typ'] ?? 0;
        //tipi::setMsg(print_r($_POST, true),1);
        $error = $this->SaveWeryfikacja($data);
        global $framework;

        if ($error == 1) {
            if (isset($data['id'])) {
                framework::Redirect('edytuj/'.$data['id']);
            } else {
                framework::Redirect('new');
            }
        } else {
            if ($data['urlnew'] != '') {
                $data['url'] = xform::CreoLink($data['urlnew']);
            } else {
                $data['url'] = xform::CreoLink($data['nazwa']);
                $data['url'] = $this->checkUrl($data['url'], $data['id']);
            }
            unset($data['urlnew']);

            $data['poziom'] = $this->checkRodzic($data['rodzic']);

            $data['seo_noindex'] = !empty($data['seo_noindex']) ? 1 : 0;
            $data['og_image'] = trim((string) ($data['og_image'] ?? ''));

            $data['path'] = $data['url'];

            $testpoziom = $data['poziom'];
            $testrodzic = $data['rodzic'];
            if ($testpoziom == 2) {
                $rodz = $this->createPath($testrodzic);
                $data['path'] = ($rodz['url'] ?? '').$data['path'];
                $testrodzic = $rodz['rodzic'] ?? 0;
                $testpoziom = $testpoziom - 1;
            }

            if ($testpoziom == 1) {
                $rodz = $this->createPath($testrodzic);
                $data['path'] = ($rodz['url'] ?? '').$data['path'];
                $testrodzic = $rodz['rodzic'] ?? 0;
                $testpoziom = $testpoziom - 1;
            }

            //if($testpoziom == 0 and $data['poziom'] > 0 ){
//
            //				tipi::setMsg($testpoziom,1);
            //				$rodz = $this->createPath($testrodzic);
            //				$data['path'] = $rodz['url'].$data['path'];
            //				$testrodzic  = $rodz['rodzic'];
            //				$testpoziom = $testpoziom - 1;
            //			}

            if ($data['id'] == null) {
                $result = Db::insert(self::TAB, $data);
                $siteId = (int) Db::lastInsertId();
                if ($result !== false && ($builderPayload['enabled'] ?? false) && class_exists('ContentBuilder', false)) {
                    if (!ContentBuilder::save('page', $siteId, $builderPayload, (string) ($data['tresc'] ?? ''))) {
                        throw new RuntimeException('Nie udalo sie zapisac layoutu Content Buildera.');
                    }
                }
                Db::close();
                $this->flushCacheTags(['sites', 'menu', 'pages', 'routing', 'content', 'sitemap']);

                tipi::setMsg('Strona została zapisana');
                framework::Redirect();
            } else {

                //podstawowe dane

				$result = Db::update(self::TAB, $data, ['id' => (int) $data['id']]);
                if ($result !== false && ($builderPayload['enabled'] ?? false) && class_exists('ContentBuilder', false)) {
                    if (!ContentBuilder::save('page', (int) $data['id'], $builderPayload, (string) ($data['tresc'] ?? ''))) {
                        throw new RuntimeException('Nie udalo sie zapisac layoutu Content Buildera.');
                    }
                }
                Db::close();
                $this->flushCacheTags(['sites', 'menu', 'pages', 'routing', 'content', 'sitemap']);

                $this->goTyp($data['typ']);

                global $parameters;
                tipi::setMsg('Strona "'.$data['nazwa'].'" została zapisana');

                if (($parameters[2] ?? null) == 'k') {
                    framework::Redirect('edit/'.$data['id']);
                } else {
                    framework::Redirect();
                }
            }
        }
    }

    // tablica typów //
    public function goTyp($id_typ)
    {
        $atyp = null;
        $czyclasstyp = 0;

         // Łączymy z bazą danych
        $result = Db::select("tipi_modules", ['typ_id' => (int) $id_typ], 'name');
        while ($row = Db::fetch($result)) {
            $typName = $row['name'] ?? ($row['nazwa'] ?? null);
            if (!empty($typName)) {
                $atyp = 'Typ'.$typName;
            }
            $czyclasstyp = (int) ($row['classtyp'] ?? 0);
        }
        Db::close();

        if ($czyclasstyp === 1 && !empty($atyp) && class_exists($atyp)) {
            $gotyp = new $atyp();
            if (method_exists($gotyp, 'Save')) {
                $gotyp->Save();
            }
        }
    }

    // weryfikacja danych
    public function SaveWeryfikacja($data)
    {
        $msg = $_SESSION['msg'] ?? array();
        $error = 0;
        if ($data['nazwa'] == '') {
            $msg[0][] = 'Brak - nazwy strony';
            $msg[3][] = 'nazwa';
            $error = 1;
        }

        if ($error == 1) {
            $_SESSION['msg'] = $msg;
        }

        return $error;
    }

    // sprawdzanie czy adres jest nie powtarzalny
    private function checkUrl($checkurl, $id = null)
    {
        $czy_url = 0;
        $tablica_url = array();

        //$result = Db::query("SELECT * FROM root");
        $result = Db::select("root");
        while ($row = Db::fetch($result)) {
            if ($id == null or $id != $row['id']) {
                $tablica_url[] = $row['url'];
            }
        }
        Db::close();

        if (in_array($checkurl, $tablica_url, true)) {
            $czy_url = 1;
        }

        if ($czy_url == 1) {
            for ($o = 0; $o < 99; $o++) {
                if (in_array(($checkurl.$o), $tablica_url)) {
                } else {
                    $newurl = $checkurl.$o;
                    break;
                }
            }
        } else {
            $newurl = $checkurl;
        }

        return $newurl;
    }

    // sprawdzanie poziomu strony
    private function createPath($rodzic)
    {
        $return = array();
        if ($rodzic != 0) {
            $result = Db::select("root", ['id' => (int) $rodzic]);
            while ($row = Db::fetch($result)) {
                $return['url'] = $row['url'].'/';
                $return['rodzic'] = $row['rodzic'];
            }
            Db::close();
        }

        return $return;
    }

    // sprawdzanie poziomu strony
    private function checkRodzic($rodzic)
    {
        $poziom = 0;
        if ($rodzic == 0) {
            $poziom = 0;
        } else {

                //$result = Db::query("SELECT * FROM root WHERE id='$rodzic' ");
            $result = Db::select("root", ['id' => (int) $rodzic]);
            while ($row = Db::fetch($result)) {
                $poziom = $row['poziom'] + 1;
            }
            Db::close();
        }

        return $poziom;
    }

    private function renderTreeName(string $name, int $level): string
    {
        $safeName = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $level = max(0, $level);
        $indent = $level * 22;

        if ($level === 0) {
            return '<span class="sites-tree-name sites-tree-name-root">'.$safeName.'</span>';
        }

        return '<span class="sites-tree-name" style="padding-left: '.$indent.'px">'
            . '<span class="sites-tree-branch">|--</span> '
            . $safeName
            . '</span>';
    }

    //pobieramy drzewo
    public function getRoot($menu = '', $level = 0, $rodzic = 0)
    {
        $this_level = null;
        $this_level = $this->getLevel($level, $rodzic);
        $ilosc = 0;
        if ($this_level) {
            $ilosc = count($this_level);
        }
        for ($o = 0;$o < $ilosc;$o++) {
            $menu .= $this_level[$o]['tr'];

            $nextlevel = $level + 1;
            if ($nextlevel < 5) {
                $menu = $this->getRoot($menu, ($level + 1), $this_level[$o]['id']);
            }
        }

        return $menu;
    }

    private function getLevel($level, $parents)
    {
        $typ = $this->getTyp();

        $step = 0;
        $this->levelmenu = null;

        $result = Db::select(self::TAB, ['poziom' => (string) $level, 'rodzic' => (string) $parents], '*', "in_menu ASC, sort ASC, id ");
        while ($row = Db::fetch($result)) {
            $this->levelmenu[$step]['id'] = $row['id'];
            $this->levelmenu[$step]['url'] = $row['url'];

            $class = 'treegrid-'.$row['id'];
            if ($level > 0) {
                $class .= ' treegrid-parent-'.$parents.' poziom-'.$level;
            }

            $this->levelmenu[$step]['tr'] = xform::TR($class);
            $this->levelmenu[$step]['tr'] .= xform::TD($row['id']);
            $this->levelmenu[$step]['tr'] .= xform::TD($this->renderTreeName((string) $row['nazwa'], (int) $level), 'sites-tree-cell');
            $this->levelmenu[$step]['tr'] .= xform::TD($typ[$row['typ']]['name']);

            // sortowanie /////////////////////////////////////////////////////////////////////
            if ($row['in_menu'] == 1) {
                $this->levelmenu[$step]['tr'] .= xform::TD($row['sort']);
            } else {
                $this->levelmenu[$step]['tr'] .= xform::TD('nie widoczne w menu');
            }

            // edycja ///////////////////////////////////////////////////////////////////////////
            $this->levelmenu[$step]['tr'] .= xform::TD(
                xform::aButton(framework::getUrla('edit/'.$row['id']), 'fa-edit', 'info'),
                'sites-edit-action'
            );

            // usuń ////////////////////////////////////////////////////////////////////////////
            $this->levelmenu[$step]['tr'] .= xform::TD(xform::delButton($row['id'], framework::getUrla('del/'.$row['id'])));

            $this->levelmenu[$step]['tr'] .= xform::endTR();

            $step++;
        }
        Db::close();

        return 	$this->levelmenu;
    }

    /**
     * Aktywne typy stron z tipi_modules, po jednym wpisie na modul (name).
     *
     * @return list<array{typ_id:int, name:string, display_name:string}>
     */
    private function loadActiveSiteTypes(): array
    {
        $seenNames = [];
        $types = [];

        $result = Db::select(
            'tipi_modules',
            ['status' => 'active', 'site_type' => 1],
            'typ_id, name, display_name',
            'sort ASC, display_name ASC'
        );
        while ($row = Db::fetch($result)) {
            $id = (int) ($row['typ_id'] ?? 0);
            $name = trim((string) ($row['name'] ?? ''));
            if ($id <= 0 || $name === '' || isset($seenNames[$name])) {
                continue;
            }

            $seenNames[$name] = true;
            $types[] = [
                'typ_id' => $id,
                'name' => $name,
                'display_name' => (string) ($row['display_name'] ?? $name),
            ];
        }
        Db::close();

        return $types;
    }

    // tablica typów //
    public function getTyp()
    {
        $this->typ = null;
        foreach ($this->loadActiveSiteTypes() as $row) {
            $id = $row['typ_id'];
            $this->typ[$id]['menu'] = $row['display_name'];
            $this->typ[$id]['name'] = $row['name'];
        }

        return $this->typ;
    }

    // tablica select typów //
    public function getOptionTyp()
    {
        $this->typ = null;
        foreach ($this->loadActiveSiteTypes() as $row) {
            $this->typ[] = [
                'id' => $row['typ_id'],
                'nazwa' => $row['display_name'],
            ];
        }

        return $this->typ;
    }

    //pobieramy drzewo
    public function getXroot($brak = 'BRAK', $menu = array(), $level = 0, $rodzic = 0)
    {
        $this_level = null;
        if ($brak != 'OFF') {
            $menu[] = array( 'id' => 0, 'nazwa' => $brak );
        }
        $this_level = $this->getXlevel($level, $rodzic);
        $prefix = '';
        $ilosc = 0;
        if ($this_level) {
            $ilosc = count($this_level);
        }
        for ($o = 0;$o < $ilosc;$o++) {
            if ($level > 0) {
                $prefix = str_repeat('--', (int) $level).' ';
            }
            $menu[] = array( 'id' => $this_level[$o]['id'], 'nazwa' => $prefix.$this_level[$o]['nazwa']);

            $nextlevel = $level + 1;
            if ($nextlevel < 5) {
                $menu = $this->getXroot('OFF', $menu, ($level + 1), $this_level[$o]['id']);
            }
        }

        return $menu;
    }

    private function getXlevel($level, $parents)
    {
        $step = 0;
        $this->levelmenu = null;

        //$result = Db::query("SELECT * FROM root WHERE poziom='$level' and  rodzic='$parents' order by sort ASC, id ");
        $result = Db::select(self::TAB, ['poziom' => (string) $level, 'rodzic' => (string) $parents], '*', "sort ASC, id ");
        while ($row = Db::fetch($result)) {
            $this->levelmenu[$step]['id'] = $row['id'];
            $this->levelmenu[$step]['url'] = $row['url'];
            $this->levelmenu[$step]['nazwa'] = $row['nazwa'];

            $step++;
        }
        Db::close();

        return 	$this->levelmenu;
    }
}
