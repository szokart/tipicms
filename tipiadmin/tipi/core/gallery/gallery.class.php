<?php

if (!class_exists('CmsSettingsStore', false)) {
	$cmsSettingsPath = dirname(__DIR__, 4) . '/sky/core/cmssettings.php';
	if (is_file($cmsSettingsPath)) {
		require_once $cmsSettingsPath;
	}
}

// TIPIcms 2.2.1: jawne zaladowanie klasy TipiImage (autoloader admina nie zawsze
// rozwiazuje pojedynczo-czlonowe nazwy klas core).
if (!class_exists('TipiImage', false)) {
	$tipiImagePath = dirname(__DIR__, 4) . '/sky/core/tipiimage.php';
	if (file_exists($tipiImagePath)) {
		require_once $tipiImagePath;
	}
}

class Gallery{
    
	private $level;
	private $schema = null;
	const TAB = 'gallery';
	//const TABB = 'gallery_photo';

	private function flushCacheTags(array $tags)
	{
		if (class_exists('ReadModels', false)) {
			ReadModels::markDirtyForTags($tags);
		}

		try {
			\Tipi\Cache::flushTags($tags);
		} catch (\Throwable $e) {
			if (class_exists('logger')) {
				logger::addEvent(2, __FILE__, __LINE__, 'Gallery cache flush warning: ' . $e->getMessage());
			}
		}
	}

	private function getSchema()
	{
		if ($this->schema !== null) {
			return $this->schema;
		}

		$columns = array();
		$result = Db::query("SHOW COLUMNS FROM {prefix}".self::TAB);
		while ($row = Db::fetch($result)) {
			$columns[] = $row['Field'];
		}

		$idColumn = in_array('gallery_id', $columns, true) ? 'gallery_id' : 'id';
		$nameColumn = in_array('name', $columns, true) ? 'name' : 'nazwa';

		$this->schema = array(
			'id' => $idColumn,
			'name' => $nameColumn,
			'legacy' => ($idColumn === 'id' || $nameColumn === 'nazwa'),
			'columns' => $columns,
		);

		return $this->schema;
	}

	private function normalizeRow($row)
	{
		if (!is_array($row)) {
			return $row;
		}

		$schema = $this->getSchema();
		$row['gallery_id'] = $row['gallery_id'] ?? ($row[$schema['id']] ?? null);
		$row['name'] = $row['name'] ?? ($row[$schema['name']] ?? '');

		return $row;
	}

	private function buildSaveData($data)
	{
		$schema = $this->getSchema();
		$saveData = array(
			$schema['name'] => $data['name'],
		);

		// TIPIcms 2.2.1: per-album thumb_ratio (pusty / 'inherit' = dziedzicz z globalnych)
		if (in_array('thumb_ratio', $schema['columns'], true)) {
			$ratios = array_keys(TipiImage::getRatios());
			$ratio  = isset($data['thumb_ratio']) ? (string)$data['thumb_ratio'] : '';
			$saveData['thumb_ratio'] = ($ratio !== '' && in_array($ratio, $ratios, true)) ? $ratio : null;
		}

		if ($schema['legacy']) {
			if (in_array('opis', $schema['columns'], true) && !isset($data['opis'])) {
				$saveData['opis'] = '';
			}
			if (in_array('folder', $schema['columns'], true) && !isset($data['folder'])) {
				$saveData['folder'] = '';
			}
		}

		return $saveData;
	}

	// TIPIcms 2.2.1 ===============================================
	// Globalne ustawienia modulu Galeria (cms_settings, klucze gallery_*)

	const SKY_KEYS = array(
		'gallery_thumb_ratio'  => '4:3',
		'gallery_thumb_width'  => '600',
		'gallery_full_width'   => '1920',
		'gallery_webp_quality' => '90',
	);

	public function getGlobalSettings()
	{
		$out = self::SKY_KEYS;

		if (class_exists('CmsSettingsStore', false) && CmsSettingsStore::isAvailable()) {
			$out = CmsSettingsStore::getValues(array_keys(self::SKY_KEYS), 'core', $out);
		}

		return $out;
	}

