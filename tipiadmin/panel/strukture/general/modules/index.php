<?php
global $availableModules, $installedModules, $moduleManager, $framework;

// Sprawdź czy zmienne są dostępne i zainicjalizuj je jeśli nie
if (!isset($availableModules) || !is_array($availableModules)) {
    // Spróbuj załadować dane z menedżera modułów
    if (isset($moduleManager) && is_object($moduleManager)) {
        try {
            $availableModules = $moduleManager->scanAvailableModules();
        } catch (Exception $e) {
            $availableModules = [];
            echo '<div class="alert alert-warning">Ostrzeżenie: Nie można załadować listy dostępnych modułów: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    } else {
        $availableModules = [];
        echo '<div class="alert alert-warning">Ostrzeżenie: Menedżer modułów nie jest dostępny</div>';
    }
}

if (!isset($installedModules) || !is_array($installedModules)) {
    // Spróbuj załadować dane z menedżera modułów
    if (isset($moduleManager) && is_object($moduleManager)) {
        try {
            $installedModules = $moduleManager->getInstalledModules();
        } catch (Exception $e) {
            $installedModules = [];
            echo '<div class="alert alert-warning">Ostrzeżenie: Nie można załadować listy zainstalowanych modułów: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    } else {
        $installedModules = [];
        echo '<div class="alert alert-warning">Ostrzeżenie: Menedżer modułów nie jest dostępny</div>';
    }
}

if (!isset($framework)) {
    echo '<div class="alert alert-danger">Błąd: Brak obiektu framework</div>';
    return;
}
require_once __DIR__ . '/_action.php';
?>

<section class="content-header">
    <h1>Menadżer Modułów <small>zarządzanie modułami TIPIcms</small></h1>
</section>

<section class="content">
    <!-- Zainstalowane moduły -->
    <div class="row">
        <div class="col-md-12">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Zainstalowane moduły</h3>
                </div>
                <div class="box-body">
                    <?php if (!empty($installedModules)): ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Nazwa</th>
                                        <th>Wersja</th>
                                        <th>Status</th>
                                        <th>Data instalacji</th>
                                        <th>Akcje</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($installedModules as $module): ?>
                                        <?php
                                        $isNativeModule = isset($moduleManager)
                                            && is_object($moduleManager)
                                            && method_exists($moduleManager, 'isNativeModule')
                                            && $moduleManager->isNativeModule((string) ($module['name'] ?? ''));
                                        $displayName = trim((string) ($module['display_name'] ?? ''));
                                        if ($displayName === '') {
                                            $displayName = (string) ($module['name'] ?? 'Moduł');
                                            if ($displayName === 'login') {
                                                $displayName = 'Logowanie';
                                            }
                                        }
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($module['name']); ?></small>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($module['version']); ?>
                                                <?php
                                                $availableVersion = $moduleManager->availableUpdate((string) $module['name'], (string) $module['version']);
                                                if ($availableVersion !== null): ?>
                                                    <br><span class="label label-warning">Dostępna aktualizacja <?php echo htmlspecialchars($availableVersion, ENT_QUOTES, 'UTF-8'); ?></span>
                                                <?php endif; ?>
                                                <?php foreach ($moduleManager->moduleProblems((string) $module['name']) as $problem): ?>
                                                    <br><small class="text-danger"><?php echo htmlspecialchars($problem, ENT_QUOTES, 'UTF-8'); ?></small>
                                                <?php endforeach; ?>
                                            </td>
                                            <td>
                                                <?php if ($module['status'] === 'active'): ?>
                                                    <span class="label label-success">Aktywny</span>
                                                <?php else: ?>
                                                    <span class="label label-warning">Nieaktywny</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('d.m.Y H:i', strtotime($module['install_date'])); ?></td>
                                            <td>
                                                <?php if ($module['status'] === 'active'): ?>
                                                    <?php echo tipi_module_action_form($framework->getUrla('deactivate/' . $module['name']), 'Deaktywuj', 'btn btn-warning btn-sm tipi-btn-xs', 'fa-pause', 'Czy na pewno chcesz deaktywować ten moduł?'); ?>
                                                <?php else: ?>
                                                    <?php echo tipi_module_action_form($framework->getUrla('activate/' . $module['name']), 'Aktywuj', 'btn btn-success btn-sm tipi-btn-xs', 'fa-play'); ?>
                                                <?php endif; ?>
                                                
                                                <a href="<?php echo $framework->getUrla('info/' . $module['name']); ?>" 
                                                   class="btn btn-info btn-sm tipi-btn-xs">
                                                    <i class="fa fa-info"></i> Info
                                                </a>

                                                <?php echo tipi_module_action_form($framework->getUrla('update/' . $module['name']), 'Aktualizuj', 'btn btn-primary btn-sm tipi-btn-xs', 'fa-refresh', 'Czy uruchomić aktualizację modułu (migracje bazy)?'); ?>
                                                
                                                <?php if (!$isNativeModule && method_exists($moduleManager, 'repairModule')): ?>
                                                <?php echo tipi_module_action_form($framework->getUrla('repair/' . $module['name']), 'Napraw', 'btn btn-default btn-sm tipi-btn-xs', 'fa-wrench', 'Uruchomic ponownie instalator modulu (tabele, menu, cron)?'); ?>
                                                <?php endif; ?>

                                                <?php if (!$isNativeModule): ?>
                                                <div class="btn-group">
                                                    <button type="button" class="btn btn-danger btn-sm tipi-btn-xs dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                                        <i class="fa fa-trash"></i> Odinstaluj <span class="caret"></span>
                                                    </button>
                                                    <ul class="dropdown-menu" role="menu">
                                                        <li>
                                                            <?php echo tipi_module_action_form($framework->getUrla('uninstall/' . $module['name']), 'Odinstaluj (zachowaj dane)', 'dropdown-item', 'fa-check', 'Czy na pewno chcesz odinstalować ten moduł? (dane zostaną zachowane)'); ?>
                                                        </li>
                                                        <li>
                                                            <?php echo tipi_module_action_form($framework->getUrla('uninstall/' . $module['name'] . '/data'), 'Odinstaluj + usuń dane', 'dropdown-item', 'fa-check', 'UWAGA! Czy na pewno chcesz odinstalować ten moduł wraz z USUNIĘCIEM WSZYSTKICH DANYCH? Ta operacja jest nieodwracalna!'); ?>
                                                        </li>
                                                    </ul>
                                                </div>
                                                <?php else: ?>
                                                    <button type="button"
                                                            class="btn btn-secondary btn-sm tipi-btn-xs"
                                                            disabled
                                                            aria-disabled="true"
                                                            title="Moduły natywne TIPIcms nie mogą być odinstalowane z panelu">
                                                        <i class="fa fa-lock"></i> Odinstalowanie zablokowane
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Brak zainstalowanych modułów.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Dostępne moduły -->
    <div class="row">
        <div class="col-md-12">
            <div class="box box-info">
                <div class="box-header with-border">
                    <h3 class="box-title">Dostępne moduły</h3>
                </div>
                <div class="box-body">
                    <?php if (!empty($availableModules)): ?>
                        <div class="row">
                            <?php foreach ($availableModules as $moduleName => $moduleInfo): ?>
                                <?php $problems = $moduleInfo['installed'] ? [] : $moduleManager->moduleProblems((string) $moduleName); ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="box box-widget widget-user-2">
                                        <div class="widget-user-header <?php echo $moduleInfo['installed'] ? 'bg-green' : 'bg-blue'; ?>">
                                            <h3 class="widget-user-username">
                                                <?php echo htmlspecialchars($moduleInfo['display_name'] ?? $moduleName); ?>
                                            </h3>
                                            <h5 class="widget-user-desc">
                                                v<?php echo htmlspecialchars($moduleInfo['version'] ?? '1.0.0'); ?>
                                                <?php if ($moduleInfo['installed']): ?>
                                                    <span class="label label-success">Zainstalowany</span>
                                                <?php endif; ?>
                                            </h5>
                                        </div>
                                        <div class="box-footer no-padding">
                                            <ul class="nav nav-stacked">
                                                <li>
                                                    <div style="padding: 10px;">
                                                        <small class="text-muted">
                                                            <?php echo htmlspecialchars($moduleInfo['description'] ?? 'Brak opisu'); ?>
                                                        </small>
                                                    </div>
                                                </li>
                                                <?php if (isset($moduleInfo['author'])): ?>
                                                <li>
                                                    <div style="padding: 5px 10px;">
                                                        <i class="fa fa-user"></i> <?php echo htmlspecialchars($moduleInfo['author']); ?>
                                                    </div>
                                                </li>
                                                <?php endif; ?>
                                                <li>
                                                    <div style="padding: 5px 10px;">
                                                        <?php if (!$moduleInfo['installed']): ?>
                                                            <?php foreach ($problems as $problem): ?>
                                                                <small class="text-danger d-block"><?php echo htmlspecialchars($problem, ENT_QUOTES, 'UTF-8'); ?></small>
                                                            <?php endforeach; ?>
                                                            <?php if ($problems === []): ?>
                                                            <?php echo tipi_module_action_form($framework->getUrla('install/' . $moduleName), 'Zainstaluj', 'btn btn-primary btn-sm', 'fa-download', 'Czy chcesz zainstalować moduł ' . ($moduleInfo['display_name'] ?? $moduleName) . '?'); ?>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <?php if ($moduleInfo['active']): ?>
                                                                <span class="text-success">
                                                                    <i class="fa fa-check-circle"></i> Aktywny
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="text-warning">
                                                                    <i class="fa fa-pause-circle"></i> Nieaktywny
                                                                </span>
                                                            <?php endif; ?>

                                                            <?php echo tipi_module_action_form($framework->getUrla('update/' . $moduleName), 'Aktualizuj', 'btn btn-primary btn-sm', 'fa-refresh', 'Czy uruchomić aktualizację modułu (migracje bazy)?', 'margin-left: 8px;'); ?>
                                                        <?php endif; ?>
                                                        
                                                        <a href="<?php echo $framework->getUrla('info/' . $moduleName); ?>" 
                                                           class="btn btn-info btn-sm float-end">
                                                            <i class="fa fa-info-circle"></i> Szczegóły
                                                        </a>
                                                    </div>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Brak dostępnych modułów do zainstalowania.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Informacje systemowe -->
    <div class="row">
        <div class="col-md-12">
            <div class="box box-default collapsed-box">
                <div class="box-header with-border">
                    <h3 class="box-title">Informacje systemowe</h3>
                    <div class="box-tools float-end">
                        <button type="button" class="btn btn-box-tool" data-widget="collapse">
                            <i class="fa fa-plus"></i>
                        </button>
                    </div>
                </div>
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Wersja PHP:</strong> <?php echo PHP_VERSION; ?><br>
                            <strong>TIPIcms:</strong> <?php echo htmlspecialchars(defined('TIPI_VERSION') ? TIPI_VERSION : '3.1.0', ENT_QUOTES, 'UTF-8'); ?><br>
                            <strong>Ścieżka modułów:</strong> tipiadmin/tipi/local/
                        </div>
                        <div class="col-md-6">
                            <strong>Zainstalowane moduły:</strong> <?php echo count($installedModules); ?><br>
                            <strong>Dostępne moduły:</strong> <?php echo count($availableModules); ?><br>
                            <strong>Aktywne moduły:</strong> <?php echo count(array_filter($installedModules, function($m) { return $m['status'] === 'active'; })); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
