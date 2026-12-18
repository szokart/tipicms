<?php
include_once __DIR__ . "/air.php";
include_once __DIR__ . "/sky.php";

try {
    $sky = array_merge($sky, Wind::getSky());
    
    $result_cron = Db::select('cron', null, '*', "id ASC");
    
    while ($row_cron = Db::fetch($result_cron)) {
        if (isset($row_cron['status']) && (string) $row_cron['status'] === '0') {
            continue;
        }
        if (isset($row_cron['dotime'])) {
            if (!Wind::isTimeCron(time(), $row_cron['dotime'])) {
                continue;
            }
            $module = (string) $row_cron['module'];
            $param = (string) $row_cron['param'];
        } elseif (($row_cron['modul'] ?? '') === 'newsletter') {
            $module = 'newsletter';
            $param = 'cron';
            // Tylko jeden proces przejmuje bieżący interwał.
            $claim = Db::query(
                'UPDATE {prefix}cron SET ostatni = NOW() WHERE id = ?
                 AND (ostatni IS NULL OR TIMESTAMPDIFF(SECOND, ostatni, NOW()) >= GREATEST(interwal, 1))',
                [(int) $row_cron['id']]
            );
            if (!$claim || Db::rowCount($claim) !== 1) {
                continue;
            }
        } else {
            continue;
        }
        if (executeCronTask($module, $param)) {
            logger::addEvent(1, __FILE__, __LINE__, "Wykonano zadanie cron: {$module}/{$param}");
        } else {
            logger::addEvent(2, __FILE__, __LINE__, "Nie znaleziono pliku cron: {$module}/{$param}.php");
        }
    }
    
    Db::close();
    
} catch (Exception $e) {
    logger::addEvent(3, __FILE__, __LINE__, 'Błąd w cron.php: ' . $e->getMessage());
}

/**
 * Wykonuje zadanie cron szukając pliku w hierarchii katalogów
 */
function executeCronTask($module, $param) 
{
    if (!preg_match('~^[\w-]+$~D', $module) || !preg_match('~^[\w-]+(?:/[\w-]+)*$~D', $param)) {
        return false;
    }
    $adres = "/{$module}/{$param}.php";
    
    $paths = [
        ROOT_DIR . "sky/local" . $adres,
        ROOT_DIR . "sky/core" . $adres,
        ROOT_DIR . "tipi/local" . $adres,
        ROOT_DIR . "tipi/core" . $adres
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once($path);
            return true;
        }
    }
    
    return false;
}
