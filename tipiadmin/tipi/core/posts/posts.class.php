<?php

class Posts extends Core
{
    private $level;
    private ?array $levelmenu = null;

    protected function getCacheTags(int $id = 0, ?string $tableName = null): array
    {
        return ['posts', 'content', 'sitemap'];
    }

    // sprawdzanie czy adres jest nie powtarzalny
    private function checkUrl($checkurl, $id = null)
    {
        $czy_url = 0;

        //$result = Db::query("SELECT * FROM root");
        $result = Db::select($this->getTab());
        while ($row = Db::fetch($result)) {
            if ($id == null or $id != $row['id']) {
                $tablica_url[] = $row['url'];
            }
        }

        if (in_array($checkurl, $tablica_url)) {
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

    public function Save(int $id = 0): void
    {
        try {
            $data = $_POST;

            if ($data === []) {
                $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
                $message = $contentLength > 0
                    ? 'Nie zapisano artykulu: serwer odrzucil dane formularza. Tresc albo zalacznik prawdopodobnie przekracza limit post_max_size.'
                    : 'Nie zapisano artykulu: formularz nie przeslal danych.';
                tipi::setMsg($message, Tipi::MSG_ERROR);
                $this->redirectError($id, '');
                return;
            }

            $builderPayload = class_exists('ContentBuilder', false)
                ? ContentBuilder::extractPayload($data)
                : ['enabled' => false, 'mode' => 'wysiwyg', 'document' => []];
            if (($builderPayload['enabled'] ?? false) && ($builderPayload['mode'] ?? '') === 'builder'
                && class_exists(\Tipi\Core\ContentBuilder\AccessibilityValidator::class, false)) {
                \Tipi\Core\ContentBuilder\AccessibilityValidator::assertPublishable($builderPayload['document']);
            }
            $datafoto = xform::DataImage($_FILES);

            $error = $this->SaveWeryfikacja($data);

            if ($error == 1) {
                $this->redirectError($id, (string) ($data['id'] ?? ''));
                return;
            }

            $data['dzial'] = $this->serializeDzialValue($data['dzial'] ?? []);
            $galleryId = (int) ($data['galeria'] ?? 0);
            $data['galeria'] = $galleryId > 0 ? $galleryId : 0;
            if (trim((string) ($data['czasp'] ?? '')) === '') {
                $data['czasp'] = date('Y-m-d H:i:s');
            }

            $data['url'] = xform::CreoLink($data['nazwa'] ?? '');

            $oldurl = $data['oldurl'] ?? '';
            if ($oldurl !== '' && ($data['url'] ?? '') !== $oldurl) {
                $data_url = array(
                    'subid' => $data['id'] ?? 0,
                    'url'   => $oldurl,
                );
                @Db::insert('redirect', $data_url);
            }

            // hidden field oldurl nie jest kolumna w tabeli posts - wyrzuc przed zapisem
            unset($data['oldurl'], $data['keyform']);

            $data['seo_noindex'] = !empty($data['seo_noindex']) ? 1 : 0;
            $data['og_image'] = trim((string) ($data['og_image'] ?? ''));

            if (!empty($datafoto['name'])) {
                $data['foto'] = xform::CreoLink($datafoto['nazwa']) . date('dmYHis') . '.' . $datafoto['roz'];
                $datafoto['url'] = $data['foto'];
                $this->saveImage($datafoto);
            }

            $postId = 0;
            $saved = $this->Saving($data, $id, null, 0, $postId);
            if (!$saved) {
                $this->redirectError($id, (string) ($data['id'] ?? ''));
                return;
            }

            if (($builderPayload['enabled'] ?? false) && class_exists('ContentBuilder', false)) {
                $saveBuilderLayout = ($builderPayload['mode'] ?? '') === 'builder';
                if (!$saveBuilderLayout) {
                    $builderState = ContentBuilder::getState('post', $postId);
                    $saveBuilderLayout = (int) ($builderState['version'] ?? 0) > 0;
                }

                if ($saveBuilderLayout && !ContentBuilder::save('post', $postId, $builderPayload, (string) ($data['tresc'] ?? ''))) {
                    if (class_exists('logger')) {
                        logger::addEvent(3, __FILE__, __LINE__, 'Posts::Save - artykul zapisany, ale nie zapisano layoutu Content Buildera dla posta ID ' . $postId);
                    }
                    tipi::setMsg('Artykul zostal zapisany, ale nie udalo sie zapisac ukladu Content Buildera.', Tipi::MSG_ERROR);
                }
            }

            tipi::setMsg('Artykul zostal zapisany');
            global $parameters;
            if (($parameters[2] ?? '') === 'k') {
                framework::Redirect('edit/' . $postId);
            } else {
                framework::Redirect();
            }
        } catch (\Throwable $e) {
            if (class_exists('logger')) {
                logger::addEvent(3, __FILE__, __LINE__, 'Posts::Save - blad: ' . $e->getMessage());
            }
            tipi::setMsg('Blad zapisu artykulu: ' . $e->getMessage());
            $this->redirectError($id, (string) ($_POST['id'] ?? ''));
        }
    }

    public function Del_comments($id = 0, $param = 2)
    {
        global $parameters;
        $commentId = (int) ($parameters[$param] ?? 0);
        if ($commentId <= 0) {
            framework::Redirect($this->getRedirect($id));
        }

        $result = Db::delete('posts_comments', ['id' => $commentId]);
        $this->flushCacheTags(['posts', 'content']);
        tipi::setMsg('Komentarz został usnięty');
        header('Location: ' . tipi_admin_url('posts/comments'));
        //framework::Redirect($this->getRedirect($id));
    }

    public function getFixUrl()
    {
        //     $result = Db::select($this->getTab(), "", '*', "id DESC");
    //     while ($row = Db::fetch($result)) {
    //         if ($row['url'] != '') {
    //             //echo 'c';
    //             $data['subid'] = $row['id'];
    //             $data['url'] = $row['url'];
    //             //print_r($data);
    //             Db::insert('redirect', $data);
    //
    //             $datax['url'] = xform::CreoLink(trim($row['nazwa']));
    //             //print_r($datax);
    //             Db::update('posts', $datax, "id='".$row['id']."'");
    //         }
    //     }
    }

    // Zapisywanie do Bazy
    //function Save($id=0)
    //{
    //	$data = $_POST;
    //	$datafoto = xform::DataImage($_FILES);
    //	//tipi::setMsg(print_r($_POST, true),1);
//
    //	$error = $this->SaveWeryfikacja($data);
    //	global $framework;
//
    //	if($error == 1){
//
    //		if(isset($data['id'])){
    //		framework::Redirect('edytuj/'.$data['id']);
    //		}else{
    //		framework::Redirect('new');
    //		}
//
    //	}else{
//
    //		if(is_array($data['dzial'])){
    //			$data['dzial'] = implode(',', $data['dzial']);
    //		}
//
    //		$data['url'] = xform::CreoLink($data['nazwa']);
    //		//$data['url'] = $this->checkUrl($data['url'], $data['id']);
//
    //		if($datafoto['name'] != NULL){
    //		$data['foto'] = xform::CreoLink($datafoto['nazwa']).date("dmYHis").'.'.$datafoto['roz'];
    //		$datafoto['url']=$data['foto'];
    //		$this->saveImage($datafoto);
    //		}
//
//
//
    //		if($data['id']==NULL){
//
    //			$result = Db::insert($this->getTab(), $data);
//
    //			tipi::setMsg('Artykuł został zapisany');
    //			framework::Redirect();
//
    //		}else{
//
    //			//podstawowe dane
    //			$result =Db::update($this->getTab(), $data, "id='".$data['id']."'");
//
    //			global $parameters;
    //			tipi::setMsg('Artykuł '.$data['name'].' został zapisany');
//
    //			if($parameters[2]=='k'){
//
    //				framework::Redirect('edit/'.$data['id']);
//
    //			}else{
//
    //				framework::Redirect();
    //			}
    //		}
    //	}
//
    //}

    //zapis zdjęć   ////////////////////////////////////////////////////////////////////////////////////////////////////////
    private function saveImage($data)
    {
        if (empty($data['tmp_name']) || !is_file($data['tmp_name']) || empty($data['url'])) {
            return false;
        }

        $dirOriginal = $_SERVER["DOCUMENT_ROOT"].'/media/artykuly';
        $dirMini = $dirOriginal.'/mini';

        // upewnij się, że katalogi docelowe istnieją (zapobiega blank page przy pierwszym uploadzie)
        if (!is_dir($dirOriginal)) {
            @mkdir($dirOriginal, 0775, true);
        }
        if (!is_dir($dirMini)) {
            @mkdir($dirMini, 0775, true);
        }

        if (!is_dir($dirOriginal) || !is_writable($dirOriginal) || !is_dir($dirMini) || !is_writable($dirMini)) {
            tipi::setMsg('Nie udało się zapisać zdjęcia: katalog /media/artykuly/ nie istnieje lub nie ma praw zapisu');
            return false;
        }

        $plik_a = $dirOriginal.'/'.$data['url'];
        $plik_c = $dirMini.'/'.$data['url'];

        if (!@copy($data['tmp_name'], $plik_a)) {
            tipi::setMsg('Nie udało się zapisać oryginału zdjęcia');
            return false;
        }
        if (!@copy($data['tmp_name'], $plik_c)) {
            tipi::setMsg('Nie udało się zapisać miniatury zdjęcia');
            return false;
        }

        // walidacja: czy GD potrafi otworzyć plik (zapobiega TypeError w Resize na PHP 8)
        if (!function_exists('getimagesize')) {
            return true;
        }

        $info = @getimagesize($plik_c);
        if ($info === false) {
            return true; // plik zapisany, tylko bez resize
        }

        $supported = array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF);
        if (!in_array($info[2] ?? 0, $supported, true)) {
            return true;
        }

        try {
            $resizeObj = new Resize($plik_c);
            $resizeObj->resizeImage(350, 350, 'landscape');
            $resizeObj->saveImage($plik_c, 100);
        } catch (\Throwable $e) {
            logger::addEvent(2, __FILE__, __LINE__, 'Resize zdjęcia posta nieudany: '.$e->getMessage());
        }

        return true;
    }

    public function getAdres($url, $dzial = null)
    {
        global $sky;
        //global $infosite;

        $adres = null;
        $adresurl = null;

        $result = Db::select('root', ['id' => (int) $dzial]);
        while ($row = Db::fetch($result)) {
            $adresurl = $row['url'];
        }

        $adres = $sky['sky']['base_url'].'/'.$adresurl.'/'.$url;

        return $adres;
    }

    private function normalizeDzialIds($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $items = is_array($value) ? $value : explode(',', str_replace('@', '', (string) $value));
        $ids = [];

        foreach ($items as $item) {
            if (is_array($item)) {
                continue;
            }

            foreach (explode(',', str_replace('@', '', (string) $item)) as $part) {
                $id = (int) trim($part);
                if ($id > 0 && !in_array($id, $ids, true)) {
                    $ids[] = $id;
                }
            }
        }

        return $ids;
    }

    private function serializeDzialValue($value): string
    {
        return implode(',', $this->normalizeDzialIds($value));
    }

    public function getDzialValueForForm($value): string
    {
        return $this->serializeDzialValue($value);
    }

    // TABELA Komentarzy
    public function getComments()
    {
        $tabela = null;
        $step = 0;
        $result = Db::select('posts_comments', "", '*', "id DESC");
        while ($row = Db::fetch($result)) {
            $resultx = Db::select('posts', ['id' => (int) $row['ida']], '*', "id DESC");
            while ($rowx = Db::fetch($resultx)) {
                $link = '<a target="_blank" href="'.$this->getAdres($rowx['url'], $rowx['gdzial']).'">LINK</a>';
            }

            $tabela .= xform::TR();
            $tabela .= xform::TD($row['id']);
            $tabela .= xform::TD($row['autor']);
            //$tabela .= xform::TD($row['data']);
            $tabela .= xform::TD($row['ipx']);
            $tabela .= xform::TD($row['komentarz']);
            $tabela .= xform::TD($link);

            // edycja ///////////////////////////////////////////////////////////////////////////
            $tabela .= xform::TD(xform::aButton(framework::getUrla('edit_comments/'.$row['id']), 'fa-edit', 'info'));

            // usuń ////////////////////////////////////////////////////////////////////////////
            $tabela .= xform::TD(xform::delButton($step, framework::getUrla('del_comments/'.$row['id']), 'komentarz'));

            $tabela .= xform::endTR();
            $step++;
        }

        return 	$tabela;
    }

    // TABELA INDEX
    public function getRoot()
    {
        $tabela = null;
        $step = 0;
        $result = Db::select($this->getTab(), "", '*', "id DESC");
        while ($row = Db::fetch($result)) {
            if ($row['status'] == 1) {
                $status = '<div class="p-3 mb-2 bg-success text-white text-center"> Włączone</div>';
            } else {
                $status = '<div class="p-3 mb-2 bg-danger text-white text-center"> Wyłączone</div>';
            }

            $tabela .= xform::TR();
            $tabela .= xform::TD($row['id']);
            $tabela .= xform::TD($row['nazwa']);
            $tabela .= xform::TD($status);
            $tabela .= xform::TD($this->getNameDzialu($row['gdzial']));
            $tabela .= xform::TD($this->getNameDzialu($row['dzial'] ?? ''));
            $tabela .= xform::TD($row['czasp']);

            // edycja ///////////////////////////////////////////////////////////////////////////
            $tabela .= xform::TD(xform::aButton(framework::getUrla('edit/'.$row['id']), 'fa-edit', 'info'));

            // usuń ////////////////////////////////////////////////////////////////////////////
            $tabela .= xform::TD(xform::delButton($step, framework::getUrla('del/'.$row['id']), 'artykuł'));

            $tabela .= xform::endTR();
            $step++;
        }
        Db::close();

        return 	$tabela;
    }

    //// PObieranie nazwy dzialu ////////////////////////////// /////////////////////////////////////////////// ///////////////////////////////////////////////
    public function getNameDzialu($id)
    {
        $ids = $this->normalizeDzialIds($id);
        if ($ids === []) {
            return '';
        }

        $namesById = [];
        $result = Db::select('root', ['typ' => '4', 'id' => $ids]);
        while ($row = Db::fetch($result)) {
            $namesById[(int) $row['id']] = $row['nazwa'];
        }

        $names = [];
        foreach ($ids as $dzialId) {
            if (isset($namesById[$dzialId])) {
                $names[] = $namesById[$dzialId];
            }
        }

        return implode(', ', $names);
    }

    /////////////////////////////////////////////// /////////////////////////////////////////////// ///////////////////////////////////////////////
    public function getDzialy()
    {
        $step = 0;
        $this->levelmenu = null;

        $result = Db::select('root', ['typ' => '4'], '*', 'sort ASC, id');

        while ($row = Db::fetch($result)) {
            $this->levelmenu[$step]['id'] = $row['id'];
            $this->levelmenu[$step]['nazwa'] = $row['nazwa'];
            $step++;
        }
        Db::close();

        return 	$this->levelmenu;
    }

    /////////////////////////////////////////////// /////////////////////////////////////////////// ///////////////////////////////////////////////
    public function getAlbums()
    {
        $options = array();
        $options[] = array('id' => '', 'nazwa' => '--BRAK--');

        $columns = array();
        $schemaResult = Db::query('SHOW COLUMNS FROM {prefix}gallery');
        while ($row = Db::fetch($schemaResult)) {
            $columns[] = $row['Field'];
        }

        $idColumn = in_array('gallery_id', $columns, true) ? 'gallery_id' : 'id';
        $nameColumn = in_array('name', $columns, true) ? 'name' : 'nazwa';

        if (!in_array($idColumn, $columns, true) || !in_array($nameColumn, $columns, true)) {
            return $options;
        }

        $result = Db::select('gallery', '', '*', $nameColumn . ' ASC');
        while ($row = Db::fetch($result)) {
            $options[] = array('id' => $row[$idColumn], 'nazwa' => $row[$nameColumn]);
        }

        return 	$options;
    }

    // tablica select typów //
    public function getTypPosts()
    {
        $options = null;
        $options[] = array('id' => 0, 'nazwa' => 'Podstawowa');
        $options[] = array('id' => 1, 'nazwa' => 'Nie rozwijany');

        return $options;
    }

    public static function getTypPostsStatic()
    {
        $options = null;
        $options[] = array('id' => 0, 'nazwa' => 'Podstawowa');
        $options[] = array('id' => 1, 'nazwa' => 'Nie rozwijany');

        return $options;
    }
}
