<?php
global $infosite;
global $sky;
global $user;

$pageId = preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string) ($infosite['module'] ?? 'dashboard'));
$aiWidgetAvailable = !Tipi::isAdminDemoAccess($user['access'] ?? '')
    && in_array(true, \Tipi\Admin\AiWebmaster::availability(), true);
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars((string) ($sky['sky']['lang'] ?? 'pl'), ENT_QUOTES, 'UTF-8'); ?>">
<head>
<?php include(framework::getSURL('head')); ?>
<?php if ($aiWidgetAvailable): ?>
<link rel="stylesheet" href="<?php echo htmlspecialchars(framework::getFi('ai-webmaster.css', 'dist/css'), ENT_QUOTES, 'UTF-8'); ?>">
<?php endif; ?>
</head>
<body id="page-<?php echo htmlspecialchars($pageId, ENT_QUOTES, 'UTF-8'); ?>" class="tipi-admin">
    <a class="tipi-skip-link" href="#tipi-main-content">Przejdź do treści</a>
    <div class="tipi-admin-shell">
        <aside id="tipi-sidebar" class="tipi-sidebar" aria-label="Główna nawigacja">
            <?php include(framework::getSURL('left')); ?>
        </aside>

        <div class="tipi-sidebar-backdrop" data-admin-sidebar-close aria-hidden="true"></div>

        <div class="tipi-admin-main">
            <?php include(framework::getSURL('top')); ?>

            <main id="tipi-main-content" class="tipi-content" tabindex="-1">
                <?php include(framework::getSURL('general')); ?>
            </main>

            <?php include(framework::getSURL('footer')); ?>
        </div>
    </div>
    <?php if ($aiWidgetAvailable): ?>
        <?php include(framework::getSURL('aiwebmaster-widget')); ?>
        <script src="<?php echo htmlspecialchars(framework::getFi('ai-webmaster.js', 'dist/js'), ENT_QUOTES, 'UTF-8'); ?>" defer></script>
    <?php endif; ?>
</body>
</html>
