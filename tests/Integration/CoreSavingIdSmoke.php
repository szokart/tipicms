<?php

declare(strict_types=1);

namespace Tipi {
    final class Cache
    {
        public static function flushTags(array $tags): void
        {
        }
    }
}

namespace {
    final class Db
    {
        public static string $lastId = '42';

        public static function insert(string $table, array $data): object
        {
            return new \stdClass();
        }

        public static function lastInsertId(): string
        {
            return self::$lastId;
        }
    }

    final class ReadModels
    {
        public static function markDirtyForTags(array $tags): void
        {
            Db::$lastId = '0';
        }
    }

    require_once dirname(__DIR__, 2) . '/tipiadmin/sky/core/core.class.php';

    final class SavingIdCore extends Core
    {
        protected function getCacheTags(int $id = 0, ?string $tableName = null): array
        {
            return ['posts'];
        }
    }

    $core = new SavingIdCore();
    $core->setTab('posts');
    $core->setName('Artykuł');
    $savedId = null;
    $saved = $core->Saving(['nazwa' => 'Test'], 0, null, 0, $savedId);
    if (!$saved || $savedId !== 42) {
        fwrite(STDERR, "ID wpisu utracone podczas invalidacji cache.\n");
        exit(1);
    }

    echo "Core saving ID smoke OK\n";
}
