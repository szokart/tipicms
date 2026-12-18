<?php
class Xform
{

    /**
     * Start wiersza tabeli
     */
    public static function TR($class = '')
    {
        $classAttr = $class ? ' class="' . htmlspecialchars($class) . '"' : '';
        return '<tr' . $classAttr . '>';
    }

    /**
     * Zamknij wiersz tabeli
     */
    public static function endTR()
    {
        return '</tr>';
    }

    /**
     * Komórka tabeli
     */
    public static function TD($value, $class = '')
    {
        $classAttr = $class ? ' class="' . htmlspecialchars($class) . '"' : '';
        return '<td' . $classAttr . '>' . $value . '</td>';
    }

    /**
     * Przycisk akcji
     */
    public static function aButton($href = null, $icon = 'fa-edit', $color = 'default', $name = '')
    {
        $href = htmlspecialchars($href ?: '#');
        $color = htmlspecialchars($color);
        $visibleName = htmlspecialchars($name);
        $iconClass = htmlspecialchars($icon);
        $accessibleName = trim(strip_tags((string) $name));
        $ariaAttr = '';

        if ($accessibleName === '') {
            $ariaAttr = ' aria-label="' . htmlspecialchars(self::actionLabelForIcon($icon)) . '"';
        }

        return '<a href="' . $href . '" class="btn btn-' . $color . ' btn-flat"' . $ariaAttr . '><i class="fa ' . $iconClass . '" aria-hidden="true"></i>' . $visibleName . '</a>';
    }

    /**
     * Dostępna nazwa dla przycisku ikonowego bez widocznego tekstu.
     */
    private static function actionLabelForIcon($icon)
    {
        $map = [
            'fa-edit' => 'Edytuj',
            'fa-pencil' => 'Edytuj',
            'fa-plus' => 'Dodaj',
            'fa-image' => 'Zdjęcia',
            'fa-sitemap' => 'Struktura',
            'fa-eye' => 'Podgląd',
            'fa-cog' => 'Ustawienia',
            'fa-remove' => 'Usuń',
            'fa-trash' => 'Usuń',
            'fa-trash-o' => 'Usuń',
        ];

        return $map[$icon] ?? 'Akcja';
    }

    /**
     * Przycisk usuwania z modalem
     */
    public static function delButton($id, $href = null, $co = 'stronę')
    {
        $id = (int)$id;
        $href = htmlspecialchars($href ?: '#');
        $co = htmlspecialchars($co);

        if (Tipi::isAdminDemoAccess($_SESSION['tipi_admin_access'] ?? null)) {
            return '<button type="button" class="btn btn-default btn-flat" disabled="disabled" title="Konto DEMO nie może usuwać danych">
            <i class="fa fa-remove"></i>
        </button>';
        }
        
        return '<button type="button" class="btn btn-danger btn-flat" data-bs-toggle="modal" data-bs-target=".removeBox' . $id . '" aria-label="Usuń ' . $co . '">
            <i class="fa fa-remove" aria-hidden="true"></i>
        </button>
        
        <div class="modal fade modal-danger removeBox' . $id . '" tabindex="-1" aria-labelledby="removeBoxTitle' . $id . '" aria-modal="true" role="dialog" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Zamknij">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="removeBoxTitle' . $id . '">Czy usunąć ' . $co . '?</h4>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline float-start" data-bs-dismiss="modal">Zamknij</button>
                        <a type="button" class="btn btn-outline" href="' . $href . '">Tak, usuń</a>
                    </div>
                </div>
            </div>
        </div>';
    }

    /**
     * Pole przycisków formularza
     */
    public static function addButton($data)
    {
        $xinput = '<div class="box-footer">';
        
        foreach ($data as $dat) {
            $dat = array_merge([
                'class' => 'btn-primary',
                'onclik' => '',
                'type' => 'submit',
                'value' => 'Zapisz'
            ], $dat);
            
            $class = htmlspecialchars($dat['class']);
            $value = htmlspecialchars($dat['value']);
            $type = htmlspecialchars($dat['type']);
            
            if ($type === 'submit') {
                $xinput .= '<input class="btn ' . $class . '" type="' . $type . '" value="' . $value . '"';
                
                if (!empty($dat['onclik'])) {
                    $onclik = htmlspecialchars($dat['onclik']);
                    $formId = 'form' . date('Ym');
                    $xinput .= ' onclick="document.getElementById(\'' . $formId . '\').action=\'' . $onclik . '\';"';
                }
                
                $xinput .= '>';
            } elseif ($type === 'a' && isset($dat['url'])) {
                $url = htmlspecialchars($dat['url']);
                $xinput .= '<a href="' . $url . '" class="button ' . $class . '">' . $value . '</a>';
            }
        }
        
        return $xinput . '</div>';
    }

