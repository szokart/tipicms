<?php

if (!class_exists('CmsSettingsStore', false)) {
	$cmsSettingsPath = dirname(__DIR__, 4) . '/sky/core/cmssettings.php';
	if (is_file($cmsSettingsPath)) {
		require_once $cmsSettingsPath;
	}
}

class Settings {
    
	private $level;
	private static $frontendSitemapAutoloaderRegistered = false;
    const TABSITES = 'root';
	const DEFAULT_EXT = 1;
	const SITEMAP_MODULES = array('blocks', 'posts');

	private function getCmsKeyMap()
	{
		return array(
			'smtp_user' => 'smtp_login',
			'smtp_login' => 'smtp_login',
			'smtp_from' => 'smtp_mail',
			'smtp_mail' => 'smtp_mail',
			'analitics' => 'analitics',
			'tipi_profile' => 'tipi_profile',
			'tipi_profile_bar' => 'tipi_profile_bar',
			'tipi_speculation_rules' => 'tipi_speculation_rules',
			'tipi_speculation_prefetch' => 'tipi_speculation_prefetch',
			'tipi_speculation_eagerness' => 'tipi_speculation_eagerness',
			'tipi_speculation_prerender' => 'tipi_speculation_prerender',
			'tipi_speculation_prerender_allowlist' => 'tipi_speculation_prerender_allowlist',
			'global_robots_noindex_nofollow' => 'global_robots_noindex_nofollow',
			'indexnow_key' => 'indexnow_key',
		);
	}

	private function getCmsSettingsLabels()
	{
		return array(
			'layout' => 'layout',
			'design' => 'design',
			'home_site' => 'home_site',
			'meta_title' => 'meta_title',
			'meta_keywords' => 'meta_keywords',
			'meta_desc' => 'meta_desc',
			'smtp_host' => 'smtp_host',
			'smtp_port' => 'smtp_port',
			'smtp_login' => 'smtp_login',
			'smtp_mail' => 'smtp_mail',
			'smtp_pass' => 'smtp_pass',
			'analitics' => 'analitics',
			'copyright' => 'copyright',
			'site_email' => 'site_email',
			'contact_address' => 'contact_address',
			'contact_phone' => 'contact_phone',
			'contact_nip' => 'contact_nip',
			'contact_regon' => 'contact_regon',
			'tipi_profile' => 'tipi_profile',
			'tipi_profile_bar' => 'tipi_profile_bar',
			'tipi_speculation_rules' => 'tipi_speculation_rules',
			'tipi_speculation_prefetch' => 'tipi_speculation_prefetch',
			'tipi_speculation_eagerness' => 'tipi_speculation_eagerness',
			'tipi_speculation_prerender' => 'tipi_speculation_prerender',
			'tipi_speculation_prerender_allowlist' => 'tipi_speculation_prerender_allowlist',
			'global_robots_noindex_nofollow' => 'global_robots_noindex_nofollow',
			'indexnow_key' => 'Klucz IndexNow',
		);
	}

	private function getCmsValueType($key)
	{
		$map = array(
			'home_site' => 'int',
			'smtp_port' => 'int',
			'smtp_pass' => 'password',
			'tipi_profile' => 'bool',
			'tipi_profile_bar' => 'bool',
			'tipi_speculation_rules' => 'bool',
			'tipi_speculation_prefetch' => 'bool',
			'tipi_speculation_prerender' => 'bool',
			'global_robots_noindex_nofollow' => 'bool',
			'indexnow_key' => 'string',
			'tipi_speculation_prerender_allowlist' => 'text',
			'meta_desc' => 'text',
			'contact_address' => 'text',
		);

		return isset($map[$key]) ? $map[$key] : 'string';
	}

	private function hasCmsSettingsTable()
	{
		return class_exists('CmsSettingsStore', false) && CmsSettingsStore::isAvailable();
	}

	private function mergeCmsSettingsData($data)
	{
		if (!$this->hasCmsSettingsTable()) {
			return $data;
		}

		return CmsSettingsStore::getScopeValues('core', $data);
	}

	private function saveCmsSettingValue($appKey, $value)
	{
		if (!$this->hasCmsSettingsTable()) {
			return false;
		}

		$keyMap = $this->getCmsKeyMap();
		$cmsKey = $keyMap[$appKey] ?? $appKey;
		$labels = $this->getCmsSettingsLabels();
		$meta = $this->getDefaultValueMeta($cmsKey);

		return CmsSettingsStore::save(
			$cmsKey,
			$value,
			array(
				'label' => $labels[$cmsKey] ?? $cmsKey,
				'value_type' => $this->getCmsValueType($cmsKey),
				'is_public' => isset($meta['ext']) ? ((int) $meta['ext'] > 0 ? 1 : 0) : 0,
			)
		);
	}

