<?php

$typy = array();

if (!class_exists('Gallery', false)) {
	$galleryClass = dirname(__DIR__, 4) . '/tipi/core/gallery/gallery.class.php';
	if (is_file($galleryClass)) {
		require_once $galleryClass;
	}
}

if (class_exists('Gallery', false)) {
	$gallery = new Gallery();
	$typy = $gallery->getOptionGallery();
}

echo xform::addField(array(
	'label' => 'Album zdjęć',
	'name' => 'tresc',
	'value' => tipi::val($data, 'tresc'),
	'typ' => 'select',
	'values' => is_array($typy) ? $typy : array()
));