    /**
     * Nagłówki tabeli z sortowaniem
     */
    public static function tabHead($nagl, $polesort = null, $kierunek = 'desc')
    {
        $return = '<tr role="row">';
        
        foreach ($nagl as $nag) {
            $class = ($nag === $polesort) ? 'sorting_' . htmlspecialchars($kierunek) : 'sorting';
            $nagText = htmlspecialchars($nag);
            $return .= '<th scope="col" class="' . $class . '">' . $nagText . '</th>';
        }
        
        return $return . '</tr>';
    }

    /**
     * Opis tabeli danych (widoczny dla technologii asystujących).
     */
    public static function tabCaption($text)
    {
        return '<caption class="visually-hidden">' . htmlspecialchars((string) $text) . '</caption>';
    }

    /**
     * Główna metoda generowania pól formularza
     */
    public static function addField($data)
    {
        // Zabezpieczenie przed brakiem danych
        if (!is_array($data)) {
            return '';
        }

        // Ustawienie domyślnych wartości
        $defaults = [
            'class' => '',
            'plus' => '',
            'info' => '',
            'error' => '',
            'value' => '',
            'label' => '',
            'name' => '',
            'typ' => 'text',
            'id' => '',
        ];
        $data = array_merge($defaults, $data);

        if (
            $data['error'] === ''
            && $data['name'] !== ''
            && class_exists('Tipi')
            && method_exists('Tipi', 'fieldError')
        ) {
            $wiredError = Tipi::fieldError((string) $data['name']);
            if ($wiredError !== '') {
                $data['error'] = $wiredError;
            }
        }

        if (
            $data['name'] !== ''
            && !in_array($data['typ'], ['password', 'file', 'info'], true)
            && class_exists('Tipi')
            && method_exists('Tipi', 'hasPostedValue')
            && Tipi::hasPostedValue((string) $data['name'])
        ) {
            $data['value'] = Tipi::postedValue((string) $data['name'], $data['value']);
        }

        // Sanityzacja podstawowych danych
        $name = htmlspecialchars($data['name']);
        $label = htmlspecialchars($data['label']);
        $info = htmlspecialchars($data['info']);
        $error = htmlspecialchars($data['error']);

        if ($data['typ'] !== 'hidden') {
            if ($data['typ'] === 'editors' && !empty($data['editors_id'])) {
                $data['id'] = (string) $data['editors_id'];
            } elseif ($data['id'] === '' || $data['id'] === null) {
                $data['id'] = 'Input' . $data['name'];
            }
        }

        $fieldId = htmlspecialchars((string) $data['id']);

        // Rozpoczęcie generowania HTML
        $xinput = '';
        
        // Dodanie wrappera dla timepicker
        if ($data['typ'] === 'time') {
            $xinput .= '<div class="bootstrap-timepicker">';
        }
        
        $xinput .= '<div class="form-group' . (!empty($data['error']) ? ' has-error' : '') . '">';
        
        // Dodanie etykiety (wszystkie poza hidden)
        if ($data['typ'] !== 'hidden' && !empty($label)) {
            $xinput .= '<label for="' . $fieldId . '">' . $label . '</label>';
        }

        // Generowanie pól na podstawie typu
        $xinput .= self::generateFieldByType($data);
        
        // Informacja pomocnicza
        if (!empty($info)) {
            $xinput .= '<p id="Help' . $name . '" class="help-block">' . $info . '</p>';
        }

        if (!empty($error)) {
            $xinput .= '<p id="Error' . $name . '" class="help-block text-danger" role="alert">' . $error . '</p>';
        }
        
        $xinput .= '</div>';
        
        // Zamknij wrapper dla timepicker
        if ($data['typ'] === 'time') {
            $xinput .= '</div>';
        }
        
        return $xinput;
    }