	private function getDefaultValueMeta($key)
	{
		$defaults = array(
			'layout' => array('ext' => 1),
			'design' => array('ext' => 1),
			'home_site' => array('ext' => 1),
			'meta_title' => array('ext' => 1),
			'meta_keywords' => array('ext' => 1),
			'meta_desc' => array('ext' => 1),
			'smtp_host' => array('ext' => 1),
			'smtp_port' => array('ext' => 1),
			'smtp_login' => array('ext' => 1),
			'smtp_user' => array('ext' => 1),
			'smtp_pass' => array('ext' => 1),
			'smtp_mail' => array('ext' => 1),
			'smtp_from' => array('ext' => 1),
			'analitics' => array('ext' => 1),
			'copyright' => array('ext' => 1),
			'tipi_profile' => array('ext' => 1),
			'tipi_profile_bar' => array('ext' => 1),
			'tipi_speculation_rules' => array('ext' => 1),
			'tipi_speculation_prefetch' => array('ext' => 1),
			'tipi_speculation_eagerness' => array('ext' => 1),
			'tipi_speculation_prerender' => array('ext' => 1),
			'tipi_speculation_prerender_allowlist' => array('ext' => 1),
			'global_robots_noindex_nofollow' => array('ext' => 1),
			'indexnow_key' => array('ext' => 0),
		);

		return isset($defaults[$key]) ? $defaults[$key] : array('ext' => self::DEFAULT_EXT);
	}

	private function normalizeData($data)
	{
		if (!is_array($data)) {
			return array();
		}

		if ((!isset($data['smtp_mail']) || $data['smtp_mail'] === '') && isset($data['smtp_from'])) {
			$data['smtp_mail'] = $data['smtp_from'];
		}

		if ((!isset($data['smtp_from']) || $data['smtp_from'] === '') && isset($data['smtp_mail'])) {
			$data['smtp_from'] = $data['smtp_mail'];
		}

		if ((!isset($data['smtp_login']) || $data['smtp_login'] === '') && isset($data['smtp_user'])) {
			$data['smtp_login'] = $data['smtp_user'];
		}

		if ((!isset($data['smtp_user']) || $data['smtp_user'] === '') && isset($data['smtp_login'])) {
			$data['smtp_user'] = $data['smtp_login'];
		}

		return $data;
	}
	
// Pobranie danych
function getData()
	{
		
	
	$dane = array();
	$dane = $this->mergeCmsSettingsData($dane);
	return $this->normalizeData($dane);
}
	
	
// Zapisywanie do Bazy
public function Save()
{
	$data = $_POST;
	//tipi::setMsg(print_r($_POST, true),1);
	if (!keyform::validateKey($data)) {
		tipi::setMsg('Sesja formularza wygasla, sprobuj ponownie.', 0);
		framework::Redirect();
	}

	unset($data['keyform']);
	$data = $this->normalizeData($data);
	$error = $this->SaveWeryfikacja($data);
	global $framework;
	
	if($error == 1){

		framework::Redirect();
	
	}else{
		
			if (!$this->hasCmsSettingsTable()) {
				tipi::setMsg('Magazyn ustawien (cms_settings) jest niedostepny. Uruchom migracje bazy danych.', 0);
				framework::Redirect();
				return;
			}

			foreach($data as $key => $val){
				if (is_array($val)) {
					continue;
				}

				$this->saveCmsSettingValue($key, $val);
				
			}

			if (class_exists('ReadModels', false)) {
				ReadModels::markDirtyForTags(array('config', 'settings', 'content', 'sitemap'));
			}

			try {
				\Tipi\Cache::flushTags(array('config', 'settings', 'content', 'sitemap'));
			} catch (\Throwable $e) {
				if (class_exists('logger')) {
					logger::addEvent(2, __FILE__, __LINE__, 'Settings cache flush warning: ' . $e->getMessage());
				}
			}

			Db::close();
			
			global $parameters;
			tipi::setMsg('Ustawienia zostały zapisane');
			framework::Redirect(); 
		
		
	}
	
}

public function TestSmtp()
{
	$data = $_POST;
	if (!keyform::validateKey($data)) {
		tipi::setMsg('Sesja formularza wygasla, sprobuj ponownie.', 0);
		framework::Redirect();
	}

	unset($data['keyform']);
	$data = $this->normalizeData($data);

	$host = trim((string) ($data['smtp_host'] ?? ''));
	$port = trim((string) ($data['smtp_port'] ?? '587'));
	$user = trim((string) ($data['smtp_login'] ?? ($data['smtp_user'] ?? '')));
	$pass = (string) ($data['smtp_pass'] ?? '');
	$from = trim((string) ($data['smtp_mail'] ?? ($data['smtp_from'] ?? '')));
	$to = trim((string) ($data['site_email'] ?? ''));
	if ($to === '') {
		$to = $from;
	}

	if ($host === '') {
		tipi::setMsg('Podaj adres serwera SMTP przed testem.', 0);
		framework::Redirect();
	}

	if ($port === '' || !ctype_digit($port)) {
		tipi::setMsg('Port SMTP musi byc liczba calkowita.', 0);
		framework::Redirect();
	}

	if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
		tipi::setMsg('Podaj poprawny adres e-mail nadawcy SMTP.', 0);
		framework::Redirect();
	}

