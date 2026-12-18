<?php

declare(strict_types=1);

class PageRegistry
{
    /** @return array<string, mixed>|null */
    public static function getById(int $pageId): ?array
    {
        if ($pageId <= 0) {
            return null;
        }

        $producer = static function () use ($pageId): ?array {
            $result = Db::select('root', ['id' => $pageId], '*', null, '1');
            $row = $result ? Db::fetch($result) : false;
            Db::close();

            return $row ?: null;
        };

        try {
            return \Tipi\Cache::remember('registry.page.' . $pageId, 1800, $producer, ['root', 'pages']);
        } catch (\Throwable $e) {
            return $producer();
        }
    }
}
