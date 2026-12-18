<?php

class Login
{
	const TAB = 'users';
	const RESET_TTL_SECONDS = 3600; // token wazny 60 minut
	const MAX_FAILED_ATTEMPTS = 5;  // po 5 nieudanych probach blokada
	const LOCKOUT_MINUTES = 15;     // czas blokady konta po przekroczeniu progu

	private $username;
	private $password;

	private function isPostRequest(): bool
	{
		return isset($_SERVER['REQUEST_METHOD']) && strtoupper($_SERVER['REQUEST_METHOD']) === 'POST';
	}

	private function redirectAdmin(): void
	{
		global $sky;
		header('location:' . $sky['sky']['admin_url']);
		exit();
	}

	private function storeLoggedUserSession(array $row): void
	{
		$_SESSION['tipi_admin_user_id'] = (int) ($row['id'] ?? 0);
		$_SESSION['tipi_admin_access'] = Tipi::normalizeAdminAccess((string) ($row['access'] ?? ''));
	}

	public static function clearLoggedUserSession(): void
	{
		unset($_SESSION['tipi_admin_user_id'], $_SESSION['tipi_admin_access']);
	}

	// Wyznacza adres nadawcy maili (preferuje konfiguracje sklepu/strony)
	private function senderEmail(): string
	{
		try {
			$nemail = Wind::getInfo('nemail');
			if (is_string($nemail) && filter_var($nemail, FILTER_VALIDATE_EMAIL)) {
				return $nemail;
			}
		} catch (Throwable $e) {
			// fallback nizej
		}
		$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
		$host = preg_replace('/[^a-zA-Z0-9\.\-]/', '', $host) ?: 'localhost';
		return 'no-reply@' . $host;
	}

	/**
	 * Obsluga formularza "przypomnij haslo".
	 * Generuje token resetu i wysyla link na e-mail uzytkownika.
	 */
	public function Send()
	{
		global $sky;

		// dostepne tylko jako POST
		if (!$this->isPostRequest()) {
			$this->redirectAdmin();
		}

		// CSRF
		if (!keyform::validateKey($_POST)) {
			$msg[0][] = 'Sesja formularza wygasla, sprobuj ponownie.';
			$_SESSION['msg'] = $msg;
			header('location:' . $sky['sky']['admin_url'] . '/remind_password');
			exit();
		}

		$email = isset($_POST['email']) ? trim((string) $_POST['email']) : '';

		// limit prosb o reset z jednego adresu IP (ochrona przed zalewaniem skrzynki)
		if (class_exists(\Tipi\Security\RateLimiter::class)) {
			$limiter = new \Tipi\Security\RateLimiter();
			$bucket = 'remind:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
			if ($limiter->tooManyAttempts($bucket, 5, 900)) {
				$msg[0][] = 'Zbyt wiele prob. Sprobuj ponownie za kilka minut.';
				$_SESSION['msg'] = $msg;
				$this->redirectAdmin();
			}
			$limiter->hit($bucket, 900);
		}

		// nie zdradzamy czy email istnieje
		$genericMsg = 'Jezeli adres istnieje w systemie, link do zresetowania hasla zostal wyslany na podana skrzynke.';

		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$msg[0][] = 'Podaj poprawny adres e-mail.';
			$_SESSION['msg'] = $msg;
			header('location:' . $sky['sky']['admin_url'] . '/remind_password');
			exit();
		}