	public function SaveSettings()
	{
		global $framework;
		$post = $_POST;
		$ratios = array_keys(TipiImage::getRatios());

		$ratio   = isset($post['gallery_thumb_ratio']) && in_array($post['gallery_thumb_ratio'], $ratios, true)
				   ? $post['gallery_thumb_ratio'] : '4:3';
		$tw      = max(64,  min(2000, (int)($post['gallery_thumb_width'] ?? 600)));
		$fw      = max(320, min(4000, (int)($post['gallery_full_width']  ?? 1920)));
		$quality = max(40,  min(100,  (int)($post['gallery_webp_quality'] ?? 90)));

		$values = array(
			'gallery_thumb_ratio'  => $ratio,
			'gallery_thumb_width'  => (string)$tw,
			'gallery_full_width'   => (string)$fw,
			'gallery_webp_quality' => (string)$quality,
		);

		foreach ($values as $name => $value) {
			if (class_exists('CmsSettingsStore', false) && CmsSettingsStore::isAvailable()) {
				CmsSettingsStore::save($name, $value, array(
					'label' => $name,
					'value_type' => $name === 'gallery_thumb_ratio' ? 'string' : 'int',
					'is_public' => 0,
				));
			}

		}

		$this->flushCacheTags(array('gallery', 'media', 'config', 'content'));

		tipi::setMsg('Ustawienia galerii zostaly zapisane');
		framework::Redirect('settings');
	}

	public function Regenerate()
	{
		global $parameters;
		global $framework;

		$galleryId = isset($parameters[2]) ? (int)$parameters[2] : 0;
		if ($galleryId <= 0) {
			tipi::setMsg('Brak ID galerii do regeneracji', 0);
			framework::Redirect('');
			return;
		}

		$row = $this->getData($galleryId);
		if (!$row) {
			tipi::setMsg('Galeria nie istnieje', 0);
			framework::Redirect('');
			return;
		}

		$global = $this->getGlobalSettings();
		$ratio  = !empty($row['thumb_ratio']) ? $row['thumb_ratio'] : $global['gallery_thumb_ratio'];

		$folder = dirname(__DIR__, 4) . '/media/galerie/' . $galleryId . '/';
		$stats  = TipiImage::processFolder($folder, array(
			'ratio'       => $ratio,
			'thumb_width' => (int)$global['gallery_thumb_width'],
			'full_width'  => (int)$global['gallery_full_width'],
			'quality'     => (int)$global['gallery_webp_quality'],
		));

		tipi::setMsg('Regeneracja zakonczona: przetworzone=' . $stats['processed']
			. ', pominiete=' . $stats['skipped']
			. ', bledy=' . $stats['failed']);
		$this->flushCacheTags(array('gallery', 'media', 'content'));
		framework::Redirect('image/' . $galleryId);
	}

	private function ensureGalleryFolder($galleryId)
	{
		$galleryId = (int)$galleryId;
		if ($galleryId <= 0) {
			return false;
		}

		$folder = dirname(__DIR__, 4) . '/media/galerie/' . $galleryId . '/';
		$baseDir = dirname($folder);
		if (is_dir($folder)) {
			$this->logGalleryFolderDiag($galleryId, $folder, true, 'exists');
			return true;
		}

		$created = @mkdir($folder, 0775, true) || is_dir($folder);
		clearstatcache(true, $folder);
		$this->logGalleryFolderDiag($galleryId, $folder, $created, 'mkdir', array(
			'base_dir' => $baseDir,
			'base_dir_exists' => is_dir($baseDir),
			'base_dir_writable' => is_writable($baseDir),
			'folder_exists_after' => is_dir($folder),
			'last_error' => error_get_last(),
			'open_basedir' => ini_get('open_basedir'),
		));

		return $created;
	}

