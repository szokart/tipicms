<?php

global $parameters;

if (in_array(($parameters[1] ?? null), [null, 'logs', 'report', 'campaigns', 'groups', 'templates'], true)) {
    Head::getDefault('tabel');
}

if (in_array(($parameters[1] ?? ''), ['template-edit', 'template-new', 'campaign-edit', 'campaign-new'], true)) {
    Head::getDefault('edit');
}

if (in_array(($parameters[1] ?? ''), ['template-edit', 'template-new', 'campaign-edit', 'campaign-new'], true)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var source = document.querySelector('.js-newsletter-preview-source');
    var preview = document.querySelector('.js-newsletter-live-preview');

    if (!source || !preview) {
        return;
    }

    var syncPreview = function (html) {
        var frame = document.createElement('iframe');
        frame.title = 'Podgląd wiadomości';
        frame.setAttribute('sandbox', '');
        frame.style.cssText = 'width:100%;height:320px;border:0';
        frame.srcdoc = html || '<p>Podgląd HTML pojawi się tutaj.</p>';
        preview.replaceChildren(frame);
    };

    var bindEditor = function () {
        var instance = (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances && CKEDITOR.instances.editor)
            ? CKEDITOR.instances.editor
            : null;

        if (!instance) {
            syncPreview(source.value);
            return false;
        }

        syncPreview(instance.getData());
        instance.on('change', function () {
            syncPreview(instance.getData());
        });
        instance.on('blur', function () {
            syncPreview(instance.getData());
        });

        return true;
    };

    source.addEventListener('input', function () {
        if (typeof CKEDITOR === 'undefined' || !CKEDITOR.instances || !CKEDITOR.instances.editor) {
            syncPreview(source.value);
        }
    });

    if (!bindEditor() && typeof CKEDITOR !== 'undefined') {
        CKEDITOR.on('instanceReady', function (event) {
            if (event.editor && event.editor.name === 'editor') {
                bindEditor();
            }
        });
    }
});
</script>
<?php endif; ?>
