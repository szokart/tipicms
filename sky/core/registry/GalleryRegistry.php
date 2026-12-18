<?php

declare(strict_types=1);

class GalleryRegistry
{
    /** @return list<array<string, mixed>> */
    public static function getActiveInMenu(): array
    {
        $producer = static function (): array {
            if (class_exists('ReadModels', false)) {
                $readModel = ReadModels::getGalleryActiveInMenu();
                if ($readModel !== null) {
                    return $readModel;
                }
            }

            $items = [];
            $result = Db::select('gallery', ['status' => '1', 'in_menu' => '1'], '*', 'sort ASC, id ASC');
            while ($row = Db::fetch($result)) {
                $items[] = $row;
            }
            Db::close();

            return $items;
        };

        try {
            return \Tipi\Cache::remember('registry.gallery.menu', 1800, $producer, ['gallery', 'menu']);
        } catch (\Throwable $e) {
            return $producer();
        }
    }
}