	if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
		tipi::setMsg('Podaj poprawny adres e-mail kontaktowy lub SMTP, na ktory wyslac test.', 0);
		framework::Redirect();
	}

	$root = dirname(__DIR__, 4);
	$phpMailerPath = $root . '/sky/core/phpmailer.php';
	$smtpPath = $root . '/sky/core/smtp.php';
	if (is_file($phpMailerPath)) {
		require_once $phpMailerPath;
	}
	if (is_file($smtpPath)) {
		require_once $smtpPath;
	}

	if (!class_exists('PHPMailer')) {
		tipi::setMsg('Nie znaleziono klasy PHPMailer.', 0);
		framework::Redirect();
	}

	$secure = '';
	if (stripos($host, 'ssl://') === 0) {
		$secure = 'ssl';
		$host = substr($host, 6);
	} elseif (stripos($host, 'tls://') === 0) {
		$secure = 'tls';
		$host = substr($host, 6);
	} elseif ((int) $port === 465) {
		$secure = 'ssl';
	} elseif ((int) $port === 587) {
		$secure = 'tls';
	}

	try {
		$mailer = new PHPMailer();
		$mailer->CharSet = 'UTF-8';
		$mailer->isSMTP();
		$mailer->isHTML(true);
		$mailer->Host = $host;
		$mailer->Port = (int) $port;
		$mailer->SMTPAuth = ($user !== '' || $pass !== '');
		$mailer->Username = $user;
		$mailer->Password = $pass;
		if ($secure !== '') {
			$mailer->SMTPSecure = $secure;
		}
		$mailer->setFrom($from, 'TIPIcms SMTP test');
		$mailer->addAddress($to);
		$mailer->Subject = 'TIPIcms - test SMTP';
		$mailer->Body = '<p>Test konfiguracji SMTP z panelu TIPIcms zakonczyl sie powodzeniem.</p><p>Data: ' . htmlspecialchars(date('Y-m-d H:i:s'), ENT_QUOTES, 'UTF-8') . '</p>';
		$mailer->AltBody = 'Test konfiguracji SMTP z panelu TIPIcms zakonczyl sie powodzeniem. Data: ' . date('Y-m-d H:i:s');

		if ($mailer->send()) {
			if (class_exists('logger')) {
				logger::addEvent(1, __FILE__, __LINE__, 'Test SMTP OK: ' . $from . ' -> ' . $to . ' przez ' . $host . ':' . $port);
			}
			tipi::setMsg('Test SMTP zakonczony powodzeniem. Wyslano wiadomosc na ' . $to . '.');
		} else {
			if (class_exists('logger')) {
				logger::addEvent(2, __FILE__, __LINE__, 'Test SMTP blad: ' . $mailer->ErrorInfo);
			}
			tipi::setMsg('Test SMTP nie powiodl sie: ' . $mailer->ErrorInfo, 0);
		}
	} catch (Throwable $e) {
		if (class_exists('logger')) {
			logger::addEvent(3, __FILE__, __LINE__, 'Test SMTP wyjatek: ' . $e->getMessage());
		}
		tipi::setMsg('Test SMTP nie powiodl sie: ' . $e->getMessage(), 0);
	}

	framework::Redirect();
}
	
	
// weryfikacja danych 
function SaveWeryfikacja($data)
{
	
	$msg = $_SESSION['msg'] ?? array();
	$error = 0;
	//if($data['nazwa']==''){ $msg[0][] ='Brak - nazwy strony'; $msg[3][] = 'nazwa'; $error=1; }
	if (isset($data['smtp_mail']) && $data['smtp_mail'] !== '' && !filter_var($data['smtp_mail'], FILTER_VALIDATE_EMAIL)) {
		$msg[0][] = 'Podaj poprawny adres e-mail nadawcy SMTP.';
		$msg[3][] = 'smtp_mail';
		$error = 1;
	}

	if (isset($data['smtp_port']) && $data['smtp_port'] !== '' && !ctype_digit((string) $data['smtp_port'])) {
		$msg[0][] = 'Port SMTP musi byc liczba calkowita.';
		$msg[3][] = 'smtp_port';
		$error = 1;
	}

	foreach (array('tipi_profile', 'tipi_profile_bar', 'tipi_speculation_rules', 'tipi_speculation_prefetch', 'tipi_speculation_prerender', 'global_robots_noindex_nofollow') as $boolKey) {
		if (isset($data[$boolKey]) && !in_array((string) $data[$boolKey], array('0', '1'), true)) {
			$msg[0][] = 'Nieprawidlowa wartosc ustawienia tak/nie.';
			$msg[3][] = $boolKey;
			$error = 1;
		}
	}

	if (isset($data['tipi_speculation_eagerness']) && !in_array((string) $data['tipi_speculation_eagerness'], array('conservative', 'moderate', 'eager', 'immediate'), true)) {
		$msg[0][] = 'Nieprawidlowa wartosc eagerness dla Speculation Rules.';
		$msg[3][] = 'tipi_speculation_eagerness';
		$error = 1;
	}

	if($error==1){ $_SESSION['msg'] = $msg; }

	return $error; 
		
}



