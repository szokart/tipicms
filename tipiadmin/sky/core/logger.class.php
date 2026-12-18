<?php
class logger
{
    public static function addEvent($type, $file, $line, $errorMessage = '')
    {
        global $sky;

        $dateFormat = isset($sky['logger']['datetime_format']) ? $sky['logger']['datetime_format'] : 'd.m.Y H:i';
        $date = date($dateFormat);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $userAgent = isset($_SERVER['HTTP_USER_AGENT'])
               ? strtolower($_SERVER['HTTP_USER_AGENT'])
               : '';

        $log = "$type||$file||$line||$date||$ip||$userAgent||$errorMessage|=|";

        $logsDir = isset($sky['logger']['logs_dir']) ? $sky['logger']['logs_dir'] : 'sky/logs';
        $primaryLog = '../'.$logsDir.'/logs_admin.log';
        $fallbackLog = '../logs/logs.log';

        $primaryDir = dirname($primaryLog);
        if (!is_dir($primaryDir)) {
            @mkdir($primaryDir, 0755, true);
        }

        $saved = @file_put_contents($primaryLog, $log.PHP_EOL, FILE_APPEND | LOCK_EX);
        if ($saved === false) {
            @file_put_contents($fallbackLog, $log.PHP_EOL, FILE_APPEND | LOCK_EX);
            error_log('TIPIadmin Logger fallback: '.$log);
        }
    }
}
