<?php
global $sky;
global $user;

$userName = trim((string) ($user['name'] ?? 'Administrator'));
$userInitial = function_exists('mb_substr') ? mb_substr($userName, 0, 1, 'UTF-8') : substr($userName, 0, 1);
$isDemo = class_exists('Tipi') && Tipi::isAdminDemoAccess($user['access'] ?? '');
?>
<header class="tipi-topbar">
    <div class="tipi-topbar-start">
        <button type="button" class="tipi-icon-button" data-admin-sidebar-toggle aria-controls="tipi-sidebar" aria-expanded="false">
            <i class="fa fa-bars" aria-hidden="true"></i>
            <span class="visually-hidden">Otwórz menu</span>
        </button>

        <div class="tipi-panel-search" data-admin-search>
            <i class="fa fa-search" aria-hidden="true"></i>
            <label class="visually-hidden" for="tipi-panel-search-input">Szukaj modułów w panelu</label>
            <input
                id="tipi-panel-search-input"
                type="search"
                role="combobox"
                aria-expanded="false"
                aria-controls="tipi-panel-search-listbox"
                aria-autocomplete="list"
                aria-haspopup="listbox"
                placeholder="Szukaj w panelu…"
                autocomplete="off"
                data-admin-search-input
            >
            <kbd aria-hidden="true">Ctrl /</kbd>
            <div id="tipi-panel-search-listbox" class="tipi-panel-search-results" role="listbox" aria-label="Wyniki wyszukiwania modułów" data-admin-search-results hidden></div>
            <div class="visually-hidden" role="status" aria-live="polite" data-admin-search-status></div>
        </div>
    </div>

    <div class="tipi-topbar-end">
        <?php if ($isDemo): ?>
            <span class="badge text-bg-warning tipi-demo-badge"><i class="fa fa-eye" aria-hidden="true"></i> Tryb DEMO</span>
        <?php endif; ?>

        <div class="dropdown">
            <button class="tipi-user-menu" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu użytkownika: <?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?>">
                <span class="tipi-user-avatar" aria-hidden="true"><?php echo htmlspecialchars(strtoupper($userInitial), ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="tipi-user-copy" aria-hidden="true">
                    <strong><?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?></strong>
                    <small><?php echo $isDemo ? 'Podgląd' : 'Administrator'; ?></small>
                </span>
                <i class="fa fa-angle-down" aria-hidden="true"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <?php if (!$isDemo): ?>
                    <li><a class="dropdown-item" href="<?php echo htmlspecialchars($sky['sky']['admin_url'].'/users/edit/'.(int) ($user['id'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><i class="fa fa-user" aria-hidden="true"></i> Profil</a></li>
                <?php endif; ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="<?php echo htmlspecialchars($sky['sky']['admin_url'].'/users/logout', ENT_QUOTES, 'UTF-8'); ?>"><i class="fa fa-sign-out" aria-hidden="true"></i> Wyloguj się</a></li>
            </ul>
        </div>
    </div>
</header>
