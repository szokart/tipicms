<?php

declare(strict_types=1);

return [[
    'tag' => 'gallery',
    'label' => 'Galeria',
    'description' => 'Wyświetla album galerii o podanym ID.',
    'params' => [
        ['name' => 'id', 'type' => 'int', 'label' => 'ID galerii', 'default' => '0', 'max' => 99999],
    ],
    'render' => static function (array $params): string {
        $galleryId = (int) ($params['id'] ?? 0);
        if ($galleryId <= 0 || !class_exists('Wind', false)) {
            return '';
        }

        return Wind::popTresc('[galeria=' . $galleryId . ']');
    },
]];
