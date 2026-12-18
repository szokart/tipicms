<?php

require_once dirname(__DIR__, 2) . '/src/Tipi/Security/SettingSecret.php';

class CmsSettingsStore
{
	const TAB = 'cms_settings';
	const DEFAULT_SCOPE = 'core';

	public static function isAvailable()
	{
		try {
			return count(Db::getTableColumns(self::TAB)) > 0;
		} catch (Throwable $e) {
			return false;
		}
	}

	public static function getValues(array $keys, $scope = self::DEFAULT_SCOPE, array $defaults = array())
	{
		if (empty($keys) || !self::isAvailable()) {
			return $defaults;
		}

		$data = $defaults;
		$result = Db::select(self::TAB, array('scope' => $scope, 'key' => array_values(array_unique($keys))));
		while ($row = Db::fetch($result)) {
			$key = (string) ($row['key'] ?? '');
			if ($key === '') {
				continue;
			}

			$data[$key] = (string) ($row['value'] ?? '');
		}
		Db::close();

		return \Tipi\Security\SettingSecret::revealAll($data);
	}

	public static function getScopeValues($scope = self::DEFAULT_SCOPE, array $defaults = array())
	{
		if (!self::isAvailable()) {
			return $defaults;
		}

		$data = $defaults;
		$result = Db::select(self::TAB, array('scope' => $scope));
		while ($row = Db::fetch($result)) {
			$key = (string) ($row['key'] ?? '');
			if ($key === '') {
				continue;
			}

			$data[$key] = (string) ($row['value'] ?? '');
		}
		Db::close();

		return \Tipi\Security\SettingSecret::revealAll($data);
	}

	public static function save($key, $value, array $meta = array(), $scope = self::DEFAULT_SCOPE)
	{
		if (!self::isAvailable()) {
			return false;
		}

		$key = trim((string) $key);
		if ($key === '') {
			return false;
		}

		$columns = Db::getTableColumns(self::TAB);
		$stored = self::normalizeValue($value);
		if (in_array($key, \Tipi\Security\SettingSecret::KEYS, true)) {
			$stored = \Tipi\Security\SettingSecret::protect($stored);
		}
		$payload = array(
			'value' => $stored,
		);

		if (in_array('value_type', $columns, true)) {
			$payload['value_type'] = (string) ($meta['value_type'] ?? self::detectValueType($key, $value));
		}
		if (in_array('label', $columns, true)) {
			$payload['label'] = (string) ($meta['label'] ?? $key);
		}
		if (in_array('is_public', $columns, true)) {
			$payload['is_public'] = !empty($meta['is_public']) ? 1 : 0;
		}

		if (self::exists($scope, $key)) {
			return Db::update(self::TAB, $payload, array('scope' => $scope, 'key' => $key));
		}

		$insertData = array_merge(
			array(
				'scope' => (string) $scope,
				'key' => $key,
			),
			$payload
		);

		return Db::insert(self::TAB, $insertData);
	}

	private static function exists($scope, $key)
	{
		$result = Db::select(self::TAB, array('scope' => $scope, 'key' => $key), '*');
		$exists = Db::fetch($result) !== false;
		Db::close();

		return $exists;
	}

	private static function normalizeValue($value)
	{
		if (is_bool($value)) {
			return $value ? '1' : '0';
		}

		if (is_array($value) || is_object($value)) {
			$encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			return $encoded === false ? '' : $encoded;
		}

		return trim((string) $value);
	}

	private static function detectValueType($key, $value)
	{
		$passwordKeys = array('smtp_pass');
		$intKeys = array(
			'home_site',
			'smtp_port',
			'gallery_thumb_width',
			'gallery_full_width',
			'gallery_webp_quality',
		);
		$textKeys = array('meta_desc', 'contact_address');

		if (in_array($key, $passwordKeys, true)) {
			return 'password';
		}

		if (is_array($value) || is_object($value)) {
			return 'json';
		}

		if (is_bool($value)) {
			return 'bool';
		}

		if (in_array($key, $intKeys, true) || ctype_digit((string) $value)) {
			return 'int';
		}

		if (in_array($key, $textKeys, true) || strlen((string) $value) > 255) {
			return 'text';
		}

		return 'string';
	}
}