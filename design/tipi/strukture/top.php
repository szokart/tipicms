<?php
global $sky;
global $infosite;
$framework = new Framework();
$isHomePage = isset($sky['home_site'], $infosite['id_site'])
    && (int) $sky['home_site'] === (int) $infosite['id_site'];
//$boxy = new Boxy();
?>

<header id="header">
    <div id="header-wrap">
        <nav class="navbar navbar-expand-lg tipi-navbar" aria-label="Główna nawigacja">
            <div class="container-fluid tipi-header-container">
                <div class="tipi-header-row">
                    <div class="tipi-navbar-header">
                        <button type="button" class="navbar-toggler collapsed" data-bs-toggle="collapse" data-bs-target="#tipi-navigation" aria-controls="tipi-navigation" aria-expanded="false" aria-label="Przełącz nawigację">
                            <span class="navbar-toggler-line"></span>
                            <span class="navbar-toggler-line"></span>
                            <span class="navbar-toggler-line"></span>
                        </button>
                        <div class="tipi-brand-wrap">
                            <a class="navbar-brand" href="<?php echo e($sky['sky']['base_url'] ?? ''); ?>"<?php echo $isHomePage ? ' aria-current="page"' : ''; ?>>
                                <span class="tipi-brand-logo"><img src="<?php echo htmlspecialchars($framework->getModernImage('logo.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="TIPIcms logo"></span>
                            </a>
                            <div class="tipi-brand-copy">
                                <span class="tipi-brand-subtitle">CMS · wdrożenia · opieka techniczna</span>
                            </div>
                        </div>
                    </div>
                    <div id="tipi-navigation" class="collapse navbar-collapse tipi-header-nav">
                        <ul class="navbar-nav ms-auto tipi-navbar-menu"><?php echo $blocks->getMenu(); ?> </ul>
                    </div>
                </div>
            </div>
        </nav>
    </div>
</header>
<!--/#header-->
