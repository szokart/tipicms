<?php

declare(strict_types=1);

/**
 * Stuby legacy klas i stałych dla PHPStan (runtime TIPIcms ładuje je przez autoloader).
 */

namespace {
    if (!defined('ROOT_DIR')) {
        define('ROOT_DIR', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
    }

    if (!defined('TIPI_VERSION')) {
        define('TIPI_VERSION', '3.1.0');
    }

    if (!function_exists('tipi_admin_fs_path')) {
        function tipi_admin_fs_path(string $path): string
        {
            return $path;
        }
    }

    if (!class_exists('logger', false)) {
        class logger
        {
            public static function addEvent(int $level, string $file, int $line, string $message): void
            {
            }
        }
    }

    if (!class_exists('NewsletterModule', false)) {
        class NewsletterModule
        {
            public function validateAction(): bool
            {
                return false;
            }
        }
    }

    if (!class_exists('Db', false)) {
        class Db
        {
            /** @param array<int|string, mixed> $params */
            public static function query(string $query, array $params = []): \PDOStatement|false
            {
                return false;
            }

            /** @param array<string, mixed>|string|list<mixed>|null $where */
            public static function select(
                string $table,
                string|array|null $where = null,
                string $select = '*',
                ?string $sort = null,
                ?string $limit = null,
                array $params = []
            ): \PDOStatement|false {
                return false;
            }

            /** @param array<string, mixed> $data */
            public static function insert(string $table, array $data): \PDOStatement|false
            {
                return false;
            }

            /** @param array<string, mixed> $data @param array<string, mixed>|string $where @param array<int|string, mixed> $whereParams */
            public static function update(string $table, array $data, string|array $where = [], array $whereParams = []): \PDOStatement|false
            {
                return false;
            }

            public static function close(): void
            {
            }

            public static function lastInsertId(): string|false
            {
                return '0';
            }

            /** @return list<string> */
            public static function getTableColumns(string $table): array
            {
                return [];
            }

            /** @return array<string, mixed>|false */
            public static function fetch(\PDOStatement|false $statement, string $mode = 'ASSOC'): array|false
            {
                return false;
            }
        }
    }

    if (!class_exists('CmsSettingsStore', false)) {
        class CmsSettingsStore
        {
            public static function isAvailable(): bool
            {
                return false;
            }

            /** @param list<string> $keys @param array<string, string> $defaults */
            /** @return array<string, string> */
            public static function getValues(array $keys, string $scope = 'core', array $defaults = []): array
            {
                return $defaults;
            }

            /** @param array<string, mixed> $meta */
            public static function save(string $key, mixed $value, array $meta = [], string $scope = 'core'): bool
            {
                return false;
            }
        }
    }

    if (!class_exists('Wind', false)) {
        class Wind
        {
            public static function getSky(int $ext = 1): array
            {
                return [];
            }

            public static function getInfo(string $name): ?string
            {
                return null;
            }

            public static function CreoLink(string $text): string
            {
                return $text;
            }

            /** @param array<string, mixed> $mailData */
            public static function sendMail(array $mailData): bool
            {
                return false;
            }

            /** @return array<string, mixed> */
            public static function getCacheStats(): array
            {
                return [];
            }
        }
    }

    if (!class_exists('wind', false)) {
        class wind extends Wind
        {
        }
    }

    if (!class_exists('ReadModels', false)) {
        class ReadModels
        {
            /** @return list<array<string, mixed>>|null */
            public static function getMenuTopLevel(): ?array
            {
                return null;
            }

            /** @return array<int, list<array<string, mixed>>>|null */
            public static function getMenuTree(): ?array
            {
                return null;
            }

            /** @return list<array<string, mixed>>|null */
            public static function getPostsListing(?int $section, int $offset, int $limit): ?array
            {
                return null;
            }

            /** @return list<array<string, mixed>>|null */
            public static function getGalleryActiveInMenu(): ?array
            {
                return null;
            }

            /** @param list<string> $tags */
            public static function markDirtyForTags(array $tags): void
            {
            }
        }
    }

    if (!class_exists('TipiBackup', false)) {
        class TipiBackup
        {
            public function __construct(string $root, ?string $backupDir = null)
            {
            }

            /** @return array<string, mixed> */
            public function planRestore(string $target, bool $dryRun = false): array
            {
                return [];
            }

            /** @return list<string> */
            public function applyRetention(int $retention, bool $dryRun = false): array
            {
                return [];
            }
        }
    }

    if (!class_exists('TipiWebhooks', false)) {
        class TipiWebhooks
        {
            public static function signature(string $payload, string $secret): string
            {
                return '';
            }

            public static function matchesEvent(string $pattern, string $event): bool
            {
                return false;
            }

            public static function retryDelay(int $attempt): int
            {
                return 0;
            }

            /** @param array<string, mixed> $payload */
            public static function dispatch(string $event, array $payload = []): int
            {
                return 0;
            }

            /** @return array{processed: int, sent: int, failed: int, deferred: int} */
            public static function processQueue(int $limit = 20): array
            {
                return ['processed' => 0, 'sent' => 0, 'failed' => 0, 'deferred' => 0];
            }
        }
    }

    if (!class_exists('Gallery', false)) {
        class Gallery
        {
            public function getGaleria(string $id, ?string $unused = null, int $full = 0): string
            {
                return '';
            }

            public function getZajawkaGalerii(string $id): string
            {
                return '';
            }
        }
    }

    if (!class_exists('SiteIndex', false)) {
        class SiteIndex
        {
            public static function clearCache(): void
            {
            }
        }
    }
}
