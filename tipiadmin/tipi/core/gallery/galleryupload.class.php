<?php
/**
 * GalleryUpload - rozszerzenie klasy Upload dla modułu Galeria TIPIcms 2.2.1+.
 *
 * Cel: po przyjęciu nowego pliku przez jQuery File Upload backend wygeneruj:
 *   - wariant pełnowymiarowy <plik>.webp (resize do gallery_full_width, q=gallery_webp_quality)
 *   - miniaturę <plik>-thumb.webp z center-crop do proporcji albumu (lub globalnej domyślnej)
 *
 * Klasa NIE modyfikuje rdzennego pipeline'u uploadu (oryginał nadal trafia w
 * media/galerie/<id>/), tylko dorzuca dwa pliki .webp obok niego.
 *
 * Wyłączamy też legacy "thumbnail" version (208x208 JPG) - zastępują ją -thumb.webp.
 */

// TIPIcms 2.2.1: jawne zaladowanie klasy TipiImage (autoloader admina nie zawsze
// rozwiazuje pojedynczo-czlonowe nazwy klas core).
if (!class_exists('TipiImage', false)) {
    $tipiImagePath = dirname(__DIR__, 4) . '/sky/core/tipiimage.php';
    if (file_exists($tipiImagePath)) {
        require_once $tipiImagePath;
    }
}
if (!class_exists('CmsSettingsStore', false)) {
    $cmsSettingsPath = dirname(__DIR__, 4) . '/sky/core/cmssettings.php';
    if (is_file($cmsSettingsPath)) {
        require_once $cmsSettingsPath;
    }
}

class GalleryUpload extends Upload
{
    /** @var int|string */
    private $galleryId;
    /** @var array */
    private $settings;

    public function __construct($folder = null, $options = null, $initialize = true, $error_messages = null)
    {
        $this->galleryId = $folder;
        $this->settings  = $this->loadSettings($folder);

        // Wyłączamy stary thumbnail GD (208x208 JPG). Zastępujemy WEBP-em.
        $extra = array(
            'image_versions' => array(),
        );
        if (is_array($options)) {
            $options = array_merge($extra, $options);
        } else {
            $options = $extra;
        }

        parent::__construct($folder, $options, $initialize, $error_messages);
    }

    /**
     * Łączy globalne ustawienia z tabeli `sky` z per-album thumb_ratio z `gallery`.
     */
    private function loadSettings($galleryId)
    {
        $defaults = array(
            'ratio'       => '4:3',
            'thumb_width' => 600,
            'full_width'  => 1920,
            'quality'     => 90,
        );

        try {
            $map = array(
                'gallery_thumb_ratio'   => 'ratio',
                'gallery_thumb_width'   => 'thumb_width',
                'gallery_full_width'    => 'full_width',
                'gallery_webp_quality'  => 'quality',
            );
            if (class_exists('CmsSettingsStore', false) && CmsSettingsStore::isAvailable()) {
                $values = CmsSettingsStore::getValues(array_keys($map), 'core', []);
                foreach ($values as $name => $value) {
                    if (isset($map[$name])) {
                        $defaults[$map[$name]] = $value;
                    }
                }
            }
        } catch (\Throwable $e) {
            // brak tabeli/kluczy - zostają defaulty
        }

        // Per-album override (thumb_ratio NULL = dziedzicz).
        if ((int)$galleryId > 0) {
            try {
                $cols = Db::query("SHOW COLUMNS FROM {prefix}gallery LIKE 'thumb_ratio'");
                $hasCol = $cols && Db::fetch($cols);
                if ($hasCol) {
                    // wykryj nazwę PK
                    $idCol = 'gallery_id';
                    $check = Db::query("SHOW COLUMNS FROM {prefix}gallery LIKE 'gallery_id'");
                    if (!$check || !Db::fetch($check)) { $idCol = 'id'; }

                    $r = Db::select('gallery', array($idCol => (int) $galleryId), 'thumb_ratio');
                    while ($row = Db::fetch($r)) {
                        if (!empty($row['thumb_ratio'])) {
                            $defaults['ratio'] = $row['thumb_ratio'];
                        }
                    }
                }
            } catch (\Throwable $e) {
                // pomijaj
            }
        }

        $defaults['thumb_width'] = max(64, (int)$defaults['thumb_width']);
        $defaults['full_width']  = max(320, (int)$defaults['full_width']);
        $defaults['quality']     = max(40, min(100, (int)$defaults['quality']));

        return $defaults;
    }

    /**
     * Hook bazowej klasy: wywoływany po każdym udanym uploadzie pojedynczego pliku.
     * Generuje warianty WEBP obok oryginału w upload_dir.
     */
    protected function handle_file_upload($uploaded_file, $name, $size, $type, $error,
        $index = null, $content_range = null)
    {
        $file = parent::handle_file_upload($uploaded_file, $name, $size, $type, $error, $index, $content_range);

        if (isset($file->error)) {
            return $file;
        }

        $folder = $this->get_upload_path();
        $stored = isset($file->name) ? $file->name : $name;

        if (class_exists('TipiImage', false) && TipiImage::isWebpSupported() && is_file($folder . $stored)) {
            try {
                $res = TipiImage::processFile($folder, $stored, $this->settings);
            } catch (\Throwable $e) {
                $file->error = 'Image post-processing failed: ' . $e->getMessage();
                return $file;
            }
            $base = pathinfo($stored, PATHINFO_FILENAME);
            if ($res['thumb'] && function_exists('logger::addEvent') === false) {
                // brak loggera w tym kontekście - cisza
            }
            // Doklej URL-e wariantów do JSON (klient może wykorzystać do podglądu).
            if (!empty($res['full'])) {
                $file->webp_url  = $this->options['upload_url'] . $base . '.webp';
            }
            if (!empty($res['thumb'])) {
                $file->thumb_webp_url = $this->options['upload_url'] . $base . '-thumb.webp';
                // Podmień klasyczne thumbnail_url (z tej rodziny) tak by frontend pluginu pokazywał WEBP.
                $file->thumbnail_url = $file->thumb_webp_url;
            }
        }

        return $file;
    }

    /**
     * Override DELETE: po usunięciu oryginału usuń też warianty .webp.
     */
    public function delete($print_response = true)
    {
        $file_name = isset($_REQUEST['file']) ? basename(stripslashes($_REQUEST['file'])) : null;
        if ($file_name) {
            $folder = $this->get_upload_path();
            $base = pathinfo($file_name, PATHINFO_FILENAME);
            foreach (array($base . '.webp', $base . '-thumb.webp') as $variant) {
                $p = $folder . $variant;
                if (is_file($p)) {
                    @unlink($p);
                }
            }
        }
        return parent::delete($print_response);
    }
}
