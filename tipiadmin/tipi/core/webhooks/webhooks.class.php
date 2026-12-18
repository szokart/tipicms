<?php

class Webhooks
{
    public function __construct()
    {
        $path = dirname(__DIR__, 4) . '/sky/core/webhooks.php';
        if (!class_exists('TipiWebhooks', false) && is_file($path)) {
            require_once $path;
        }
    }

    public function getHooks(): array
    {
        return class_exists('TipiWebhooks', false) ? TipiWebhooks::listHooks() : array();
    }

    public function getDeliveries(): array
    {
        return class_exists('TipiWebhooks', false) ? TipiWebhooks::listDeliveries(50) : array();
    }

    public function Save(): void
    {
        global $framework;

        if (!$this->canMutate()) {
            framework::Redirect($framework->getUrla(''));
        }

        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $event = trim((string) ($_POST['event'] ?? '*'));
        $url = trim((string) ($_POST['url'] ?? ''));
        $secret = trim((string) ($_POST['secret'] ?? ''));
        $headers = trim((string) ($_POST['headers_json'] ?? ''));
        $timeout = max(2, min(30, (int) ($_POST['timeout_seconds'] ?? 10)));
        $attempts = max(1, min(10, (int) ($_POST['max_attempts'] ?? 5)));
        $status = isset($_POST['status']) ? 1 : 0;

        if ($name === '' || $url === '' || !$this->urlLooksSafe($url)) {
            tipi::setMsg('Podaj nazwę i poprawny URL webhooka (http/https).', 0);
            framework::Redirect($framework->getUrla(''));
        }

        if ($headers !== '') {
            $decoded = json_decode($headers, true);
            if (!is_array($decoded)) {
                tipi::setMsg('Nagłówki muszą być poprawnym JSON-em obiektu, np. {"X-Source":"TIPIcms"}.', 0);
                framework::Redirect($framework->getUrla(''));
            }
        }

        $data = array(
            'name' => substr($name, 0, 120),
            'event' => substr(preg_replace('/[^a-zA-Z0-9_.:*:-]/', '', $event) ?: '*', 0, 120),
            'url' => substr($url, 0, 500),
            'secret' => $secret !== '' ? substr($secret, 0, 191) : null,
            'headers_json' => $headers !== '' ? $headers : null,
            'status' => $status,
            'timeout_seconds' => $timeout,
            'max_attempts' => $attempts,
        );

        $ok = $id > 0
            ? Db::update('cms_webhooks', $data, array('id' => $id)) !== false
            : Db::insert('cms_webhooks', $data) !== false;

        tipi::setMsg($ok ? 'Webhook zapisany.' : 'Nie udało się zapisać webhooka.', $ok ? 1 : 0);
        framework::Redirect($framework->getUrla(''));
    }

    public function Delete(int $id): void
    {
        global $framework;

        if (!$this->canMutate() || $id <= 0) {
            framework::Redirect($framework->getUrla(''));
        }

        $ok = Db::delete('cms_webhooks', array('id' => $id)) !== false;
        tipi::setMsg($ok ? 'Webhook usunięty.' : 'Nie udało się usunąć webhooka.', $ok ? 1 : 0);
        framework::Redirect($framework->getUrla(''));
    }

    public function Retry(int $id): void
    {
        global $framework;

        if (!$this->canMutate() || $id <= 0) {
            framework::Redirect($framework->getUrla(''));
        }

        $ok = Db::update('cms_webhook_deliveries', array(
            'status' => 'queued',
            'next_attempt_at' => date('Y-m-d H:i:s'),
            'last_error' => null,
        ), array('id' => $id)) !== false;

        tipi::setMsg($ok ? 'Dostawa wróciła do kolejki.' : 'Nie udało się wznowić dostawy.', $ok ? 1 : 0);
        framework::Redirect($framework->getUrla(''));
    }

    public function ProcessQueue(): void
    {
        global $framework;

        if (!$this->canMutate()) {
            framework::Redirect($framework->getUrla(''));
        }

        $stats = class_exists('TipiWebhooks', false) ? TipiWebhooks::processQueue(20) : array('processed' => 0);
        tipi::setMsg('Kolejka webhooków: ' . json_encode($stats, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        framework::Redirect($framework->getUrla(''));
    }

    private function canMutate(): bool
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST' || !keyform::validateKey($_POST)) {
            tipi::setMsg('Nieprawidłowy token bezpieczeństwa.', 0);
            return false;
        }

        if (class_exists('Tipi') && Tipi::isAdminDemoAccess($_SESSION['tipi_admin_access'] ?? null)) {
            tipi::setMsg('Konto DEMO nie może modyfikować webhooków.', 0);
            return false;
        }

        return true;
    }

    private function urlLooksSafe(string $url): bool
    {
        $parts = parse_url($url);
        return is_array($parts) && in_array($parts['scheme'] ?? '', array('http', 'https'), true) && !empty($parts['host']);
    }
}