	private function logGalleryFolderDiag($galleryId, $folder, $result, $mode, array $extra = array())
	{
		$root = dirname(__DIR__, 4);
		$logDir = $root . '/logs';
		if (!is_dir($logDir)) {
			@mkdir($logDir, 0775, true);
		}
		$logFile = $logDir . '/gallery-folder-diag.log';

		$payload = array_merge(array(
			'time' => date('Y-m-d H:i:s'),
			'sapi' => PHP_SAPI,
			'gallery_id' => (int)$galleryId,
			'mode' => $mode,
			'result' => (bool)$result,
			'folder' => $folder,
			'cwd' => getcwd(),
			'user' => get_current_user(),
			'uid' => function_exists('posix_geteuid') ? @posix_geteuid() : null,
			'gid' => function_exists('posix_getegid') ? @posix_getegid() : null,
		), $extra);

		@file_put_contents($logFile, json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND);
	}
	// =============================================================

    
	
// Pobranie danych
function getData($id)
{
		
	//$result = Db::query("SELECT * FROM root WHERE id='$id' ");
	$schema = $this->getSchema();
	$result = Db::select(self::TAB, array($schema['id'] => (int) $id));
	while ($row = Db::fetch($result)){
		$row = $this->normalizeRow($row);
		if (!empty($row['gallery_id'])) {
			$this->ensureGalleryFolder($row['gallery_id']);
		}
		return $row;
	}

}
	
// Usuwanie /////////////////////////////////////////////// ///////////////////////////////////////////////
public function Del()
{
		global $parameters;
		$schema = $this->getSchema();
		$galleryId = (int) ($parameters[2] ?? 0);
		if ($galleryId <= 0) { framework::Redirect(); }
				
		$result = Db::delete(self::TAB, [$schema['id'] => $galleryId]);
		$this->flushCacheTags(array('gallery', 'media', 'content', 'sitemap'));
		
		tipi::setMsg('Album został usunięty');
		framework::Redirect();
}
	
	
// weryfikacja danych 
function SaveWeryfikacja($data){
	
	$msg = $_SESSION['msg'] ?? array();
	$error = 0;
	if(($data['name'] ?? '')==''){ $msg[0][] ='Brak - nazwy albumu'; $msg[3][] = 'name'; $error=1; }

	if($error==1){ $_SESSION['msg'] = $msg; }
	return $error; 
}	
	
	
// Zapisywanie do Bazy
function Save()
{
	$data = $_POST;
	$data['name'] = trim((string)($data['name'] ?? ''));
	$error = $this->SaveWeryfikacja($data);
	global $framework;
	global $parameters;
	$schema = $this->getSchema();
	$galleryId = trim((string)($data['gallery_id'] ?? $data['id'] ?? ''));
	
	if($error == 1){
		if($galleryId !== ''){
			framework::Redirect('edit/'.$galleryId);
		}else{
			framework::Redirect('new');
		}
		return;
	}

	unset($data['keyform'], $data['id'], $data['observer']);
	$saveData = $this->buildSaveData($data);
				
	if($galleryId === ''){
		unset($data['gallery_id']);
		
		$result = Db::insert(self::TAB, $saveData);
		if ($result === false) {
			tipi::setMsg('Nie udało się zapisać galerii', 0);
			framework::Redirect('new');
			return;
		}

		$insertedId = Db::lastInsertId();
		$folderOk = ($insertedId !== false && $insertedId !== '0' && $insertedId !== '')
			? $this->ensureGalleryFolder($insertedId)
			: false;
		$this->flushCacheTags(array('gallery', 'media', 'content', 'sitemap'));
		tipi::setMsg('Galeria została zapisana');
		if (!$folderOk && $insertedId !== false && $insertedId !== '0' && $insertedId !== '') {
			tipi::setMsg('Galeria została zapisana, ale nie udało się utworzyć katalogu media/galerie/' . $insertedId, 0);
		}

		if(($parameters[2] ?? '') == 'k' && $insertedId !== false && $insertedId !== '0' && $insertedId !== ''){
			framework::Redirect('edit/'.$insertedId);
			return;
		}

		framework::Redirect();
		return;

	}else{

		//podstawowe dane	
		$result =Db::update(self::TAB, $saveData, [$schema['id'] => (int) $galleryId]);
		if ($result === false) {
			tipi::setMsg('Nie udało się zapisać galerii '.$data['name'], 0);
			framework::Redirect('edit/'.$galleryId);
			return;
		}
		
		$this->ensureGalleryFolder($galleryId);
		$this->flushCacheTags(array('gallery', 'media', 'content', 'sitemap'));
		tipi::setMsg('Galeria '.$data['name'].' została zapisana');
		
		if(($parameters[2] ?? '')=='k'){
			framework::Redirect('edit/'.$galleryId);
		}else{ 
			framework::Redirect(); 
		}
	}
	
}

	
// TABELA INDEX
function getRoot()
	{
		
	
	$tabela = NULL;
			$step=0;
			$schema = $this->getSchema();
			
				$result = Db::select(self::TAB, "", '*',  $schema['id']." DESC");
			while ($row = Db::fetch($result)) {
					$row = $this->normalizeRow($row);
				
				$tabela .= xform::TR();
				$tabela .= xform::TD($row['gallery_id']);
				$tabela .= xform::TD($row['name']);
				
				// dodawanie zdjęć ///////////////////////////////////////////////////////////////////////////	
				$tabela .= xform::TD(xform::aButton(framework::getUrla('image/'.$row['gallery_id']), 'fa-image', 'success'));
				
				// edycja ///////////////////////////////////////////////////////////////////////////	
				$tabela .= xform::TD(xform::aButton(framework::getUrla('edit/'.$row['gallery_id']), 'fa-edit', 'info'));
					 
				// usuń ////////////////////////////////////////////////////////////////////////////
				$tabela .= xform::TD(xform::delButton($step, framework::getUrla('del/'.$row['gallery_id']), 'album'));
				
				$tabela .= xform::endTR();		
				
				$step++;
				
			}
	Db::close();
		
	return 	$tabela;
	}
	

// tablica select typów //
public function getOptionGallery()
{
		$options=NULL;
		$result = Db::select(self::TAB);
		while ($row = Db::fetch($result)) {
			$row = $this->normalizeRow($row);
			$options[] = array('id'=>$row['gallery_id'], 'nazwa'=>$row['name']);
		}
		
		return $options;
}

	
	
}
?> 
