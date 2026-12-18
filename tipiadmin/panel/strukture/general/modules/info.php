<?php
global $parameters, $moduleManager, $framework;

$moduleName = strtolower(trim((string) ($parameters[2] ?? '')));
if ($moduleName === '' || preg_match('/^[a-z][a-z0-9_]*$/', $moduleName) !== 1) {
    Framework::Redirect('');
    exit;
}

if (!is_object($moduleManager) || !method_exists($moduleManager, 'getModuleInfo')) {
    tipi::setMsg('Menedzer modulow nie jest dostepny.', 0);
    Framework::Redirect('');
    exit;
}

$moduleInfo = $moduleManager->getModuleInfo($moduleName);
if (!$moduleInfo) {
    tipi::setMsg('Nie znaleziono informacji o module', 0);
    Framework::Redirect('');
    exit;
}

$isInstalled = $moduleManager->isModuleInstalled($moduleName);
$isActive = $moduleManager->isModuleActive($moduleName);
$isNativeModule = method_exists($moduleManager, 'isNativeModule') && $moduleManager->isNativeModule($moduleName);
require_once __DIR__ . '/_action.php';
?>

<section class="content-header">
    <h1>
        Informacje o module
        <small><?php echo htmlspecialchars($moduleInfo['module_info']['display_name'] ?? $moduleName); ?></small>
    </h1>
    <ol class="breadcrumb">
        <li><a href="<?php echo $framework->getUrla(''); ?>"><i class="fa fa-cubes"></i> Moduły</a></li>
        <li class="active">Informacje</li>
    </ol>
</section>