    /**
     * Atrybuty id / ARIA wspólne dla kontrolek formularza.
     */
    private static function fieldControlAttrs($data)
    {
        $name = htmlspecialchars($data['name']);
        $attrs = '';

        if ($data['typ'] !== 'hidden' && !empty($data['id'])) {
            $attrs .= ' id="' . htmlspecialchars((string) $data['id']) . '"';
        }

        $describedBy = [];
        if (!empty($data['info'])) {
            $describedBy[] = 'Help' . $name;
        }
        if (!empty($data['error'])) {
            $describedBy[] = 'Error' . $name;
            $attrs .= ' aria-invalid="true"';
        }
        if ($describedBy !== []) {
            $attrs .= ' aria-describedby="' . implode(' ', $describedBy) . '"';
        }

        return $attrs;
    }

    /**
     * Generuje pole na podstawie typu - metoda pomocnicza
     */
    private static function generateFieldByType($data)
    {
        $name = htmlspecialchars($data['name']);
        $typ = $data['typ'];
        $value = htmlspecialchars(self::normalizeFieldValue($data['value'], $typ));
        $class = htmlspecialchars($data['class']);
        $plus = $data['plus']; // może zawierać atrybuty HTML
        $controlAttrs = self::fieldControlAttrs($data);
        
        switch ($typ) {
            case 'text':
            case 'hidden':
            case 'date':
            case 'datetime':
            case 'datetime-local':
                return '<input type="' . htmlspecialchars($typ) . '" name="' . $name . '" value="' . $value . '" class="form-control ' . $class . '"' . $controlAttrs . ' ' . $plus . ' />';
                
            case 'password':
                return '<input type="password" name="' . $name . '" value="' . $value . '" class="form-control ' . $class . '"' . $controlAttrs . ' ' . $plus . ' />';
                
            case 'info':
                return $data['value']; // bez htmlspecialchars dla zawartości HTML
                
            case 'textarea':
                return '<textarea name="' . $name . '" class="form-control ' . $class . '"' . $controlAttrs . ' ' . $plus . '>' . $value . '</textarea>';
                
            case 'time':
                return self::generateTimeField($data);
                
            case 'email':
                return self::generateEmailField($data);
                
            case 'czas':
                return self::generateCzasField($data);
                
            case 'datepicker':
                return self::generateDatepickerField($data);
                
            case 'editors':
                return self::generateEditorsField($data);
                
            case 'taknie':
                return self::generateTakNieField($data);
                
            case 'select':
                return self::generateSelectField($data);
                
            case 'multiselect':
                return self::generateMultiSelectField($data);
                
            default:
                return '<input type="text" name="' . $name . '" value="' . $value . '" class="form-control ' . $class . '"' . $controlAttrs . ' ' . $plus . ' />';
        }
    }

    private static function normalizeFieldValue($value, $type = 'text')
    {
        if (is_array($value)) {
            $value = implode(',', array_filter(array_map(static function ($item) {
                return is_scalar($item) ? (string) $item : '';
            }, $value), static function ($item) {
                return $item !== '';
            }));
        }

        $value = trim((string) $value);

        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return '';
        }

        if ($type === 'date' || $type === 'datepicker') {
            if (preg_match('/^\d{4}-\d{2}-\d{2}/', $value, $matches) === 1) {
                return $matches[0];
            }

            $timestamp = strtotime($value);
            return $timestamp ? date('Y-m-d', $timestamp) : '';
        }

