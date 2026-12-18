<?php
    // Bezpieczne dane systemowe
    $today = date('d-m-Y');
    $now = date('H:i');
    $phpVersion = PHP_VERSION;
    $tipiVersion = defined('TIPI_VERSION') ? TIPI_VERSION : '2.2.1';
  $isDemoAccess = class_exists('Tipi') && Tipi::isAdminDemoAccess($_SESSION['tipi_admin_access'] ?? null);
  $cacheDriver = 'niedostepny';
  $cacheConfiguredDriver = 'niedostepny';
  $cachePrefix = 'niedostepny';
  $cacheUsesFallback = false;
  $cacheStorageScope = array('file' => false, 'apcu' => false, 'redis' => false);
  $cacheRuntimeScope = array();
  try {
    if (class_exists('CacheManager') && method_exists('CacheManager', 'status')) {
      $cacheStatus = CacheManager::status();
      $cacheDriver = (string) ($cacheStatus['active_driver'] ?? 'niedostepny');
      $cacheConfiguredDriver = (string) ($cacheStatus['configured_driver'] ?? $cacheDriver);
      $cachePrefix = (string) ($cacheStatus['cache_prefix'] ?? $cachePrefix);
      $cacheUsesFallback = !empty($cacheStatus['uses_fallback']);
      $cacheStorageScope = is_array($cacheStatus['clear_scope']['storage'] ?? null)
        ? $cacheStatus['clear_scope']['storage']
        : $cacheStorageScope;
      $cacheRuntimeScope = is_array($cacheStatus['clear_scope']['runtime_available'] ?? null)
        ? $cacheStatus['clear_scope']['runtime_available']
        : array();
    } else {
      $cacheDriver = get_class(\Tipi\Cache::driver());
      $cacheConfiguredDriver = $cacheDriver;
    }
  } catch (Throwable $e) {
    $cacheDriver = 'blad inicjalizacji';
    $cacheConfiguredDriver = 'blad inicjalizacji';
  }

    // Zainstalowane moduły TIPI
    $modulesCount = '—';
    $modulesPreview = '';
    try {
      $installedModules = [];
      $resultModules = Db::select('tipi_modules', '', '*', 'display_name ASC, name ASC');
      while ($row = Db::fetch($resultModules)) {
        $installedModules[] = $row;
      }
      Db::close();

      $modulesCount = count($installedModules);

      if ($installedModules !== []) {
        $moduleNames = array_map(static function (array $module): string {
          $displayName = trim((string) ($module['display_name'] ?? ''));
          return $displayName !== '' ? $displayName : (string) ($module['name'] ?? '');
        }, $installedModules);

        $moduleNames = array_values(array_filter($moduleNames, static fn(string $name): bool => $name !== ''));
        $previewNames = array_slice($moduleNames, 0, 3);
        $modulesPreview = implode(', ', $previewNames);
        if (count($moduleNames) > 3) {
          $modulesPreview .= ' +' . (count($moduleNames) - 3);
        }
      }
    } catch (Exception $e) {
      $modulesCount = 'brak danych';
      $modulesPreview = '';
    }

    // Najbliższe wydarzenia (kalendarz)
    $upcoming = [];
    try {
        $resKal = Db::select('kalendarz', array('kiedy' => array('operator' => '>=', 'value' => date('Y-m-d'))), '*', 'kiedy ASC, godz ASC', '0,5');
        while ($row = Db::fetch($resKal)) {
            $upcoming[] = $row;
        }
        Db::close();
    } catch (Exception $e) {
        $upcoming = [];
    }
    ?>

    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
        Dashboard
        <small>Panel kontroli</small>
      </h1>
    </section>

    <!-- Main content -->
    <section class="content">
      <!-- Small boxes (Stat box) -->
      <div class="row">
        <div class="col-lg-3 col-6">
          <div class="small-box bg-aqua">
            <div class="inner">
              <h3><?php echo $today; ?></h3>
              <p>dziś · <?php echo $now; ?></p>
            </div>
            <div class="icon">
              <i class="fa fa-calendar" aria-hidden="true"></i>
            </div>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box bg-green">
            <div class="inner">
              <h3><?php echo htmlspecialchars($tipiVersion); ?></h3>
              <p>Wersja TIPI</p>
            </div>
            <div class="icon">
              <i class="fa fa-tag" aria-hidden="true"></i>
            </div>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box bg-yellow">
            <div class="inner">
              <h3><?php echo htmlspecialchars($phpVersion); ?></h3>
              <p>PHP</p>
            </div>
            <div class="icon">
              <i class="fa fa-code" aria-hidden="true"></i>
            </div>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box bg-red">
            <div class="inner">
              <h3><?php echo htmlspecialchars($modulesCount); ?></h3>
              <p>Zainstalowane moduły<?php if ($modulesPreview !== ''): ?><br><small><?php echo htmlspecialchars($modulesPreview); ?></small><?php endif; ?></p>
            </div>
            <div class="icon">
              <i class="fa fa-cube" aria-hidden="true"></i>
            </div>
            <a href="modules" class="small-box-footer">Zarządzaj modułami <i class="fa fa-arrow-circle-right"></i></a>
          </div>
        </div>
      </div>
      <!-- /.row -->

      <div class="row">
        <!-- Left col -->
        <section class="col-lg-7 connectedSortable">
          <div class="box box-primary">
            <div class="box-header with-border">
              <h3 class="box-title">Najbliższe wydarzenia</h3>
            </div>
            <div class="box-body">
              <?php if (!empty($upcoming)): ?>
                <div class="table-responsive">
                  <table class="table table-striped">
                    <thead>
                      <tr>
                        <th>Data</th>
                        <th>Co</th>
                        <th>Grupa</th>
                        <th>Gdzie</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($upcoming as $event): ?>
                        <tr>
                          <td><?php echo htmlspecialchars($event['kiedy']); ?><?php if (!empty($event['godz'])): ?><br><small class="text-muted"><?php echo htmlspecialchars($event['godz']); ?><?php if (!empty($event['godzdo'])): ?> - <?php echo htmlspecialchars($event['godzdo']); ?><?php endif; ?></small><?php endif; ?></td>
                          <td><?php echo htmlspecialchars($event['co']); ?></td>
                          <td><?php echo htmlspecialchars($event['grupa']); ?></td>
                          <td><?php echo htmlspecialchars($event['gdzie']); ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php else: ?>
                <p>Brak nadchodzących wydarzeń.</p>
              <?php endif; ?>
            </div>
          </div>
        </section>
        <!-- /.Left col -->

        <!-- right col -->
        <section class="col-lg-5 connectedSortable">
          <div class="box box-warning">
            <div class="box-header with-border">
              <h3 class="box-title">Cache</h3>
            </div>
            <div class="box-body">
              <p><strong>Driver aktywny:</strong> <?php echo htmlspecialchars($cacheDriver); ?></p>
              <p><strong>Driver skonfigurowany:</strong> <?php echo htmlspecialchars($cacheConfiguredDriver); ?></p>
              <p><strong>Prefiks projektu:</strong> <?php echo htmlspecialchars($cachePrefix); ?></p>
              <?php if ($cacheUsesFallback): ?>
                <p class="text-warning"><i class="fa fa-exclamation-triangle"></i> Skonfigurowany driver jest niedostepny, system uzywa fallbacku.</p>
              <?php endif; ?>
              <p class="text-muted" style="margin-bottom: 8px;">Zakres operacji „Wyczyść cache”:</p>
              <ul class="list-unstyled" style="margin-bottom: 12px;">
                <li><i class="fa <?php echo !empty($cacheStorageScope['file']) ? 'fa-check text-green' : 'fa-times text-muted'; ?>"></i> Storage File cache <?php echo !empty($cacheStorageScope['file']) ? '(czyszczony)' : '(pomijany)'; ?></li>
                <li><i class="fa <?php echo !empty($cacheStorageScope['apcu']) ? 'fa-check text-green' : 'fa-times text-muted'; ?>"></i> Storage APCu <?php echo !empty($cacheStorageScope['apcu']) ? '(czyszczony)' : '(pomijany)'; ?></li>
                <li><i class="fa <?php echo !empty($cacheStorageScope['redis']) ? 'fa-check text-green' : 'fa-times text-muted'; ?>"></i> Storage Redis <?php echo !empty($cacheStorageScope['redis']) ? '(czyszczony)' : '(pomijany)'; ?></li>
                <li><i class="fa fa-check text-green"></i> Cache runtime core <?php echo !empty($cacheRuntimeScope) ? '(' . htmlspecialchars(implode(', ', $cacheRuntimeScope)) . ')' : '(brak wykrytych)'; ?></li>
              </ul>
              <form method="post" action="<?php echo framework::getUrla('clear-cache'); ?>">
                <input type="hidden" name="keyform" value="<?php echo keyform::getKf(); ?>">
                <button type="submit" class="btn btn-warning btn-flat"<?php echo $isDemoAccess ? ' disabled="disabled"' : ''; ?>>
                  <i class="fa fa-refresh"></i> Wyczyść cache
                </button>
              </form>
              <?php if ($isDemoAccess): ?>
                <p class="text-muted" style="margin-top: 10px;">Konto DEMO nie moze wykonywac tej operacji.</p>
              <?php endif; ?>
            </div>
          </div>

          <div class="box box-info">
            <div class="box-header with-border">
              <h3 class="box-title">Informacje systemowe</h3>
            </div>
            <div class="box-body">
              <ul class="list-group">
                <li class="list-group-item"><strong>PHP:</strong> <?php echo htmlspecialchars($phpVersion); ?></li>
                <li class="list-group-item"><strong>TIPI:</strong> <?php echo htmlspecialchars($tipiVersion); ?></li>
                <li class="list-group-item"><strong>Serwer:</strong> <?php echo htmlspecialchars($_SERVER['SERVER_NAME'] ?? ''); ?></li>
                <li class="list-group-item"><strong>Adres IP serwera:</strong> <?php echo htmlspecialchars($_SERVER['SERVER_ADDR'] ?? ''); ?></li>
              </ul>
            </div>
          </div>
        </section>
        <!-- /.right col -->
      </div>
      <!-- /.row (main row) -->

    </section>
    <!-- /.content -->
