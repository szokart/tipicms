<?php
global $webhooks, $framework;

$items = is_object($webhooks) ? $webhooks->getHooks() : array();
$deliveries = is_object($webhooks) ? $webhooks->getDeliveries() : array();
$token = keyform::getKf();
$canEdit = !(class_exists('Tipi') && Tipi::isAdminDemoAccess($_SESSION['tipi_admin_access'] ?? null));
?>

<section class="content-header">
    <h1>Webhooks <small>zdarzenia, kolejka i retry</small></h1>
</section>

<section class="content">
    <div class="row">
        <div class="col-md-5">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Nowy webhook</h3>
                </div>
                <form method="post" action="<?php echo $framework->getUrla('save'); ?>">
                    <input type="hidden" name="keyform" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="box-body">
                        <div class="mb-3">
                            <label>Nazwa</label>
                            <input class="form-control" name="name" maxlength="120" required>
                        </div>
                        <div class="mb-3">
                            <label>Event</label>
                            <input class="form-control" name="event" value="content_builder.*" maxlength="120" required>
                            <p class="form-text">Obsługiwane: dokładny event, <code>*</code> albo prefix, np. <code>content_builder.*</code>.</p>
                        </div>
                        <div class="mb-3">
                            <label>URL</label>
                            <input class="form-control" name="url" type="url" maxlength="500" placeholder="https://example.com/webhook" required>
                        </div>
                        <div class="mb-3">
                            <label>Secret (opcjonalnie)</label>
                            <input class="form-control" name="secret" maxlength="191" autocomplete="off">
                            <p class="form-text">Jeżeli podany, wysyłany jest podpis <code>X-TIPI-Signature: sha256=...</code>.</p>
                        </div>
                        <div class="row">
                            <div class="col-sm-6">
                                <div class="mb-3">
                                    <label>Timeout</label>
                                    <input class="form-control" name="timeout_seconds" type="number" min="2" max="30" value="10">
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="mb-3">
                                    <label>Próby</label>
                                    <input class="form-control" name="max_attempts" type="number" min="1" max="10" value="5">
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label>Nagłówki JSON (opcjonalnie)</label>
                            <textarea class="form-control" name="headers_json" rows="3" placeholder='{"X-Source":"TIPIcms"}'></textarea>
                        </div>
                        <label><input type="checkbox" name="status" value="1" checked> Aktywny</label>
                    </div>
                    <div class="box-footer">
                        <button class="btn btn-primary" type="submit" <?php echo $canEdit ? '' : 'disabled'; ?>><i class="fa fa-save"></i> Zapisz webhook</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-md-7">
            <div class="box box-info">
                <div class="box-header with-border">
                    <h3 class="box-title">Endpointy</h3>
                </div>
                <div class="box-body table-responsive no-padding">
                    <table class="table table-striped table-bordered">
                        <thead><tr><th>Nazwa</th><th>Event</th><th>URL</th><th>Status</th><th>Akcje</th></tr></thead>
                        <tbody>
                        <?php if (empty($items)): ?>
                            <tr><td colspan="5" class="text-muted">Brak webhooków.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars((string) $item['name'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                <td><code><?php echo htmlspecialchars((string) $item['event'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                                <td><small><?php echo htmlspecialchars((string) $item['url'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                                <td><?php echo ((int) $item['status'] === 1) ? '<span class="label label-success">aktywny</span>' : '<span class="label label-default">wyłączony</span>'; ?></td>
                                <td>
                                    <form method="post" action="<?php echo $framework->getUrla('delete/' . (int) $item['id']); ?>" style="display:inline" onsubmit="return confirm('Usunąć webhook?');">
                                        <input type="hidden" name="keyform" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                                        <button class="btn btn-danger btn-sm tipi-btn-xs" <?php echo $canEdit ? '' : 'disabled'; ?>><i class="fa fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="box box-default">
        <div class="box-header with-border">
            <h3 class="box-title">Ostatnie dostawy</h3>
            <div class="box-tools">
                <form method="post" action="<?php echo $framework->getUrla('process'); ?>" style="display:inline">
                    <input type="hidden" name="keyform" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                    <button class="btn btn-outline-secondary btn-sm" <?php echo $canEdit ? '' : 'disabled'; ?>><i class="fa fa-refresh"></i> Przetwórz kolejkę</button>
                </form>
            </div>
        </div>
        <div class="box-body table-responsive no-padding">
            <table class="table table-striped table-bordered">
                <thead><tr><th>ID</th><th>Webhook</th><th>Event</th><th>Status</th><th>Próby</th><th>HTTP</th><th>Ostatni błąd</th><th>Utworzono</th><th>Akcje</th></tr></thead>
                <tbody>
                <?php if (empty($deliveries)): ?>
                    <tr><td colspan="9" class="text-muted">Brak dostaw.</td></tr>
                <?php endif; ?>
                <?php foreach ($deliveries as $delivery): ?>
                    <tr>
                        <td><?php echo (int) $delivery['id']; ?></td>
                        <td><?php echo htmlspecialchars((string) ($delivery['webhook_name'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><code><?php echo htmlspecialchars((string) $delivery['event'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td><span class="label label-<?php echo $delivery['status'] === 'sent' ? 'success' : ($delivery['status'] === 'failed' ? 'danger' : 'warning'); ?>"><?php echo htmlspecialchars((string) $delivery['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td><?php echo (int) $delivery['attempts']; ?></td>
                        <td><?php echo $delivery['last_http_code'] !== null ? (int) $delivery['last_http_code'] : '-'; ?></td>
                        <td><small><?php echo htmlspecialchars((string) ($delivery['last_error'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></small></td>
                        <td><small><?php echo htmlspecialchars((string) $delivery['created_at'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                        <td>
                            <form method="post" action="<?php echo $framework->getUrla('retry/' . (int) $delivery['id']); ?>" style="display:inline">
                                <input type="hidden" name="keyform" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                                <button class="btn btn-warning btn-sm tipi-btn-xs" <?php echo $canEdit ? '' : 'disabled'; ?>><i class="fa fa-repeat"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
