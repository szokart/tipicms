<?php
// zabezpieczenie POST i uruchamianie class observatorów ///////////////////////////

class Observers
{
	
	public function __construct() {

		if (empty($_POST)) {
			return;
		}

		// POST bez poprawnego klucza formularza jest usuwany w calosci.
		if (!keyform::validateKey($_POST)) {
			$_POST = array();
			return;
		}

		$observer = $_POST['observer'] ?? '';
		if (!is_string($observer) || $observer === '') {
			return;
		}

		// tylko nazwa katalogu modulu - bez sciezek
		if (preg_match('/^[a-zA-Z0-9_-]+$/D', $observer) !== 1) {
			throw new Exception('Nieprawidlowa nazwa observera.');
		}

		foreach (array('tipi/local/', 'tipi/core/') as $base) {
			if (is_file($base . $observer . '/observer.php')) {
				require_once $base . $observer . '/observer.php';
				return;
			}
		}

		throw new Exception('Class cannot be found ( ' . $observer . '/observer )');
	}

}