		try {
			$result = Db::select(self::TAB, ['emailo' => $email, 'akt' => '1'], '*', null, '1');
			$row = $result ? Db::fetch($result) : false;

			if ($row && !empty($row['id'])) {
				// generujemy bezpieczny token (32 bajty -> 64 hex)
				$tokenPlain = bin2hex(random_bytes(32));
				$tokenHash = hash('sha256', $tokenPlain);
				$expires = time() + self::RESET_TTL_SECONDS;

				Db::update(
					self::TAB,
					['reset_token' => $tokenHash, 'reset_expires' => $expires],
					"id = :uid",
					[':uid' => (int) $row['id']]
				);

				$resetUrl = $sky['sky']['admin_url'] . '/reset/' . $tokenPlain;

				$mail = [
					'nadawca'  => $this->senderEmail(),
					'odbiorca' => $email,
					'tytul'    => 'TIPI admin - reset hasla (' . $sky['sky']['base_url'] . ')',
					'tresc'    =>
						'<p>Otrzymales(as) ten e-mail, poniewaz dla konta administratora w panelu '
						. '<strong>' . htmlspecialchars($sky['sky']['base_url'], ENT_QUOTES, 'UTF-8') . '</strong> '
						. 'zazadano resetu hasla.</p>'
						. '<p>Aby ustawic nowe haslo, kliknij ponizszy link (wazny 60 minut):</p>'
						. '<p><a href="' . htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') . '">'
						. htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') . '</a></p>'
						. '<p>Jezeli to nie Ty, mozesz zignorowac te wiadomosc - haslo nie zostalo zmienione.</p>',
				];

				Wind::sendMail($mail);
			}
		} catch (Throwable $e) {
			logger::addEvent(3, __FILE__, __LINE__, 'Login::Send: ' . $e->getMessage());
		}

