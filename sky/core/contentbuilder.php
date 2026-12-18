<?php

declare(strict_types=1);

use Tipi\Core\ContentBuilder\AccessibilityValidator;
use Tipi\Core\ContentBuilder\Document;
use Tipi\Core\ContentBuilder\Renderer;

foreach ([
    '/../../src/Tipi/Core/ContentBuilder/BlockType.php',
    '/../../src/Tipi/Core/ContentBuilder/TextBlock.php',
    '/../../src/Tipi/Core/ContentBuilder/ImageBlock.php',
    '/../../src/Tipi/Core/ContentBuilder/HeadingBlock.php',
    '/../../src/Tipi/Core/ContentBuilder/ButtonBlock.php',
    '/../../src/Tipi/Core/ContentBuilder/SpacerBlock.php',
    '/../../src/Tipi/Core/ContentBuilder/EmbedBlock.php',
    '/../../src/Tipi/Core/ContentBuilder/DownloadBlock.php',
    '/../../src/Tipi/Core/ContentBuilder/FaqBlock.php',
    '/../../src/Tipi/Core/ContentBuilder/FormBlock.php',
    '/../../src/Tipi/Core/ContentBuilder/WidgetRegistry.php',
    '/../../src/Tipi/Core/ContentBuilder/WidgetBlock.php',
    '/../../src/Tipi/Core/ContentBuilder/BlockRegistry.php',
    '/../../src/Tipi/Core/ContentBuilder/Document.php',
    '/../../src/Tipi/Core/ContentBuilder/Sanitizer.php',
    '/../../src/Tipi/Core/ContentBuilder/Renderer.php',
    '/../../src/Tipi/Core/ContentBuilder/ColorContrast.php',
    '/../../src/Tipi/Core/ContentBuilder/AccessibilityValidator.php',
] as $relativeFile) {
    $file = __DIR__ . $relativeFile;
    if (is_file($file)) {
        require_once $file;
    }
}

if (class_exists(\Tipi\Core\ContentBuilder\WidgetRegistry::class)) {
    \Tipi\Core\ContentBuilder\WidgetRegistry::boot(dirname(__DIR__, 2));
}

final class ContentBuilder
{
    /**
     * @param array<string, mixed> $data
     *
     * @return array{enabled: bool, mode: string, profile: string, document: array{schema_version: int, rows: list<array<string, mixed>>}}
     */
    public static function extractPayload(array &$data): array
    {
        $enabled = array_key_exists('content_mode', $data) || array_key_exists('builder_document', $data);
        $mode = (($data['content_mode'] ?? 'wysiwyg') === 'builder') ? 'builder' : 'wysiwyg';
        $profile = self::rendererProfile((string) ($data['renderer_profile'] ?? self::defaultRendererProfile()));
        $json = is_string($data['builder_document'] ?? null) ? $data['builder_document'] : '';
        unset($data['content_mode'], $data['builder_document'], $data['renderer_profile']);

        return ['enabled' => $enabled, 'mode' => $mode, 'profile' => $profile, 'document' => Document::fromJson($json)];
    }

    /**
     * Schematy widgetow modulowych dla edytora buildera.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function widgetSchemas(): array
    {
        if (!class_exists(\Tipi\Core\ContentBuilder\WidgetRegistry::class)) {
            return [];
        }
        return \Tipi\Core\ContentBuilder\WidgetRegistry::schemas();
    }

    /** @return array<string, mixed> */
    public static function getState(string $entityType, int $entityId): array
    {
        $fallback = ['mode' => 'wysiwyg', 'profile' => self::defaultRendererProfile(), 'document' => Document::empty(), 'version' => 0];
        if ($entityId <= 0 || !class_exists('Db', false)) {
            return $fallback;
        }

        try {
            $result = Db::select('cms_content_layouts', [
                'entity_type' => self::entityType($entityType),
                'entity_id' => $entityId,
            ]);
            $row = Db::fetch($result);
            if (!is_array($row)) {
                return $fallback;
            }

            return [
                'mode' => ($row['content_mode'] ?? '') === 'builder' ? 'builder' : 'wysiwyg',
                'profile' => self::rendererProfile((string) ($row['renderer_profile'] ?? 'bootstrap_3')),
                'document' => Document::fromJson((string) ($row['schema_json'] ?? '')),
                'version' => (int) ($row['version'] ?? 0),
            ];
        } catch (Throwable) {
            return $fallback;
        }
    }

