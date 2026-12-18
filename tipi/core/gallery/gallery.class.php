<?php

// TIPIcms 2.2.1: front moze wywolac TipiImage posrednio przy fallbackach; zaladuj jawnie.
if (!class_exists('TipiImage', false)) {
	$tipiImagePath = dirname(__DIR__, 3) . '/sky/core/tipiimage.php';
	if (file_exists($tipiImagePath)) {
		require_once $tipiImagePath;
	}
}

class Gallery{ 
	private array $tekst = array();
	private array $infosite = array();

	// TIPIcms 2.2.1: helper - wybiera plik miniatury (preferuje -thumb.webp, fallback pełny .webp, fallback oryginał)
	private static function pickThumb($location, $file)
	{
		global $sky;
		$baseUrl = $sky['sky']['base_url'].'/'.$location.'/';
		$basePath = $location.'/';
		$name = pathinfo($file, PATHINFO_FILENAME);

		$thumb = $basePath.$name.'-thumb.webp';
		if (is_file($thumb)) { return $baseUrl.$name.'-thumb.webp'; }

		$full = $basePath.$name.'.webp';
		if (is_file($full))  { return $baseUrl.$name.'.webp'; }

		return $baseUrl.$file;
	}

	private static function pickFull($location, $file)
	{
		global $sky;
		$baseUrl = $sky['sky']['base_url'].'/'.$location.'/';
		$basePath = $location.'/';
		$name = pathinfo($file, PATHINFO_FILENAME);

		$full = $basePath.$name.'.webp';
		if (is_file($full)) { return $baseUrl.$name.'.webp'; }

		return $baseUrl.$file;
	}

	/** Tekst alternatywny / etykieta linku lightbox na podstawie nazwy pliku. */
	private static function imageLabel(string $file): string
	{
		$base = pathinfo($file, PATHINFO_FILENAME);
		$base = preg_replace('/[-_]+/', ' ', $base) ?? $base;
		$base = trim(preg_replace('/\s+/', ' ', $base) ?? $base);
		if ($base === '') {
			return 'Zdjęcie w galerii';
		}

		return $base;
	}

	private static function lightboxAnchor(string $full, string $thumb, string $group, string $file, string $imgClass = ''): string
	{
		$label = self::imageLabel($file);
		$safeLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
		$classAttr = $imgClass !== '' ? ' class="'.htmlspecialchars($imgClass, ENT_QUOTES, 'UTF-8').'"' : '';

		return '<a href="'.htmlspecialchars($full, ENT_QUOTES, 'UTF-8').'" data-lightbox="'
			. htmlspecialchars($group, ENT_QUOTES, 'UTF-8') . '" aria-label="Powiększ: ' . $safeLabel
			. '"><img' . $classAttr . ' src="' . htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8')
			. '" alt="' . $safeLabel . '"></a>';
	}

	// czy plik jest oryginałem (pomijamy warianty .webp w listingu)
	private static function isOriginal($file)
	{
		if ($file === '.' || $file === '..' || $file === 'thumbnail') { return false; }
		$name = pathinfo($file, PATHINFO_FILENAME);
		$ext  = strtolower(pathinfo($file, PATHINFO_EXTENSION));
		if (!in_array($ext, array('jpg','jpeg','png','gif','webp'), true)) { return false; }
		// odsiej -thumb.webp i wariant pełnowymiarowy .webp jeśli istnieje oryginał z taką samą bazą i inną ext
		if (substr($name, -6) === '-thumb') { return false; }
		return true;
	}

	// pobrac slider
	function getSlider($id){
		
		global $sky;
		$location= 'media/galerie/'.$id; 
		$return = '';  
		$lightboxGroup = 'gallery-'.$id;

		if (!is_dir($location)) {
			return '';
		}
		
		if($dir = opendir($location)) {

			while (($file = readdir($dir)) !== false) {
				if (!self::isOriginal($file)) { continue; }
				// pomijaj pełnowymiarowy .webp jeśli mamy oryginał (inny ext) z tą samą bazą
				if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'webp') {
					$base = pathinfo($file, PATHINFO_FILENAME);
					$skip = false;
					foreach (array('jpg','jpeg','png','gif') as $e) {
						if (is_file($location.'/'.$base.'.'.$e)) { $skip = true; break; }
					}
					if ($skip) { continue; }
				}

				$thumb = self::pickThumb($location, $file);
				$full = self::pickFull($location, $file);
				$return .= '<div class="col-6 col-sm-6 gallery-grid-item">'
					. self::lightboxAnchor($full, $thumb, $lightboxGroup, $file, 'img-fluid')
					. '</div>';
			}
		}
		