<section class="content">
    <div class="row">
        <!-- Podstawowe informacje -->
        <div class="col-md-8">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Szczegóły modułu</h3>
                </div>
                <div class="box-body">
                    <table class="table table-bordered">
                        <tr>
                            <th width="200">Nazwa wyświetlana:</th>
                            <td><?php echo htmlspecialchars($moduleInfo['module_info']['display_name'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <th>Nazwa systemu:</th>
                            <td><code><?php echo htmlspecialchars($moduleInfo['module_info']['name'] ?? $moduleName); ?></code></td>
                        </tr>
                        <tr>
                            <th>Opis:</th>
                            <td><?php echo htmlspecialchars($moduleInfo['module_info']['description'] ?? 'Brak opisu'); ?></td>
                        </tr>
                        <tr>
                            <th>Wersja:</th>
                            <td><?php echo htmlspecialchars($moduleInfo['module_info']['version'] ?? '1.0.0'); ?></td>
                        </tr>
                        <tr>
                            <th>Autor:</th>
                            <td><?php echo htmlspecialchars($moduleInfo['module_info']['author'] ?? 'Nieznany'); ?></td>
                        </tr>
                        <tr>
                            <th>Kategoria:</th>
                            <td><?php echo htmlspecialchars($moduleInfo['module_info']['category'] ?? 'Ogólne'); ?></td>
                        </tr>
                        <tr>
                            <th>Licencja:</th>
                            <td><?php echo htmlspecialchars($moduleInfo['module_info']['license'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <th>Data utworzenia:</th>
                            <td><?php echo htmlspecialchars($moduleInfo['module_info']['created'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <th>Status:</th>
                            <td>
                                <?php if ($isInstalled): ?>
                                    <?php if ($isActive): ?>
                                        <span class="label label-success">Zainstalowany i aktywny</span>
                                    <?php else: ?>
                                        <span class="label label-warning">Zainstalowany, nieaktywny</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="label label-default">Niezainstalowany</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Funkcje modułu -->
            <?php if (isset($moduleInfo['module_features']) && !empty($moduleInfo['module_features'])): ?>
            <div class="box box-info">
                <div class="box-header with-border">
                    <h3 class="box-title">Funkcje modułu</h3>
                </div>
                <div class="box-body">
                    <ul>
                        <?php foreach ($moduleInfo['module_features'] as $feature): ?>
                            <li><?php echo htmlspecialchars($feature); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <?php endif; ?>

            <!-- Struktura bazy danych -->
            <?php if (isset($moduleInfo['database_tables']) && !empty($moduleInfo['database_tables'])): ?>
            <div class="box box-warning">
                <div class="box-header with-border">
                    <h3 class="box-title">Tabele bazy danych</h3>
                </div>
                <div class="box-body">
                    <?php foreach ($moduleInfo['database_tables'] as $tableName => $tableInfo): ?>
                        <h5><code><?php echo htmlspecialchars($tableName); ?></code></h5>
                        <p class="text-muted"><?php echo htmlspecialchars($tableInfo['description'] ?? ''); ?></p>
                        
                        <?php if (isset($tableInfo['fields']) && !empty($tableInfo['fields'])): ?>
                            <div class="table-responsive" style="margin-bottom: 20px;">
                                <table class="table table-condensed table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Pole</th>
                                            <th>Opis</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($tableInfo['fields'] as $fieldName => $fieldDesc): ?>
                                            <tr>
                                                <td><code><?php echo htmlspecialchars($fieldName); ?></code></td>
                                                <td><?php echo htmlspecialchars($fieldDesc); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Panel akcji -->
        <div class="col-md-4">
            <div class="box box-solid">
                <div class="box-header with-border">
                    <h3 class="box-title">Akcje</h3>
                </div>
                <div class="box-body">
                    <?php if (!$isInstalled): ?>
                        <?php echo tipi_module_action_form($framework->getUrla('install/' . $moduleName), 'Zainstaluj moduł', 'btn btn-primary btn-block btn-lg', 'fa-download', 'Czy chcesz zainstalować ten moduł?'); ?>
                    <?php else: ?>
                        <?php echo tipi_module_action_form($framework->getUrla('update/' . $moduleName), 'Aktualizuj moduł', 'btn btn-primary btn-block', 'fa-refresh', 'Czy uruchomić aktualizację modułu (migracje bazy)?'); ?>

                        <?php if (!$isNativeModule && method_exists($moduleManager, 'repairModule')): ?>
                        <?php echo tipi_module_action_form($framework->getUrla('repair/' . $moduleName), 'Napraw instalacje', 'btn btn-default btn-block', 'fa-wrench', 'Uruchomic ponownie instalator modulu (tabele, menu, cron)?'); ?>
                        <?php endif; ?>

                        <?php if ($isActive): ?>
                            <?php echo tipi_module_action_form($framework->getUrla('deactivate/' . $moduleName), 'Deaktywuj', 'btn btn-warning btn-block', 'fa-pause', 'Czy chcesz deaktywować ten moduł?'); ?>
                        <?php else: ?>
                            <?php echo tipi_module_action_form($framework->getUrla('activate/' . $moduleName), 'Aktywuj', 'btn btn-success btn-block', 'fa-play'); ?>
                        <?php endif; ?>
                        
                        <?php if (!$isNativeModule): ?>
                        <div class="btn-group btn-block" style="margin-top: 10px;">
                            <button type="button" class="btn btn-danger btn-block dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fa fa-trash"></i> Odinstaluj <span class="caret"></span>
                            </button>
                            <ul class="dropdown-menu btn-block" role="menu" style="width: 100%;">
                                <li>
                                    <?php echo tipi_module_action_form($framework->getUrla('uninstall/' . $moduleName), 'Odinstaluj (zachowaj dane)', 'dropdown-item', 'fa-check', 'Czy na pewno chcesz odinstalować ten moduł? (dane zostaną zachowane)'); ?>
                                </li>
                                <li>
                                    <?php echo tipi_module_action_form($framework->getUrla('uninstall/' . $moduleName . '/data'), 'Odinstaluj + usuń dane', 'dropdown-item', 'fa-check', 'UWAGA! Czy na pewno chcesz odinstalować ten moduł wraz z USUNIĘCIEM WSZYSTKICH DANYCH? Ta operacja jest nieodwracalna!'); ?>
                                </li>
                            </ul>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info" style="margin-top: 10px;" role="status">
                            <i class="fa fa-lock"></i> Moduł natywny TIPIcms — odinstalowanie z panelu jest zablokowane.
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <a href="<?php echo $framework->getUrla(''); ?>" class="btn btn-outline-secondary btn-block" style="margin-top: 10px;">
                        <i class="fa fa-arrow-left"></i> Powrót do listy
                    </a>
                </div>
            </div>

            <!-- Wymagania systemu -->
            <div class="box box-default">
                <div class="box-header with-border">
                    <h3 class="box-title">Wymagania systemu</h3>
                </div>
                <div class="box-body">
                    <table class="table table-condensed">
                        <tr>
                            <th>Min. PHP:</th>
                            <td>
                                <?php 
                                $minPhp = $moduleInfo['module_info']['php_version'] ?? '7.4.0';
                                $currentPhp = PHP_VERSION;
                                $phpOk = version_compare($currentPhp, $minPhp, '>=');
                                ?>
                                <?php echo htmlspecialchars($minPhp); ?>
                                <?php if ($phpOk): ?>
                                    <i class="fa fa-check text-green"></i>
                                <?php else: ?>
                                    <i class="fa fa-times text-red"></i>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Min. TIPIcms:</th>
                            <td>
                                <?php echo htmlspecialchars($moduleInfo['module_info']['min_tipi_version'] ?? '2.0.0'); ?>
                                <i class="fa fa-check text-green"></i>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- URL-e modułu -->
            <?php if (isset($moduleInfo['frontend_urls']) || isset($moduleInfo['admin_urls'])): ?>
            <div class="box box-default">
                <div class="box-header with-border">
                    <h3 class="box-title">URL-e modułu</h3>
                </div>
                <div class="box-body">
                    <?php if (isset($moduleInfo['frontend_urls'])): ?>
                        <h5>Frontend:</h5>
                        <ul class="list-unstyled">
                            <?php foreach ($moduleInfo['frontend_urls'] as $url => $desc): ?>
                                <li><small><code><?php echo htmlspecialchars($url); ?></code> - <?php echo htmlspecialchars($desc); ?></small></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    
                    <?php if (isset($moduleInfo['admin_urls'])): ?>
                        <h5>Admin:</h5>
                        <ul class="list-unstyled">
                            <?php foreach ($moduleInfo['admin_urls'] as $url => $desc): ?>
                                <li><small><code><?php echo htmlspecialchars($url); ?></code> - <?php echo htmlspecialchars($desc); ?></small></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>