function getSites(){

	
	$dane = array();
	$result = Db::select(self::TABSITES, array('poziom' => '0'), '*', 'sort ASC');
	while ($row = Db::fetch($result)){  
			
		$dane[] = array('id'=>$row['id'], 'nazwa'=>$row['nazwa']);
	
	}
	Db::close();
	return $dane;



}

	private function getProjectRoot()
	{
		if (defined('ROOT_DIR')) {
			return ROOT_DIR;
		}

		return dirname(__DIR__, 4) . '/';
	}

	private function getBaseUrl()
	{
		global $sky;

		$baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
		if ($baseUrl !== '') {
			return $baseUrl;
		}

		$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
		$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

		return $protocol . '://' . $host;
	}

	public static function autoloadFrontendSitemapClass($classname)
	{
		if (class_exists($classname, false) || interface_exists($classname, false) || trait_exists($classname, false)) {
			return;
		}

		$rootDir = defined('ROOT_DIR') ? ROOT_DIR : dirname(__DIR__, 4) . '/';
		$class = strtolower((string) $classname);
		$paths = array(
			$rootDir . 'sky/local/' . $class . '.class.php',
			$rootDir . 'sky/core/' . $class . '.class.php',
			$rootDir . 'tipi/local/' . $class . '/' . $class . '.class.php',
			$rootDir . 'tipi/core/' . $class . '/' . $class . '.class.php',
			$rootDir . 'tipi/local/' . $class . '.php',
			$rootDir . 'tipi/core/' . $class . '.php',
		);

		foreach ($paths as $path) {
			if (is_file($path)) {
				require_once $path;
				return;
			}
		}
	}

	private function registerFrontendSitemapAutoloader()
	{
		if (self::$frontendSitemapAutoloaderRegistered) {
			return;
		}

		spl_autoload_register(array(__CLASS__, 'autoloadFrontendSitemapClass'), true, true);
		self::$frontendSitemapAutoloaderRegistered = true;
	}

	private function getSitemapModuleNames()
	{
		$modules = self::SITEMAP_MODULES;

		try {
			$result = Db::select('tipi_modules', array('status' => 'active'), 'name', 'sort ASC, name ASC');
			while ($row = Db::fetch($result)) {
				$name = trim((string) ($row['name'] ?? ''));
				if ($name !== '') {
					$modules[] = $name;
				}
			}
			Db::close();
		} catch (Throwable $e) {
			if (class_exists('logger')) {
				logger::addEvent(2, __FILE__, __LINE__, 'Blad pobierania modulow sitemap: ' . $e->getMessage());
			}
		}

		return array_values(array_unique($modules));
	}

	private function normalizeSitemapLoc($loc, $baseUrl)
	{
		$loc = trim((string) $loc);
		if ($loc === '') {
			return '';
		}

		$baseUrl = rtrim((string) $baseUrl, '/');
		if ($baseUrl === '') {
			return $loc;
		}

		if (strpos($loc, '://') === false) {
			if ($loc[0] === '/') {
				return $baseUrl . $loc;
			}

			return $baseUrl . '/' . ltrim($loc, '/');
		}

		$parts = parse_url($loc);
		if ($parts === false) {
			return '';
		}

		$path = $parts['path'] ?? '';
		$query = isset($parts['query']) ? '?' . $parts['query'] : '';
		$fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';

		if ($path === '') {
			return $baseUrl . $query . $fragment;
		}

		if ($path[0] !== '/') {
			$path = '/' . $path;
		}

		return $baseUrl . $path . $query . $fragment;
	}

	private function normalizeSitemapEntry($xml, $baseUrl)
	{
		if (!preg_match('/<loc>(.*?)<\/loc>/si', $xml, $match)) {
			return null;
		}

		$loc = $this->normalizeSitemapLoc(html_entity_decode($match[1], ENT_QUOTES, 'UTF-8'), $baseUrl);
		if ($loc === '') {
			return null;
		}

		$normalizedXml = preg_replace(
			'/<loc>.*?<\/loc>/si',
			'<loc>' . htmlspecialchars($loc, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</loc>',
			trim($xml),
			1
		);

		if ($normalizedXml === null) {
			return null;
		}

		return array(
			'loc' => $loc,
			'xml' => $normalizedXml,
		);
	}

	private function extractSitemapEntries($fragment, $baseUrl)
	{
		$entries = array();
		$fragment = trim((string) $fragment);
		if ($fragment === '') {
			return $entries;
		}

		$fragment = preg_replace('/<\?xml.*?\?>/si', '', $fragment);
		$fragment = preg_replace('/<\/?urlset[^>]*>/si', '', (string) $fragment);
		if ($fragment === null) {
			return $entries;
		}

		if (!preg_match_all('/<url\b[^>]*>.*?<\/url>/si', $fragment, $matches)) {
			return $entries;
		}

		foreach ($matches[0] as $urlXml) {
			$entry = $this->normalizeSitemapEntry($urlXml, $baseUrl);
			if ($entry === null) {
				continue;
			}

			$entries[$entry['loc']] = $entry['xml'];
		}

		return $entries;
	}

	private function collectSitemapEntries($baseUrl)
	{
		$this->registerFrontendSitemapAutoloader();
		$entries = array();
		$loadedModules = array();

		foreach ($this->getSitemapModuleNames() as $moduleName) {
			$className = ucfirst((string) $moduleName);

			if (!class_exists($className) || !method_exists($className, 'getSitemap')) {
				continue;
			}

			try {
				$provider = new $className();
				$fragment = $provider->getSitemap();
				foreach ($this->extractSitemapEntries($fragment, $baseUrl) as $loc => $xml) {
					$entries[$loc] = $xml;
				}
				$loadedModules[] = $moduleName;
			} catch (Throwable $e) {
				if (class_exists('logger')) {
					logger::addEvent(2, __FILE__, __LINE__, 'Blad providera sitemap [' . $moduleName . ']: ' . $e->getMessage());
				}
			}
		}

		return array(
			'entries' => $entries,
			'modules' => array_values(array_unique($loadedModules)),
		);
	}

	private function buildSitemapXml($baseUrl)
	{
		$collected = $this->collectSitemapEntries($baseUrl);
		$entries = $collected['entries'];
		$root = $this->getProjectRoot();

		foreach (array('llms.txt' => '0.40', 'llms-full.txt' => '0.30') as $file => $priority) {
			if (!is_file($root . $file)) {
				continue;
			}
			$loc = rtrim((string) $baseUrl, '/') . '/' . $file;
			if (isset($entries[$loc])) {
				continue;
			}
			$entries[$loc] = '<url><loc>' . htmlspecialchars($loc, ENT_QUOTES | ENT_XML1, 'UTF-8')
				. '</loc><priority>' . $priority . '</priority></url>';
		}

		$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

		foreach ($entries as $entryXml) {
			$xml .= $entryXml . "\n";
		}

		$xml .= '</urlset>' . "\n";

		return array(
			'xml' => $xml,
			'count' => count($entries),
			'modules' => $collected['modules'],
		);
	}

	private function updateRobotsTxt($robotsPath, $sitemapUrl)
	{
		$content = is_file($robotsPath) ? (string) @file_get_contents($robotsPath) : '';
		$existed = $content !== '';
		$canonicalBase = rtrim((string) $this->getBaseUrl(), '/') . '/';

		if (class_exists(\Tipi\Core\Seo\RobotsTxt::class)) {
			$newContent = \Tipi\Core\Seo\RobotsTxt::merge($content, (string) $sitemapUrl, $canonicalBase);
		} else {
			$desiredLine = 'Sitemap: ' . $sitemapUrl;
			if ($content === '') {
				$newContent = "User-agent: *\nAllow: /\n\n" . $desiredLine . "\n";
			} elseif (preg_match('/^Sitemap:\s*.*$/mi', $content)) {
				$replaced = preg_replace('/^Sitemap:\s*.*$/mi', $desiredLine, $content, 1);
				$newContent = is_string($replaced) ? $replaced : $content;
			} else {
				$newContent = rtrim($content) . "\n\n" . $desiredLine . "\n";
			}
		}

		if ($existed && $newContent === $content) {
			return 'unchanged';
		}

		$written = file_put_contents($robotsPath, $newContent, LOCK_EX);
		if ($written === false) {
			return 'error';
		}

		return $existed ? 'updated' : 'created';
	}

	public function getSitemapStatus()
	{
		$root = $this->getProjectRoot();
		$baseUrl = $this->getBaseUrl();
		$sitemapPath = $root . 'sitemap.xml';
		$robotsPath = $root . 'robots.txt';

		return array(
			'sitemap_path' => $sitemapPath,
			'sitemap_url' => $baseUrl . '/sitemap.xml',
			'sitemap_exists' => is_file($sitemapPath),
			'sitemap_mtime' => is_file($sitemapPath) ? @filemtime($sitemapPath) : null,
			'sitemap_size' => is_file($sitemapPath) ? @filesize($sitemapPath) : null,
			'robots_path' => $robotsPath,
			'robots_url' => $baseUrl . '/robots.txt',
			'robots_exists' => is_file($robotsPath),
			'robots_mtime' => is_file($robotsPath) ? @filemtime($robotsPath) : null,
			'robots_size' => is_file($robotsPath) ? @filesize($robotsPath) : null,
		);
	}

	private function loadIndexNowClass()
	{
		if (class_exists('\\Tipi\\Core\\Seo\\IndexNow', false)) {
			return;
		}

		$path = dirname(__DIR__, 4) . '/src/Tipi/Core/Seo/IndexNow.php';
		if (is_file($path)) {
			require_once $path;
		}
	}

	private function getIndexNowKey()
	{
		$data = $this->getData();
		return trim((string) ($data['indexnow_key'] ?? ''));
	}

	private function getIndexNowKeyPath($key)
	{
		return $this->getProjectRoot() . $key . '.txt';
	}

	private function getIndexNowKeyUrl($key)
	{
		return rtrim($this->getBaseUrl(), '/') . '/' . rawurlencode($key) . '.txt';
	}

	public function getIndexNowStatus()
	{
		$this->loadIndexNowClass();
		$key = $this->getIndexNowKey();
		$valid = class_exists('\\Tipi\\Core\\Seo\\IndexNow', false)
			&& \Tipi\Core\Seo\IndexNow::isValidKey($key);
		$path = $valid ? $this->getIndexNowKeyPath($key) : '';

		return array(
			'configured' => $valid,
			'key' => $key,
			'key_path' => $path,
			'key_url' => $valid ? $this->getIndexNowKeyUrl($key) : '',
			'key_file_exists' => $path !== '' && is_file($path),
		);
	}

	/** Zwraca tylko indeksowalne adresy stron menu i opublikowanych postow. */
	public function getIndexNowUrlOptions()
	{
		$this->registerFrontendSitemapAutoloader();
		$options = array();
		$baseUrl = $this->getBaseUrl();

		foreach (array('blocks' => 'Strona w menu', 'posts' => 'Post') as $moduleName => $sourceLabel) {
			$className = ucfirst($moduleName);
			if (!class_exists($className) || !method_exists($className, 'getSitemap')) {
				continue;
			}

			try {
				$provider = new $className();
				foreach ($this->extractSitemapEntries($provider->getSitemap(), $baseUrl) as $loc => $xml) {
					$options[$loc] = array('url' => $loc, 'source' => $sourceLabel);
				}
			} catch (Throwable $e) {
				if (class_exists('logger')) {
					logger::addEvent(2, __FILE__, __LINE__, 'Blad pobierania URL IndexNow [' . $moduleName . ']: ' . $e->getMessage());
				}
			}
		}

		return array_values($options);
	}

	public function GenerateIndexNowKey()
	{
		global $user;
		if (class_exists('Tipi') && Tipi::isAdminDemoAccess($user['access'] ?? '')) {
			tipi::setMsg('Konto DEMO nie moze zarzadzac integracja IndexNow.', 0);
			framework::Redirect();
		}
		if (!keyform::validateKey($_POST)) {
			tipi::setMsg('Sesja formularza wygasla, sprobuj ponownie.', 0);
			framework::Redirect();
		}

		$this->loadIndexNowClass();
		if (!class_exists('\\Tipi\\Core\\Seo\\IndexNow', false) || !$this->hasCmsSettingsTable()) {
			tipi::setMsg('Integracja IndexNow wymaga dostepnego magazynu cms_settings.', 0);
			framework::Redirect();
		}

		try {
			$key = \Tipi\Core\Seo\IndexNow::generateKey();
			if (!$this->saveCmsSettingValue('indexnow_key', $key)) {
				throw new RuntimeException('Nie udalo sie zapisac klucza IndexNow.');
			}
			if (file_put_contents($this->getIndexNowKeyPath($key), $key . "\n", LOCK_EX) === false) {
				throw new RuntimeException('Nie udalo sie zapisac pliku weryfikacyjnego w katalogu glownym.');
			}
			tipi::setMsg('Utworzono klucz i plik weryfikacyjny IndexNow.');
		} catch (Throwable $e) {
			if (class_exists('logger')) {
				logger::addEvent(2, __FILE__, __LINE__, 'Blad generowania klucza IndexNow: ' . $e->getMessage());
			}
			tipi::setMsg('Nie udalo sie przygotowac IndexNow: ' . $e->getMessage(), 0);
		}

		framework::Redirect();
	}

	public function SubmitIndexNow($all = false)
	{
		global $user;
		if (class_exists('Tipi') && Tipi::isAdminDemoAccess($user['access'] ?? '')) {
			tipi::setMsg('Konto DEMO nie moze wysylac adresow do IndexNow.', 0);
			framework::Redirect();
		}
		if (!keyform::validateKey($_POST)) {
			tipi::setMsg('Sesja formularza wygasla, sprobuj ponownie.', 0);
			framework::Redirect();
		}

		$this->loadIndexNowClass();
		$status = $this->getIndexNowStatus();
		if (empty($status['configured'])) {
			tipi::setMsg('Najpierw utworz klucz i plik weryfikacyjny IndexNow.', 0);
			framework::Redirect();
		}

		try {
			if (file_put_contents($status['key_path'], $status['key'] . "\n", LOCK_EX) === false) {
				throw new RuntimeException('Nie udalo sie odtworzyc pliku weryfikacyjnego IndexNow.');
			}

			$options = $this->getIndexNowUrlOptions();
			$available = array();
			foreach ($options as $option) {
				$available[$option['url']] = $option['url'];
			}
			$selected = array();
			foreach ((array) ($_POST['indexnow_urls'] ?? array()) as $url) {
				if (is_string($url)) {
					$selected[$url] = true;
				}
			}
			$urls = $all ? array_values($available) : array_values(array_intersect_key($available, $selected));
			if (empty($urls)) {
				throw new RuntimeException('Wybierz co najmniej jeden dostepny adres URL.');
			}

			$sent = 0;
			foreach (array_chunk($urls, \Tipi\Core\Seo\IndexNow::MAX_URLS_PER_REQUEST) as $batch) {
				$payload = \Tipi\Core\Seo\IndexNow::buildPayload($status['key'], $status['key_url'], $batch);
				$result = \Tipi\Core\Seo\IndexNow::submit($payload);
				if (empty($result['ok'])) {
					throw new RuntimeException('Bing odpowiedzial HTTP ' . (int) $result['http_code'] . ($result['error'] !== '' ? ': ' . $result['error'] : '.'));
				}
				$sent += count($batch);
			}
			if (class_exists('logger')) {
				logger::addEvent(1, __FILE__, __LINE__, 'IndexNow: wyslano ' . $sent . ' URL do Bing.');
			}
			tipi::setMsg('Wyslano do IndexNow/Bing ' . $sent . ' adresow URL.');
		} catch (Throwable $e) {
			if (class_exists('logger')) {
				logger::addEvent(2, __FILE__, __LINE__, 'Blad wysylki IndexNow: ' . $e->getMessage());
			}
			tipi::setMsg('Nie udalo sie wyslac adresow do IndexNow: ' . $e->getMessage(), 0);
		}

		framework::Redirect();
	}

	public function GenerateSitemap()
	{
		$data = $_POST;
		if (!keyform::validateKey($data)) {
			tipi::setMsg('Sesja formularza wygasla, sprobuj ponownie.', 0);
			framework::Redirect();
		}

		try {
			$status = $this->getSitemapStatus();
			$built = $this->buildSitemapXml($this->getBaseUrl());

			if (file_put_contents($status['sitemap_path'], $built['xml'], LOCK_EX) === false) {
				throw new RuntimeException('Nie udalo sie zapisac sitemap.xml');
			}

			$robotsState = $this->updateRobotsTxt($status['robots_path'], $status['sitemap_url']);
			if ($robotsState === 'error') {
				throw new RuntimeException('Nie udalo sie zaktualizowac robots.txt');
			}

			if (class_exists('logger')) {
				logger::addEvent(1, __FILE__, __LINE__, 'Wygenerowano sitemap.xml z ' . $built['count'] . ' URL; moduly: ' . implode(',', $built['modules']));
			}

			$message = 'Wygenerowano sitemap.xml (' . $built['count'] . ' URL)';
			if ($robotsState === 'created') {
				$message .= ' i utworzono robots.txt.';
			} elseif ($robotsState === 'updated') {
				$message .= ' oraz zaktualizowano robots.txt.';
			} else {
				$message .= '.';
			}

			tipi::setMsg($message);
		} catch (Throwable $e) {
			if (class_exists('logger')) {
				logger::addEvent(2, __FILE__, __LINE__, 'Blad generowania sitemap z panelu: ' . $e->getMessage());
			}

			tipi::setMsg('Nie udalo sie wygenerowac sitemap: ' . $e->getMessage(), 0);
		}

		framework::Redirect();
	}

	public function getApiStatus()
	{
		$this->loadApiAuthClass();
		if (class_exists('\Tipi\Api\ApiAuth', false)) {
			return \Tipi\Api\ApiAuth::status();
		}

		return array('configured' => false, 'rotated_at' => null);
	}

	public function RotateApiToken()
	{
		global $user;

		if (class_exists('Tipi') && Tipi::isAdminDemoAccess($user['access'] ?? '')) {
			tipi::setMsg('Konto DEMO nie moze zarzadzac tokenem API.', 0);
			framework::Redirect();
		}

		$data = $_POST;
		if (!keyform::validateKey($data)) {
			tipi::setMsg('Sesja formularza wygasla, sprobuj ponownie.', 0);
			framework::Redirect();
		}

		$this->loadApiAuthClass();
		if (!class_exists('\Tipi\Api\ApiAuth', false)) {
			tipi::setMsg('Modul API nie jest dostepny.', 0);
			framework::Redirect();
		}

		try {
			$result = \Tipi\Api\ApiAuth::rotateWriteToken();
			$_SESSION['tipi_api_new_token'] = $result['token'];
			if (class_exists('\Tipi\Admin\AuditLog', false)) {
				\Tipi\Admin\AuditLog::record('api.token.rotate', 'api', 'write_token');
			}
			tipi::setMsg('Wygenerowano nowy token API. Skopiuj go teraz — nie bedzie ponownie wyswietlony.');
		} catch (Throwable $e) {
			if (class_exists('logger')) {
				logger::addEvent(2, __FILE__, __LINE__, 'RotateApiToken: ' . $e->getMessage());
			}
			tipi::setMsg('Nie udalo sie wygenerowac tokenu API: ' . $e->getMessage(), 0);
		}

		framework::Redirect();
	}

	private function loadApiAuthClass()
	{
		if (class_exists('\Tipi\Api\ApiAuth', false)) {
			return;
		}

		$apiAuthPath = dirname(__DIR__, 4) . '/src/Tipi/Api/ApiAuth.php';
		if (is_file($apiAuthPath)) {
			require_once $apiAuthPath;
		}
	}


}
?> 
