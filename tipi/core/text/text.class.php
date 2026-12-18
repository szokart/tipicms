<?php

class Text
{
    private array $tekst = array();

    /////////////////////////////////////////////// /////////////////////////////////////////////// ///////////////////////////////////////////////
    public function getData()
    {
        global $infosite;

        // Łączymy z bazą danych

        //$result = Db::query("SELECT * FROM root WHERE  id='".$infosite['id_site']."'  ");
        $result = Db::select('root', array('id' => (int) $infosite['id_site']));
        while ($row = Db::fetch($result)) {
            $poziom = $infosite['poziom'] = $row['poziom'];

            $this->tekst['id_site'] = $row['id'];
            $this->tekst['name_site'] = $row['nazwa'];
            $legacyContent = (string) ($row['tresc'] ?? '');
            $this->tekst['tresc'] = class_exists('ContentBuilder', false)
                ? ContentBuilder::render('page', (int) $row['id'], $legacyContent, true)
                : $legacyContent;
            $this->tekst['galeria'] = $row['tresc_b'];
            $this->tekst['rodzic'] = $row['rodzic'];
        }
        Db::close();

        return $this->tekst;
    }

    // pobrac galerie
    public function getGaleria($id, $class = null)
    {
        if ($id > 0) {
            global $sky;
            //$location= $sky['sky']['base_url'].'/file/galerie/'.$id;
            //$location= 'file/galerie/'.$id;
            $location = 'media/galerie/'.$id;

            if (!is_dir($location)) {
                return;
            }

            if ($dir = opendir($location)) {
                while (($file = readdir($dir)) !== false) {
                    if ($file != "." && $file != ".." && $file != "thumbnail") {
                        $label = pathinfo($file, PATHINFO_FILENAME);
                        $label = trim(preg_replace('/[-_\s]+/', ' ', (string) $label) ?? '');
                        if ($label === '') {
                            $label = 'Zdjęcie w galerii';
                        }
                        $safeLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
                        $href = htmlspecialchars($sky['sky']['base_url'].'/'.$location.'/'.$file, ENT_QUOTES, 'UTF-8');
                        echo '<a href="'.$href.'" data-lightbox="gall-'.(int) $id.'" aria-label="Powiększ: '.$safeLabel.'">'
                            .'<img src="'.$href.'" alt="'.$safeLabel.'"></a>';
                    }
                }
            }
        }
    }

    public function formatLanguage($dt,string $format,string $language = 'en') : string {

        $dt = date_create($dt);
        $curTz = $dt->getTimezone();
        if($curTz->getName() === 'Z'){
          //INTL don't know Z
          $curTz = new DateTimeZone('UTC');
        }
    
        $formatPattern = strtr($format,array(
            'D' => '{#1}',
            'l' => '{#2}',
            'M' => '{#3}',
            'F' => '{#4}',
          ));
          $strDate = $dt->format($formatPattern);
          $regEx = '~\{#\d\}~';
          while(preg_match($regEx,$strDate,$match)) {
            $IntlFormat = strtr($match[0],array(
              '{#1}' => 'E',
              '{#2}' => 'EEEE',
              '{#3}' => 'MMM',
              '{#4}' => 'MMMM',
            ));
            $fmt = datefmt_create( $language ,IntlDateFormatter::FULL, IntlDateFormatter::FULL,
            $curTz, IntlDateFormatter::GREGORIAN, $IntlFormat);
            $replace = $fmt ? datefmt_format( $fmt ,$dt) : "???";
            $strDate = str_replace($match[0], $replace, $strDate);
          }
    
        return $strDate;
    }


}
