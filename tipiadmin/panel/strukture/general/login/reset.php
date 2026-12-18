<?php
global $sky;
global $login;
global $parameters;

// token w URL: /tipiadmin/reset/<token>
$token = isset($parameters[1]) ? trim((string) $parameters[1]) : '';
$user = $login->getUserByResetToken($token);

$lang = htmlspecialchars((string) ($sky['sky']['lang'] ?? 'pl'), ENT_QUOTES, 'UTF-8');
$adminUrl = htmlspecialchars((string) ($sky['sky']['admin_url'] ?? ''), ENT_QUOTES, 'UTF-8');
$baseUrl = htmlspecialchars((string) ($sky['sky']['base_url'] ?? ''), ENT_QUOTES, 'UTF-8');
$safeToken = htmlspecialchars($token, ENT_QUOTES, 'UTF-8');
$loginPageTitle = 'Ustawianie nowego hasła - TIPI admin';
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
    <h1 class="login-box-msg h4 mb-3">Ustaw nowe hasło</h1>

    <?php
    if (class_exists('Tipi', false)) {
        Tipi::echoMsg();
    } elseif (class_exists('tipi', false)) {
        tipi::echoMsg();
    }
    ?>

    <?php if (!$user): ?>
      <div class="alert alert-danger" role="alert" aria-live="assertive">
        Link resetu hasła jest nieprawidłowy lub wygasł.
      </div>
      <p class="mb-2">
        <a href="<?php echo $adminUrl; ?>/remind_password">Wyślij nowy link</a>
      </p>
      <p class="mb-0">
        <a href="<?php echo $adminUrl; ?>">Wróć do logowania</a>
      </p>
    <?php else: ?>
      <form action="<?php echo $adminUrl; ?>/reset" method="post" autocomplete="off" novalidate>
        <input type="hidden" name="keyform" value="<?php echo htmlspecialchars((string) keyform::getKf(), ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="token" value="<?php echo $safeToken; ?>">

        <p id="tipi-reset-password-help" class="form-text mb-3">
          Hasło musi mieć co najmniej 8 znaków.
        </p>

        <div class="mb-3">
          <label class="form-label" for="tipi-reset-password">Nowe hasło</label>
          <input id="tipi-reset-password"
            name="xpass"
            type="password"
            class="form-control"
            placeholder="Nowe hasło"
            autocomplete="new-password"
            aria-describedby="tipi-reset-password-help"
            required
            minlength="8">
        </div>
        <div class="mb-3">
          <label class="form-label" for="tipi-reset-password-confirm">Powtórz nowe hasło</label>
          <input id="tipi-reset-password-confirm"
            name="xpass2"
            type="password"
            class="form-control"
            placeholder="Powtórz nowe hasło"
            autocomplete="new-password"
            required
            minlength="8">
        </div>
        <div class="d-grid">
          <button type="submit" class="btn btn-primary btn-block btn-flat">Zapisz nowe hasło</button>
        </div>
      </form>
      <p class="mt-3 mb-0">
        <a href="<?php echo $adminUrl; ?>">Wróć do logowania</a>
      </p>
    <?php endif; ?>
  </div>
</main>

<script src="<?php echo $framework->getFi('bootstrap.bundle.min.js', 'bootstrap/js'); ?>"></script>
</body>
</html>
