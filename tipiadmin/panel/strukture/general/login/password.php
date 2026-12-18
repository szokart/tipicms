<?php
global $sky;

$lang = htmlspecialchars((string) ($sky['sky']['lang'] ?? 'pl'), ENT_QUOTES, 'UTF-8');
$adminUrl = htmlspecialchars((string) ($sky['sky']['admin_url'] ?? ''), ENT_QUOTES, 'UTF-8');
$baseUrl = htmlspecialchars((string) ($sky['sky']['base_url'] ?? ''), ENT_QUOTES, 'UTF-8');
$loginPageTitle = 'Przypomnienie hasła - TIPI admin';
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
<?php include($framework->getGS('head')); ?>
</head>
<body class="login-page">
<a class="tipi-skip-link" href="#tipi-main-content">Przejdź do treści</a>
<main id="tipi-main-content" class="login-box" tabindex="-1">
  <div class="login-logo">
    <a href="<?php echo $adminUrl; ?>">
      <img src="<?php echo $baseUrl; ?>/design/tipi/images/logo.png" alt="TIPI admin">
    </a>
  </div>
  <div class="login-box-body">
    <h1 class="login-box-msg h4 mb-3">Przypomnij hasło</h1>

    <?php
    if (class_exists('Tipi', false)) {
        Tipi::echoMsg();
    } elseif (class_exists('tipi', false)) {
        tipi::echoMsg();
    }
    ?>

    <form action="<?php echo $adminUrl; ?>/newpass" method="post" novalidate>
      <input type="hidden" value="<?php echo htmlspecialchars((string) keyform::getKf(), ENT_QUOTES, 'UTF-8'); ?>" name="keyform">
      <p id="tipi-remind-email-help" class="form-text mb-3">
        Podaj adres e-mail konta administratora. Wyślemy link do resetu hasła.
      </p>
      <div class="mb-3">
        <label class="form-label" for="tipi-remind-email">Adres e-mail</label>
        <input id="tipi-remind-email"
          name="email"
          type="email"
          class="form-control"
          placeholder="np. admin@example.com"
          autocomplete="email"
          aria-describedby="tipi-remind-email-help"
          required>
      </div>
      <div class="d-grid">
        <button type="submit" class="btn btn-primary btn-block btn-flat">Wyślij link resetu</button>
      </div>
    </form>

    <p class="mt-3 mb-0">
      <a href="<?php echo $adminUrl; ?>">Wróć do logowania</a>
    </p>
  </div>
</main>

<script src="<?php echo $framework->getFi('bootstrap.bundle.min.js', 'bootstrap/js'); ?>"></script>
</body>
</html>
