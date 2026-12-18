<?php
class logger
{
    public static function addEvent($type, $file, $line, $errorMessage = '')
    {
        global $sky;

        // Zabezpieczenie przed brakiem konfiguracji
        $dateFormat = isset($sky['logger']['datetime_format']) ? $sky['logger']['datetime_format'] : 'd.m.Y H:i';
        $date = date($dateFormat);
        
        $ip = '';
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            if(isset($_SERVER['REMOTE_ADDR'])){
                $ip = $_SERVER['REMOTE_ADDR'];
            }
        }

        $userAgent = isset($_SERVER['HTTP_USER_AGENT'])
               ? strtolower($_SERVER['HTTP_USER_AGENT'])
               : '';

        $log = "$type||$file||$line||$date||$ip||$userAgent||$errorMessage|=|";
        
        // Określ ścieżkę do głównego katalogu
        $rootDir = dirname(dirname(dirname(__FILE__))) . '/';
        
        // Katalog logs w głównym katalogu systemu  
        $logDir = $rootDir . 'logs';
        $logFile = $logDir . '/logs.log';
        
        // Utwórz katalog logs jeśli nie istnieje
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        
        // Zapisz log
        $result = @file_put_contents($logFile, $log . PHP_EOL, FILE_APPEND | LOCK_EX);
        
        // Fallback - jeśli nie można zapisać do pliku logs/logs.log, użyj error_log
        if ($result === false) {
            error_log("TIPIcms Logger (fallback): $log");
        }
    }
}
