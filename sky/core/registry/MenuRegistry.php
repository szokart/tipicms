<?php

declare(strict_types=1);

class MenuRegistry
{
    /** @return array<int, list<array<string, mixed>>> */
    public static function getTree(): array
    {
        $producer = static function (): array {
            if (class_exists('ReadModels', false)) {
                $readModel = ReadModels::getMenuTree();
                if ($readModel !== null) {
                    return $readModel;
                }
            }

            $menu = [];

            $result = Db::select('root', ['in_menu' => ['1', '3']], '*', 'rodzic ASC, sort ASC, id');
            while ($row = Db::fetch($result)) {
                $surl = '';
                if ((int) ($row['typ'] ?? 0) === 5) {
                    $surl = (string) ($row['tresc'] ?? '');
                }
                $parent = (int) ($row['rodzic'] ?? 0);
                $menu[$parent][] = [
                    'id' => (int) ($row['id'] ?? 0),
                    'url' => (string) ($row['url'] ?? ''),
                    'typ' => (int) ($row['typ'] ?? 0),
                    'nazwa' => (string) ($row['nazwa'] ?? ''),
                    'surl' => $surl,
                ];
            }
            Db::close();

            return $menu;
        };

        try {
            return \Tipi\Cache::remember('registry.menu.tree', 3600, $producer, ['menu', 'root']);
        } catch (\Throwable $e) {
            return $producer();
        }
    }

    /** @return list<array<string, mixed>> */
    public static function getTopLevel(): array
    {
        $producer = static function (): array {
            if (class_exists('ReadModels', false)) {
                $readModel = ReadModels::getMenuTopLevel();
                if ($readModel !== null) {
                    return $readModel;
                }
            }

            $menu = [];
            $result = Db::select('root', ['in_menu' => ['1', '3'], 'rodzic' => '0'], '*', 'sort ASC, id');
            while ($row = Db::fetch($result)) {
                $surl = '';
                if ((int) ($row['typ'] ?? 0) === 5) {
                    $surl = (string) ($row['tresc'] ?? '');
                }
                $menu[] = [
                    'id' => (int) ($row['id'] ?? 0),
                    'url' => (string) ($row['url'] ?? ''),
                    'typ' => (int) ($row['typ'] ?? 0),
                    'nazwa' => (string) ($row['nazwa'] ?? ''),
                    'surl' => $surl,
                ];
            }
            Db::close();

            return $menu;
        };

        try {
            return \Tipi\Cache::remember('registry.menu.top', 3600, $producer, ['menu', 'root']);
        } catch (\Throwable $e) {
            return $producer();
        }
    }
}
