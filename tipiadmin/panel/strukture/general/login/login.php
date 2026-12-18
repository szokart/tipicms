<?php
global $sky;

$lang = htmlspecialchars((string) ($sky['sky']['lang'] ?? 'pl'), ENT_QUOTES, 'UTF-8');
$adminUrl = htmlspecialchars((string) ($sky['sky']['admin_url'] ?? ''), ENT_QUOTES, 'UTF-8');
$baseUrl = htmlspecialchars((string) ($sky['sky']['base_url'] ?? ''), ENT_QUOTES, 'UTF-8');
$loginPageTitle = 'Logowanie - TIPI admin';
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
				<img src="<?php echo $baseUrl; ?>/design/tipi/images/logo.png"
					alt="TIPI admin"
					style="max-height:80px;width:auto;">
			</a>
		</div>
		<div class="login-box-body">
			<h1 class="login-box-msg h4 mb-3">Zaloguj się, aby rozpocząć sesję</h1>

			<?php
			if (class_exists('Tipi', false)) {
				Tipi::echoMsg();
			} elseif (class_exists('tipi', false)) {
				tipi::echoMsg();
			}
			?>

			<form action="" method="post" novalidate>
				<input type="hidden"
					value="<?php echo htmlspecialchars((string) keyform::getKf(), ENT_QUOTES, 'UTF-8'); ?>"
					name="keyform">
				<div class="mb-3">
					<label class="form-label" for="tipi-login-email">Adres e-mail</label>
					<input id="tipi-login-email"
						type="email"
						name="xemail"
						class="form-control"
						placeholder="np. admin@example.com"
						autocomplete="username"
						required>
				</div>
				<div class="mb-3">
					<label class="form-label" for="tipi-login-password">Hasło</label>
					<input id="tipi-login-password"
						type="password"
						name="xpass"
						class="form-control"
						placeholder="Hasło"
						autocomplete="current-password"
						required>
				</div>
				<div class="d-grid">
					<button type="submit" class="btn btn-primary btn-block btn-flat">Zaloguj się</button>
				</div>
			</form>

			<p class="mt-3 mb-0">
				<a href="<?php echo $adminUrl; ?>/remind_password">Przypomnij hasło</a>
			</p>
		</div>
	</main>

	<script src="<?php echo $framework->getFi('bootstrap.bundle.min.js', 'bootstrap/js'); ?>"></script>
</body>
</html>
