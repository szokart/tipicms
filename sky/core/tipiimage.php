<?php
/**
 * TipiImage
 *
 * Warstwa obróbki obrazów modułu Galeria (TIPIcms 2.2.1+):
 *  - generacja wariantu .webp z oryginału (resize do max-width, zachowanie proporcji)
 *  - generacja kadrowanej miniatury (<plik>-thumb.webp) wg wybranych proporcji
 *  - center-crop (deterministyczne; entropy crop może dojść w 2.3.x)
 *  - graceful fallback: brak wsparcia WEBP -> log + pozostawienie oryginału
 *
 * Wymagania: rozszerzenie GD z obsługą WEBP (function_exists('imagewebp')).
 * Wszystkie ścieżki muszą być absolutne lub relatywne do CWD, którym jest /tipiadmin.
 */
class TipiImage
{
    /**
     * Lista wspieranych proporcji miniatur. Klucz = wartość w DB, [w,h] dla kadrowania.
     */
    public static function getRatios()
    {
        return array(
            '1:1'      => array('label' => 'Kwadrat 1:1 (Instagram)',        'w' => 1,  'h' => 1),
            '4:3'      => array('label' => 'Pozioma 4:3 (iPhone, klasyka)',  'w' => 4,  'h' => 3),
            '3:2'      => array('label' => 'Pozioma 3:2 (DSLR, foto)',       'w' => 3,  'h' => 2),
            '16:9'     => array('label' => 'Panorama 16:9 (web hero)',       'w' => 16, 'h' => 9),
            '21:9'     => array('label' => 'Cinemascope 21:9',               'w' => 21, 'h' => 9),
            '4:5'      => array('label' => 'Portret 4:5 (Instagram pion)',   'w' => 4,  'h' => 5),
            '2:3'      => array('label' => 'Portret 2:3 (35mm pion)',        'w' => 2,  'h' => 3),
            'original' => array('label' => 'Bez kadrowania (oryginalne proporcje)', 'w' => 0, 'h' => 0),
        );
    }

    /**
     * Czy środowisko obsługuje generację WEBP przez GD.
     */
    public static function isWebpSupported()
    {
        return function_exists('imagewebp') && function_exists('imagecreatetruecolor');
    }

    /**
     * Wczytuje obraz GD z pliku JPG/PNG/GIF/WEBP. Zwraca [resource, width, height] lub false.
     */
    private static function loadImage($path)
    {
        if (!is_file($path)) {
            return false;
        }
        $info = @getimagesize($path);
        if (!$info) {
            return false;
        }
        list($w, $h, $type) = $info;
        $img = false;
        switch ($type) {
            case IMAGETYPE_JPEG: $img = @imagecreatefromjpeg($path); break;
            case IMAGETYPE_PNG:  $img = @imagecreatefrompng($path);  break;
            case IMAGETYPE_GIF:  $img = @imagecreatefromgif($path);  break;
            case IMAGETYPE_WEBP: $img = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false; break;
        }
        if (!$img) {
            return false;
        }
        return array($img, $w, $h);
    }

    /**
     * Zapisuje obraz GD jako WEBP. Quality 0..100.
     */
    private static function saveWebp($img, $dst, $quality = 90)
    {
        if (!self::isWebpSupported()) {
            return false;
        }
        $quality = max(0, min(100, (int)$quality));
        // PNG-style alpha-safe canvas: jesli oryginal mial alpha, GD juz to obsluzy.
        @imagepalettetotruecolor($img);
        @imagealphablending($img, false);
        @imagesavealpha($img, true);
        return @imagewebp($img, $dst, $quality);
    }

    /**
     * Generuje pelnowymiarowy WEBP (resize do max szerokości, zachowanie proporcji).
     */
    public static function toWebp($src, $dst, $maxWidth = 1920, $quality = 90)
    {
        $loaded = self::loadImage($src);
        if (!$loaded) {
            return false;
        }
        list($img, $w, $h) = $loaded;

        $newW = $w;
        $newH = $h;
        if ($maxWidth > 0 && $w > $maxWidth) {
            $newW = (int)$maxWidth;
            $newH = (int)round($h * ($newW / $w));
        }

        if ($newW !== $w || $newH !== $h) {
            $canvas = @imagecreatetruecolor($newW, $newH);
            if (!$canvas) { return false; }
            @imagealphablending($canvas, false);
            @imagesavealpha($canvas, true);
            @imagecopyresampled($canvas, $img, 0, 0, 0, 0, $newW, $newH, $w, $h);
            $ok = self::saveWebp($canvas, $dst, $quality);
        } else {
            $ok = self::saveWebp($img, $dst, $quality);
        }
        return $ok;
    }