    /** @return array<string, mixed> */
    public static function getEditorState(string $entityType, int $entityId, string $legacyHtml): array
    {
        $state = self::getState($entityType, $entityId);
        if ((int) ($state['version'] ?? 0) === 0 && trim($legacyHtml) !== '') {
            $state['document'] = Document::normalize([
                'rows' => [[
                    'columns' => [[
                        'width' => 12,
                        'blocks' => [['type' => 'text', 'content' => $legacyHtml]],
                    ]],
                ]],
            ]);
        }

        $draft = self::getDraft($entityType, $entityId);
        if ($draft !== null && (int) $draft['base_version'] === (int) $state['version']) {
            $state['mode'] = $draft['mode'];
            $state['profile'] = $draft['profile'];
            $state['document'] = $draft['document'];
            $state['draft_restored'] = true;
            $state['draft_updated_at'] = $draft['updated_at'];
        } else {
            $state['draft_restored'] = false;
            $state['draft_updated_at'] = null;
        }
        $state['draft_conflict'] = $draft !== null
            && (int) $draft['base_version'] !== (int) $state['version'];
        $state['conflicting_draft'] = $state['draft_conflict'] ? $draft : null;

        return $state;
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array{base_version: int, updated_at: string}
     */
    public static function saveDraft(
        string $entityType,
        int $entityId,
        int $baseVersion,
        array $payload
    ): array {
        $userId = self::currentUserId();
        if ($entityId <= 0 || $userId <= 0 || !class_exists('Db', false)) {
            throw new RuntimeException('Szkic moze zostac zapisany dopiero dla istniejacej tresci.');
        }

        $entityType = self::entityType($entityType);
        $state = self::getState($entityType, $entityId);
        if ((int) $state['version'] !== max(0, $baseVersion)) {
            throw new DomainException('Opublikowana tresc zmienila sie od otwarcia edytora. Odswiez formularz.');
        }

        $mode = ($payload['mode'] ?? '') === 'builder' ? 'builder' : 'wysiwyg';
        $profile = self::rendererProfile((string) ($payload['profile'] ?? 'bootstrap_3'));
        $json = Document::encode(Document::normalize(is_array($payload['document'] ?? null) ? $payload['document'] : []));
        $where = ['entity_type' => $entityType, 'entity_id' => $entityId, 'user_id' => $userId];
        $existing = Db::select('cms_content_drafts', $where);
        $row = Db::fetch($existing);
        $data = [
            'base_version' => max(0, $baseVersion),
            'content_mode' => $mode,
            'renderer_profile' => $profile,
            'schema_version' => Document::SCHEMA_VERSION,
            'schema_json' => $json,
        ];

        if (is_array($row)) {
            $saved = Db::update('cms_content_drafts', $data, ['id' => (int) $row['id']]);
        } else {
            $saved = Db::insert('cms_content_drafts', array_merge($where, $data));
        }
        if ($saved === false) {
            throw new RuntimeException('Nie udalo sie zapisac szkicu.');
        }

        return ['base_version' => max(0, $baseVersion), 'updated_at' => date('Y-m-d H:i:s')];
    }

    public static function deleteDraft(string $entityType, int $entityId): void
    {
        $userId = self::currentUserId();
        if ($entityId <= 0 || $userId <= 0 || !class_exists('Db', false)) {
            return;
        }

        try {
            Db::delete('cms_content_drafts', [
                'entity_type' => self::entityType($entityType),
                'entity_id' => $entityId,
                'user_id' => $userId,
            ]);
        } catch (Throwable) {
            // Starsze wdrozenie moze jeszcze nie miec migracji szkicow.
        }
    }

    /** @return list<array<string, mixed>> */
    public static function getRevisions(string $entityType, int $entityId, int $limit = 30): array
    {
        if ($entityId <= 0 || !class_exists('Db', false)) {
            return [];
        }
        $layoutResult = Db::select('cms_content_layouts', [
            'entity_type' => self::entityType($entityType),
            'entity_id' => $entityId,
        ]);
        $layout = Db::fetch($layoutResult);
        if (!is_array($layout)) {
            return [];
        }

        $result = Db::select(
            'cms_content_revisions',
            ['layout_id' => (int) $layout['id']],
            'id, version, content_mode, renderer_profile, created_by, created_at',
            'version DESC',
            (string) max(1, min(100, $limit))
        );
        return Db::fetchAll($result);
    }

    public static function publishDraft(string $entityType, int $entityId, int $baseVersion): int
    {
        $entityType = self::entityType($entityType);
        $draft = self::getDraft($entityType, $entityId);
        if ($draft === null) {
            throw new RuntimeException('Brak zapisanego szkicu do publikacji.');
        }
        $state = self::getState($entityType, $entityId);
        if ((int) $state['version'] !== max(0, $baseVersion)
            || (int) $draft['base_version'] !== (int) $state['version']) {
            throw new DomainException('Tresc zostala zmieniona. Odswiez formularz przed publikacja.');
        }
        if ($draft['mode'] !== 'builder') {
            throw new RuntimeException('Osobna publikacja dotyczy szkicu Builder DIV. Tryb WYSIWYG zapisz formularzem strony.');
        }

        $legacyHtml = self::legacyHtml($entityType, $entityId);
        if (!self::save($entityType, $entityId, $draft, $legacyHtml)) {
            throw new RuntimeException('Nie udalo sie opublikowac szkicu.');
        }
        return (int) self::getState($entityType, $entityId)['version'];
    }

    public static function rollback(string $entityType, int $entityId, int $targetVersion): int
    {
        $entityType = self::entityType($entityType);
        $state = self::getState($entityType, $entityId);
        if ((int) $state['version'] <= 0 || $targetVersion <= 0) {
            throw new RuntimeException('Brak wersji do przywrocenia.');
        }
        $layoutResult = Db::select('cms_content_layouts', [
            'entity_type' => $entityType,
            'entity_id' => $entityId,
        ]);
        $layout = Db::fetch($layoutResult);
        if (!is_array($layout)) {
            throw new RuntimeException('Layout nie istnieje.');
        }
        $revisionResult = Db::select('cms_content_revisions', [
            'layout_id' => (int) $layout['id'],
            'version' => $targetVersion,
        ]);
        $revision = Db::fetch($revisionResult);
        if (!is_array($revision)) {
            throw new RuntimeException('Wybrana rewizja nie istnieje.');
        }

        $newVersion = (int) $state['version'] + 1;
        $layoutData = [
            'content_mode' => ($revision['content_mode'] ?? '') === 'builder' ? 'builder' : 'wysiwyg',
            'renderer_profile' => self::rendererProfile((string) ($revision['renderer_profile'] ?? 'bootstrap_3')),
            'schema_version' => (int) ($revision['schema_version'] ?? Document::SCHEMA_VERSION),
            'schema_json' => Document::encode(Document::fromJson((string) ($revision['schema_json'] ?? ''))),
            'version' => $newVersion,
        ];
        $legacyHtml = (string) ($revision['legacy_html'] ?? '');

        if (!Db::beginTransaction()) {
            throw new RuntimeException('Nie udalo sie rozpoczac rollbacku.');
        }
        try {
            $layoutSaved = Db::update('cms_content_layouts', $layoutData, ['id' => (int) $layout['id']]);
            $entitySaved = Db::update(self::entityTable($entityType), ['tresc' => $legacyHtml], ['id' => $entityId]);
            $revisionSaved = Db::insert('cms_content_revisions', [
                'layout_id' => (int) $layout['id'],
                'version' => $newVersion,
                'content_mode' => $layoutData['content_mode'],
                'renderer_profile' => $layoutData['renderer_profile'],
                'schema_version' => $layoutData['schema_version'],
                'schema_json' => $layoutData['schema_json'],
                'legacy_html' => $legacyHtml,
                'created_by' => self::currentUserId() ?: null,
            ]);
            if ($layoutSaved === false || $entitySaved === false || $revisionSaved === false || !Db::commit()) {
                Db::rollback();
                throw new RuntimeException('Nie udalo sie zapisac rollbacku.');
            }
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }

        self::deleteDraft($entityType, $entityId);
        self::recordAudit('content_builder.rollback', $entityType, $entityId, [
            'version' => $newVersion,
            'restored_version' => $targetVersion,
        ]);
        self::invalidate($entityType);
        return $newVersion;
    }

    /** @param array<string, mixed> $payload */
    public static function save(string $entityType, int $entityId, array $payload, string $legacyHtml): bool
    {
        if ($entityId <= 0 || !class_exists('Db', false)) {
            return false;
        }

        $entityType = self::entityType($entityType);
        $state = self::getState($entityType, $entityId);
        $version = max(1, (int) $state['version'] + 1);
        $mode = ($payload['mode'] ?? '') === 'builder' ? 'builder' : 'wysiwyg';
        $profile = self::rendererProfile((string) ($payload['profile'] ?? $state['profile'] ?? 'bootstrap_3'));
        $document = Document::normalize(is_array($payload['document'] ?? null) ? $payload['document'] : []);
        if ($mode === 'builder' && class_exists(AccessibilityValidator::class, false)) {
            AccessibilityValidator::assertPublishable($document);
        }
        $json = Document::encode($document);
        $existing = Db::select('cms_content_layouts', ['entity_type' => $entityType, 'entity_id' => $entityId]);
        $row = Db::fetch($existing);
        $data = [
            'content_mode' => $mode,
            'renderer_profile' => $profile,
            'schema_version' => Document::SCHEMA_VERSION,
            'schema_json' => $json,
            'version' => $version,
        ];

        if (!Db::beginTransaction()) {
            return false;
        }

        try {
            if (is_array($row)) {
                $saved = Db::update('cms_content_layouts', $data, ['id' => (int) $row['id']]);
                $layoutId = (int) $row['id'];
            } else {
                $data['entity_type'] = $entityType;
                $data['entity_id'] = $entityId;
                $data['created_by'] = self::currentUserId() ?: null;
                $saved = Db::insert('cms_content_layouts', $data);
                $layoutId = (int) Db::lastInsertId();
            }

            if ($saved === false || $layoutId <= 0) {
                Db::rollback();
                return false;
            }

            $revisionSaved = Db::insert('cms_content_revisions', [
                'layout_id' => $layoutId,
                'version' => $version,
                'content_mode' => $mode,
                'renderer_profile' => $profile,
                'schema_version' => Document::SCHEMA_VERSION,
                'schema_json' => $json,
                'legacy_html' => $legacyHtml,
                'created_by' => self::currentUserId() ?: null,
            ]);
            if ($revisionSaved === false || !Db::commit()) {
                Db::rollback();
                return false;
            }
        } catch (DomainException $e) {
            Db::rollback();
            throw $e;
        } catch (Throwable) {
            Db::rollback();
            return false;
        }

        self::deleteDraft($entityType, $entityId);
        self::recordAudit('content_builder.publish', $entityType, $entityId, [
            'version' => $version,
            'mode' => $mode,
            'renderer_profile' => $profile,
        ]);
        self::invalidate($entityType);
        return true;
    }

    /** @param array<string, mixed> $context */
    private static function recordAudit(string $event, string $entityType, int $entityId, array $context): void
    {
        $auditLogPath = dirname(__DIR__, 2) . '/src/Tipi/Admin/AuditLog.php';
        if (!class_exists(\Tipi\Admin\AuditLog::class, false) && is_file($auditLogPath)) {
            require_once $auditLogPath;
        }
        if (class_exists(\Tipi\Admin\AuditLog::class, false)) {
            \Tipi\Admin\AuditLog::record($event, $entityType, (string) $entityId, $context);
        }

        $webhooksPath = __DIR__ . '/webhooks.php';
        if (!class_exists('TipiWebhooks', false) && is_file($webhooksPath)) {
            require_once $webhooksPath;
        }
        if (class_exists('TipiWebhooks', false)) {
            TipiWebhooks::dispatch($event, array_merge($context, [
                'entity_type' => $entityType,
                'entity_id' => $entityId,
            ]));
        }
    }

    private static function invalidate(string $entityType): void
    {
        $tags = $entityType === 'post'
            ? ['posts', 'content', 'sitemap']
            : ['sites', 'menu', 'pages', 'routing', 'content', 'sitemap'];
        try {
            if (class_exists('ReadModels', false)) {
                ReadModels::markDirtyForTags($tags);
            }
            \Tipi\Cache::flushTags($tags);
        } catch (Throwable) {
            // Cache może nie być aktywny w instalacji lub teście CLI.
        }
    }

    public static function render(
        string $entityType,
        int $entityId,
        string $legacyHtml,
        bool $publishedPage = false
    ): string {
        $state = self::getState($entityType, $entityId);
        if ($state['mode'] !== 'builder') {
            return $legacyHtml;
        }

        $registry = null;
        if ($publishedPage && $entityType === 'page' && class_exists(\Tipi\Module\Forms\PublishedForms::class)) {
            $forms = \Tipi\Module\Forms\PublishedForms::forPage($entityId, $state['version']);
            $registry = clone \Tipi\Core\ContentBuilder\BlockRegistry::defaults();
            $registry->register(new \Tipi\Core\ContentBuilder\FormBlock($forms->display(...)));
        }
        $html = Renderer::render($state['document'], $state['profile'], $registry);
        return $html !== '' ? $html : $legacyHtml;
    }

    private static function rendererProfile(string $profile): string
    {
        return $profile === 'bootstrap_5' ? 'bootstrap_5' : 'bootstrap_3';
    }

    private static function defaultRendererProfile(): string
    {
        global $sky;

        $design = strtolower(trim((string) ($sky['design'] ?? $sky['sky']['design'] ?? '')));
        return in_array($design, ['tipi', 'anvi'], true) ? 'bootstrap_5' : 'bootstrap_3';
    }

    private static function entityType(string $entityType): string
    {
        return $entityType === 'post' ? 'post' : 'page';
    }

    private static function entityTable(string $entityType): string
    {
        return $entityType === 'post' ? 'posts' : 'root';
    }

    private static function legacyHtml(string $entityType, int $entityId): string
    {
        $result = Db::select(self::entityTable($entityType), ['id' => $entityId], 'tresc');
        $row = Db::fetch($result);
        if (!is_array($row)) {
            throw new RuntimeException('Edytowana tresc nie istnieje.');
        }
        return (string) ($row['tresc'] ?? '');
    }

    /** @return array<string, mixed>|null */
    private static function getDraft(string $entityType, int $entityId): ?array
    {
        $userId = self::currentUserId();
        if ($entityId <= 0 || $userId <= 0 || !class_exists('Db', false)) {
            return null;
        }

        try {
            $result = Db::select('cms_content_drafts', [
                'entity_type' => self::entityType($entityType),
                'entity_id' => $entityId,
                'user_id' => $userId,
            ]);
            $row = Db::fetch($result);
            if (!is_array($row)) {
                return null;
            }

            return [
                'base_version' => (int) ($row['base_version'] ?? 0),
                'mode' => ($row['content_mode'] ?? '') === 'builder' ? 'builder' : 'wysiwyg',
                'profile' => self::rendererProfile((string) ($row['renderer_profile'] ?? 'bootstrap_3')),
                'document' => Document::fromJson((string) ($row['schema_json'] ?? '')),
                'updated_at' => (string) ($row['updated_at'] ?? ''),
            ];
        } catch (Throwable) {
            return null;
        }
    }

    private static function currentUserId(): int
    {
        return max(0, (int) ($_SESSION['tipi_admin_user_id'] ?? 0));
    }
}
