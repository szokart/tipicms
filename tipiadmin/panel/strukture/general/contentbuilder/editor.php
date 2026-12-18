<?php

if (!isset($builderState) || !is_array($builderState)) {
    $builderState = ['mode' => 'wysiwyg', 'document' => ['schema_version' => 1, 'rows' => []]];
}

$builderMode = ($builderState['mode'] ?? '') === 'builder' ? 'builder' : 'wysiwyg';
$builderEntityType = ($builderEntityType ?? '') === 'post' ? 'post' : 'page';
$builderForms = [];
if ($builderEntityType === 'page' && class_exists('CmsSettingsStore')) {
    try {
        foreach (CmsSettingsStore::getScopeValues('forms') as $builderFormId => $builderFormJson) {
            $builderFormName = json_decode($builderFormJson, true)['name'] ?? null;
            if (preg_match('/^form_[a-f0-9]{16}$/D', (string) $builderFormId) && is_string($builderFormName)) {
                $builderForms[] = ['value' => $builderFormId, 'label' => $builderFormName];
            }
        }
        unset($builderFormJson);
    } catch (Throwable $exception) {
        error_log('TIPIcms: nie udało się pobrać listy formularzy.');
    }
}
$builderEntityId = max(0, (int) ($builderEntityId ?? 0));
$builderBaseVersion = max(0, (int) ($builderState['version'] ?? 0));
$draftRestored = !empty($builderState['draft_restored']);
$draftConflict = !empty($builderState['draft_conflict']);
$conflictingDraftJson = json_encode(
    $builderState['conflicting_draft'] ?? null,
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
$builderJson = json_encode(
    $builderState['document'] ?? ['schema_version' => 1, 'rows' => []],
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
);
$contentBuilderCssPath = dirname(__DIR__, 3) . '/dist/css/content-builder.css';
$contentBuilderCssVersion = is_file($contentBuilderCssPath) ? (string) filemtime($contentBuilderCssPath) : '1';
$contentBuilderCssUrl = framework::getFi('content-builder.css', 'dist/css') . '?v=' . rawurlencode($contentBuilderCssVersion);
?>
<link rel="stylesheet" href="<?php echo htmlspecialchars($contentBuilderCssUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
<div class="tipi-content-mode"
     data-content-builder
     data-form-options="<?= htmlspecialchars((string) json_encode($builderForms, JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8') ?>"
     tabindex="-1"
     data-entity-type="<?php echo $builderEntityType; ?>"
     data-entity-id="<?php echo $builderEntityId; ?>"
     data-base-version="<?php echo $builderBaseVersion; ?>"
     data-draft-endpoint="<?php echo htmlspecialchars(framework::getUrla('builder-draft'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
     data-revision-endpoint="<?php echo htmlspecialchars(framework::getUrla('builder-revision'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
     data-media-endpoint="<?php echo htmlspecialchars(framework::getUrla('builder-media'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
     data-preview-endpoint="<?php echo htmlspecialchars(framework::getUrla('builder-preview'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
    <div class="mb-3">
        <label for="tipi-content-mode">Tryb edycji głównej treści</label>
        <select id="tipi-content-mode" name="content_mode" class="form-control" data-builder-mode>
            <option value="wysiwyg"<?php echo $builderMode === 'wysiwyg' ? ' selected' : ''; ?>>Edytor WYSIWYG</option>
            <option value="builder"<?php echo $builderMode === 'builder' ? ' selected' : ''; ?>>Builder DIV</option>
        </select>
        <p class="form-text">Przełączenie z Builder DIV na WYSIWYG przenosi wygenerowany HTML układu do edytora. Dokument buildera zostaje zachowany, a na stronie wyświetlany jest tylko aktywny tryb.</p>
    </div>

    <input type="hidden" name="renderer_profile" value="bootstrap_5" data-renderer-profile>
    <input type="hidden" name="builder_document" value="<?php echo htmlspecialchars((string) $builderJson, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" data-builder-document>
    <script type="application/json" data-widget-schemas><?php echo json_encode(class_exists('ContentBuilder') ? ContentBuilder::widgetSchemas() : [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
    <p class="tipi-builder-draft-status<?php echo ($draftRestored || $draftConflict) ? ' text-warning' : ''; ?>" data-draft-status>
        <?php if ($draftConflict): ?>
            Istnieje starszy szkic utworzony przed ostatnią publikacją.
        <?php elseif ($draftRestored): ?>
            Przywrócono automatyczny szkic z <?php echo htmlspecialchars((string) ($builderState['draft_updated_at'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>.
        <?php elseif ($builderEntityId > 0): ?>
            Autosave szkicu układu Builder DIV jest aktywny.
        <?php else: ?>
            Szkic układu Builder DIV jest zapisywany lokalnie w tej przeglądarce.
        <?php endif; ?>
    </p>
    <?php if ($draftConflict): ?>
        <script type="application/json" data-conflicting-draft><?php echo $conflictingDraftJson; ?></script>
        <button type="button" class="btn btn-warning btn-sm tipi-btn-xs" data-restore-conflicting-draft>Przywróć starszy szkic</button>
    <?php endif; ?>
    <?php if ($builderEntityId > 0): ?>
        <div class="tipi-builder-publishing">
            <button type="button" class="btn btn-success btn-sm" data-publish-builder>Opublikuj szkic Builder DIV</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-toggle-revisions>Historia wersji</button>
            <span class="form-text" data-revision-status></span>
            <div class="tipi-builder-revisions" data-revision-list hidden></div>
        </div>
    <?php endif; ?>
    <div class="tipi-builder-accessibility-report" data-accessibility-report tabindex="-1" hidden>
        <div class="tipi-builder-accessibility-report-header">
            <strong>Raport dostępności przed publikacją</strong>
            <span class="tipi-builder-accessibility-report-status" data-accessibility-report-status role="status" aria-live="polite"></span>
        </div>
        <div class="tipi-builder-accessibility-report-body" data-accessibility-report-body></div>
    </div>

    <div class="tipi-builder-editor" data-builder-editor data-preview-layout="side"<?php echo $builderMode !== 'builder' ? ' hidden' : ''; ?>>
        <div class="tipi-builder-controls">
            <div class="tipi-builder-toolbar">
                <strong>Układ głównej treści</strong>
                <div class="btn-group float-end">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-add-row="12">1 kolumna</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-add-row="6,6">2 kolumny</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-add-row="4,4,4">3 kolumny</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-add-row="3,3,3,3">4 kolumny</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-add-row="8,4">8 + 4</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-add-row="4,8">4 + 8</button>
                </div>
            </div>
            <div class="tipi-builder-secondary-toolbar">
                <div class="tipi-builder-presets">
                    <span class="tipi-builder-toolbar-label">Gotowe sekcje:</span>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-add-preset="hero">Hero</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-add-preset="text-image">Tekst + obraz</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-add-preset="cards">3 karty</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-add-preset="cta">CTA</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-add-preset="faq">FAQ</button>
                </div>
                <div class="tipi-builder-history btn-group">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-builder-undo disabled title="Cofnij (Ctrl+Z)">&#8630; Cofnij</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-builder-redo disabled title="Ponów (Ctrl+Y)">Ponów &#8631;</button>
                </div>
            </div>
            <details class="tipi-builder-help">
                <summary>Skróty i pomoc</summary>
                <ul>
                    <li>Cofnij / Ponów: przyciski powyżej lub skróty Ctrl+Z / Ctrl+Y poza polami tekstowymi.</li>
                    <li>Przeciąganie: użyj uchwytu „Przeciągnij” dostępnego przy wierszu, kolumnie i bloku; miejsce upuszczenia jest podświetlane.</li>
                    <li>Gotowe sekcje wstawiają kompletny układ (Hero, Tekst + obraz, 3 karty, CTA, FAQ) jednym kliknięciem.</li>
                    <li>Bloki Wideo i Widget renderują się po stronie serwera; wideo spoza YouTube i Vimeo jest pomijane.</li>
                    <li>Ustawienia wiersza i kolumny są zwinięte w panele Układ / Tło / Widoczność / Zaawansowane.</li>
                </ul>
            </details>
        </div>

        <div class="tipi-builder-main">
            <div class="tipi-builder-canvas">
                <div data-builder-rows></div>
                <p class="form-text" data-builder-empty>Dodaj pierwszy wiersz i wybierz jego podział na kolumny.</p>
            </div>
        </div>

        <div class="tipi-builder-preview" data-builder-preview>
            <div class="tipi-builder-preview-toolbar">
                <strong>Podgląd na żywo</strong>
                <div class="tipi-builder-preview-toolbar-actions">
                    <div class="btn-group tipi-builder-preview-layout" role="group" aria-label="Położenie podglądu">
                        <button type="button" class="btn btn-outline-secondary btn-sm tipi-btn-xs active" data-preview-layout="side" title="Podgląd obok edytora">Obok</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm tipi-btn-xs" data-preview-layout="below" title="Podgląd pod edytorem na dole strony">Pod spodem</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm tipi-btn-xs" data-preview-layout="window" title="Podgląd w oknie na całą stronę">Okienko</button>
                    </div>
                    <div class="btn-group" role="group" aria-label="Szerokość podglądu">
                        <button type="button" class="btn btn-outline-secondary btn-sm tipi-btn-xs active" data-preview-width="1320px">Desktop</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm tipi-btn-xs" data-preview-width="768px">Tablet</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm tipi-btn-xs" data-preview-width="390px">Telefon</button>
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm tipi-btn-xs" data-preview-minimize hidden>Minimalizuj</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm tipi-btn-xs" data-preview-close hidden>Zamknij</button>
                </div>
            </div>
            <div class="tipi-builder-preview-status" data-preview-status>Oczekiwanie na podgląd...</div>
            <div class="alert alert-danger" data-preview-error hidden></div>
            <div class="tipi-builder-preview-frame-wrap">
                <iframe title="Podgląd głównej treści" sandbox data-builder-preview-frame></iframe>
            </div>
        </div>

        <button type="button" class="tipi-builder-preview-fab" data-preview-restore hidden aria-label="Przywróć podgląd">
            Podgląd
        </button>
    </div>

    <div class="tipi-media-dialog" data-media-dialog hidden>
        <div class="tipi-media-dialog-panel" role="dialog" aria-modal="true" aria-labelledby="tipi-media-dialog-title" tabindex="-1">
            <div class="tipi-media-dialog-header">
                <strong id="tipi-media-dialog-title">Biblioteka mediów</strong>
                <div class="tipi-media-dialog-actions">
                    <button type="button" class="btn btn-primary btn-sm" data-media-confirm disabled>Wybierz zdjęcie</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm tipi-btn-xs" data-media-close>Zamknij</button>
                </div>
            </div>
            <div class="tipi-media-tools">
                <div data-media-search-controls>
                    <div class="input-group">
                        <label class="visually-hidden" for="tipi-media-search">Szukaj po nazwie</label>
                        <input type="search" id="tipi-media-search" class="form-control" placeholder="Szukaj po nazwie" data-media-search autocomplete="off">
                        <span class="tipi-input-group-btn"><button type="button" class="btn btn-outline-secondary" data-media-search-button>Szukaj</button></span>
                    </div>
                    <div class="tipi-media-filters">
                        <select class="form-control" data-media-type aria-label="Typ pliku">
                            <option value="all">Wszystkie typy</option>
                            <option value="jpg">JPG</option>
                            <option value="png">PNG</option>
                            <option value="gif">GIF</option>
                            <option value="webp">WebP</option>
                            <option value="avif">AVIF</option>
                        </select>
                        <select class="form-control" data-media-date aria-label="Data modyfikacji">
                            <option value="all">Dowolna data</option>
                            <option value="day">Ostatnie 24 godziny</option>
                            <option value="week">Ostatni tydzień</option>
                            <option value="month">Ostatni miesiąc</option>
                        </select>
                    </div>
                </div>
                <div data-media-upload-controls>
                    <div class="input-group">
                        <label class="visually-hidden" for="tipi-media-file">Wybierz plik obrazu</label>
                        <input type="file" id="tipi-media-file" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp,image/avif" data-media-file>
                        <span class="tipi-input-group-btn"><button type="button" class="btn btn-primary" data-media-upload-button>Wyślij obraz</button></span>
                    </div>
                </div>
            </div>
            <div class="alert alert-danger" role="alert" data-media-error hidden></div>
            <div class="tipi-media-grid" data-media-grid></div>
            <div class="tipi-media-pagination">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-media-prev>Poprzednia</button>
                <span data-media-page aria-live="polite"></span>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-media-next>Następna</button>
            </div>
        </div>
    </div>
</div>
<script src="<?php echo framework::getFi('ckeditor.js', 'plugins/ckeditor'); ?>"></script>
<?php include dirname(__DIR__, 2) . '/footer/ckeditor-media-config.php'; ?>
<script>if (window.CKEDITOR) { window.CKEDITOR.disableAutoInline = true; }</script>
<?php
$contentBuilderJsPath = dirname(__DIR__, 3) . '/js/content-builder.js';
$contentBuilderJsVersion = is_file($contentBuilderJsPath) ? (string) filemtime($contentBuilderJsPath) : '1';
$contentBuilderJsUrl = framework::getFi('content-builder.js', 'js') . '?v=' . rawurlencode($contentBuilderJsVersion);
?>
<script src="<?php echo htmlspecialchars($contentBuilderJsUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"></script>
<script data-builder-unlock-mobile-widths>
(function () {
    'use strict';

    var selector = [
        '[data-column-width][data-breakpoint="xs"] option[value="12"]',
        '[data-column-width][data-breakpoint="sm"] option[value="12"]',
        '[data-column-width][data-breakpoint="md"] option[value="12"]'
    ].join(',');

    function unlockMobileWidths(root) {
        root.querySelectorAll(selector).forEach(function (option) {
            option.disabled = false;
        });
    }

    function setup() {
        document.querySelectorAll('[data-content-builder]').forEach(function (root) {
            unlockMobileWidths(root);
            new MutationObserver(function () {
                unlockMobileWidths(root);
            }).observe(root, {childList: true, subtree: true});
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setup);
    } else {
        setup();
    }
}());
</script>