		$msg[2][] = $genericMsg;
		$_SESSION['msg'] = $msg;
		$this->redirectAdmin();
	}

	/**
	 * Pobiera uzytkownika powiazanego z aktualnym tokenem resetu (lub null).
	 * Sprawdza waznosc czasowa.
	 */
	public function getUserByResetToken(string $tokenPlain): ?array
	{
		if ($tokenPlain === '' || !ctype_xdigit($tokenPlain) || strlen($tokenPlain) !== 64) {
			return null;
		}
		$tokenHash = hash('sha256', $tokenPlain);
		$result = Db::select(
			self::TAB,
			"reset_token = :t AND reset_expires > :now AND akt='1'",
			'*',
			null,
			'1',
			[':t' => $tokenHash, ':now' => time()]
		);
		$row = $result ? Db::fetch($result) : false;
		return $row ?: null;
	}

	/**
	 * Zapisuje nowe haslo uzytkownika po weryfikacji tokenu resetu.
	 */
	public function SetNewPassword()
	{
		global $sky;

		if (!$this->isPostRequest()) {
			$this->redirectAdmin();
		}

		if (!keyform::validateKey($_POST)) {
			$msg[0][] = 'Sesja formularza wygasla, sprobuj ponownie.';
			$_SESSION['msg'] = $msg;
			$this->redirectAdmin();
		}

		$token = isset($_POST['token']) ? trim((string) $_POST['token']) : '';
		$pass1 = isset($_POST['xpass']) ? (string) $_POST['xpass'] : '';
		$pass2 = isset($_POST['xpass2']) ? (string) $_POST['xpass2'] : '';

		$user = $this->getUserByResetToken($token);
		if (!$user) {
			$msg[0][] = 'Link resetu hasla jest nieprawidlowy lub wygasl.';
			$_SESSION['msg'] = $msg;
			$this->redirectAdmin();
		}

		if (strlen($pass1) < 8) {
			$msg[0][] = 'Haslo musi miec co najmniej 8 znakow.';
			$_SESSION['msg'] = $msg;
			header('location:' . $sky['sky']['admin_url'] . '/reset/' . $token);
			exit();
		}
		if ($pass1 !== $pass2) {
			$msg[0][] = 'Wprowadzone hasla nie sa identyczne.';
			$_SESSION['msg'] = $msg;
			header('location:' . $sky['sky']['admin_url'] . '/reset/' . $token);
			exit();
		}

		$hash = password_hash($pass1, PASSWORD_BCRYPT);
		Db::update(
			self::TAB,
			[
				'pass' => $hash,
				'reset_token' => null,
				'reset_expires' => 0,
				'password_changed_at' => date('Y-m-d H:i:s'),
				'failed_attempts' => 0,
				'locked_until' => null,
			],
			"id = :uid",
			[':uid' => (int) $user['id']]
		);

		$msg[2][] = 'Haslo zostalo zmienione. Mozesz sie zalogowac.';
		$_SESSION['msg'] = $msg;
		$this->redirectAdmin();
	}

	// sprawdzanie czy zalogowany //////////
	public function checkIsLogin()
	{
		$user = ['id' => 0];

		$token = $_COOKIE['tipi'] ?? null;
		if (!is_string($token)) {
			return $user;
		}

		$parts = \Tipi\Security\AdminAuthToken::parse($token);
		if ($parts === null) {
			return $user;
		}

		$result = Db::select(self::TAB, ['id' => $parts['id'], 'akt' => '1'], '*', null, '1');
		$row = $result ? Db::fetch($result) : false;
		if (!$row) {
			return $user;
		}

		$valid = \Tipi\Security\AdminAuthToken::verify(
			$token,
			(string) ($row['pass'] ?? ''),
			(int) ($row['keyx'] ?? 0),
			\Tipi\Security\AppSecret::get(),
			time()
		);
		if (!$valid) {
			return $user;
		}

		// przesuwane 30 dni: odswiez najwyzej raz na dobe
		if ($parts['expires'] - time() < \Tipi\Security\AdminAuthToken::TTL_SECONDS - 86400) {
			$this->setAuthCookie($row, (int) $row['keyx']);
		}

		$user['id'] = $row['id'];
		$user['name'] = $row['name'];
		$user['access'] = Tipi::normalizeAdminAccess((string) ($row['access'] ?? ''));
		$this->storeLoggedUserSession($row);

		return $user;
	}

	private function setAuthCookie(array $row, int $keyx): void
	{
		$token = \Tipi\Security\AdminAuthToken::issue(
			(int) $row['id'],
			(string) $row['pass'],
			$keyx,
			\Tipi\Security\AppSecret::get(),
			time()
		);
		setcookie('tipi', $token, \Tipi\Security\SessionCookie::options(time() + \Tipi\Security\AdminAuthToken::TTL_SECONDS));
	}

	// Logowanie /////
	public function CheckLogin()
	{
		global $sky;

		// CheckLogin musi reagowac TYLKO na POST z polami logowania.
		// W przeciwnym razie podstrony /remind_password, /reset itd. nie dzialaja
		// (controller.php wola ja przy kazdym wejsciu w modul login).
		if (!$this->isPostRequest()) {
			return '';
		}
		if (!isset($_POST['xemail']) || !isset($_POST['xpass'])) {
			return '';
		}

		// CSRF
		if (!keyform::validateKey($_POST)) {
			$msg[0][] = 'Sesja formularza wygasla, sprobuj ponownie.';
			$_SESSION['msg'] = $msg;
			$this->redirectAdmin();
		}

		$rateBucket = 'login:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
		if (class_exists(\Tipi\Security\RateLimiter::class)) {
			$limiter = new \Tipi\Security\RateLimiter();
			if ($limiter->tooManyAttempts($rateBucket, 10, 900)) {
				$msg[0][] = 'Zbyt wiele prob logowania. Sprobuj ponownie za kilka minut.';
				$_SESSION['msg'] = $msg;
				$this->redirectAdmin();
			}
		}

		$this->username = class_exists(\Tipi\Core\Request::class)
			? (string) \Tipi\Core\Request::post('xemail', 'email', '')
			: trim((string) $_POST['xemail']);
		$this->password = class_exists(\Tipi\Core\Request::class)
			? (string) \Tipi\Core\Request::post('xpass', 'raw', '')
			: (string) $_POST['xpass'];

		if ($this->username === '' || $this->password === '') {
			$msg[0][] = 'Nie podano loginu lub hasla';
			$_SESSION['msg'] = $msg;
			$this->redirectAdmin();
		}

		// Pobierz uzytkownika po emailu
		$result = Db::select(
			self::TAB,
			"emailo = :em AND akt='1'",
			'*',
			null,
			'1',
			[':em' => $this->username]
		);
		if ($result && Db::returnedRows($result) == 1) {
			$row = Db::fetch($result);
			$storedPass = $row['pass'] ?? null;

			// Sprawdzenie czasowej blokady konta po nieudanych probach
			$lockedUntil = $row['locked_until'] ?? null;
			if ($lockedUntil !== null && strtotime((string) $lockedUntil) > time()) {
				$msg[0][] = 'Konto tymczasowo zablokowane. Sprobuj za kilka minut.';
				$_SESSION['msg'] = $msg;
				$this->redirectAdmin();
			}

			// Po hard-reset (migracja 0002) `pass` moze byc NULL - admin musi
			// przejsc forgot-password flow.
			if ($storedPass === null || $storedPass === '') {
				$msg[0][] = 'Haslo nie jest ustawione. Skorzystaj z opcji "Przypomnij haslo".';
				$_SESSION['msg'] = $msg;
				$this->redirectAdmin();
			}

			$valid = false;
			if (str_starts_with((string) $storedPass, '$2y$') || str_starts_with((string) $storedPass, '$2a$')) {
				$valid = password_verify($this->password, (string) $storedPass);
			}
			// Stare md5 nie jest juz akceptowane - migracja 0002 ustawia pass=NULL
			// dla wszystkich kont przy aktualizacji do 2.2.0.

			if ($valid) {
				if (class_exists(\Tipi\Security\RateLimiter::class)) {
					(new \Tipi\Security\RateLimiter())->clear($rateBucket);
				}
				if (class_exists(\Tipi\Admin\AuditLog::class)) {
					\Tipi\Admin\AuditLog::record('login.success', 'users', (string) $row['id'], null, (int) $row['id']);
				}

				// Reset licznikow failed attempts
				$keyx = (int) $row['keyx'];
				if ($keyx === 0) {
					$keyx = random_int(100000, 999999);
				}
				$ip = $_SERVER['REMOTE_ADDR'] ?? null;
				Db::update(
					self::TAB,
					[
						'keyx' => $keyx,
						'failed_attempts' => 0,
						'locked_until' => null,
						'last_login_at' => date('Y-m-d H:i:s'),
						'last_login_ip' => $ip,
					],
					"id = :uid",
					[':uid' => (int) $row['id']]
				);
				if (function_exists('session_regenerate_id')) {
					@session_regenerate_id(true);
				}
				$this->storeLoggedUserSession($row);
				$this->setAuthCookie($row, $keyx);
				unset($_POST);
				$this->redirectAdmin();
			}

			// Niepoprawne haslo - inkrementuj licznik prob i ewentualnie zablokuj
			$failed = (int) ($row['failed_attempts'] ?? 0) + 1;
			$updateData = ['failed_attempts' => $failed];
			if ($failed >= self::MAX_FAILED_ATTEMPTS) {
				$updateData['locked_until'] = date('Y-m-d H:i:s', time() + self::LOCKOUT_MINUTES * 60);
				$updateData['failed_attempts'] = 0;
			}
			Db::update(self::TAB, $updateData, ['id' => (int) $row['id']]);
			if (class_exists(\Tipi\Admin\AuditLog::class)) {
				\Tipi\Admin\AuditLog::record('login.failed', 'users', (string) $row['id'], ['email' => $this->username], (int) $row['id']);
			}
		}

		if (class_exists(\Tipi\Security\RateLimiter::class)) {
			(new \Tipi\Security\RateLimiter())->hit($rateBucket, 900);
		}

		$msg[0][] = 'Nieprawidłowy adres e-mail lub hasło';
		$_SESSION['msg'] = $msg;
		$this->redirectAdmin();
	}
}
