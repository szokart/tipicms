<?php

class Contact extends Text
{
	private static $mailProcessed = false;
	private $formMessage = '';
	private $formMessageType = 2;

	private function setFormMessage($text, $type = 2)
	{
		$this->formMessage = (string) $text;
		$this->formMessageType = (int) $type;
	}

	public function hasFormMessage()
	{
		return $this->formMessage !== '';
	}

	public function renderFormMessage()
	{
		if (!$this->hasFormMessage()) {
			return '';
		}

		if (!class_exists(\Tipi\Accessibility\AlertHtml::class, false)) {
			$alertPath = dirname(__DIR__, 3) . '/src/Tipi/Accessibility/AlertHtml.php';
			if (is_file($alertPath)) {
				require_once $alertPath;
			}
		}

		if (class_exists(\Tipi\Accessibility\AlertHtml::class, false)) {
			$type = $this->formMessageType === 0
				? \Tipi\Accessibility\AlertHtml::TYPE_ERROR
				: \Tipi\Accessibility\AlertHtml::TYPE_SUCCESS;

			return \Tipi\Accessibility\AlertHtml::render($this->formMessage, $type, true, 'tipi-contact-alert');
		}

		$class = $this->formMessageType === 0 ? 'alert-danger tipi-alert-danger' : 'alert-success tipi-alert-success';
		$icon = $this->formMessageType === 0 ? 'fa-ban' : 'fa-check';
		$role = $this->formMessageType === 0 ? 'alert' : 'status';
		$live = $this->formMessageType === 0 ? 'assertive' : 'polite';

		return '<div class="alert ' . $class . ' alert-dismissible fade show tipi-alert tipi-contact-alert" role="' . $role . '" aria-live="' . $live . '">'
			. '<button class="btn-close tipi-alert-close" type="button" data-bs-dismiss="alert" data-dismiss="alert" aria-label="Zamknij"></button>'
			. '<h4><i class="icon fa ' . $icon . '" aria-hidden="true"></i> ' . htmlspecialchars($this->formMessage, ENT_QUOTES, 'UTF-8') . '</h4>'
			. '</div>';
	}

	public function sendMail()
	{
		if (self::$mailProcessed) {
			return;
		}

		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || empty($_POST)) {
			return;
		}

		self::$mailProcessed = true;

		$rateBucket = 'contact:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
		if (class_exists(\Tipi\Security\RateLimiter::class)) {
			$limiter = new \Tipi\Security\RateLimiter();
			if ($limiter->tooManyAttempts($rateBucket, 5, 900)) {
				$this->setFormMessage('Zbyt wiele prób wysłania formularza. Spróbuj ponownie za kilka minut.', 0);
				return;
			}
			$limiter->hit($rateBucket, 900);
		}

		$useRequest = class_exists(\Tipi\Core\Request::class);
		$data = array(
			'imie' => $useRequest ? \Tipi\Core\Request::post('imie', 'string', '') : trim((string) ($_POST['imie'] ?? '')),
			'emailx' => $useRequest ? \Tipi\Core\Request::post('emailx', 'email', '') : trim((string) ($_POST['emailx'] ?? '')),
			'tel' => $useRequest ? \Tipi\Core\Request::post('tel', 'string', '') : trim((string) ($_POST['tel'] ?? '')),
			'cel_strony' => $useRequest ? \Tipi\Core\Request::post('cel_strony', 'string', '') : trim((string) ($_POST['cel_strony'] ?? '')),
			'liczba_podstron' => $useRequest ? \Tipi\Core\Request::post('liczba_podstron', 'string', '') : trim((string) ($_POST['liczba_podstron'] ?? '')),
			'stara_strona' => $useRequest ? \Tipi\Core\Request::post('stara_strona', 'string', '') : trim((string) ($_POST['stara_strona'] ?? '')),
			'model_wspolpracy' => $useRequest ? \Tipi\Core\Request::post('model_wspolpracy', 'string', '') : trim((string) ($_POST['model_wspolpracy'] ?? '')),
			'tresc' => $useRequest ? \Tipi\Core\Request::post('tresc', 'text', '') : trim((string) ($_POST['tresc'] ?? '')),
		);

		if ($data['imie'] === '' || $data['emailx'] === '' || $data['tresc'] === '') {
			$this->setFormMessage('Uzupełnij wymagane pola formularza kontaktowego.', 0);
			return;
		}

		if (!filter_var($data['emailx'], FILTER_VALIDATE_EMAIL)) {
			$this->setFormMessage('Podaj prawidłowy adres e-mail.', 0);
			return;
		}

		$odbiorca = Wind::getInfo('smtp_mail');
		if ($odbiorca == null || $odbiorca === '') {
			$odbiorca = Wind::getInfo('smtp_from');
		}

		if ($odbiorca == null || $odbiorca === '') {
			$odbiorca = Wind::getInfo('site_email');
		}

		if ($odbiorca == null || $odbiorca === '') {
			$odbiorca = Wind::getInfo('nemail');
		}

		if ($odbiorca == null || $odbiorca === '') {
			$this->setFormMessage('Brak skonfigurowanego adresu odbiorcy formularza.', 0);
			return;
		}

		$nadawca = Wind::getInfo('smtp_from');
		if ($nadawca == null || $nadawca === '') {
			$nadawca = Wind::getInfo('smtp_mail');
		}

		if ($nadawca == null || $nadawca === '') {
			$nadawca = Wind::getInfo('site_email');
		}

		if ($nadawca == null || $nadawca === '') {
			$nadawca = Wind::getInfo('nemail');
		}

		if ($nadawca == null || $nadawca === '') {
			$nadawca = $odbiorca;
		}

		$mail = array();
		$mail['nadawca'] = $nadawca;
		$mail['reply_to'] = $data['emailx'];
		$mail['odbiorca'] = $odbiorca;
		$mail['tytul'] = 'Formularz kontaktowy - ' . ($data['imie'] !== '' ? $data['imie'] : 'strona kontakt');
		$mail['tresc'] = '
			<p><strong>Wiadomość od:</strong> ' . htmlspecialchars($data['imie'], ENT_QUOTES, 'UTF-8') . '</p>
			<p><strong>E-mail:</strong> ' . htmlspecialchars($data['emailx'], ENT_QUOTES, 'UTF-8') . '</p>
			<p><strong>Telefon:</strong> ' . htmlspecialchars($data['tel'], ENT_QUOTES, 'UTF-8') . '</p>
			<p><strong>Cel strony:</strong> ' . htmlspecialchars($data['cel_strony'], ENT_QUOTES, 'UTF-8') . '</p>
			<p><strong>Liczba podstron:</strong> ' . htmlspecialchars($data['liczba_podstron'], ENT_QUOTES, 'UTF-8') . '</p>
			<p><strong>Stara strona:</strong> ' . htmlspecialchars($data['stara_strona'], ENT_QUOTES, 'UTF-8') . '</p>
			<p><strong>Model współpracy:</strong> ' . htmlspecialchars($data['model_wspolpracy'], ENT_QUOTES, 'UTF-8') . '</p>
			<p><strong>Treść wiadomości:</strong><br>' . nl2br(htmlspecialchars($data['tresc'], ENT_QUOTES, 'UTF-8')) . '</p>
		';

		$send = Wind::sendMail($mail);

		if ($send == 1) {
			$_POST = array();
			$this->setFormMessage('Wiadomość została wysłana.');
		} else {
			$this->setFormMessage('Nie udało się wysłać wiadomości.', 0);
		}
	}
}
?>
