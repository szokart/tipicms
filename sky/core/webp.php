<?php

class webp
{
    private const SOURCE_EXTENSIONS = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'avif');
    private const GENERATED_SUFFIXES = array('-thumb', '-full', '-avif', '-webp');

    public function toWebp($image = '')
    {
        return $this->toModern($image);
    }

    public function toModern($image = '')
    {
        $image = (string) $image;
        $imagePath = $this->getPath($image);
        if ($image === '' || !is_file($imagePath)) {
            return $image;
        }

        $formats = $this->acceptedFormats();

        // Gotowy wariant ma pierwszeństwo i nie wymaga obsługi formatu w GD.
        foreach ($formats as $format) {
            $targetUrl = $this->replaceExtension($image, $format);
            $targetPath = $this->getPath($targetUrl);
            if (is_file($targetPath) && filesize($targetPath) > 0) {
                return $targetUrl;
            }
        }

        // Gdy kodowanie jednego formatu zawiedzie (np. AVIF), próbujemy następnego.
        foreach ($formats as $format) {
            $targetUrl = $this->replaceExtension($image, $format);
            $targetPath = $this->getPath($targetUrl);
            if ($this->convertImage(array(
                'img_path' => $imagePath,
                'target_path' => $targetPath,
                'format' => $format,
            ))) {
                return $targetUrl;
            }
        }

        return $image;
    }

    /** @return list<string> formaty przyjmowane przez przeglądarkę, od najlżejszego */
    private function acceptedFormats()
    {
        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
        $formats = array();
        if (str_contains($accept, 'image/avif')) {
            $formats[] = 'avif';
        }
        if (str_contains($accept, 'image/webp') || $this->legacyWebpSupport() === 1) {
            $formats[] = 'webp';
        }

        return $formats;
    }

    public function getPath($image)
    {
        $image = (string) $image;
        if ($image === '') {
            return '';
        }

        $path = (string) parse_url($image, PHP_URL_PATH);
        if ($path === '') {
            $path = $image;
        }

        $path = urldecode($path);
        $documentRoot = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? (defined('ROOT_DIR') ? ROOT_DIR : getcwd())), '/\\');
        if ($documentRoot !== '' && str_starts_with($path, $documentRoot . '/')) {
            return $path;
        }

        $inRoot = $documentRoot . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
        if (@is_file($inRoot)) {
            return $inRoot;
        }

        // Ścieżka dyskowa spoza katalogu strony (CLI). "@": open_basedir nie może zgłosić ostrzeżenia.
        if ((preg_match('/^[A-Za-z]:[\/\\\\]/', $path) === 1 || str_starts_with($path, '/')) && @is_file($path)) {
            return $path;
        }

        return $inRoot;
    }

    public function convertToWebp($image)
    {
        if (is_array($image)) {
            $image['format'] = 'webp';
            $image['target_path'] = $image['target_path'] ?? ($image['webp_path'] ?? '');
            return $this->convertImage($image) ? $image['target_path'] : false;
        }

        $source = (string) $image;
        $targetUrl = $this->replaceExtension($source, 'webp');
        $targetPath = $this->getPath($targetUrl);
        return $this->convertImage(array(
            'img_path' => $this->getPath($source),
            'target_path' => $targetPath,
            'format' => 'webp',
        )) ? $targetUrl : false;
    }

    public function convertToAvif($image)
    {
        if (is_array($image)) {
            $image['format'] = 'avif';
            $image['target_path'] = $image['target_path'] ?? ($image['avif_path'] ?? '');
            return $this->convertImage($image) ? $image['target_path'] : false;
        }

        $source = (string) $image;
        $targetUrl = $this->replaceExtension($source, 'avif');
        $targetPath = $this->getPath($targetUrl);
        return $this->convertImage(array(
            'img_path' => $this->getPath($source),
            'target_path' => $targetPath,
            'format' => 'avif',
        )) ? $targetUrl : false;
    }

    public function convertImage(array $image)
    {
        $source = (string) ($image['img_path'] ?? '');
        $target = (string) ($image['target_path'] ?? $image['webp_path'] ?? '');
        $format = strtolower((string) ($image['format'] ?? 'webp'));
        $maxWidth = (int) ($image['max_width'] ?? 1920);
        $quality = (int) ($image['quality'] ?? ($format === 'avif' ? 70 : 85));

        if ($source === '' || $target === '' || !is_file($source) || !in_array($format, array('webp', 'avif'), true)) {
            return false;
        }

        if ($format === 'webp' && !self::isWebpSupported()) {
            return false;
        }
        if ($format === 'avif' && !self::isAvifSupported()) {
            return false;
        }

        $loaded = self::loadImage($source);
        if ($loaded === false) {
            return false;
        }

        list($img, $width, $height) = $loaded;
        $canvas = self::resizeCanvas($img, $width, $height, $maxWidth);
        if ($canvas === false) {
            return false;
        }

        $dir = dirname($target);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }

        $ok = $format === 'avif'
            ? self::saveAvif($canvas, $target, $quality)
            : self::saveWebp($canvas, $target, $quality);


        if (!$ok && is_file($target)) {
            @unlink($target);
        }

        return $ok && is_file($target) && filesize($target) > 0;
    }

    public function convertToWebpViaBinary($image)
    {
        if (!$this->hasBinarySupport()) {
            return false;
        }

        $target = (string) ($image['target_path'] ?? $image['webp_path'] ?? '');
        $source = (string) ($image['img_path'] ?? '');
        if ($source === '' || $target === '') {
            return false;
        }

        $cmd = '/usr/local/bin/cwebp -quiet ' . escapeshellarg($source) . ' -o ' . escapeshellarg($target);
        exec($cmd, $output, $return);

        return $return === 0 && is_file($target) ? $target : false;
    }

    protected function hasBinarySupport()
    {
        return function_exists('exec') && is_file('/usr/local/bin/cwebp');
    }

    public function convertToWebpViaGd($img)
    {
        $img['format'] = 'webp';
        $img['target_path'] = $img['target_path'] ?? ($img['webp_path'] ?? '');
        return $this->convertImage($img) ? $img['target_path'] : false;
    }

    public function canUse()
    {
        return self::isWebpSupported() || self::isAvifSupported();
    }

    public static function isWebpSupported()
    {
        return function_exists('imagewebp') && function_exists('imagecreatetruecolor');
    }

    public static function isAvifSupported()
    {
        return function_exists('imageavif') && function_exists('imagecreatetruecolor');
    }

    public static function supportedFormats()
    {
        $formats = array();
        if (self::isWebpSupported()) {
            $formats[] = 'webp';
        }
        if (self::isAvifSupported()) {
            $formats[] = 'avif';
        }

        return $formats;
    }

    protected function convertImageUrlToWebp($image)
    {
        return $this->convertToWebp($image);
    }

    public function toWebpstring($string = '')
    {
        return $this->toModernString($string);
    }

    /**
     * Adres gotowego wariantu AVIF/WebP albo niezmieniony adres. Niczego nie konwertuje,
     * więc jest bezpieczne w trakcie żądania: czyta tylko pliki z katalogu strony.
     *
     * @param list<string> $hosts domeny, których pełne adresy wskazują na ten serwer
     */
    public function toReady($image, array $hosts = array())
    {
        $image = (string) $image;
        $parts = parse_url($image);
        if ($parts === false || !preg_match('/\.(jpe?g|png)$/i', (string) ($parts['path'] ?? ''))) {
            return $image;
        }
        $hosts[] = (string) ($_SERVER['HTTP_HOST'] ?? '');
        $host = (string) ($parts['host'] ?? '');
        if ($host !== '' && !in_array($host . (isset($parts['port']) ? ':' . $parts['port'] : ''), $hosts, true)
            && !in_array($host, $hosts, true)) {
            return $image;
        }

        $root = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\');
        $path = ltrim(rawurldecode((string) $parts['path']), '/\\');
        if ($root === '' || str_contains($path, '..')) {
            return $image;
        }

        $source = $root . '/' . $path;
        if (!@is_file($source)) {
            return $image;
        }

        foreach ($this->acceptedFormats() as $format) {
            $variant = self::replaceFileExtension($source, $format);
            // Starszy wariant oznacza, że zdjęcie podmieniono. Minuta zapasu na kolejność zapisu przy wdrożeniu.
            if (@is_file($variant) && filesize($variant) > 0 && filemtime($variant) >= filemtime($source) - 60) {
                return (string) preg_replace('/\.(jpe?g|png)(?=$|[?#])/i', '.' . $format, $image);
            }
        }

        return $image;
    }

    /** @param list<string> $hosts */
    public function toReadyString($string, array $hosts = array())
    {
        return (string) preg_replace_callback(
            '~(<img\b[^>]*?\ssrc=(["\']))([^"\']+)(\2)~i',
            fn (array $m) => $m[1] . $this->toReady($m[3], $hosts) . $m[4],
            (string) $string
        );
    }

    public function toModernString($string = '')
    {
        $string = (string) $string;
        if ($string === '' || $this->preferredBrowserFormat() === null) {
            return $string;
        }

        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            $string = str_replace('http://', 'https://', $string);
        }

        preg_match_all('~<img[^>]+src=["\']([^"\']+)["\']~i', $string, $matches);
        foreach ($matches[1] ?? array() as $src) {
            if (!str_starts_with((string) $src, 'http') && !str_starts_with((string) $src, '/')) {
                continue;
            }

            $modern = $this->toModern((string) $src);
            if ($modern !== $src) {
                $string = str_replace((string) $src, $modern, $string);
            }
        }

        return $string;
    }

    public function rebuild($root = null, array $options = array())
    {
        $root = $root !== null ? (string) $root : (defined('ROOT_DIR') ? ROOT_DIR : getcwd());
        $roots = $options['roots'] ?? array('media', 'files');
        $formats = $options['formats'] ?? self::supportedFormats();
        $maxWidth = (int) ($options['max_width'] ?? 1920);
        $qualityWebp = (int) ($options['webp_quality'] ?? 85);
        $qualityAvif = (int) ($options['avif_quality'] ?? 70);
        $limit = isset($options['limit']) ? (int) $options['limit'] : 0;

        $stats = array(
            'scanned' => 0,
            'created' => 0,
            'skipped' => 0,
            'failed' => 0,
            'formats' => array_values($formats),
        );

        foreach ((array) $roots as $relativeRoot) {
            $base = self::resolvePath($root, (string) $relativeRoot);
            if (!is_dir($base)) {
                continue;
            }

            $this->rebuildDirectory($base, $formats, $maxWidth, $qualityWebp, $qualityAvif, $limit, $stats);
            if ($limit > 0 && $stats['created'] >= $limit) {
                break;
            }
        }

        return $stats;
    }

    private function rebuildDirectory($base, array $formats, $maxWidth, $qualityWebp, $qualityAvif, $limit, array &$stats)
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $fileInfo) {
            if (!$fileInfo->isFile()) {
                continue;
            }

            $source = $fileInfo->getPathname();
            if (basename(dirname($source)) === '_w' || !self::isSourceImage($source)) {
                $stats['skipped']++;
                continue;
            }

            $stats['scanned']++;
            foreach ($formats as $format) {
                $format = strtolower((string) $format);
                if (!in_array($format, array('webp', 'avif'), true)) {
                    continue;
                }
                if ($format === 'webp' && !self::isWebpSupported()) {
                    $stats['skipped']++;
                    continue;
                }
                if ($format === 'avif' && !self::isAvifSupported()) {
                    $stats['skipped']++;
                    continue;
                }

                $target = self::replaceFileExtension($source, $format);
                if (is_file($target) && filemtime($target) >= filemtime($source)) {
                    $stats['skipped']++;
                    continue;
                }

                $ok = $this->convertImage(array(
                    'img_path' => $source,
                    'target_path' => $target,
                    'format' => $format,
                    'max_width' => $maxWidth,
                    'quality' => $format === 'avif' ? $qualityAvif : $qualityWebp,
                ));

                if ($ok) {
                    $stats['created']++;
                } else {
                    $stats['failed']++;
                }

                if ($limit > 0 && $stats['created'] >= $limit) {
                    return;
                }
            }
        }
    }

    private function preferredBrowserFormat()
    {
        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
        if (self::isAvifSupported() && str_contains($accept, 'image/avif')) {
            return 'avif';
        }
        if (self::isWebpSupported() && (str_contains($accept, 'image/webp') || $this->legacyWebpSupport() === 1)) {
            return 'webp';
        }

        return null;
    }

    private function legacyWebpSupport()
    {
        if (!empty($_SESSION['webp'])) {
            return (int) $_SESSION['webp'];
        }

        $agent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        $support = preg_match('/Chrome|Opera|Firefox/i', $agent) === 1 ? 1 : 0;
        $_SESSION['webp'] = $support;

        return $support;
    }

    private function replaceExtension($path, $extension)
    {
        return self::replaceFileExtension((string) preg_replace('/\?___SID=U$/', '', (string) $path), $extension);
    }

    private static function replaceFileExtension($path, $extension)
    {
        return preg_replace('/\.(jpe?g|png|gif|webp|avif)$/i', '.' . $extension, (string) $path) ?: (string) $path;
    }

    private static function resolvePath($root, $path)
    {
        if (preg_match('/^[A-Za-z]:[\/\\\\]/', $path) === 1 || str_starts_with($path, '/')) {
            return $path;
        }

        return rtrim((string) $root, '/\\') . DIRECTORY_SEPARATOR . ltrim((string) $path, '/\\');
    }

    private static function isSourceImage($path)
    {
        $ext = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));
        if (!in_array($ext, self::SOURCE_EXTENSIONS, true)) {
            return false;
        }

        $base = pathinfo((string) $path, PATHINFO_FILENAME);
        foreach (self::GENERATED_SUFFIXES as $suffix) {
            if (str_ends_with($base, $suffix)) {
                return false;
            }
        }

        return true;
    }

    private static function loadImage($path)
    {
        if (!is_file($path)) {
            return false;
        }

        $info = @getimagesize($path);
        if (!$info) {
            return false;
        }

        list($width, $height, $type) = $info;
        $img = false;
        switch ($type) {
            case IMAGETYPE_JPEG:
                $img = function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($path) : false;
                break;
            case IMAGETYPE_PNG:
                $img = function_exists('imagecreatefrompng') ? @imagecreatefrompng($path) : false;
                break;
            case IMAGETYPE_GIF:
                $img = function_exists('imagecreatefromgif') ? @imagecreatefromgif($path) : false;
                break;
            case IMAGETYPE_WEBP:
                $img = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false;
                break;
            case (defined('IMAGETYPE_AVIF') ? IMAGETYPE_AVIF : -1):
                $img = function_exists('imagecreatefromavif') ? @imagecreatefromavif($path) : false;
                break;
        }

        return $img ? array($img, (int) $width, (int) $height) : false;
    }

    private static function resizeCanvas($img, $width, $height, $maxWidth)
    {
        $maxWidth = (int) $maxWidth;
        if ($maxWidth <= 0 || $width <= $maxWidth) {
            return $img;
        }

        $newWidth = $maxWidth;
        $newHeight = (int) round($height * ($newWidth / $width));
        $canvas = @imagecreatetruecolor($newWidth, $newHeight);
        if (!$canvas) {
            return false;
        }

        @imagealphablending($canvas, false);
        @imagesavealpha($canvas, true);
        @imagecopyresampled($canvas, $img, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $canvas;
    }

    private static function saveWebp($img, $target, $quality)
    {
        @imagepalettetotruecolor($img);
        @imagealphablending($img, false);
        @imagesavealpha($img, true);
        return @imagewebp($img, $target, max(0, min(100, (int) $quality)));
    }

    private static function saveAvif($img, $target, $quality)
    {
        @imagepalettetotruecolor($img);
        @imagealphablending($img, false);
        @imagesavealpha($img, true);
        return @imageavif($img, $target, max(0, min(100, (int) $quality)));
    }
}