        if ($type === 'datetime-local') {
            $normalized = str_replace(' ', 'T', $value);
            if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $normalized, $matches) === 1) {
                return $matches[0];
            }

            $timestamp = strtotime($value);
            return $timestamp ? date('Y-m-d\TH:i', $timestamp) : '';
        }

        return $value;
    }

    /**
     * Generuje pole czasu (time)
     */
    private static function generateTimeField($data)
    {
        $name = htmlspecialchars($data['name']);
        $value = htmlspecialchars($data['value']);
        $class = htmlspecialchars($data['class']);
        $controlAttrs = self::fieldControlAttrs($data);
        
        return '<div class="input-group">
                    <input type="text" class="form-control timepickerb ' . $class . '" name="' . $name . '" value="' . $value . '"' . $controlAttrs . '>
                    <div class="input-group-addon">
                        <i class="fa fa-clock-o" aria-hidden="true"></i>
                    </div>
                </div>';
    }

    /**
     * Generuje pole email
     */
    private static function generateEmailField($data)
    {
        $name = htmlspecialchars($data['name']);
        $value = htmlspecialchars($data['value']);
        $class = htmlspecialchars($data['class']);
        $plus = $data['plus'];
        $controlAttrs = self::fieldControlAttrs($data);
        
        return '<div class="input-group">
                    <span class="input-group-addon">
                        <i class="fa fa-envelope" aria-hidden="true"></i>
                    </span>
                    <input class="form-control ' . $class . '" ' . $plus . ' value="' . $value . '" name="' . $name . '" type="email"' . $controlAttrs . ' />
                </div>';
    }

    /**
     * Generuje pole czasu z maską
     */
    private static function generateCzasField($data)
    {
        $name = htmlspecialchars($data['name']);
        $value = htmlspecialchars($data['value']);
        $class = htmlspecialchars($data['class']);
        $plus = $data['plus'];
        $mask = isset($data['mask']) ? htmlspecialchars($data['mask']) : 'yyyy-mm-dd';
        $controlAttrs = self::fieldControlAttrs($data);
        
        return '<div class="input-group">
                    <div class="input-group-addon">
                        <i class="fa fa-calendar" aria-hidden="true"></i>
                    </div>
                    <input class="form-control czas ' . $class . '" ' . $plus . ' value="' . $value . '" data-inputmask="\'alias\': \'' . $mask . '\'" data-mask type="text" name="' . $name . '"' . $controlAttrs . ' />
                </div>';
    }

    /**
     * Generuje pole datepicker z kalendarzem
     */
    private static function generateDatepickerField($data)
    {
        $name = htmlspecialchars($data['name']);
        $value = htmlspecialchars(self::normalizeFieldValue($data['value'], 'datepicker'));
        $class = htmlspecialchars($data['class']);
        $plus = $data['plus'];
        $controlAttrs = self::fieldControlAttrs($data);
        
        return '<div class="input-group">
                    <span class="input-group-text">
                        <i class="fa fa-calendar" aria-hidden="true"></i>
                    </span>
                    <input class="form-control datepicker ' . $class . '" ' . $plus . ' value="' . $value . '" type="date" name="' . $name . '"' . $controlAttrs . ' />
                </div>';
    }

    /**
     * Generuje pole edytora tekstu
     */
    private static function generateEditorsField($data)
    {
        $name = htmlspecialchars($data['name']);
        $value = htmlspecialchars($data['value']);
        $class = htmlspecialchars($data['class']);
        $plus = $data['plus'];
        $controlAttrs = self::fieldControlAttrs($data);
        
        return '<textarea name="' . $name . '" class="form-control ' . $class . '" ' . $plus . $controlAttrs . '>' . $value . '</textarea>
                <br>
                <strong>Elementy specjalne:</strong><br>
                - galeria: [galeria=ID_GALERIA]<br>
                - ikony: [icon=NAZWA] <a href="http://fontawesome.io/icons/" target="_blank" rel="noopener noreferrer">Lista ikon</a>';
    }

    /**
     * Generuje pole TAK/NIE
     */
    private static function generateTakNieField($data)
    {
        $name = htmlspecialchars($data['name']);
        $class = htmlspecialchars($data['class']);
        $controlAttrs = self::fieldControlAttrs($data);
        $options = [['id' => 1, 'nazwa' => 'TAK'], ['id' => 0, 'nazwa' => 'NIE']];
        
        $select = '<select name="' . $name . '" class="form-control ' . $class . '"' . $controlAttrs . '>';
        foreach ($options as $option) {
            $selected = ($data['value'] == $option['id']) ? ' selected="selected"' : '';
            $select .= '<option value="' . $option['id'] . '"' . $selected . '>' . htmlspecialchars($option['nazwa']) . '</option>';
        }
        return $select . '</select>';
    }

    /**
     * Generuje pole select
     */
    private static function generateSelectField($data)
    {
        $name = htmlspecialchars($data['name']);
        $class = htmlspecialchars($data['class']);
        $plus = $data['plus'];
        $controlAttrs = self::fieldControlAttrs($data);
        $options = $data['values'] ?? [];
        
        $select = '<select name="' . $name . '" class="form-control ' . $class . '" ' . $plus . $controlAttrs . '>';
        foreach ($options as $option) {
            if (isset($option['id']) && isset($option['nazwa'])) {
                $selected = ($data['value'] == $option['id']) ? ' selected="selected"' : '';
                $select .= '<option value="' . htmlspecialchars($option['id']) . '"' . $selected . '>' . htmlspecialchars($option['nazwa']) . '</option>';
            }
        }
        return $select . '</select>';
    }

    /**
     * Generuje pole multiselect
     */
    private static function generateMultiSelectField($data)
    {
        $name = htmlspecialchars($data['name']);
        $class = htmlspecialchars($data['class']);
        $size = $data['plus'] ?: 7;
        $controlAttrs = self::fieldControlAttrs($data);
        $options = $data['values'] ?? [];
        $selected = explode(',', self::normalizeFieldValue($data['value']) . ',@x@');
        
        $select = '<select name="' . $name . '[]" class="form-control ' . $class . '" multiple="" size="' . $size . '"' . $controlAttrs . '>';
        foreach ($options as $option) {
            if (isset($option['id']) && isset($option['nazwa'])) {
                $isSelected = (in_array($option['id'], $selected) && $option['id'] != 0) || ($option['id'] == 0 && $selected[0] == 0);
                $selectedAttr = $isSelected ? ' selected="selected"' : '';
                $select .= '<option value="' . htmlspecialchars($option['id']) . '"' . $selectedAttr . '>' . htmlspecialchars($option['nazwa']) . '</option>';
            }
        }
        return $select . '</select>';
    }

    // Select Design   ////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    public static function getOptionDesign()
    {
        global $sky;

        $xdesign = array();
        $xdesign[] = array('id' => '', 'nazwa' => 'wartości domyślna');

        // TIPIcms 2.2.1: utwardzenie - katalog tematow moze nie istniec (legacy)
        // i nie kazdy plik ma rozszerzenie (pod PHP 8+ brak klucza 'extension'
        // przez globalny error handler zamieniany jest na wyjatek = blank page).
        $themesDir = $sky['sky']['base_dir'].'/sky/themes';
        if (is_dir($themesDir)) {
            $folder = @dir($themesDir);
            if ($folder) {
                while (($plik = $folder->read()) !== false) {
                    if ($plik === '.' || $plik === '..') { continue; }
                    $nazwa = pathinfo($plik);
                    $ext = isset($nazwa['extension']) ? $nazwa['extension'] : '';
                    if ($ext === 'sept') {
                        $theme_tab = explode('.', $nazwa['basename']);
                        $xdesign[] = array('id' => $theme_tab[0], 'nazwa' => $theme_tab[0]);
                    }
                }
                $folder->close();
            }
        }

        return $xdesign;
    }

    /**
     * Pole zdjęcie
     */
    public static function addImage($data)
    {
        $array = array('class', 'plus', 'info');
        foreach ($array as $item) {
            if (!isset($data[$item])) {
                $data[$item] = '';
            }
        }

        $name = htmlspecialchars($data['name']);
        $label = htmlspecialchars($data['label']);
        $class = htmlspecialchars($data['class']);
        $plus = $data['plus'];

        if (empty($data['value'])) {
            return '<div class="form-group">
                <label for="exampleInput' . $name . '">' . $label . '</label>
                <input id="exampleInput' . $name . '" type="file" name="' . $name . '" class="' . $class . '" ' . $plus . '>
            </div>';
        } else {
            global $sky;
            $value = htmlspecialchars($data['value']);
            $url = htmlspecialchars($data['url']);
            
            return '<div class="form-group">
                <label for="exampleInput' . $name . '">' . $label . '</label>
                <input id="exampleInput' . $name . '" type="file" name="' . $name . '" class="' . $class . '" value="' . $value . '" ' . $plus . '>
                <img src="' . htmlspecialchars($sky['sky']['base_url']) . '/' . $url . '/' . $value . '" class="w15 ' . $class . '" alt="Aktualny obraz" style="display:block;width:auto;max-width:200px;max-height:200px;margin-top:8px" />
            </div>';
        }
    }

    // utwórz adres URL ////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    public static function CreoLink($url)
    {
        $url = trim($url);
        $url = str_replace(' - ', '-', $url);

        $polish = array('ą', 'ę', 'é', 'ś', 'ć', 'ż', 'ź', 'ó', 'ł', 'ń', 'ï', 'Ą', 'Ę', 'Ś', 'Ć', 'Ż', 'Ź', 'Ó', 'Ł', 'Ń', ' ', '  ', '   ', '/', '?', '&', 'ñ', '\\', '.', '*', '[', ']', ':', ')' , '(', '+', '%', '&', ',', '=', '"', '"', '"', '`', 'ö');
        $replace = array('a', 'e', 'e', 's', 'c', 'z', 'z', 'o', 'l', 'n', 'i', 'a', 'e', 's', 'c', 'z', 'z', 'o', 'l', 'n', '-', '-', '-', '', '', '', 'n', '', '', '', '', '', '', '' , '', '', '', '', '', '', '', '', '', '', 'o');

        $url = str_replace($polish, $replace, $url);

        $url = str_replace("'", "", $url);

        $znaki = array('!','?');
        $brakznaku = array('','');

        $url = str_replace($znaki, $brakznaku, $url);

        $cyril = array("Љ","Њ","А","Б","В","Г","Д","Ђ","Е", "Ж","З","И","Ј","К","Л","М","Н","О", "П", "Р","С","Ш","Т","Ћ","У","Ф","Х","Ц","Ч", "Џ", "Ш","љ","њ","а","б","в","г","д","ђ", "е","ж", "з","и","ј","к","л", "м","н","о","п", "р","с","ш","т","ћ","у","ф","х","ц","ч", "џ","ш", "я", "й", "ю", "ы", "Я", "ь");
        //$empty=array("","","","","","","","","", "","","","","","","","","", "", "","","","","","","","","","", "", "","","","","","","","","", "","", "","","","","", "","","","", "","","","","","","","","","", "","", "");
        $latin = array("LJ","NJ","A","B","V","G","D","-","E","Z","Z","I","J","K","L","M","N","O","P","R","S","s","T","?","U","F","H","C","-","Dz","S","lj","nj","a","b","v","g","d","-","e","z","z","i","j","k","l","m","n","o","p","r","s","s","t","-","u","f","h","c","?","dz","s", "ja", "th", "th", "s", "ja", "s");

        $url = str_replace($cyril, $latin, $url);

        $odstepy = array('---', '--', '...', '..');
        $replaceb = array('-', '-', '', '');

        $url = str_replace($odstepy, $replaceb, $url);

        $odstepy = array('-–-', '--', '...', '..');
        $replaceb = array('-', '-', '', '');

        $url = str_replace($odstepy, $replaceb, $url);

        $url = strtolower($url);
        $url = trim($url);
        $url = urlencode($url);

        return $url;
    }

    // Pobranie talibcy zdjęcia ////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    public static function DataImage($foto, $name = 'foto')
    {
            $data = array(
                'nazwa' => '',
                'name' => '',
                'tmp_name' => '',
                'roz' => ''
            );

            if (!isset($foto[$name]) || !is_array($foto[$name])) {
                return $data;
            }

            $file = $foto[$name];
            $uploadError = $file['error'] ?? UPLOAD_ERR_NO_FILE;
            if ($uploadError === UPLOAD_ERR_NO_FILE || empty($file['name'])) {
                return $data;
            }

            $data['name'] = $file['name'] ?? '';
            $data['tmp_name'] = $file['tmp_name'] ?? '';

            $tmp_nazwa = explode('.', $data['name']);
            $data['nazwa'] = $tmp_nazwa[0] ?? '';
            $explode = explode('.', $data['name']);
            $data['roz'] = array_pop($explode) ?: '';

        return $data;
    }

    /**
     * Przycisk Dodaj
     */
    public static function newButton($href = null, $name = '')
    {
        global $sky;
        return self::aButton($sky['sky']['admin_url'] . '/' . $href, 'fa-plus', 'success', ' ' . $name);
    }

    /**
     * Nagłowek tabeli
     */
    public static function newHeader($href = null, $name = '', $title = '')
    {
        $title = htmlspecialchars($title);
        $return = '<div class="box-header"><div class="row"> <div class="col-md-6 col-ms-12"><h3 class="box-title">' . $title . '</h3></div>';
        
        if ($href != null and $href != '') {
            $return .= '<div class="col-md-6 col-ms-12 text-right">' . self::newButton($href, $name) . '<br></div>';
        }
        
        return $return . '</div></div>';
    }
}
