<?php
global $infosite;
global $index;

$unsubscribe = $_GET['newsletter_unsubscribe_token'] ?? null;
$oneClick = is_string($unsubscribe) && $unsubscribe !== ''
    && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && ($_POST['List-Unsubscribe'] ?? '') === 'One-Click';

if (isset($_GET['newsletter_confirm_token']) || isset($unsubscribe)) {
    require_once __DIR__ . '/../newsletter/newsletter.class.php';
    (new Newsletter())->handlePublicActions();
    if ($oneClick) {
        http_response_code(200);
        exit;
    }
}

$Observer = new Observers();