		return $return;	
	
	}
	
	// pobrac galerie
	function getGaleria($id, $class=NULL, $czy=0){
		
		global $sky;
		$location= 'media/galerie/'.$id; 
		$return = '';  
		$wrapperClass = trim((string) $class);
		if ($wrapperClass === '') {
			$wrapperClass = 'Collage';
		}

		if (!is_dir($location)) {
			return '';
		}
		
		if($dir = opendir($location)) {

			while (($file = readdir($dir)) !== false) {
				if (!self::isOriginal($file)) { continue; }
				if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'webp') {
					$base = pathinfo($file, PATHINFO_FILENAME);
					$skip = false;
					foreach (array('jpg','jpeg','png','gif') as $e) {
						if (is_file($location.'/'.$base.'.'.$e)) { $skip = true; break; }
					}
					if ($skip) { continue; }
				}

				$thumb = self::pickThumb($location, $file);
				$full  = self::pickFull($location, $file);
				$return .= self::lightboxAnchor($full, $thumb, 'example-set', $file) . '
				';
			}
		}

		$return = '<div class="'.$wrapperClass.'">'.$return.'</div>';
		
		if($czy ==1 ){ 
		
			$result = Db::select('gallery', array('gallery_id' => (int) $id));
			while ($row = Db::fetch($result)) {
			
				$return = '<h3>'.$row['name'].'</h3>'.$return.'<br/>';
			
			}
		
		}
		
		return $return; 
		
	} 
	
	// pobrac galerie
	function getZajawkaGalerii($id){
		
		global $sky;
		$location= 'media/galerie/'.$id; 
		$return = '';  
		$href = '#';
		
		$result = Db::select('root', array('tresc' => (string) $id, 'typ' => 3));
			while ($row = Db::fetch($result)) {
				$href = $row['path'];
				$return = '<h3><a href="'.$sky['sky']['base_url'].'/'.$href.'">'.$row['nazwa'].'</a></h3>';
			
			}
		
		
		
		$step = 0;
		$gal = '';
		if (!is_dir($location)) {
			return $return;
		}

		if($dir = opendir($location)) {

			while (($file = readdir($dir)) !== false) {
				if (!self::isOriginal($file)) { continue; }
				if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'webp') {
					$base = pathinfo($file, PATHINFO_FILENAME);
					$skip = false;
					foreach (array('jpg','jpeg','png','gif') as $e) {
						if (is_file($location.'/'.$base.'.'.$e)) { $skip = true; break; }
					}
					if ($skip) { continue; }
				}

				$thumb = self::pickThumb($location, $file);
				$label = htmlspecialchars(self::imageLabel($file), ENT_QUOTES, 'UTF-8');
				$gal .= '<a href="'.htmlspecialchars($sky['sky']['base_url'].'/'.$href, ENT_QUOTES, 'UTF-8').'">
				<img src="'.htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8').'" alt="'.$label.'">
				</a>
				';

				$step++;
				if($step==2){ break; }
			}
		}

		$return = $return.'<div class="Collage">'.$gal.'</div><br/>';
		
		
		
		
		return $return; 
		
	} 
	
	
	
	
	/////////////////////////////////////////////// /////////////////////////////////////////////// ///////////////////////////////////////////////
	function getData(){
		global $infosite;
		$this->tekst = array();
	
		 // Łączymy z bazą danych
		
		//$result = Db::query("SELECT * FROM root WHERE  id='".$infosite['id_site']."'  ");
		$result = Db::select('root', array('id' => (int) $infosite['id_site']));
		while ($row = Db::fetch($result)) {
			
			$poziom = $this->infosite['poziom'] = $row['poziom'];
			
			$this->tekst['id_site'] = $row['id'];
			$this->tekst['name_site'] = $row['nazwa'];
			$this->tekst['tresc'] = $row['tresc']; 	
			$this->tekst['galeria'] = $row['tresc_b']; 	
			$this->tekst['rodzic'] = $row['rodzic']; 	
		
		}
		Db::close();
	
	
		return $this->tekst;
	
	}
	
	
	

	
}
?> 
