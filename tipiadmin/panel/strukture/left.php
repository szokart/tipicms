<?php
global $infosite;
global $parameters;
global $user;
global $sky;

$index = new Index();

if (!function_exists('tipiAdminIconClass')) {
    function tipiAdminIconClass($icon, $default = 'fa-circle-o')
    {
        $parts = preg_split('/\s+/', trim((string) $icon)) ?: array();
        $normalized = array();
        foreach ($parts as $part) {
            if (strpos($part, 'fa-') === 0) {
                $normalized[] = $part;
            }
        }

        return 'fa '.implode(' ', array_unique($normalized ?: array($default)));
    }
}

$menuItems = $index->getMenu();
$coreMenuLabels = array(
    'dashboard' => array('Glowna Strona' => 'Strona główna'),
    'posts' => array('Artykuly' => 'Artykuły'),
    'users' => array('Uzytkownicy' => 'Użytkownicy'),
    'modules' => array('Moduly' => 'Moduły'),
);
$coreSubmenuLabels = array(
    'Menedzer Albumow' => 'Albumy',
    'Menedzer Artykulow' => 'Artykuły',
    'Dodaj Artykul' => 'Dodaj artykuł',
    'Menedzer Stron' => 'Strony',
    'Dodaj Strone' => 'Dodaj stronę',
    'Menedzer Blokow' => 'Bloki',
    'Dodaj Blok' => 'Dodaj blok',
    'Zarzadzaj' => 'Zarządzaj',
);
$coreSubmenuModules = array('gallery', 'posts', 'sites', 'blocks', 'users');
?>
<div class="tipi-sidebar-brand">
    <a href="<?php echo htmlspecialchars($sky['sky']['admin_url'], ENT_QUOTES, 'UTF-8'); ?>" class="tipi-brand-link" aria-label="TIPIcms — dashboard">
        <img class="tipi-brand-logo" src="<?php echo htmlspecialchars(Framework::getFi('tipicms.svg', 'dist/img'), ENT_QUOTES, 'UTF-8'); ?>" alt="TIPIcms">
    </a>
    <button type="button" class="tipi-icon-button tipi-sidebar-mobile-close" data-admin-sidebar-close>
        <i class="fa fa-times" aria-hidden="true"></i><span class="visually-hidden">Zamknij menu</span>
    </button>
</div>

<nav class="tipi-sidebar-nav" aria-label="Moduły panelu">
    <ul class="tipi-nav-list" data-admin-nav>
        <?php foreach ($menuItems as $menu): ?>
            <?php
            if ($menu['name'] === 'aiwebmaster') {
                continue;
            }
            if (Tipi::isAdminDemoAccess($user['access'] ?? '') && $menu['name'] === 'users') {
                continue;
            }
            $isActive = $menu['name'] === ($infosite['module'] ?? 'dashboard');
            $submenu = $menu['submenu'] !== '' ? json_decode($menu['submenu'], true) : array();
            $submenu = is_array($submenu) ? $submenu : array();
            $hasSubmenu = $submenu !== array();
            $submenuId = 'tipi-submenu-'.preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string) $menu['name']);
            $menuLabel = (string) $menu['menu'];
            $menuLabel = $coreMenuLabels[$menu['name']][$menuLabel] ?? $menuLabel;
            ?>
            <li class="tipi-nav-item<?php echo $isActive ? ' is-active' : ''; ?><?php echo $hasSubmenu ? ' has-submenu' : ''; ?>">
                <?php if ($hasSubmenu): ?>
                    <button type="button" class="tipi-nav-link" data-admin-submenu-toggle aria-controls="<?php echo $submenuId; ?>" aria-expanded="<?php echo $isActive ? 'true' : 'false'; ?>">
                        <i class="<?php echo htmlspecialchars(tipiAdminIconClass($menu['icon'], 'fa-circle-o'), ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars($menuLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                        <i class="fa fa-angle-right tipi-nav-chevron" aria-hidden="true"></i>
                    </button>
                    <ul id="<?php echo $submenuId; ?>" class="tipi-submenu"<?php echo $isActive ? '' : ' hidden'; ?>>
                        <?php foreach ($submenu as $item): ?>
                            <?php
                            $subActive = $isActive && isset($parameters[1]) && (string) $parameters[1] === (string) ($item['url'] ?? '');
                            $itemName = (string) ($item['name'] ?? '');
                            if (in_array($menu['name'], $coreSubmenuModules, true)) {
                                $itemName = $coreSubmenuLabels[$itemName] ?? $itemName;
                            }
                            ?>
                            <li<?php echo $subActive ? ' class="is-active"' : ''; ?>>
                                <a href="<?php echo htmlspecialchars($sky['sky']['admin_url'].'/'.$menu['name'].'/'.($item['url'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"<?php echo $subActive ? ' aria-current="page"' : ''; ?>>
                                    <i class="<?php echo htmlspecialchars(tipiAdminIconClass($item['icon'] ?? '', 'fa-circle-o'), ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></i>
                                    <span><?php echo htmlspecialchars($itemName, ENT_QUOTES, 'UTF-8'); ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <a class="tipi-nav-link" href="<?php echo htmlspecialchars($sky['sky']['admin_url'].'/'.$menu['name'], ENT_QUOTES, 'UTF-8'); ?>"<?php echo $isActive ? ' aria-current="page"' : ''; ?>>
                        <i class="<?php echo htmlspecialchars(tipiAdminIconClass($menu['icon'], 'fa-circle-o'), ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars($menuLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                    </a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>

<div class="tipi-sidebar-footer">
    <button type="button" class="tipi-sidebar-collapse" data-admin-sidebar-collapse>
        <i class="fa fa-long-arrow-left" aria-hidden="true"></i><span>Zwiń menu</span>
    </button>
    <small>TIPIcms v<?php echo htmlspecialchars(defined('TIPI_VERSION') ? TIPI_VERSION : '2.9.1', ENT_QUOTES, 'UTF-8'); ?></small>
</div>
