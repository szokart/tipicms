<?php

global $infosite, $parameters, $user, $sky;

$infosite['module'] = 'aiwebmaster';
$infosite['id_site'] = $infosite['id_site'] ?? 0;
$infosite['name_site'] = 'AI webmaster';
$action = $parameters[1] ?? null;
if (!in_array($action, ['generate', 'create', 'parents'], true)) {
    header('Location: ' . $sky['sky']['admin_url']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
$status = 200;
$payload = [];

if ($action === 'parents') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        $status = 405;
        $payload['error'] = 'Nieprawidłowa metoda żądania.';
    } else {
        $payload['parents'] = [];
        $rows = Db::select('root', null, 'id, nazwa, poziom', 'nazwa ASC');
        if ($rows === false) {
            $status = 500;
            $payload = ['error' => 'Nie udało się pobrać stron nadrzędnych.'];
        } else {
            while ($row = Db::fetch($rows)) {
                if (is_array($row) && (int) ($row['poziom'] ?? 0) < 4) {
                    $payload['parents'][] = ['id' => (int) $row['id'], 'name' => (string) $row['nazwa']];
                }
            }
        }
    }
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !keyform::validateKey($_POST)) {
    $status = 403;
    $payload['error'] = 'Nieprawidłowy token bezpieczeństwa.';
} elseif (Tipi::isAdminDemoAccess($user['access'] ?? '')) {
    $status = 403;
    $payload['error'] = 'Konto DEMO nie może wysyłać zapytań do AI.';
} elseif ($action === 'generate' && time() - (int) ($_SESSION['tipi_ai_last_request'] ?? 0) < 10) {
    $status = 429;
    $payload['error'] = 'Odczekaj 10 sekund przed następnym zapytaniem.';
} else {
    try {
        if ($action === 'generate') {
            $prompt = is_string($_POST['prompt'] ?? null) ? trim($_POST['prompt']) : '';
            $provider = is_string($_POST['provider'] ?? null) ? $_POST['provider'] : '';
            $_SESSION['tipi_ai_last_request'] = time();
            $payload['result'] = (new \Tipi\Admin\AiWebmaster())->generate($provider, $prompt);
            $token = bin2hex(random_bytes(16));
            $_SESSION['tipi_ai_generated'] = ['token' => $token, 'text' => $payload['result'], 'created_at' => time()];
            $payload['draft_token'] = $token;
        } else {
            $generated = $_SESSION['tipi_ai_generated'] ?? null;
            $token = is_string($_POST['draft_token'] ?? null) ? $_POST['draft_token'] : '';
            if (!is_array($generated) || !is_string($generated['token'] ?? null)
                || $token === '' || !hash_equals($generated['token'], $token)
                || time() - (int) ($generated['created_at'] ?? 0) > 1800) {
                throw new \RuntimeException('Propozycja wygasła. Wygeneruj ją ponownie przed utworzeniem treści.');
            }
            $title = is_string($_POST['title'] ?? null) ? $_POST['title'] : '';
            $target = is_string($_POST['target'] ?? null) ? $_POST['target'] : '';
            $parentId = max(0, (int) ($_POST['parent_id'] ?? 0));
            $created = (new \Tipi\Admin\AiContentCreator())->create(
                $target,
                $title,
                (string) ($generated['text'] ?? ''),
                $parentId
            );
            unset($_SESSION['tipi_ai_generated']);
            $status = 201;
            $payload['edit_url'] = $created['url'];
            $payload['kind'] = $target;
        }
    } catch (\RuntimeException $exception) {
        $status = 400;
        $payload['error'] = $exception->getMessage();
    } catch (\Throwable $exception) {
        if (class_exists('logger')) {
            logger::addEvent(3, __FILE__, __LINE__, 'AI webmaster create error: ' . $exception->getMessage());
        }
        $status = 500;
        $payload['error'] = 'Nie udało się utworzyć treści. Spróbuj ponownie.';
    }
}

http_response_code($status);
header('Cache-Control: no-store');
echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
exit;