    /**
     * Generuje miniaturę WEBP z center-crop do wybranej proporcji.
     * $ratio: klucz z self::getRatios() (np. '4:3'). 'original' = brak kadrowania, tylko resize.
     */
    public static function cropToRatio($src, $dst, $ratio = '4:3', $thumbWidth = 600, $quality = 90)
    {
        $ratios = self::getRatios();
        if (!isset($ratios[$ratio])) {
            $ratio = '4:3';
        }
        if ($ratio === 'original') {
            return self::toWebp($src, $dst, $thumbWidth, $quality);
        }

        $loaded = self::loadImage($src);
        if (!$loaded) {
            return false;
        }
        list($img, $w, $h) = $loaded;

        $rw = (float)$ratios[$ratio]['w'];
        $rh = (float)$ratios[$ratio]['h'];
        $targetRatio = $rw / $rh;
        $srcRatio = $w / $h;

        if ($srcRatio > $targetRatio) {
            // oryginał szerszy niż target -> kadrujemy po bokach
            $cropH = $h;
            $cropW = (int)round($h * $targetRatio);
            $cropX = (int)round(($w - $cropW) / 2);
            $cropY = 0;
        } else {
            $cropW = $w;
            $cropH = (int)round($w / $targetRatio);
            $cropX = 0;
            $cropY = (int)round(($h - $cropH) / 2);
        }

        $newW = (int)$thumbWidth;
        if ($newW <= 0) { $newW = (int)round($cropW); }
        $newH = (int)round($newW / $targetRatio);

        $canvas = @imagecreatetruecolor($newW, $newH);
        if (!$canvas) { return false; }
        @imagealphablending($canvas, false);
        @imagesavealpha($canvas, true);
        @imagecopyresampled($canvas, $img, 0, 0, $cropX, $cropY, $newW, $newH, $cropW, $cropH);

        $ok = self::saveWebp($canvas, $dst, $quality);
        return $ok;
    }

    /**
     * Generuje oba warianty (.webp i -thumb.webp) dla pliku oryginału.
     * $folder - bezwzgledna sciezka katalogu galerii (np. ../media/galerie/12/)
     * $filename - nazwa pliku oryginału w $folder (np. 'foto-1.jpg')
     */
    public static function processFile($folder, $filename, array $opts = array())
    {
        if (!self::isWebpSupported()) {
            return array('full' => false, 'thumb' => false, 'reason' => 'no_webp_support');
        }

        $folder = rtrim($folder, '/\\') . '/';
        $src = $folder . $filename;
        if (!is_file($src)) {
            return array('full' => false, 'thumb' => false, 'reason' => 'src_missing');
        }

        $ratio       = isset($opts['ratio'])       ? $opts['ratio']       : '4:3';
        $thumbWidth  = isset($opts['thumb_width']) ? (int)$opts['thumb_width'] : 600;
        $fullWidth   = isset($opts['full_width'])  ? (int)$opts['full_width']  : 1920;
        $quality     = isset($opts['quality'])     ? (int)$opts['quality']     : 90;

        $base = pathinfo($filename, PATHINFO_FILENAME);
        $dstFull  = $folder . $base . '.webp';
        $dstThumb = $folder . $base . '-thumb.webp';

        // Nie nadpisuj jeśli oryginałem JEST już .webp i target == src.
        $okFull  = (realpath($src) === realpath($dstFull))
            ? true
            : self::toWebp($src, $dstFull, $fullWidth, $quality);

        $okThumb = self::cropToRatio($src, $dstThumb, $ratio, $thumbWidth, $quality);

        return array('full' => $okFull, 'thumb' => $okThumb, 'reason' => '');
    }

    /**
     * Przetwarza wszystkie zdjęcia w folderze galerii.
     * Pomija pliki, które już są wariantami (.webp z sufiksem -thumb lub odpowiadające oryginałowi).
     */
    public static function processFolder($folder, array $opts = array())
    {
        $folder = rtrim($folder, '/\\') . '/';
        if (!is_dir($folder)) {
            return array('processed' => 0, 'skipped' => 0, 'failed' => 0);
        }

        $stats = array('processed' => 0, 'skipped' => 0, 'failed' => 0);
        $entries = @scandir($folder);
        if (!$entries) { return $stats; }

        foreach ($entries as $file) {
            if ($file === '.' || $file === '..') { continue; }
            $full = $folder . $file;
            if (!is_file($full)) { continue; }

            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (!in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp'), true)) {
                $stats['skipped']++;
                continue;
            }

            // Pomiń istniejące warianty (pliki kończące się na -thumb.webp).
            $base = pathinfo($file, PATHINFO_FILENAME);
            if (substr($base, -6) === '-thumb') {
                $stats['skipped']++;
                continue;
            }

            $res = self::processFile($folder, $file, $opts);
            if ($res['full'] && $res['thumb']) {
                $stats['processed']++;
            } else {
                $stats['failed']++;
            }
        }

        return $stats;
    }
}
