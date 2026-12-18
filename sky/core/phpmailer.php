<?php

/**
 * Zgodność ze starym kodem: globalne klasy PHPMailer, SMTP i phpmailerException
 * wskazują na aktualną bibliotekę phpmailer/phpmailer z Composera.
 *
 * Do 3.5.0 w tym pliku leżała kopia PHPMailer 6.0.2 ze znanymi podatnościami.
 */

if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
    $tipiVendorAutoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
    if (is_file($tipiVendorAutoload)) {
        require_once $tipiVendorAutoload;
    }
}

if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
    throw new \RuntimeException('Brak phpmailer/phpmailer w vendor/. Uruchom: composer install');
}

foreach (
    [
        'PHPMailer' => \PHPMailer\PHPMailer\PHPMailer::class,
        'SMTP' => \PHPMailer\PHPMailer\SMTP::class,
        'phpmailerException' => \PHPMailer\PHPMailer\Exception::class,
    ] as $tipiAlias => $tipiClass
) {
    if (!class_exists($tipiAlias, false)) {
        class_alias($tipiClass, $tipiAlias);
    }
}
unset($tipiAlias, $tipiClass, $tipiVendorAutoload);
