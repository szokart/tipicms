(function () {
    'use strict';

    var breakpoints = ['xs', 'sm', 'md', 'lg', 'xl', 'xxl'];
    var breakpointLabels = {
        xs: 'Telefon <576',
        sm: 'SM ≥576',
        md: 'MD ≥768',
        lg: 'LG ≥992',
        xl: 'XL ≥1200',
        xxl: 'XXL ≥1400'
    };
    var editorSequence = 0;

    function parseDocument(input) {
        try {
            var parsed = JSON.parse(input.value || '{}');
            return parsed && Array.isArray(parsed.rows) ? parsed : {schema_version: 1, rows: []};
        } catch (error) {
            return {schema_version: 1, rows: []};
        }
    }

    function safeEditorHtml(html) {
        var template = window.document.createElement('template');
        template.innerHTML = String(html || '');
        template.content.querySelectorAll('script,style,iframe,object,embed,form').forEach(function (node) {
            node.remove();
        });
        template.content.querySelectorAll('*').forEach(function (node) {
            Array.from(node.attributes).forEach(function (attribute) {
                var name = attribute.name.toLowerCase();
                var value = attribute.value.trim().toLowerCase();
                if (name.indexOf('on') === 0 || name === 'srcdoc' || ((name === 'href' || name === 'src') && value.indexOf('javascript:') === 0)) {
                    node.removeAttribute(attribute.name);
                }
            });
        });
        return template.innerHTML;
    }

    function createButton(label, attributes, cssClass) {
        var button = window.document.createElement('button');
        button.type = 'button';
        button.className = cssClass || 'btn btn-outline-secondary btn-sm tipi-btn-xs';
        button.innerHTML = label;
        Object.keys(attributes || {}).forEach(function (name) {
            button.setAttribute(name, attributes[name]);
        });
        return button;
    }

    function createSelect(options, value, dataAttribute, label) {
        var select = window.document.createElement('select');
        select.className = 'form-control input-sm';
        select.setAttribute(dataAttribute, '');
        select.setAttribute('aria-label', label);
        options.forEach(function (optionData) {
            var option = window.document.createElement('option');
            option.value = optionData.value;
            option.textContent = optionData.label;
            option.selected = optionData.value === value;
            select.appendChild(option);
        });
        return select;
    }

    function createVisibilityControls(dataAttribute, hidden) {
        var wrapper = window.document.createElement('div');
        wrapper.className = 'tipi-builder-visibility';
        var title = window.document.createElement('span');
        title.textContent = 'Ukryj:';
        wrapper.appendChild(title);
        breakpoints.forEach(function (breakpoint) {
            var label = window.document.createElement('label');
            var checkbox = window.document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.value = breakpoint;
            checkbox.checked = Array.isArray(hidden) && hidden.indexOf(breakpoint) !== -1;
            checkbox.setAttribute(dataAttribute, '');
            label.appendChild(checkbox);
            label.appendChild(window.document.createTextNode(' ' + breakpointLabels[breakpoint]));
            wrapper.appendChild(label);
        });
        return wrapper;
    }

    function checkedValues(node, selector) {
        return Array.from(node.querySelectorAll(selector + ':checked')).map(function (input) { return input.value; });
    }

    function cloneData(value) {
        return JSON.parse(JSON.stringify(value));
    }

    function moveItem(list, from, to) {
        if (!Array.isArray(list) || from < 0 || to < 0 || from >= list.length || to >= list.length || from === to) {
            return false;
        }

        var item = list.splice(from, 1)[0];
        list.splice(to, 0, item);
        return true;
    }

    function columnWidthFor(column, breakpoint) {
        var widths = column && column.widths && typeof column.widths === 'object' ? column.widths : {};
        if (breakpoint && Object.prototype.hasOwnProperty.call(widths, breakpoint)) {
            return Math.max(1, Math.min(12, parseInt(widths[breakpoint], 10) || 12));
        }

        return Math.max(1, Math.min(12, parseInt(column.width, 10) || 12));
    }

    function rowWidthSum(row, breakpoint) {
        return (Array.isArray(row.columns) ? row.columns : []).reduce(function (sum, column) {
            return sum + columnWidthFor(column, breakpoint || 'md');
        }, 0);
    }

    function clampColumnWidth(row, columnIndex, requestedWidth, breakpoint) {
        var columns = Array.isArray(row.columns) ? row.columns : [];
        var currentWidth = columns[columnIndex] ? columnWidthFor(columns[columnIndex], breakpoint || 'md') : 12;

        // Suma powyzej 12 jest poprawna: Bootstrap przenosi kolejna kolumne do nowego wiersza.
        return Math.max(1, Math.min(12, parseInt(requestedWidth, 10) || currentWidth));
    }

    function remainingRowWidth(row, breakpoint) {
        return Math.max(0, 12 - rowWidthSum(row, breakpoint || 'md'));
    }

    function responsiveWidths(width) {
        var normalizedWidth = Math.max(1, Math.min(12, parseInt(width, 10) || 12));
        var widths = {};
        breakpoints.forEach(function (breakpoint) {
            widths[breakpoint] = normalizedWidth;
        });
        return widths;
    }

    function canAddColumn(row) {
        return remainingRowWidth(row, 'md') > 0;
    }

    function presetColumn(width, blocks) {
        return {width: width, widths: responsiveWidths(width), blocks: blocks};
    }

    var presets = {
        hero: [{
            settings: {container: 'container', spacing: 'lg', align: 'center', theme_class: 'tipi-section-accent'},
            columns: [presetColumn(12, [
                {type: 'heading', text: 'Zbuduj przewagę swojej firmy', level: 'h2', align: 'center', anchor: ''},
                {type: 'text', content: '<p>Krótki, konkretny opis oferty i korzyści dla klienta.</p>'},
                {type: 'button', label: 'Zapytaj o wycenę', url: '/kontakt', style: 'primary', size: 'lg', align: 'center', new_tab: false}
            ])]
        }],
        'text-image': [{
            settings: {container: 'container', spacing: 'md'},
            columns: [
                presetColumn(6, [
                    {type: 'heading', text: 'Sekcja opisowa', level: 'h3', align: 'left', anchor: ''},
                    {type: 'text', content: '<p>Opisz tutaj najważniejsze korzyści dla klienta.</p>'},
                    {type: 'button', label: 'Dowiedz się więcej', url: '/kontakt', style: 'outline', size: 'md', align: 'left', new_tab: false}
                ]),
                presetColumn(6, [
                    {type: 'image', src: '', alt: '', decorative: false, caption: '', link: '', size: 'original', ratio: '16:9', fit: 'cover'}
                ])
            ]
        }],
        cards: [{
            settings: {container: 'container', spacing: 'md'},
            columns: [
                presetColumn(4, [
                    {type: 'heading', text: 'Karta 1', level: 'h3', align: 'center', anchor: ''},
                    {type: 'text', content: '<p>Opis pierwszej korzyści.</p>'}
                ]),
                presetColumn(4, [
                    {type: 'heading', text: 'Karta 2', level: 'h3', align: 'center', anchor: ''},
                    {type: 'text', content: '<p>Opis drugiej korzyści.</p>'}
                ]),
                presetColumn(4, [
                    {type: 'heading', text: 'Karta 3', level: 'h3', align: 'center', anchor: ''},
                    {type: 'text', content: '<p>Opis trzeciej korzyści.</p>'}
                ])
            ]
        }],
        cta: [{
            settings: {container: 'container', spacing: 'lg', align: 'center', theme_class: 'tipi-section-muted'},
            columns: [presetColumn(12, [
                {type: 'heading', text: 'Gotowy na start?', level: 'h2', align: 'center', anchor: ''},
                {type: 'text', content: '<p>Zachęć klienta do kontaktu jednym zdaniem.</p>'},
                {type: 'button', label: 'Skontaktuj się', url: '/kontakt', style: 'primary', size: 'lg', align: 'center', new_tab: false}
            ])]
        }],
        faq: [{
            settings: {container: 'container', spacing: 'md'},
            columns: [presetColumn(12, [
                {type: 'heading', text: 'Najczęstsze pytania', level: 'h2', align: 'left', anchor: ''},
                {type: 'faq', title: '', items: [
                    {question: 'Pytanie pierwsze?', answer: 'Odpowiedź na pierwsze pytanie.'},
                    {question: 'Pytanie drugie?', answer: 'Odpowiedź na drugie pytanie.'},
                    {question: 'Pytanie trzecie?', answer: 'Odpowiedź na trzecie pytanie.'}
                ]}
            ])]
        }]
    };

    function createEmptyBlock(type) {
        switch (type) {
            case 'heading':
                return {type: 'heading', text: '', level: 'h2', align: 'left', anchor: ''};
            case 'button':
                return {type: 'button', label: '', url: '', style: 'primary', size: 'md', align: 'left', new_tab: false};
            case 'spacer':
                return {type: 'spacer', size: 'md'};
            case 'embed':
                return {
                    type: 'embed',
                    url: '',
                    title: '',
                    ratio: '16:9',
                    captions_url: '',
                    transcript: '',
                    audio_description_url: ''
                };
            case 'download':
                return {
                    type: 'download',
                    label: '',
                    url: '',
                    file_format: '',
                    file_size: '',
                    language: '',
                    html_alternative_url: ''
                };
            case 'form':
                return {type: 'form', form_id: ''};
            case 'faq':
                return {type: 'faq', title: '', items: [{question: '', answer: ''}]};
            default:
                return null;
        }
    }

    function createSettingsGroup(title, open) {
        var details = window.document.createElement('details');
        details.className = 'tipi-builder-settings-group';
        if (open) {
            details.open = true;
        }
        var summary = window.document.createElement('summary');
        summary.textContent = title;
        details.appendChild(summary);
        var body = window.document.createElement('div');
        body.className = 'tipi-builder-settings-body';
        details.appendChild(body);
        return details;
    }

    function settingsGroupBody(details) {
        return details.querySelector('.tipi-builder-settings-body');
    }

    function createBlockWrapper(type, blockIndex, extraClass) {
        var wrapper = window.document.createElement('div');
        wrapper.className = 'tipi-builder-block-editor' + (extraClass ? ' ' + extraClass : '');
        wrapper.setAttribute('data-builder-block', '');
        wrapper.setAttribute('data-block-type', type);
        wrapper.setAttribute('data-block-index', String(blockIndex));
        return wrapper;
    }

    function createDragHandle(label, kind, title) {
        return createButton(label, {
            'data-drag-kind': kind,
            'draggable': 'true',
            'title': title
        }, 'btn btn-outline-secondary btn-sm tipi-btn-xs tipi-builder-drag-handle');
    }

    function createBlockToolbar(blockIndex, blockCount, extraButtons) {
        var toolbar = window.document.createElement('div');
        toolbar.className = 'tipi-builder-block-toolbar';
        toolbar.appendChild(createDragHandle(
            'Przeciągnij',
            'block',
            'Przeciągnij blok. Alternatywa klawiaturowa: W górę / W dół'
        ));
        (extraButtons || []).forEach(function (extraButton) { toolbar.appendChild(extraButton); });
        var up = createButton('W górę', {'data-move-block': 'up'});
        var down = createButton('W dół', {'data-move-block': 'down'});
        up.disabled = blockIndex <= 0;
        down.disabled = blockIndex >= blockCount - 1;
        toolbar.appendChild(up);
        toolbar.appendChild(down);
        toolbar.appendChild(createButton('Kopiuj', {'data-copy-block': ''}));
        toolbar.appendChild(createButton('Usuń blok', {'data-remove-block': ''}, 'btn btn-danger btn-sm tipi-btn-xs'));
        return toolbar;
    }

    function labeledTextarea(labelText, value, dataAttribute, placeholder, rows) {
        var label = window.document.createElement('label');
        label.className = 'tipi-builder-field tipi-builder-field-full';
        label.textContent = labelText;
        var textarea = window.document.createElement('textarea');
        textarea.className = 'form-control input-sm';
        textarea.rows = rows || 4;
        textarea.value = value || '';
        if (placeholder) {
            textarea.placeholder = placeholder;
        }
        textarea.setAttribute(dataAttribute, '');
        textarea.setAttribute('aria-label', labelText);
        label.appendChild(textarea);
        return label;
    }

    function labeledInput(labelText, type, value, dataAttribute, placeholder) {
        var label = window.document.createElement('label');
        label.className = 'tipi-builder-field';
        label.textContent = labelText;
        var input = window.document.createElement('input');
        input.type = type;
        input.className = 'form-control input-sm';
        input.value = value || '';
        if (placeholder) {
            input.placeholder = placeholder;
        }
        input.setAttribute(dataAttribute, '');
        input.setAttribute('aria-label', labelText);
        label.appendChild(input);
        return label;
    }

    function labeledSelect(labelText, options, value, dataAttribute) {
        var label = window.document.createElement('label');
        label.className = 'tipi-builder-field';
        label.textContent = labelText;
        label.appendChild(createSelect(options, value, dataAttribute, labelText));
        return label;
    }

    function labeledCheckbox(labelText, checked, dataAttribute) {
        var label = window.document.createElement('label');
        label.className = 'tipi-builder-field tipi-builder-field-check';
        var input = window.document.createElement('input');
        input.type = 'checkbox';
        input.checked = Boolean(checked);
        input.setAttribute(dataAttribute, '');
        label.appendChild(input);
        label.appendChild(window.document.createTextNode(' ' + labelText));
        return label;
    }

    function renderHeadingBlock(block, blockIndex, blockCount) {
        var wrapper = createBlockWrapper('heading', blockIndex, 'tipi-builder-heading-editor');
        wrapper.appendChild(createBlockToolbar(blockIndex, blockCount));
        var grid = window.document.createElement('div');
        grid.className = 'tipi-builder-field-grid';
        grid.appendChild(labeledInput('Treść nagłówka', 'text', block.text, 'data-heading-text', 'Tekst nagłówka'));
        var levelField = labeledSelect('Poziom', [
            {value: 'h2', label: 'H2'},
            {value: 'h3', label: 'H3'},
            {value: 'h4', label: 'H4'}
        ], block.level || 'h2', 'data-heading-level');
        var levelSelect = levelField.querySelector('select');
        var levelHelpId = 'tipi-heading-level-help-' + blockIndex;
        if (levelSelect) {
            levelSelect.setAttribute('aria-describedby', levelHelpId);
        }
        grid.appendChild(levelField);
        var levelHelp = window.document.createElement('p');
        levelHelp.className = 'help-block tipi-builder-help';
        levelHelp.id = levelHelpId;
        levelHelp.textContent = 'H1 to tytuł strony. Zaczynaj od H2 i nie przeskakuj poziomów (H2 → H3 → H4).';
        grid.appendChild(levelHelp);
        grid.appendChild(labeledSelect('Wyrównanie', [
            {value: 'left', label: 'Lewo'},
            {value: 'center', label: 'Środek'},
            {value: 'right', label: 'Prawo'}
        ], block.align || 'left', 'data-heading-align'));
        grid.appendChild(labeledInput('Kotwica HTML', 'text', block.anchor, 'data-heading-anchor', 'np. oferta'));
        wrapper.appendChild(grid);
        return wrapper;
    }

    function renderButtonBlock(block, blockIndex, blockCount) {
        var wrapper = createBlockWrapper('button', blockIndex, 'tipi-builder-button-editor');
        wrapper.appendChild(createBlockToolbar(blockIndex, blockCount));
        var grid = window.document.createElement('div');
        grid.className = 'tipi-builder-field-grid';
        var labelField = labeledInput('Etykieta', 'text', block.label, 'data-button-label', 'Tekst przycisku');
        var labelInput = labelField.querySelector('input');
        var labelHelpId = 'tipi-button-label-help-' + blockIndex;
        if (labelInput) {
            labelInput.setAttribute('aria-describedby', labelHelpId);
        }
        grid.appendChild(labelField);
        var labelHelp = window.document.createElement('p');
        labelHelp.className = 'help-block tipi-builder-help';
        labelHelp.id = labelHelpId;
        labelHelp.textContent = 'Opisz cel linku (np. „Zapytaj o wycenę”). Unikaj ogólnych etykiet typu „kliknij tutaj” lub „więcej”.';
        grid.appendChild(labelHelp);
        grid.appendChild(labeledInput('Adres URL', 'text', block.url, 'data-button-url', 'np. /kontakt'));
        grid.appendChild(labeledSelect('Styl', [
            {value: 'primary', label: 'Główny'},
            {value: 'secondary', label: 'Drugorzędny'},
            {value: 'outline', label: 'Obrys'},
            {value: 'link', label: 'Link'}
        ], block.style || 'primary', 'data-button-style'));
        grid.appendChild(labeledSelect('Rozmiar', [
            {value: 'sm', label: 'Mały'},
            {value: 'md', label: 'Średni'},
            {value: 'lg', label: 'Duży'}
        ], block.size || 'md', 'data-button-size'));
        grid.appendChild(labeledSelect('Wyrównanie', [
            {value: 'left', label: 'Lewo'},
            {value: 'center', label: 'Środek'},
            {value: 'right', label: 'Prawo'}
        ], block.align || 'left', 'data-button-align'));
        grid.appendChild(labeledCheckbox('Otwórz w nowej karcie', block.new_tab, 'data-button-new-tab'));
        wrapper.appendChild(grid);
        return wrapper;
    }

    function renderSpacerBlock(block, blockIndex, blockCount) {
        var wrapper = createBlockWrapper('spacer', blockIndex, 'tipi-builder-spacer-editor');
        wrapper.appendChild(createBlockToolbar(blockIndex, blockCount));
        var grid = window.document.createElement('div');
        grid.className = 'tipi-builder-field-grid';
        grid.appendChild(labeledSelect('Wysokość odstępu', [
            {value: 'sm', label: 'Mały (16 px)'},
            {value: 'md', label: 'Średni (32 px)'},
            {value: 'lg', label: 'Duży (64 px)'},
            {value: 'xl', label: 'Bardzo duży (96 px)'}
        ], block.size || 'md', 'data-spacer-size'));
        wrapper.appendChild(grid);
        return wrapper;
    }

    function renderEmbedBlock(block, blockIndex, blockCount) {
        var wrapper = createBlockWrapper('embed', blockIndex, 'tipi-builder-embed-editor');
        wrapper.appendChild(createBlockToolbar(blockIndex, blockCount));
        var grid = window.document.createElement('div');
        grid.className = 'tipi-builder-field-grid';
        grid.appendChild(labeledInput('Adres wideo', 'text', block.url, 'data-embed-url', 'YouTube lub Vimeo'));
        var titleField = labeledInput('Tytuł (dostępność)', 'text', block.title, 'data-embed-title', 'Opis wideo');
        var titleInput = titleField.querySelector('input');
        var titleHelpId = 'tipi-embed-title-help-' + blockIndex;
        if (titleInput) {
            titleInput.setAttribute('aria-describedby', titleHelpId);
        }
        grid.appendChild(titleField);
        var titleHelp = window.document.createElement('p');
        titleHelp.className = 'help-block tipi-builder-help';
        titleHelp.id = titleHelpId;
        titleHelp.textContent = 'Tytuł iframe jest odczytywany przez czytniki ekranu — opisz temat wideo.';
        grid.appendChild(titleHelp);
        grid.appendChild(labeledSelect('Proporcje', [
            {value: '16:9', label: '16:9'},
            {value: '4:3', label: '4:3'},
            {value: '1:1', label: '1:1'}
        ], block.ratio || '16:9', 'data-embed-ratio'));
        var captionsField = labeledInput('Napisy (URL pliku VTT)', 'text', block.captions_url, 'data-embed-captions-url', 'np. /files/napisy.vtt');
        var captionsInput = captionsField.querySelector('input');
        var captionsHelpId = 'tipi-embed-captions-help-' + blockIndex;
        if (captionsInput) {
            captionsInput.setAttribute('aria-describedby', captionsHelpId);
        }
        grid.appendChild(captionsField);
        var captionsHelp = window.document.createElement('p');
        captionsHelp.className = 'help-block tipi-builder-help';
        captionsHelp.id = captionsHelpId;
        captionsHelp.textContent = 'Podaj link do napisów albo wypełnij transkrypcję poniżej.';
        grid.appendChild(captionsHelp);
        var transcriptField = labeledTextarea('Transkrypcja', block.transcript, 'data-embed-transcript', 'Pełna transkrypcja mówionego tekstu', 5);
        var transcriptInput = transcriptField.querySelector('textarea');
        var transcriptHelpId = 'tipi-embed-transcript-help-' + blockIndex;
        if (transcriptInput) {
            transcriptInput.setAttribute('aria-describedby', transcriptHelpId);
        }
        grid.appendChild(transcriptField);
        var transcriptHelp = window.document.createElement('p');
        transcriptHelp.className = 'help-block tipi-builder-help';
        transcriptHelp.id = transcriptHelpId;
        transcriptHelp.textContent = 'Transkrypcja zastępuje napisy, gdy nie masz pliku VTT.';
        grid.appendChild(transcriptHelp);
        grid.appendChild(labeledInput('Audiodeskrypcja (URL)', 'text', block.audio_description_url, 'data-embed-audio-description-url', 'np. /files/wideo-ad.mp4'));
        wrapper.appendChild(grid);
        var help = window.document.createElement('p');
        help.className = 'form-text';
        help.textContent = 'Obsługiwane: YouTube i Vimeo. Adres z innej domeny nie zostanie osadzony.';
        wrapper.appendChild(help);
        return wrapper;
    }

    function renderDownloadBlock(block, blockIndex, blockCount) {
        var wrapper = createBlockWrapper('download', blockIndex, 'tipi-builder-download-editor');
        wrapper.appendChild(createBlockToolbar(blockIndex, blockCount));
        var grid = window.document.createElement('div');
        grid.className = 'tipi-builder-field-grid';
        grid.appendChild(labeledInput('Etykieta linku', 'text', block.label, 'data-download-label', 'np. Regulamin serwisu (PDF)'));
        grid.appendChild(labeledInput('Adres pliku', 'text', block.url, 'data-download-url', 'np. /files/regulamin.pdf'));
        var metaField = labeledInput('Format pliku', 'text', block.file_format, 'data-download-format', 'np. PDF');
        var metaInput = metaField.querySelector('input');
        var metaHelpId = 'tipi-download-meta-help-' + blockIndex;
        if (metaInput) {
            metaInput.setAttribute('aria-describedby', metaHelpId);
        }
        grid.appendChild(metaField);
        grid.appendChild(labeledInput('Rozmiar pliku', 'text', block.file_size, 'data-download-size', 'np. 2,4 MB'));
        grid.appendChild(labeledInput('Język dokumentu', 'text', block.language, 'data-download-language', 'np. pl'));
        var metaHelp = window.document.createElement('p');
        metaHelp.className = 'help-block tipi-builder-help';
        metaHelp.id = metaHelpId;
        metaHelp.textContent = 'Podaj format, rozmiar i język — informacja pojawi się przy linku do pobrania.';
        grid.appendChild(metaHelp);
        grid.appendChild(labeledInput('Wersja HTML (opcjonalnie)', 'text', block.html_alternative_url, 'data-download-html-url', 'np. /regulamin'));
        wrapper.appendChild(grid);
        return wrapper;
    }

    function renderFaqBlock(block, blockIndex, blockCount) {
        var wrapper = createBlockWrapper('faq', blockIndex, 'tipi-builder-faq-editor');
        wrapper.appendChild(createBlockToolbar(blockIndex, blockCount));
        wrapper.appendChild(labeledInput('Tytuł sekcji (opcjonalnie)', 'text', block.title, 'data-faq-title', 'np. Najczęstsze pytania'));

        var itemsNode = window.document.createElement('div');
        itemsNode.className = 'tipi-builder-faq-items';
        itemsNode.setAttribute('data-faq-items', '');
        var items = Array.isArray(block.items) && block.items.length ? block.items : [{question: '', answer: ''}];
        items.forEach(function (item, itemIndex) {
            var itemNode = window.document.createElement('div');
            itemNode.className = 'tipi-builder-faq-item';
            itemNode.setAttribute('data-faq-item', '');

            var question = window.document.createElement('input');
            question.type = 'text';
            question.className = 'form-control input-sm';
            question.placeholder = 'Pytanie';
            question.value = item.question || '';
            question.setAttribute('data-faq-question', '');
            question.setAttribute('aria-label', 'Pytanie FAQ');
            itemNode.appendChild(question);

            var answer = window.document.createElement('textarea');
            answer.className = 'form-control input-sm';
            answer.rows = 2;
            answer.placeholder = 'Odpowiedź';
            answer.value = item.answer || '';
            answer.setAttribute('data-faq-answer', '');
            answer.setAttribute('aria-label', 'Odpowiedź FAQ');
            itemNode.appendChild(answer);

            itemNode.appendChild(createButton('Usuń pytanie', {'data-faq-remove-item': String(itemIndex)}, 'btn btn-danger btn-sm tipi-btn-xs'));
            itemsNode.appendChild(itemNode);
        });
        wrapper.appendChild(itemsNode);
        wrapper.appendChild(createButton('Dodaj pytanie', {'data-faq-add-item': ''}, 'btn btn-outline-secondary btn-sm tipi-btn-xs'));
        return wrapper;
    }

    function init(root) {
        var mode = root.querySelector('[data-builder-mode]');
        var rendererProfile = root.querySelector('[data-renderer-profile]');
        var input = root.querySelector('[data-builder-document]');
        var editor = root.querySelector('[data-builder-editor]');
        var rowsNode = root.querySelector('[data-builder-rows]');
        var emptyNode = root.querySelector('[data-builder-empty]');
        var widgetSchemasNode = root.querySelector('[data-widget-schemas]');
        var widgetSchemas = {};
        try {
            widgetSchemas = widgetSchemasNode ? (JSON.parse(widgetSchemasNode.textContent || '{}') || {}) : {};
        } catch (widgetSchemaError) {
            widgetSchemas = {};
        }
        var widgetTags = Object.keys(widgetSchemas);
        var formOptions = JSON.parse(root.getAttribute('data-form-options') || '[]');
        var wysiwyg = root.parentNode.querySelector('[data-builder-wysiwyg]');
        var mediaDialog = root.querySelector('[data-media-dialog]');
        var mediaGrid = root.querySelector('[data-media-grid]');
        var mediaError = root.querySelector('[data-media-error]');
        var mediaEndpoint = root.getAttribute('data-media-endpoint');
        var previewEndpoint = root.getAttribute('data-preview-endpoint');
        var draftEndpoint = root.getAttribute('data-draft-endpoint');
        var revisionEndpoint = root.getAttribute('data-revision-endpoint');
        var entityType = root.getAttribute('data-entity-type') === 'post' ? 'post' : 'page';
        var entityId = parseInt(root.getAttribute('data-entity-id'), 10) || 0;
        var baseVersion = parseInt(root.getAttribute('data-base-version'), 10) || 0;
        var draftStatus = root.querySelector('[data-draft-status]');
        var accessibilityReport = root.querySelector('[data-accessibility-report]');
        var accessibilityReportStatus = root.querySelector('[data-accessibility-report-status]');
        var accessibilityReportBody = root.querySelector('[data-accessibility-report-body]');
        var conflictingDraftNode = root.querySelector('[data-conflicting-draft]');
        var restoreConflictingDraft = root.querySelector('[data-restore-conflicting-draft]');
        var publishBuilder = root.querySelector('[data-publish-builder]');
        var toggleRevisions = root.querySelector('[data-toggle-revisions]');
        var revisionList = root.querySelector('[data-revision-list]');
        var revisionStatus = root.querySelector('[data-revision-status]');
        var mediaPageNode = root.querySelector('[data-media-page]');
        var previewFrame = root.querySelector('[data-builder-preview-frame]');
        var previewStatus = root.querySelector('[data-preview-status]');
        var previewError = root.querySelector('[data-preview-error]');
        var mediaState = {page: 1, pages: 1, query: '', type: 'all', date: 'all', target: null, selectedUrl: ''};
        var mediaPreviousFocus = null;
        var documentData = parseDocument(input);
        var previewTimer = null;
        var previewRequest = 0;
        var autosaveTimer = null;
        var changeVersion = 0;
        var isDirty = false;
        var dragState = null;
        var ckeditorInstances = [];
        var history = [];
        var historyIndex = -1;
        var isRestoring = false;
        var historyTimer = null;
        var undoButton = root.querySelector('[data-builder-undo]');
        var redoButton = root.querySelector('[data-builder-redo]');
        var localDraftKey = 'tipicms.content-builder.' + entityType + '.' + window.location.pathname;

        if (entityId <= 0) {
            try {
                var localDraft = JSON.parse(window.localStorage.getItem(localDraftKey) || 'null');
                if (localDraft && localDraft.document && Array.isArray(localDraft.document.rows)) {
                    documentData = localDraft.document;
                    mode.value = localDraft.mode === 'builder' ? 'builder' : 'wysiwyg';
                    if (rendererProfile) {
                        rendererProfile.value = 'bootstrap_5';
                    }
                    draftStatus.textContent = 'Przywrocono lokalny szkic z ' + (localDraft.savedAt || 'poprzedniej sesji') + '.';
                    draftStatus.classList.add('text-warning');
                }
            } catch (error) {
                window.localStorage.removeItem(localDraftKey);
            }
        }
        var previousMode = mode.value;

        function markDirty() {
            isDirty = true;
            changeVersion += 1;
            scheduleAutosave();
            if (!isRestoring) {
                scheduleHistory();
            }
        }

        function updateHistoryButtons() {
            if (undoButton) {
                undoButton.disabled = historyIndex <= 0;
            }
            if (redoButton) {
                redoButton.disabled = historyIndex >= history.length - 1;
            }
        }

        function recordHistory() {
            serialize();
            var snapshot = input.value;
            if (history[historyIndex] === snapshot) {
                return;
            }
            history = history.slice(0, historyIndex + 1);
            history.push(snapshot);
            if (history.length > 60) {
                history.shift();
            }
            historyIndex = history.length - 1;
            updateHistoryButtons();
        }

        function scheduleHistory() {
            window.clearTimeout(historyTimer);
            historyTimer = window.setTimeout(recordHistory, 400);
        }

        function applyHistory(snapshot) {
            isRestoring = true;
            try {
                var parsed = JSON.parse(snapshot);
                documentData = parsed && Array.isArray(parsed.rows) ? parsed : {schema_version: 1, rows: []};
            } catch (error) {
                isRestoring = false;
                return;
            }
            render();
            input.value = snapshot;
            emptyNode.hidden = documentData.rows.length > 0;
            isRestoring = false;
            isDirty = true;
            changeVersion += 1;
            scheduleAutosave();
            schedulePreview();
            updateHistoryButtons();
        }

        function undo() {
            window.clearTimeout(historyTimer);
            recordHistory();
            if (historyIndex > 0) {
                historyIndex -= 1;
                applyHistory(history[historyIndex]);
            }
        }

        function redo() {
            window.clearTimeout(historyTimer);
            if (historyIndex < history.length - 1) {
                historyIndex += 1;
                applyHistory(history[historyIndex]);
            }
        }

        function updateMode() {
            var builderActive = mode.value === 'builder';
            editor.hidden = !builderActive;
            if (wysiwyg) {
                wysiwyg.hidden = builderActive;
            }
            renderAccessibilityReport(builderActive ? collectAccessibilityIssues(documentData) : []);
        }

        function serialize() {
            var rows = [];
            rowsNode.querySelectorAll('[data-builder-row]').forEach(function (rowNode) {
                var columns = [];
                rowNode.querySelectorAll('[data-builder-column]').forEach(function (columnNode) {
                    var blocks = [];
                    var widths = {};
                    columnNode.querySelectorAll('[data-builder-block]').forEach(function (blockNode) {
                        var type = blockNode.getAttribute('data-block-type');
                        if (type === 'text') {
                            var textNode = blockNode.querySelector('[data-builder-text]');
                            var textEditor = textNode && window.CKEDITOR ? window.CKEDITOR.instances[textNode.id] : null;
                            blocks.push({type: 'text', content: textEditor ? textEditor.getData() : textNode.innerHTML});
                        } else if (type === 'image') {
                            var decorativeNode = blockNode.querySelector('[data-image-decorative]');
                            var decorative = !!(decorativeNode && decorativeNode.checked);
                            var altNode = blockNode.querySelector('[data-image-alt]');
                            blocks.push({
                                type: 'image',
                                src: blockNode.getAttribute('data-image-src') || '',
                                alt: decorative ? '' : (altNode ? altNode.value : ''),
                                decorative: decorative,
                                caption: blockNode.querySelector('[data-image-caption]').value,
                                link: blockNode.querySelector('[data-image-link]').value,
                                size: blockNode.querySelector('[data-image-size]').value,
                                ratio: blockNode.querySelector('[data-image-ratio]').value,
                                fit: blockNode.querySelector('[data-image-fit]').value
                            });
                        } else if (type === 'widget') {
                            var widgetTagSelect = blockNode.querySelector('[data-widget-tag]');
                            var widgetParams = {};
                            blockNode.querySelectorAll('[data-widget-param]').forEach(function (field) {
                                widgetParams[field.getAttribute('data-widget-param')] = field.value;
                            });
                            blocks.push({
                                type: 'widget',
                                tag: widgetTagSelect ? widgetTagSelect.value : (blockNode.getAttribute('data-widget-tag-value') || ''),
                                params: widgetParams
                            });
                        } else if (type === 'heading') {
                            blocks.push({
                                type: 'heading',
                                text: blockNode.querySelector('[data-heading-text]').value,
                                level: blockNode.querySelector('[data-heading-level]').value,
                                align: blockNode.querySelector('[data-heading-align]').value,
                                anchor: blockNode.querySelector('[data-heading-anchor]').value
                            });
                        } else if (type === 'button') {
                            blocks.push({
                                type: 'button',
                                label: blockNode.querySelector('[data-button-label]').value,
                                url: blockNode.querySelector('[data-button-url]').value,
                                style: blockNode.querySelector('[data-button-style]').value,
                                size: blockNode.querySelector('[data-button-size]').value,
                                align: blockNode.querySelector('[data-button-align]').value,
                                new_tab: blockNode.querySelector('[data-button-new-tab]').checked
                            });
                        } else if (type === 'spacer') {
                            blocks.push({
                                type: 'spacer',
                                size: blockNode.querySelector('[data-spacer-size]').value
                            });
                        } else if (type === 'embed') {
                            blocks.push({
                                type: 'embed',
                                url: blockNode.querySelector('[data-embed-url]').value,
                                title: blockNode.querySelector('[data-embed-title]').value,
                                ratio: blockNode.querySelector('[data-embed-ratio]').value,
                                captions_url: blockNode.querySelector('[data-embed-captions-url]').value,
                                transcript: blockNode.querySelector('[data-embed-transcript]').value,
                                audio_description_url: blockNode.querySelector('[data-embed-audio-description-url]').value
                            });
                        } else if (type === 'download') {
                            blocks.push({
                                type: 'download',
                                label: blockNode.querySelector('[data-download-label]').value,
                                url: blockNode.querySelector('[data-download-url]').value,
                                file_format: blockNode.querySelector('[data-download-format]').value,
                                file_size: blockNode.querySelector('[data-download-size]').value,
                                language: blockNode.querySelector('[data-download-language]').value,
                                html_alternative_url: blockNode.querySelector('[data-download-html-url]').value
                            });
                        } else if (type === 'form') {
                            blocks.push({type: 'form', form_id: blockNode.querySelector('[data-form-id]').value});
                        } else if (type === 'faq') {
                            var faqItems = [];
                            blockNode.querySelectorAll('[data-faq-item]').forEach(function (faqItemNode) {
                                faqItems.push({
                                    question: faqItemNode.querySelector('[data-faq-question]').value,
                                    answer: faqItemNode.querySelector('[data-faq-answer]').value
                                });
                            });
                            blocks.push({
                                type: 'faq',
                                title: blockNode.querySelector('[data-faq-title]').value,
                                items: faqItems
                            });
                        }
                    });
                    breakpoints.forEach(function (breakpoint) {
                        var value = parseInt(columnNode.getAttribute('data-width-' + breakpoint), 10);
                        if (value >= 1 && value <= 12) {
                            widths[breakpoint] = value;
                        }
                    });
                    columns.push({
                        width: parseInt(columnNode.getAttribute('data-width'), 10) || 12,
                        widths: widths,
                        blocks: blocks,
                        settings: {
                            vertical_align: columnNode.querySelector('[data-column-vertical-align]').value,
                            mobile_order: parseInt(columnNode.querySelector('[data-column-mobile-order]').value, 10) || 0,
                            theme_class: columnNode.querySelector('[data-column-theme-class]').value,
                            hidden: checkedValues(columnNode, '[data-column-hidden]')
                        }
                    });
                });
                rows.push({
                    columns: columns,
                    settings: {
                        container: rowNode.querySelector('[data-row-container]').value,
                        spacing: rowNode.querySelector('[data-row-spacing]').value,
                        align: rowNode.querySelector('[data-row-align]').value,
                        anchor: rowNode.querySelector('[data-row-anchor]').value,
                        background_color: rowNode.querySelector('[data-row-background]').value,
                        background_image: rowNode.querySelector('[data-row-background-image]').value,
                        background_size: rowNode.querySelector('[data-row-background-size]').value,
                        background_position: rowNode.querySelector('[data-row-background-position]').value,
                        theme_class: rowNode.querySelector('[data-row-theme-class]').value,
                        hidden: checkedValues(rowNode, '[data-row-hidden]')
                    }
                });
            });
            documentData = {schema_version: 1, rows: rows};
            input.value = JSON.stringify(documentData);
            emptyNode.hidden = rows.length > 0;
            renderAccessibilityReport(collectAccessibilityIssues(documentData));
        }

        function showPreviewError(message) {
            previewError.textContent = message || '';
            previewError.hidden = !message;
        }

        function refreshPreview() {
            if (mode.value !== 'builder' || !previewEndpoint) {
                return;
            }
            serialize();
            var form = root.closest('form');
            var keyform = form ? form.querySelector('input[name="keyform"]') : null;
            if (!keyform) {
                showPreviewError('Brak tokenu bezpieczeństwa podglądu. Odśwież formularz.');
                return;
            }

            var requestId = ++previewRequest;
            var data = new window.FormData();
            data.append('keyform', keyform.value);
            data.append('builder_document', input.value);
            if (rendererProfile) {
                data.append('renderer_profile', rendererProfile.value);
            }
            previewStatus.textContent = 'Odświeżanie podglądu...';
            showPreviewError('');

            window.fetch(previewEndpoint, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: {'Accept': 'text/html'}
            }).then(function (response) {
                return response.text().then(function (html) {
                    if (!response.ok) {
                        throw new Error(html.replace(/<[^>]+>/g, ' ').trim() || 'Nie udało się wyrenderować podglądu.');
                    }
                    return html;
                });
            }).then(function (html) {
                if (requestId !== previewRequest) {
                    return;
                }
                previewFrame.srcdoc = html;
                previewStatus.textContent = 'Podgląd aktualny';
            }).catch(function (error) {
                if (requestId !== previewRequest) {
                    return;
                }
                previewStatus.textContent = 'Błąd podglądu';
                showPreviewError(error.message);
            });
        }

        function extractPreviewContent(html) {
            var parser = new window.DOMParser();
            var doc = parser.parseFromString(html, 'text/html');
            var content = doc.querySelector('.tipi-builder-preview-content');
            var scope = content || doc.body;
            if (scope) {
                scope.querySelectorAll('[data-tipi-shortcode]').forEach(function (node) {
                    var shortcode = node.getAttribute('data-tipi-shortcode') || '';
                    if (node.parentNode) {
                        node.parentNode.replaceChild(window.document.createTextNode(shortcode), node);
                    }
                });
            }
            return content ? content.innerHTML : (scope ? scope.innerHTML : html);
        }

        function setWysiwygHtml(html) {
            if (!wysiwyg) {
                return;
            }
            var textarea = wysiwyg.querySelector('textarea[name="tresc"]');
            if (!textarea) {
                return;
            }
            textarea.value = html;
            if (window.CKEDITOR && textarea.id && window.CKEDITOR.instances[textarea.id]) {
                window.CKEDITOR.instances[textarea.id].setData(html);
            }
        }

        function renderBuilderHtmlForWysiwyg() {
            serialize();
            var form = root.closest('form');
            var keyform = form ? form.querySelector('input[name="keyform"]') : null;
            if (!previewEndpoint || !keyform) {
                return window.Promise.reject(new Error('Nie można przenieść Builder DIV do WYSIWYG: brak endpointu podglądu lub tokenu bezpieczeństwa.'));
            }

            var data = new window.FormData();
            data.append('keyform', keyform.value);
            data.append('builder_document', input.value);
            if (rendererProfile) {
                data.append('renderer_profile', rendererProfile.value);
            }

            return window.fetch(previewEndpoint, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: {'Accept': 'text/html'}
            }).then(function (response) {
                return response.text().then(function (html) {
                    if (!response.ok) {
                        throw new Error(html.replace(/<[^>]+>/g, ' ').trim() || 'Nie udało się przenieść Builder DIV do WYSIWYG.');
                    }
                    return extractPreviewContent(html);
                });
            });
        }

        function schedulePreview() {
            window.clearTimeout(previewTimer);
            previewTimer = window.setTimeout(refreshPreview, 450);
        }

        function setDraftStatus(message, cssClass) {
            if (!draftStatus) {
                return;
            }
            draftStatus.textContent = message;
            draftStatus.classList.remove('text-success', 'text-warning', 'text-danger');
            if (cssClass) {
                draftStatus.classList.add(cssClass);
            }
        }

        function summarizeIssues(issues) {
            var errors = issues.filter(function (issue) {
                return issue.severity === 'error';
            }).length;
            var warnings = issues.filter(function (issue) {
                return issue.severity === 'warning';
            }).length;

            if (!errors && !warnings) {
                return 'Brak błędów i ostrzeżeń dostępności w aktualnym układzie.';
            }

            var parts = [];
            if (errors) {
                parts.push(errors + ' ' + (errors === 1 ? 'błąd' : (errors < 5 ? 'błędy' : 'błędów')));
            }
            if (warnings) {
                parts.push(warnings + ' ' + (warnings === 1 ? 'ostrzeżenie' : (warnings < 5 ? 'ostrzeżenia' : 'ostrzeżeń')));
            }

            return 'Wykryto ' + parts.join(' i ') + ' dostępności.';
        }

        function renderAccessibilityReport(issues) {
            if (!accessibilityReport || !accessibilityReportStatus || !accessibilityReportBody) {
                return;
            }

            var builderActive = mode.value === 'builder';
            var relevantIssues = (issues || []).filter(function (issue) {
                return issue && (issue.severity === 'error' || issue.severity === 'warning');
            });

            accessibilityReport.hidden = !builderActive;
            if (!builderActive) {
                accessibilityReport.classList.remove('is-error', 'is-warning', 'is-success');
                accessibilityReportStatus.textContent = '';
                accessibilityReportBody.innerHTML = '';
                return;
            }

            accessibilityReport.classList.remove('is-error', 'is-warning', 'is-success');
            accessibilityReportBody.innerHTML = '';

            if (!relevantIssues.length) {
                accessibilityReport.classList.add('is-success');
                accessibilityReportStatus.textContent = summarizeIssues([]);
                return;
            }

            var hasErrors = relevantIssues.some(function (issue) {
                return issue.severity === 'error';
            });
            accessibilityReport.classList.add(hasErrors ? 'is-error' : 'is-warning');
            accessibilityReportStatus.textContent = summarizeIssues(relevantIssues);

            var list = window.document.createElement('ol');
            list.className = 'tipi-builder-accessibility-report-list';
            relevantIssues.forEach(function (issue) {
                var item = window.document.createElement('li');
                item.className = 'tipi-builder-accessibility-report-item is-' + issue.severity;

                var badge = window.document.createElement('span');
                badge.className = 'tipi-builder-accessibility-report-badge';
                badge.textContent = issue.severity === 'error' ? 'Błąd' : 'Ostrzeżenie';
                item.appendChild(badge);

                var message = window.document.createElement('span');
                message.className = 'tipi-builder-accessibility-report-message';
                message.textContent = issue.message || '';
                item.appendChild(message);

                if (issue.path) {
                    var path = window.document.createElement('code');
                    path.className = 'tipi-builder-accessibility-report-path';
                    path.textContent = issue.path.replace(/rows\[(\d+)\]/g, function (_, index) {
                        return 'Sekcja ' + (parseInt(index, 10) + 1);
                    }).replace(/\.columns\[(\d+)\]/g, function (_, index) {
                        return ', kolumna ' + (parseInt(index, 10) + 1);
                    }).replace(/\.blocks\[(\d+)\]/g, function (_, index) {
                        return ', blok ' + (parseInt(index, 10) + 1);
                    });
                    item.appendChild(path);
                }

                list.appendChild(item);
            });
            accessibilityReportBody.appendChild(list);
        }

        function saveDraft() {
            if (!isDirty) {
                return window.Promise.resolve();
            }

            serialize();
            var savedChangeVersion = changeVersion;
            var savedAt = new Date().toLocaleTimeString();
            if (entityId <= 0) {
                try {
                    window.localStorage.setItem(localDraftKey, JSON.stringify({
                        mode: mode.value,
                        profile: 'bootstrap_5',
                        document: documentData,
                        savedAt: savedAt
                    }));
                    if (savedChangeVersion === changeVersion) {
                        isDirty = false;
                    }
                    setDraftStatus('Szkic lokalny zapisany o ' + savedAt + '.', 'text-success');
                } catch (error) {
                    setDraftStatus('Nie udalo sie zapisac lokalnego szkicu.', 'text-danger');
                }
                return window.Promise.resolve();
            }

            var form = root.closest('form');
            var keyform = form ? form.querySelector('input[name="keyform"]') : null;
            if (!draftEndpoint || !keyform) {
                setDraftStatus('Autosave niedostepny: brak endpointu lub tokenu.', 'text-danger');
                return window.Promise.reject(new Error('Autosave niedostepny.'));
            }

            var data = new window.FormData();
            data.append('keyform', keyform.value);
            data.append('entity_type', entityType);
            data.append('entity_id', String(entityId));
            data.append('base_version', String(baseVersion));
            data.append('content_mode', mode.value);
            data.append('renderer_profile', 'bootstrap_5');
            data.append('builder_document', input.value);
            setDraftStatus('Zapisywanie szkicu...', 'text-warning');

            return window.fetch(draftEndpoint, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: {'Accept': 'application/json'}
            }).then(function (response) {
                return response.json().then(function (payload) {
                    if (!response.ok) {
                        var error = new Error(payload.error || 'Nie udalo sie zapisac szkicu.');
                        error.conflict = Boolean(payload.conflict);
                        throw error;
                    }
                    return payload;
                });
            }).then(function () {
                if (savedChangeVersion === changeVersion) {
                    isDirty = false;
                }
                setDraftStatus('Szkic zapisany o ' + savedAt + '.', 'text-success');
            }).catch(function (error) {
                setDraftStatus(error.message, error.conflict ? 'text-warning' : 'text-danger');
                throw error;
            });
        }

        function scheduleAutosave() {
            window.clearTimeout(autosaveTimer);
            autosaveTimer = window.setTimeout(function () {
                saveDraft().catch(function () {
                    // Status błędu jest już pokazany przy edytorze.
                });
            }, 1800);
        }

        if (conflictingDraftNode && restoreConflictingDraft) {
            restoreConflictingDraft.addEventListener('click', function () {
                try {
                    var conflictingDraft = JSON.parse(conflictingDraftNode.textContent || 'null');
                    if (!conflictingDraft || !conflictingDraft.document || !Array.isArray(conflictingDraft.document.rows)) {
                        throw new Error('Nieprawidlowy dokument szkicu.');
                    }
                    documentData = conflictingDraft.document;
                    mode.value = conflictingDraft.mode === 'builder' ? 'builder' : 'wysiwyg';
                    if (rendererProfile) {
                        rendererProfile.value = 'bootstrap_5';
                    }
                    render();
                    serialize();
                    updateMode();
                    markDirty();
                    schedulePreview();
                    restoreConflictingDraft.hidden = true;
                    setDraftStatus('Przywrocono starszy szkic. Zapisz formularz, aby go opublikowac.', 'text-warning');
                } catch (error) {
                    setDraftStatus(error.message, 'text-danger');
                }
            });
        }

        function revisionRequest(action, extraData) {
            var form = root.closest('form');
            var keyform = form ? form.querySelector('input[name="keyform"]') : null;
            if (!revisionEndpoint || !keyform) {
                return window.Promise.reject(new Error('Brak endpointu lub tokenu historii wersji.'));
            }
            var data = new window.FormData();
            data.append('keyform', keyform.value);
            data.append('entity_type', entityType);
            data.append('entity_id', String(entityId));
            data.append('action', action);
            Object.keys(extraData || {}).forEach(function (key) { data.append(key, String(extraData[key])); });
            return window.fetch(revisionEndpoint, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: {'Accept': 'application/json'}
            }).then(function (response) {
                return response.json().then(function (payload) {
                    if (!response.ok) {
                        throw new Error(payload.error || 'Operacja na wersji nie powiodła się.');
                    }
                    return payload;
                });
            });
        }

        function loadRevisions() {
            if (!revisionEndpoint || !revisionList) {
                return;
            }
            revisionStatus.textContent = 'Pobieranie historii...';
            var url = revisionEndpoint + '?entity_type=' + encodeURIComponent(entityType) + '&entity_id=' + encodeURIComponent(entityId);
            window.fetch(url, {credentials: 'same-origin', headers: {'Accept': 'application/json'}})
                .then(function (response) { return response.json(); })
                .then(function (payload) {
                    revisionList.innerHTML = '';
                    (payload.revisions || []).forEach(function (revision) {
                        var row = window.document.createElement('div');
                        row.className = 'tipi-builder-revision';
                        var label = window.document.createElement('span');
                        label.textContent = 'Wersja ' + revision.version + ' · ' + revision.content_mode + ' · ' + (revision.created_at || '');
                        row.appendChild(label);
                        if (parseInt(revision.version, 10) !== baseVersion) {
                            row.appendChild(createButton('Przywróć', {'data-rollback-version': revision.version}, 'btn btn-warning btn-sm tipi-btn-xs'));
                        } else {
                            var current = window.document.createElement('strong');
                            current.textContent = 'Aktualna';
                            row.appendChild(current);
                        }
                        revisionList.appendChild(row);
                    });
                    if (!(payload.revisions || []).length) {
                        revisionList.textContent = 'Brak zapisanych rewizji.';
                    }
                    revisionStatus.textContent = '';
                })
                .catch(function (error) { revisionStatus.textContent = error.message; });
        }

        if (publishBuilder) {
            publishBuilder.addEventListener('click', function () {
                if (mode.value !== 'builder') {
                    setDraftStatus('Osobna publikacja jest dostępna tylko w trybie Builder DIV.', 'text-warning');
                    return;
                }
                window.clearTimeout(autosaveTimer);
                serialize();
                var a11yIssues = collectAccessibilityIssues(documentData);
                var a11yErrors = a11yIssues.filter(function (issue) {
                    return issue.severity === 'error';
                });
                if (a11yErrors.length) {
                    setDraftStatus(a11yErrors[0].message, 'text-danger');
                    return;
                }
                var a11yWarnings = a11yIssues.filter(function (issue) {
                    return issue.severity === 'warning';
                });
                if (a11yWarnings.length) {
                    var warningText = a11yWarnings.map(function (issue) {
                        return issue.message;
                    }).join('\n');
                    if (!window.confirm(
                        warningText + '\n\nOpublikować mimo ostrzeżeń dostępności?'
                    )) {
                        setDraftStatus(a11yWarnings[0].message, 'text-warning');
                        return;
                    }
                }
                publishBuilder.disabled = true;
                if (!isDirty) {
                    markDirty();
                }
                saveDraft()
                    .then(function () { return revisionRequest('publish', {base_version: baseVersion}); })
                    .then(function () {
                        isDirty = false;
                        window.location.reload();
                    })
                    .catch(function (error) {
                        publishBuilder.disabled = false;
                        setDraftStatus(error.message, 'text-danger');
                    });
            });
        }
        if (toggleRevisions) {
            toggleRevisions.addEventListener('click', function () {
                revisionList.hidden = !revisionList.hidden;
                if (!revisionList.hidden) {
                    loadRevisions();
                }
            });
            revisionList.addEventListener('click', function (event) {
                var button = event.target.closest('[data-rollback-version]');
                if (!button || !window.confirm('Przywrócić wybraną wersję? Obecny stan zostanie zachowany jako poprzednia rewizja.')) {
                    return;
                }
                button.disabled = true;
                revisionRequest('rollback', {version: button.getAttribute('data-rollback-version')})
                    .then(function () {
                        isDirty = false;
                        window.location.reload();
                    })
                    .catch(function (error) {
                        button.disabled = false;
                        revisionStatus.textContent = error.message;
                    });
            });
        }

        function renderTextBlock(block, blockIndex, blockCount) {
            var wrapper = window.document.createElement('div');
            wrapper.className = 'tipi-builder-block-editor';
            wrapper.setAttribute('data-builder-block', '');
            wrapper.setAttribute('data-block-type', 'text');
            wrapper.setAttribute('data-block-index', String(blockIndex));

            var toolbar = window.document.createElement('div');
            toolbar.className = 'tipi-builder-block-toolbar';
            toolbar.appendChild(createDragHandle(
                'Przeciągnij',
                'block',
                'Przeciągnij blok. Alternatywa klawiaturowa: W górę / W dół'
            ));
            var up = createButton('W górę', {'data-move-block': 'up'});
            var down = createButton('W dół', {'data-move-block': 'down'});
            up.disabled = blockIndex <= 0;
            down.disabled = blockIndex >= blockCount - 1;
            toolbar.appendChild(up);
            toolbar.appendChild(down);
            toolbar.appendChild(createButton('Kopiuj', {'data-copy-block': ''}));
            toolbar.appendChild(createButton('Usuń blok', {'data-remove-block': ''}, 'btn btn-danger btn-sm tipi-btn-xs'));
            wrapper.appendChild(toolbar);

            var content = window.document.createElement('div');
            content.className = 'tipi-builder-text-editor';
            content.contentEditable = 'true';
            content.setAttribute('data-builder-text', '');
            content.id = 'tipi-builder-text-' + (++editorSequence);
            content.innerHTML = safeEditorHtml(block.content || '');
            wrapper.appendChild(content);
            return wrapper;
        }

        function destroyTextEditors() {
            ckeditorInstances.forEach(function (instance) {
                if (instance && instance.status !== 'destroyed') {
                    instance.destroy(true);
                }
            });
            ckeditorInstances = [];
        }

        function initializeTextEditors() {
            if (!window.CKEDITOR || typeof window.CKEDITOR.inline !== 'function') {
                return;
            }
            rowsNode.querySelectorAll('[data-builder-text]').forEach(function (content) {
                var instance = window.CKEDITOR.inline(content, {
                    autoUpdateElement: false,
                    extraPlugins: 'justify',
                    removePlugins: 'imageuploader,exportpdf,flash,forms,iframe',
                    toolbar: [
                        {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'RemoveFormat']},
                        {name: 'paragraph', items: ['NumberedList', 'BulletedList', 'Outdent', 'Indent', 'Blockquote', 'JustifyLeft', 'JustifyCenter', 'JustifyRight']},
                        {name: 'links', items: ['Link', 'Unlink']},
                        {name: 'insert', items: ['Table', 'HorizontalRule', 'SpecialChar']},
                        {name: 'styles', items: ['Format']},
                        {name: 'document', items: ['Source']}
                    ]
                });
                instance.on('change', function () {
                    markDirty();
                    schedulePreview();
                });
                ckeditorInstances.push(instance);
            });
        }

        function renderImageBlock(block, blockIndex, blockCount) {
            var wrapper = window.document.createElement('div');
            wrapper.className = 'tipi-builder-block-editor tipi-builder-image-editor';
            wrapper.setAttribute('data-builder-block', '');
            wrapper.setAttribute('data-block-type', 'image');
            wrapper.setAttribute('data-block-index', String(blockIndex));
            wrapper.setAttribute('data-image-src', block.src || '');

            var toolbar = window.document.createElement('div');
            toolbar.className = 'tipi-builder-block-toolbar';
            toolbar.appendChild(createDragHandle(
                'Przeciągnij',
                'block',
                'Przeciągnij blok. Alternatywa klawiaturowa: W górę / W dół'
            ));
            toolbar.appendChild(createButton('Zmień obraz', {'data-change-image': ''}));
            var up = createButton('W górę', {'data-move-block': 'up'});
            var down = createButton('W dół', {'data-move-block': 'down'});
            up.disabled = blockIndex <= 0;
            down.disabled = blockIndex >= blockCount - 1;
            toolbar.appendChild(up);
            toolbar.appendChild(down);
            toolbar.appendChild(createButton('Kopiuj', {'data-copy-block': ''}));
            toolbar.appendChild(createButton('Usuń blok', {'data-remove-block': ''}, 'btn btn-danger btn-sm tipi-btn-xs'));
            wrapper.appendChild(toolbar);

            var image = window.document.createElement('img');
            image.className = 'img-responsive tipi-builder-image-preview';
            image.alt = block.decorative ? '' : (block.alt || '');
            image.src = block.src || '';
            wrapper.appendChild(image);

            var fields = window.document.createElement('div');
            fields.className = 'tipi-builder-field-grid';
            var decorative = labeledCheckbox(
                'Obraz dekoracyjny (bez tekstu alternatywnego)',
                !!block.decorative,
                'data-image-decorative'
            );
            fields.appendChild(decorative);

            var alt = labeledInput(
                'Tekst alternatywny (alt)',
                'text',
                block.decorative ? '' : (block.alt || ''),
                'data-image-alt',
                'Opisz znaczenie obrazu'
            );
            var altInput = alt.querySelector('input');
            if (altInput) {
                altInput.disabled = !!block.decorative;
                altInput.setAttribute(
                    'aria-describedby',
                    'tipi-image-alt-help-' + blockIndex
                );
            }
            fields.appendChild(alt);
            var altHelp = window.document.createElement('p');
            altHelp.className = 'help-block tipi-builder-help';
            altHelp.id = 'tipi-image-alt-help-' + blockIndex;
            altHelp.textContent = block.decorative
                ? 'Obraz oznaczony jako dekoracyjny zostanie opublikowany z pustym alt.'
                : 'Wymagany dla obrazów treściowych. Zaznacz „dekoracyjny”, jeśli obraz nie niesie informacji.';
            fields.appendChild(altHelp);

            fields.appendChild(labeledInput(
                'Podpis obrazu (opcjonalnie)',
                'text',
                block.caption || '',
                'data-image-caption',
                'Podpis widoczny pod obrazem'
            ));
            fields.appendChild(labeledInput(
                'Link po kliknięciu (opcjonalnie)',
                'url',
                block.link || '',
                'data-image-link',
                'np. /kontakt'
            ));
            wrapper.appendChild(fields);

            var settings = window.document.createElement('div');
            settings.className = 'tipi-builder-image-settings';
            settings.appendChild(createSelect([
                {value: 'original', label: 'Rozmiar oryginalny'},
                {value: 'large', label: 'Duży (1200 px)'},
                {value: 'medium', label: 'Średni (768 px)'},
                {value: 'small', label: 'Mały (480 px)'}
            ], block.size || 'original', 'data-image-size', 'Wariant rozmiaru obrazu'));
            settings.appendChild(createSelect([
                {value: 'auto', label: 'Proporcje oryginalne'},
                {value: '16:9', label: '16:9'},
                {value: '4:3', label: '4:3'},
                {value: '1:1', label: '1:1'}
            ], block.ratio || 'auto', 'data-image-ratio', 'Proporcje obrazu'));
            settings.appendChild(createSelect([
                {value: 'cover', label: 'Wypełnij / crop'},
                {value: 'contain', label: 'Pokaż cały obraz'}
            ], block.fit || 'cover', 'data-image-fit', 'Sposób dopasowania obrazu'));
            wrapper.appendChild(settings);
            return wrapper;
        }

        function collectAccessibilityIssues(doc) {
            var issues = [];
            var headings = [];
            var genericLinkLabels = [
                'kliknij tutaj', 'kliknij tu', 'kliknij', 'tutaj', 'tu',
                'więcej', 'wiecej', 'czytaj więcej', 'czytaj wiecej', 'czytaj dalej',
                'dowiedz się więcej', 'dowiedz sie wiecej', 'zobacz więcej', 'zobacz wiecej',
                'więcej informacji', 'wiecej informacji', 'link', 'odnośnik', 'odnosnik',
                'strona', 'przejdź dalej', 'przejdz dalej',
                'click here', 'here', 'read more', 'more', 'learn more', 'continue'
            ];
            var defaultTextColor = '#15233a';
            var themeBackgrounds = {
                'tipi-section-muted': '#f6f8fa',
                'tipi-section-accent': '#e6f1f9'
            };
            var aaTextRatio = 4.5;

            function normalizeHexColor(color) {
                var match = String(color || '').trim().match(/^#([0-9a-fA-F]{6})$/);
                return match ? ('#' + match[1].toLowerCase()) : '';
            }

            function relativeLuminance(hex) {
                var normalized = normalizeHexColor(hex);
                if (!normalized) {
                    return null;
                }
                var channels = [
                    parseInt(normalized.substr(1, 2), 16) / 255,
                    parseInt(normalized.substr(3, 2), 16) / 255,
                    parseInt(normalized.substr(5, 2), 16) / 255
                ].map(function (channel) {
                    return channel <= 0.03928
                        ? channel / 12.92
                        : Math.pow((channel + 0.055) / 1.055, 2.4);
                });
                return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
            }

            function contrastRatio(foreground, background) {
                var l1 = relativeLuminance(foreground);
                var l2 = relativeLuminance(background);
                if (l1 === null || l2 === null) {
                    return null;
                }
                var hi = Math.max(l1, l2);
                var lo = Math.min(l1, l2);
                return (hi + 0.05) / (lo + 0.05);
            }

            function meetsAaText(foreground, background) {
                var ratio = contrastRatio(foreground, background);
                return ratio !== null && ratio >= aaTextRatio;
            }

            function sectionBackgroundIssues(settings, path, isColumn) {
                settings = settings || {};
                var backgroundColor = normalizeHexColor(settings.background_color || '');
                var themeClass = String(settings.theme_class || '');
                var effectiveBackground = backgroundColor || themeBackgrounds[themeClass] || '';
                if (!effectiveBackground || meetsAaText(defaultTextColor, effectiveBackground)) {
                    return;
                }
                var ratio = contrastRatio(defaultTextColor, effectiveBackground);
                var ratioLabel = ratio !== null ? ratio.toFixed(1).replace('.', ',') : '?';
                issues.push({
                    code: 'section.contrast_low',
                    severity: 'warning',
                    path: path,
                    message: (isColumn ? 'Kolor tła kolumny' : 'Kolor tła sekcji')
                        + ' ma niski kontrast wobec domyślnego tekstu ('
                        + ratioLabel + ':1, wymagane minimum 4,5:1).'
                });
            }

            function blockHasContent(block) {
                if (!block) {
                    return false;
                }
                if (block.type === 'text') {
                    return normalizeLinkText(block.content || '') !== '';
                }
                if (block.type === 'heading') {
                    return String(block.text || '').trim() !== '';
                }
                if (block.type === 'image') {
                    return String(block.src || '').trim() !== '';
                }
                if (block.type === 'button') {
                    return String(block.label || '').trim() !== '' || String(block.url || '').trim() !== '';
                }
                if (block.type === 'faq') {
                    if (String(block.title || '').trim() !== '') {
                        return true;
                    }
                    return ((block.items || []).some(function (item) {
                        return item && (String(item.question || '').trim() !== '' || String(item.answer || '').trim() !== '');
                    }));
                }
                if (block.type === 'embed') {
                    return String(block.url || '').trim() !== '';
                }
                if (block.type === 'download') {
                    return String(block.url || '').trim() !== '';
                }
                if (block.type === 'widget') {
                    return String(block.tag || '').trim() !== '';
                }
                if (block.type === 'spacer') {
                    return false;
                }
                return true;
            }

            function columnHasContent(column) {
                return ((column && column.blocks) || []).some(blockHasContent);
            }

            function formatBreakpointList(hidden) {
                return (hidden || []).map(function (breakpoint) {
                    return breakpointLabels[breakpoint] || breakpoint;
                }).join(', ');
            }

            function validateLayoutOrder(row, rowIndex) {
                var columns = (row && row.columns) || [];
                if (columns.length < 2) {
                    return;
                }
                var ordering = columns.map(function (column, columnIndex) {
                    var settings = column && column.settings && typeof column.settings === 'object' ? column.settings : {};
                    return {
                        index: columnIndex,
                        order: parseInt(settings.mobile_order, 10) || 0
                    };
                });
                ordering.sort(function (left, right) {
                    if (left.order !== right.order) {
                        return left.order - right.order;
                    }
                    return left.index - right.index;
                });
                var visualIndices = ordering.map(function (entry) { return entry.index; });
                var domIndices = columns.map(function (column, columnIndex) { return columnIndex; });
                var sameOrder = visualIndices.length === domIndices.length
                    && visualIndices.every(function (value, index) { return value === domIndices[index]; });
                if (sameOrder) {
                    return;
                }
                issues.push({
                    code: 'layout.mobile_order',
                    severity: 'warning',
                    path: 'rows[' + rowIndex + ']',
                    message: 'Kolejność kolumn na urządzeniach mobilnych różni się od kolejności w kodzie — upewnij się, że sens treści jest zachowany dla czytników ekranu.'
                });
            }

            function validateHiddenContent(row, rowIndex) {
                var rowSettings = row && row.settings && typeof row.settings === 'object' ? row.settings : {};
                var rowHidden = Array.isArray(rowSettings.hidden) ? rowSettings.hidden : [];
                var columns = (row && row.columns) || [];
                if (rowHidden.length && columns.some(columnHasContent)) {
                    issues.push({
                        code: 'layout.content_hidden',
                        severity: 'warning',
                        path: 'rows[' + rowIndex + '].settings',
                        message: 'Sekcja jest ukryta na breakpointach: ' + formatBreakpointList(rowHidden)
                            + ' — upewnij się, że nie tracisz istotnej informacji na tych urządzeniach.'
                    });
                }
                columns.forEach(function (column, columnIndex) {
                    var columnSettings = column && column.settings && typeof column.settings === 'object' ? column.settings : {};
                    var columnHidden = Array.isArray(columnSettings.hidden) ? columnSettings.hidden : [];
                    if (!columnHidden.length || !columnHasContent(column)) {
                        return;
                    }
                    issues.push({
                        code: 'layout.content_hidden',
                        severity: 'warning',
                        path: 'rows[' + rowIndex + '].columns[' + columnIndex + '].settings',
                        message: 'Kolumna jest ukryta na breakpointach: ' + formatBreakpointList(columnHidden)
                            + ' — upewnij się, że nie tracisz istotnej informacji na tych urządzeniach.'
                    });
                });
            }

            function isEmbeddableUrl(url) {
                var normalized = String(url || '').trim().toLowerCase();
                if (!normalized) {
                    return false;
                }
                return /(?:^https?:\/\/)?(?:www\.|m\.)?(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube-nocookie\.com\/embed\/|vimeo\.com\/)/.test(normalized);
            }

            function validateHtmlDownloadLinks(html, path) {
                var pattern = /<a\b[^>]*\bhref\s*=\s*(["'])([\s\S]*?)\1[^>]*>([\s\S]*?)<\/a>/gi;
                var match;
                while ((match = pattern.exec(String(html || ''))) !== null) {
                    var tag = match[0];
                    var href = String(match[2] || '').trim();
                    if (!href || href.toLowerCase().indexOf('javascript:') === 0) {
                        continue;
                    }
                    var hasDownloadAttr = /\bdownload\b/i.test(tag);
                    var isFileLink = /\.(pdf|doc|docx|xls|xlsx|ppt|pptx|zip|rar|7z|odt|ods|odp)(\?|#|$)/i.test(href);
                    if (!hasDownloadAttr && !isFileLink) {
                        continue;
                    }
                    issues.push({
                        code: 'link.download_undescribed',
                        severity: 'warning',
                        path: path,
                        message: 'Link do pobrania pliku w treści HTML — opisz format, rozmiar i język dokumentu w tekście linku.'
                    });
                }
            }

            function normalizeLinkText(text) {
                return String(text || '')
                    .replace(/<[^>]+>/g, '')
                    .replace(/&nbsp;/gi, ' ')
                    .replace(/\s+/g, ' ')
                    .trim()
                    .toLowerCase();
            }

            function isGenericLinkLabel(label) {
                return genericLinkLabels.indexOf(label) !== -1;
            }

            function extractLinkAccessibleName(innerHtml) {
                var text = normalizeLinkText(innerHtml);
                if (text) {
                    return text;
                }
                var imagePattern = /<img\b[^>]*\balt\s*=\s*(["'])([\s\S]*?)\1/gi;
                var imageMatch;
                while ((imageMatch = imagePattern.exec(String(innerHtml || ''))) !== null) {
                    var alt = normalizeLinkText(imageMatch[2]);
                    if (alt) {
                        return alt;
                    }
                }
                return '';
            }

            function validateHtmlLinks(html, path) {
                var pattern = /<a\b[^>]*\bhref\s*=\s*(["'])([\s\S]*?)\1[^>]*>([\s\S]*?)<\/a>/gi;
                var match;
                while ((match = pattern.exec(String(html || ''))) !== null) {
                    var href = String(match[2] || '').trim();
                    if (!href || href.toLowerCase().indexOf('javascript:') === 0) {
                        continue;
                    }
                    var accessibleName = extractLinkAccessibleName(match[3]);
                    if (!accessibleName) {
                        issues.push({
                            code: 'link.empty_text',
                            severity: 'warning',
                            path: path,
                            message: 'Link w treści HTML nie ma opisowego tekstu.'
                        });
                        continue;
                    }
                    if (isGenericLinkLabel(accessibleName)) {
                        issues.push({
                            code: 'link.generic_text',
                            severity: 'warning',
                            path: path,
                            message: 'Link w treści HTML ma zbyt ogólny tekst — opisz cel linku w kontekście.'
                        });
                    }
                }
            }

            ((doc && doc.rows) || []).forEach(function (row, rowIndex) {
                sectionBackgroundIssues(
                    row && row.settings,
                    'rows[' + rowIndex + '].settings',
                    false
                );
                validateLayoutOrder(row, rowIndex);
                validateHiddenContent(row, rowIndex);
                ((row && row.columns) || []).forEach(function (column, columnIndex) {
                    sectionBackgroundIssues(
                        column && column.settings,
                        'rows[' + rowIndex + '].columns[' + columnIndex + '].settings',
                        true
                    );
                    ((column && column.blocks) || []).forEach(function (block, blockIndex) {
                        if (!block) {
                            return;
                        }
                        var path = 'rows[' + rowIndex + '].columns[' + columnIndex + '].blocks[' + blockIndex + ']';
                        if (block.type === 'image') {
                            if (!(block.src || '').trim()) {
                                return;
                            }
                            if (!block.decorative && !(block.alt || '').trim()) {
                                issues.push({
                                    code: 'image.alt_missing',
                                    severity: 'error',
                                    path: path,
                                    message: 'Obraz wymaga tekstu alternatywnego albo oznaczenia jako dekoracyjny.'
                                });
                            }
                            if ((block.link || '').trim() && (block.decorative || !(block.alt || '').trim())) {
                                issues.push({
                                    code: 'link.image_without_name',
                                    severity: 'warning',
                                    path: path,
                                    message: 'Obraz będący linkiem wymaga tekstu alternatywnego opisującego cel.'
                                });
                            }
                            return;
                        }
                        if (block.type === 'button') {
                            if (!(block.url || '').trim()) {
                                return;
                            }
                            var buttonLabel = normalizeLinkText(block.label || '');
                            if (!buttonLabel) {
                                issues.push({
                                    code: 'button.empty_label',
                                    severity: 'warning',
                                    path: path,
                                    message: 'Przycisk z adresem URL wymaga opisowej etykiety.'
                                });
                                return;
                            }
                            if (isGenericLinkLabel(buttonLabel)) {
                                issues.push({
                                    code: 'button.generic_label',
                                    severity: 'warning',
                                    path: path,
                                    message: 'Etykieta przycisku jest zbyt ogólna — opisz cel linku (np. „Zapytaj o wycenę”).'
                                });
                            }
                            return;
                        }
                        if (block.type === 'embed') {
                            if (!isEmbeddableUrl(block.url)) {
                                return;
                            }
                            var captionsUrl = String(block.captions_url || '').trim();
                            var transcript = String(block.transcript || '').trim();
                            var audioDescriptionUrl = String(block.audio_description_url || '').trim();
                            if (!captionsUrl && !transcript) {
                                issues.push({
                                    code: 'embed.captions_or_transcript_missing',
                                    severity: 'warning',
                                    path: path,
                                    message: 'Osadzone wideo wymaga napisów (link do pliku VTT) albo transkrypcji tekstowej.'
                                });
                            }
                            if (!audioDescriptionUrl) {
                                issues.push({
                                    code: 'embed.audio_description_missing',
                                    severity: 'warning',
                                    path: path,
                                    message: 'Rozważ dodanie linku do wersji wideo z audiodeskrypcją lub alternatywy tekstowej.'
                                });
                            }
                            return;
                        }
                        if (block.type === 'download') {
                            if (!(block.url || '').trim()) {
                                return;
                            }
                            if (!(block.file_format || '').trim() || !(block.file_size || '').trim() || !(block.language || '').trim()) {
                                issues.push({
                                    code: 'download.metadata_missing',
                                    severity: 'warning',
                                    path: path,
                                    message: 'Dokument do pobrania wymaga opisu formatu, rozmiaru i języka pliku.'
                                });
                            }
                            return;
                        }
                        if (block.type === 'heading') {
                            if (!(block.text || '').trim()) {
                                return;
                            }
                            var headingLevel = parseHeadingLevel(block.level || 'h2');
                            if (headingLevel) {
                                headings.push({level: headingLevel, path: path});
                            }
                            return;
                        }
                        if (block.type === 'text') {
                            extractHtmlHeadingLevels(block.content || '').forEach(function (level) {
                                headings.push({level: level, path: path});
                            });
                            validateHtmlLinks(block.content || '', path);
                            validateHtmlDownloadLinks(block.content || '', path);
                            return;
                        }
                        if (block.type === 'faq' && (block.title || '').trim()) {
                            headings.push({level: 3, path: path});
                        }
                    });
                });
            });

            var previousLevel = 1;
            var isFirst = true;
            headings.forEach(function (heading) {
                if (isFirst && heading.level > 2) {
                    issues.push({
                        code: 'heading.missing_h2',
                        severity: 'warning',
                        path: heading.path,
                        message: 'Pierwszy nagłówek w builderze to H' + heading.level
                            + ' — treść powinna zaczynać się od H2 (H1 to tytuł strony).'
                    });
                } else if (heading.level > previousLevel + 1) {
                    issues.push({
                        code: 'heading.level_skip',
                        severity: 'warning',
                        path: heading.path,
                        message: 'Nagłówek przeskakuje poziom (H' + previousLevel + ' → H' + heading.level + ').'
                    });
                }
                previousLevel = heading.level;
                isFirst = false;
            });

            return issues;
        }

        function parseHeadingLevel(tag) {
            var match = String(tag || '').trim().match(/^h([1-6])$/i);
            return match ? parseInt(match[1], 10) : null;
        }

        function extractHtmlHeadingLevels(html) {
            var levels = [];
            var pattern = /<h([1-6])\b[^>]*>([\s\S]*?)<\/h\1>/gi;
            var match;
            while ((match = pattern.exec(String(html || ''))) !== null) {
                var text = match[2].replace(/<[^>]+>/g, '').replace(/&nbsp;/gi, ' ').trim();
                if (text) {
                    levels.push(parseInt(match[1], 10));
                }
            }
            return levels;
        }

        function buildWidgetFields(container, tag, values) {
            container.innerHTML = '';
            var schema = widgetSchemas[tag];
            if (!schema || !Array.isArray(schema.params)) {
                return;
            }
            schema.params.forEach(function (param) {
                var field = window.document.createElement('label');
                field.className = 'tipi-builder-widget-field';
                field.textContent = param.label || param.name;
                var current = (values && values[param.name] !== undefined) ? values[param.name] : (param.default || '');
                var control;
                if (param.type === 'select' && Array.isArray(param.options) && param.options.length) {
                    control = window.document.createElement('select');
                    control.className = 'form-control input-sm';
                    param.options.forEach(function (optionValue) {
                        var option = window.document.createElement('option');
                        option.value = optionValue;
                        option.textContent = optionValue;
                        option.selected = String(optionValue) === String(current);
                        control.appendChild(option);
                    });
                } else {
                    control = window.document.createElement('input');
                    control.type = param.type === 'int' ? 'number' : 'text';
                    control.className = 'form-control input-sm';
                    control.value = current;
                }
                control.setAttribute('data-widget-param', param.name);
                field.appendChild(control);
                container.appendChild(field);
            });
        }

        function renderWidgetBlock(block, blockIndex, blockCount) {
            var wrapper = window.document.createElement('div');
            wrapper.className = 'tipi-builder-block-editor tipi-builder-widget-editor';
            wrapper.setAttribute('data-builder-block', '');
            wrapper.setAttribute('data-block-type', 'widget');
            wrapper.setAttribute('data-block-index', String(blockIndex));

            var toolbar = window.document.createElement('div');
            toolbar.className = 'tipi-builder-block-toolbar';
            toolbar.appendChild(createDragHandle(
                'Przeciągnij',
                'block',
                'Przeciągnij blok. Alternatywa klawiaturowa: W górę / W dół'
            ));
            var up = createButton('W górę', {'data-move-block': 'up'});
            var down = createButton('W dół', {'data-move-block': 'down'});
            up.disabled = blockIndex <= 0;
            down.disabled = blockIndex >= blockCount - 1;
            toolbar.appendChild(up);
            toolbar.appendChild(down);
            toolbar.appendChild(createButton('Kopiuj', {'data-copy-block': ''}));
            toolbar.appendChild(createButton('Usuń blok', {'data-remove-block': ''}, 'btn btn-danger btn-sm tipi-btn-xs'));
            wrapper.appendChild(toolbar);

            var badge = window.document.createElement('div');
            badge.className = 'tipi-builder-widget-badge';
            badge.innerHTML = '<span class="label label-info">Widget</span> <strong data-widget-name></strong>';
            wrapper.appendChild(badge);

            var currentTag = block.tag || (widgetTags.length ? widgetTags[0] : '');
            var options = widgetTags.length
                ? widgetTags.map(function (tag) {
                    return {value: tag, label: (widgetSchemas[tag] && widgetSchemas[tag].label) || tag};
                })
                : [{value: '', label: 'Brak zarejestrowanych widgetów'}];
            var tagSelect = createSelect(options, currentTag, 'data-widget-tag', 'Wybór widgetu');
            wrapper.appendChild(tagSelect);

            var description = window.document.createElement('p');
            description.className = 'form-text tipi-builder-widget-desc';
            wrapper.appendChild(description);

            var fields = window.document.createElement('div');
            fields.className = 'tipi-builder-widget-fields';
            fields.setAttribute('data-widget-fields', '');
            wrapper.appendChild(fields);

            var note = window.document.createElement('p');
            note.className = 'form-text';
            note.textContent = 'Podgląd widgetu pojawia się na stronie i w podglądzie na żywo. W trybie WYSIWYG widget zapisuje się jako shortcode.';
            wrapper.appendChild(note);

            function refreshMeta() {
                var schema = widgetSchemas[tagSelect.value];
                var nameNode = badge.querySelector('[data-widget-name]');
                if (nameNode) {
                    nameNode.textContent = schema ? schema.label : tagSelect.value;
                }
                description.textContent = schema ? (schema.description || '') : '';
            }

            buildWidgetFields(fields, currentTag, block.params || {});
            refreshMeta();

            tagSelect.addEventListener('change', function () {
                buildWidgetFields(fields, tagSelect.value, {});
                refreshMeta();
                markDirty();
                schedulePreview();
            });

            return wrapper;
        }

        function render() {
            destroyTextEditors();
            rowsNode.innerHTML = '';
            documentData.rows.forEach(function (row, rowIndex) {
                var rowNode = window.document.createElement('div');
                rowNode.className = 'tipi-builder-row-editor';
                rowNode.setAttribute('data-builder-row', '');
                rowNode.setAttribute('data-row-index', String(rowIndex));

                var actions = window.document.createElement('div');
                actions.className = 'tipi-builder-row-actions';
                var rowLabel = window.document.createElement('span');
                rowLabel.textContent = 'Wiersz ' + (rowIndex + 1);
                actions.appendChild(rowLabel);
                actions.appendChild(createDragHandle(
                    'Przeciągnij wiersz',
                    'row',
                    'Przeciągnij wiersz. Alternatywa klawiaturowa: W górę / W dół'
                ));

                var actionButtons = window.document.createElement('div');
                actionButtons.className = 'tipi-builder-actions-buttons';
                var rowUp = createButton('W górę', {'data-move-row': 'up'});
                var rowDown = createButton('W dół', {'data-move-row': 'down'});
                var addColumn = createButton('Dodaj kolumnę', {'data-add-column': ''});
                rowUp.disabled = rowIndex <= 0;
                rowDown.disabled = rowIndex >= documentData.rows.length - 1;
                addColumn.disabled = !canAddColumn(row);
                actionButtons.appendChild(rowUp);
                actionButtons.appendChild(rowDown);
                actionButtons.appendChild(addColumn);
                actionButtons.appendChild(createButton('Kopiuj', {'data-copy-row': ''}));
                actionButtons.appendChild(createButton('Usuń wiersz', {'data-remove-row': ''}, 'btn btn-danger btn-sm tipi-btn-xs'));
                actions.appendChild(actionButtons);
                rowNode.appendChild(actions);

                var rowSettings = row.settings && typeof row.settings === 'object' ? row.settings : {};
                var rowSettingsNode = window.document.createElement('div');
                rowSettingsNode.className = 'tipi-builder-row-settings';

                var layoutGroup = createSettingsGroup('Układ', false);
                var layoutBody = settingsGroupBody(layoutGroup);
                layoutBody.appendChild(createSelect([
                    {value: 'none', label: 'Bez kontenera'},
                    {value: 'container', label: 'Container'},
                    {value: 'container-fluid', label: 'Container fluid'}
                ], rowSettings.container || 'none', 'data-row-container', 'Kontener wiersza'));
                layoutBody.appendChild(createSelect([
                    {value: 'none', label: 'Bez odstępu'},
                    {value: 'sm', label: 'Odstęp mały'},
                    {value: 'md', label: 'Odstęp średni'},
                    {value: 'lg', label: 'Odstęp duży'}
                ], rowSettings.spacing || 'none', 'data-row-spacing', 'Odstęp pionowy wiersza'));
                layoutBody.appendChild(createSelect([
                    {value: 'stretch', label: 'Wyrównaj: rozciągnij'},
                    {value: 'start', label: 'Wyrównaj: góra'},
                    {value: 'center', label: 'Wyrównaj: środek'},
                    {value: 'end', label: 'Wyrównaj: dół'}
                ], rowSettings.align || 'stretch', 'data-row-align', 'Wyrównanie kolumn w wierszu'));
                rowSettingsNode.appendChild(layoutGroup);

                var backgroundGroup = createSettingsGroup('Tło', false);
                var backgroundBody = settingsGroupBody(backgroundGroup);
                var background = window.document.createElement('input');
                background.type = 'text';
                background.className = 'form-control input-sm';
                background.placeholder = 'Tło #RRGGBB';
                background.pattern = '#[0-9a-fA-F]{6}';
                background.value = /^#[0-9a-f]{6}$/i.test(rowSettings.background_color || '') ? rowSettings.background_color : '';
                background.setAttribute('data-row-background', '');
                var backgroundHelpId = 'tipi-row-background-help-' + rowIndex;
                background.setAttribute('aria-describedby', backgroundHelpId);
                background.setAttribute('aria-label', 'Kolor tła wiersza');
                backgroundBody.appendChild(background);
                var backgroundHelp = window.document.createElement('p');
                backgroundHelp.className = 'help-block tipi-builder-help';
                backgroundHelp.id = backgroundHelpId;
                backgroundHelp.textContent = 'Używaj kolorów z kontrastem co najmniej 4,5:1 wobec domyślnego tekstu (#15233a).';
                backgroundBody.appendChild(backgroundHelp);
                var backgroundImageGroup = window.document.createElement('div');
                backgroundImageGroup.className = 'input-group';
                var backgroundImage = window.document.createElement('input');
                backgroundImage.type = 'text';
                backgroundImage.className = 'form-control input-sm';
                backgroundImage.placeholder = 'Obraz tła';
                backgroundImage.value = rowSettings.background_image || '';
                backgroundImage.setAttribute('data-row-background-image', '');
                backgroundImageGroup.appendChild(backgroundImage);
                var backgroundButtonWrap = window.document.createElement('span');
                backgroundButtonWrap.className = 'tipi-input-group-btn';
                backgroundButtonWrap.appendChild(createButton('Wybierz', {'data-select-row-background': ''}, 'btn btn-outline-secondary btn-sm'));
                backgroundImageGroup.appendChild(backgroundButtonWrap);
                backgroundBody.appendChild(backgroundImageGroup);
                backgroundBody.appendChild(createSelect([
                    {value: 'cover', label: 'Tło: wypełnij'},
                    {value: 'contain', label: 'Tło: pokaż całe'},
                    {value: 'auto', label: 'Tło: rozmiar naturalny'}
                ], rowSettings.background_size || 'cover', 'data-row-background-size', 'Rozmiar obrazu tła'));
                backgroundBody.appendChild(createSelect([
                    {value: 'center', label: 'Tło: środek'},
                    {value: 'top', label: 'Tło: góra'},
                    {value: 'bottom', label: 'Tło: dół'}
                ], rowSettings.background_position || 'center', 'data-row-background-position', 'Pozycja obrazu tła'));
                rowSettingsNode.appendChild(backgroundGroup);

                var visibilityGroup = createSettingsGroup('Widoczność', false);
                var visibilityBody = settingsGroupBody(visibilityGroup);
                visibilityBody.appendChild(createVisibilityControls('data-row-hidden', rowSettings.hidden || []));
                var visibilityHelpId = 'tipi-row-visibility-help-' + rowIndex;
                var visibilityHelp = window.document.createElement('p');
                visibilityHelp.className = 'help-block tipi-builder-help';
                visibilityHelp.id = visibilityHelpId;
                visibilityHelp.textContent = 'Ukrywanie sekcji usuwa treść na wybranych urządzeniach — upewnij się, że nie tracisz istotnej informacji.';
                visibilityBody.appendChild(visibilityHelp);
                rowSettingsNode.appendChild(visibilityGroup);

                var advancedGroup = createSettingsGroup('Zaawansowane', false);
                var advancedBody = settingsGroupBody(advancedGroup);
                var anchor = window.document.createElement('input');
                anchor.type = 'text';
                anchor.className = 'form-control input-sm';
                anchor.placeholder = 'Kotwica HTML';
                anchor.value = rowSettings.anchor || '';
                anchor.setAttribute('data-row-anchor', '');
                anchor.setAttribute('aria-label', 'Kotwica HTML wiersza');
                advancedBody.appendChild(anchor);
                advancedBody.appendChild(createSelect([
                    {value: '', label: 'Bez klasy motywu'},
                    {value: 'tipi-section-muted', label: 'Sekcja stonowana'},
                    {value: 'tipi-section-accent', label: 'Sekcja akcentowa'},
                    {value: 'tipi-content-narrow', label: 'Treść zwężona'},
                    {value: 'tipi-no-gutters', label: 'Bez odstępów siatki'}
                ], rowSettings.theme_class || '', 'data-row-theme-class', 'Klasa motywu wiersza'));
                rowSettingsNode.appendChild(advancedGroup);

                rowNode.appendChild(rowSettingsNode);

                var grid = window.document.createElement('div');
                grid.className = 'row';
                var rowTotal = rowWidthSum(row);
                var columns = Array.isArray(row.columns) ? row.columns : [];
                columns.forEach(function (column, columnIndex) {
                    var widths = column.widths && typeof column.widths === 'object' ? column.widths : {};
                    var width = columnWidthFor(column, 'md');
                    var columnNode = window.document.createElement('div');
                    columnNode.className = 'col-' + columnWidthFor(column, 'xs') + ' col-sm-' + columnWidthFor(column, 'sm') + ' col-md-' + width + ' col-lg-' + columnWidthFor(column, 'lg');
                    columnNode.setAttribute('data-builder-column', '');
                    columnNode.setAttribute('data-column-index', String(columnIndex));
                    columnNode.setAttribute('data-width', String(width));
                    breakpoints.forEach(function (breakpoint) {
                        columnNode.setAttribute('data-width-' + breakpoint, String(columnWidthFor(column, breakpoint)));
                    });

                    var frame = window.document.createElement('div');
                    frame.className = 'tipi-builder-column-editor';
                    var header = window.document.createElement('div');
                    header.className = 'tipi-builder-column-header';

                    var responsive = window.document.createElement('div');
                    responsive.className = 'tipi-builder-responsive-widths';
                    breakpoints.forEach(function (breakpoint) {
                        var field = window.document.createElement('label');
                        field.className = 'tipi-builder-responsive-field';
                        field.textContent = breakpointLabels[breakpoint];

                        var select = window.document.createElement('select');
                        select.className = 'form-control input-sm tipi-builder-column-width';
                        select.setAttribute('data-column-width', '');
                        select.setAttribute('data-breakpoint', breakpoint);
                        select.setAttribute('aria-label', 'Szerokość kolumny ' + breakpointLabels[breakpoint] + ' w siatce 12-kolumnowej');

                        var breakpointWidth = columnWidthFor(column, breakpoint);
                        for (var optionWidth = 1; optionWidth <= 12; optionWidth++) {
                            var option = window.document.createElement('option');
                            option.value = String(optionWidth);
                            option.textContent = optionWidth + '/12';
                            option.selected = optionWidth === breakpointWidth;
                            select.appendChild(option);
                        }
                        field.appendChild(select);
                        responsive.appendChild(field);
                    });
                    header.appendChild(responsive);

                    var columnSettings = column.settings && typeof column.settings === 'object' ? column.settings : {};
                    var columnSettingsGroup = createSettingsGroup('Ustawienia kolumny', false);
                    var columnOptions = settingsGroupBody(columnSettingsGroup);
                    columnOptions.className = 'tipi-builder-settings-body tipi-builder-column-settings';
                    columnOptions.appendChild(createSelect([
                        {value: 'auto', label: 'Auto'},
                        {value: 'start', label: 'Góra'},
                        {value: 'center', label: 'Środek'},
                        {value: 'end', label: 'Dół'},
                        {value: 'stretch', label: 'Rozciągnij'}
                    ], columnSettings.vertical_align || 'auto', 'data-column-vertical-align', 'Pionowe wyrównanie kolumny'));
                    var mobileOrder = window.document.createElement('select');
                    mobileOrder.className = 'form-control input-sm';
                    mobileOrder.setAttribute('data-column-mobile-order', '');
                    var mobileOrderHelpId = 'tipi-column-mobile-order-help-' + rowIndex + '-' + columnIndex;
                    mobileOrder.setAttribute('aria-describedby', mobileOrderHelpId);
                    mobileOrder.setAttribute('aria-label', 'Kolejność kolumny na urządzeniach mobilnych');
                    for (var order = 0; order <= 12; order++) {
                        var orderOption = window.document.createElement('option');
                        orderOption.value = String(order);
                        orderOption.textContent = order === 0 ? 'Kolejność auto' : 'Kolejność ' + order;
                        orderOption.selected = order === (parseInt(columnSettings.mobile_order, 10) || 0);
                        mobileOrder.appendChild(orderOption);
                    }
                    columnOptions.appendChild(mobileOrder);
                    var mobileOrderHelp = window.document.createElement('p');
                    mobileOrderHelp.className = 'help-block tipi-builder-help';
                    mobileOrderHelp.id = mobileOrderHelpId;
                    mobileOrderHelp.textContent = 'Zmiana kolejności zmienia układ wizualny, ale nie kolejność w kodzie — sprawdź sens treści dla czytników ekranu.';
                    columnOptions.appendChild(mobileOrderHelp);
                    columnOptions.appendChild(createSelect([
                        {value: '', label: 'Bez klasy motywu'},
                        {value: 'tipi-section-muted', label: 'Stonowana'},
                        {value: 'tipi-section-accent', label: 'Akcentowa'},
                        {value: 'tipi-content-narrow', label: 'Zwężona'},
                        {value: 'tipi-no-gutters', label: 'Bez odstępów'}
                    ], columnSettings.theme_class || '', 'data-column-theme-class', 'Klasa motywu kolumny'));
                    var columnVisibilityHelpId = 'tipi-column-visibility-help-' + rowIndex + '-' + columnIndex;
                    columnOptions.appendChild(createVisibilityControls('data-column-hidden', columnSettings.hidden || []));
                    var columnVisibilityHelp = window.document.createElement('p');
                    columnVisibilityHelp.className = 'help-block tipi-builder-help';
                    columnVisibilityHelp.id = columnVisibilityHelpId;
                    columnVisibilityHelp.textContent = 'Ukrywanie kolumny usuwa jej treść na wybranych urządzeniach — upewnij się, że nie tracisz istotnej informacji.';
                    columnOptions.appendChild(columnVisibilityHelp);
                    header.appendChild(columnSettingsGroup);

                    var summary = window.document.createElement('span');
                    summary.className = rowTotal > 12 ? 'tipi-builder-row-width is-invalid' : 'tipi-builder-row-width';
                    summary.textContent = 'MD: ' + rowTotal + '/12';
                    header.appendChild(summary);

                    var columnActions = window.document.createElement('div');
                    columnActions.className = 'tipi-builder-column-actions';
                    columnActions.appendChild(createDragHandle(
                        'Przeciągnij',
                        'column',
                        'Przeciągnij kolumnę. Alternatywa klawiaturowa: W lewo / W prawo'
                    ));
                    var columnLeft = createButton('W lewo', {'data-move-column': 'left'});
                    var columnRight = createButton('W prawo', {'data-move-column': 'right'});
                    var columnCopy = createButton('Kopiuj', {'data-copy-column': ''});
                    var columnRemove = createButton('Usuń', {'data-remove-column': ''}, 'btn btn-danger btn-sm tipi-btn-xs');
                    columnLeft.disabled = columnIndex <= 0;
                    columnRight.disabled = columnIndex >= columns.length - 1;
                    columnCopy.disabled = !canAddColumn(row);
                    columnRemove.disabled = columns.length <= 1;
                    columnActions.appendChild(columnLeft);
                    columnActions.appendChild(columnRight);
                    columnActions.appendChild(columnCopy);
                    columnActions.appendChild(columnRemove);
                    header.appendChild(columnActions);
                    frame.appendChild(header);

                    var blocks = Array.isArray(column.blocks) ? column.blocks : [];
                    blocks.forEach(function (block, blockIndex) {
                        if (block && block.type === 'image') {
                            frame.appendChild(renderImageBlock(block, blockIndex, blocks.length));
                        } else if (block && block.type === 'widget') {
                            frame.appendChild(renderWidgetBlock(block, blockIndex, blocks.length));
                        } else if (block && block.type === 'heading') {
                            frame.appendChild(renderHeadingBlock(block, blockIndex, blocks.length));
                        } else if (block && block.type === 'button') {
                            frame.appendChild(renderButtonBlock(block, blockIndex, blocks.length));
                        } else if (block && block.type === 'spacer') {
                            frame.appendChild(renderSpacerBlock(block, blockIndex, blocks.length));
                        } else if (block && block.type === 'embed') {
                            frame.appendChild(renderEmbedBlock(block, blockIndex, blocks.length));
                        } else if (block && block.type === 'download') {
                            frame.appendChild(renderDownloadBlock(block, blockIndex, blocks.length));
                        } else if (block && block.type === 'form') {
                            var formEditor = createBlockWrapper('form', blockIndex);
                            formEditor.appendChild(createBlockToolbar(blockIndex, blocks.length));
                            var choices = [{value: '', label: 'Wybierz formularz'}].concat(formOptions);
                            if (block.form_id && !choices.some(function (item) { return item.value === block.form_id; })) {
                                choices.push({value: block.form_id, label: 'Formularz niedostępny'});
                            }
                            formEditor.appendChild(labeledSelect('Formularz', choices, block.form_id, 'data-form-id'));
                            frame.appendChild(formEditor);
                        } else if (block && block.type === 'faq') {
                            frame.appendChild(renderFaqBlock(block, blockIndex, blocks.length));
                        } else if (block && block.type === 'text') {
                            frame.appendChild(renderTextBlock(block, blockIndex, blocks.length));
                        }
                    });

                    var blockActions = window.document.createElement('div');
                    blockActions.className = 'tipi-builder-add-block';
                    blockActions.appendChild(createButton('+ Tekst', {'data-add-text': ''}));
                    blockActions.appendChild(createButton('+ Obraz', {'data-add-image': ''}, 'btn btn-primary btn-sm tipi-btn-xs'));
                    blockActions.appendChild(createButton('+ Nagłówek', {'data-add-block': 'heading'}));
                    blockActions.appendChild(createButton('+ Przycisk', {'data-add-block': 'button'}));
                    blockActions.appendChild(createButton('+ Odstęp', {'data-add-block': 'spacer'}));
                    blockActions.appendChild(createButton('+ Wideo', {'data-add-block': 'embed'}));
                    blockActions.appendChild(createButton('+ Dokument', {'data-add-block': 'download'}));
                    blockActions.appendChild(createButton('+ FAQ', {'data-add-block': 'faq'}));
                    if (entityType === 'page' && formOptions.length) {
                        blockActions.appendChild(createButton('+ Formularz', {'data-add-block': 'form'}));
                    }
                    if (widgetTags.length) {
                        blockActions.appendChild(createButton('+ Widget', {'data-add-widget': ''}, 'btn btn-info btn-sm tipi-btn-xs'));
                    }
                    frame.appendChild(blockActions);
                    columnNode.appendChild(frame);
                    grid.appendChild(columnNode);
                });
                rowNode.appendChild(grid);
                rowsNode.appendChild(rowNode);
            });
            emptyNode.hidden = documentData.rows.length > 0;
            initializeTextEditors();
        }

        function focusMovedButton(scopeSelector, actionAttribute, direction) {
            var scope = rowsNode.querySelector(scopeSelector);
            if (!scope) {
                return;
            }
            var button = scope.querySelector('button[' + actionAttribute + '="' + direction + '"]');
            if (!button || button.disabled) {
                button = scope.querySelector('button[' + actionAttribute + ']:not(:disabled)');
            }
            if (button) {
                button.focus();
            }
        }

        function currentTarget(button) {
            var row = button.closest('[data-builder-row]');
            var column = button.closest('[data-builder-column]');
            var block = button.closest('[data-builder-block]');
            return {
                row: row ? parseInt(row.getAttribute('data-row-index'), 10) : null,
                column: column ? parseInt(column.getAttribute('data-column-index'), 10) : null,
                block: block ? parseInt(block.getAttribute('data-block-index'), 10) : null
            };
        }

        function duplicateBlock(target) {
            if (!documentData.rows[target.row] || !documentData.rows[target.row].columns[target.column]) {
                return false;
            }

            var blocks = documentData.rows[target.row].columns[target.column].blocks;
            if (!Array.isArray(blocks) || target.block === null || !blocks[target.block]) {
                return false;
            }

            blocks.splice(target.block + 1, 0, cloneData(blocks[target.block]));
            return true;
        }

        function addColumn(rowIndex) {
            var row = documentData.rows[rowIndex];
            if (!row || !Array.isArray(row.columns)) {
                return false;
            }

            var width = remainingRowWidth(row);
            if (width <= 0 || !canAddColumn(row)) {
                return false;
            }

            row.columns.push({width: width, widths: responsiveWidths(width), blocks: [{type: 'text', content: ''}]});
            return true;
        }

        function duplicateColumn(target) {
            var row = documentData.rows[target.row];
            if (!row || !Array.isArray(row.columns) || !row.columns[target.column]) {
                return false;
            }

            if (!canAddColumn(row)) {
                return false;
            }

            var width = Math.min(
                Math.max(1, Math.min(12, parseInt(row.columns[target.column].width, 10) || 12)),
                remainingRowWidth(row)
            );
            if (width <= 0) {
                return false;
            }

            var column = cloneData(row.columns[target.column]);
            column.width = width;
            column.widths = {};
            breakpoints.forEach(function (breakpoint) {
                column.widths[breakpoint] = breakpoint === 'md'
                    ? width
                    : columnWidthFor(row.columns[target.column], breakpoint);
            });
            row.columns.splice(target.column + 1, 0, column);
            return true;
        }

        function removeColumn(target) {
            var row = documentData.rows[target.row];
            if (!row || !Array.isArray(row.columns) || row.columns.length <= 1 || !row.columns[target.column]) {
                return false;
            }

            row.columns.splice(target.column, 1);
            return true;
        }

        function clearDragClasses() {
            rowsNode.querySelectorAll('.is-dragging, .is-drag-over-before, .is-drag-over-after, .is-drag-over-end').forEach(function (node) {
                node.classList.remove('is-dragging', 'is-drag-over-before', 'is-drag-over-after', 'is-drag-over-end');
            });
        }

        function dropAfterMiddle(event, node, horizontal) {
            var rectangle = node.getBoundingClientRect();
            return horizontal
                ? event.clientX > rectangle.left + (rectangle.width / 2)
                : event.clientY > rectangle.top + (rectangle.height / 2);
        }

        function moveToInsertion(list, from, insertion) {
            if (!Array.isArray(list) || from < 0 || from >= list.length) {
                return false;
            }

            var item = list.splice(from, 1)[0];
            if (from < insertion) {
                insertion -= 1;
            }
            insertion = Math.max(0, Math.min(list.length, insertion));
            list.splice(insertion, 0, item);
            return insertion !== from;
        }

        function finishDrop(changed) {
            clearDragClasses();
            dragState = null;
            if (!changed) {
                return;
            }
            render();
            serialize();
            markDirty();
            schedulePreview();
        }

        function showMediaError(message) {
            mediaError.textContent = message || '';
            mediaError.hidden = !message;
        }

        function renderMediaItems(payload) {
            mediaGrid.innerHTML = '';
            (payload.items || []).forEach(function (item) {
                var card = window.document.createElement('div');
                card.className = 'tipi-media-item';
                var button = createButton('', {'data-media-url': item.url}, 'tipi-media-select');
                button.setAttribute('aria-pressed', item.url === mediaState.selectedUrl ? 'true' : 'false');
                if (item.url === mediaState.selectedUrl) {
                    card.classList.add('is-selected');
                }
                var image = window.document.createElement('img');
                image.src = item.url;
                image.alt = item.name;
                image.loading = 'lazy';
                var name = window.document.createElement('span');
                name.textContent = item.name;
                button.appendChild(image);
                button.appendChild(name);
                card.appendChild(button);
                if (item.url.indexOf('/media/content/') === 0) {
                    card.appendChild(createButton('Usuń', {'data-media-delete': item.url}, 'btn btn-danger btn-sm tipi-btn-xs'));
                }
                mediaGrid.appendChild(card);
            });
            if (!(payload.items || []).length) {
                mediaGrid.textContent = 'Brak obrazów.';
            }
            mediaState.page = payload.page || 1;
            mediaState.pages = payload.pages || 1;
            mediaPageNode.textContent = 'Strona ' + mediaState.page + ' z ' + mediaState.pages;
            root.querySelector('[data-media-prev]').disabled = mediaState.page <= 1;
            root.querySelector('[data-media-next]').disabled = mediaState.page >= mediaState.pages;
        }

        function loadMedia(page) {
            showMediaError('');
            var url = mediaEndpoint + '?page=' + encodeURIComponent(page || 1)
                + '&q=' + encodeURIComponent(mediaState.query)
                + '&type=' + encodeURIComponent(mediaState.type)
                + '&date=' + encodeURIComponent(mediaState.date);
            return window.fetch(url, {credentials: 'same-origin', headers: {'Accept': 'application/json'}})
                .then(function (response) {
                    return response.json().then(function (payload) {
                        if (!response.ok) {
                            throw new Error(payload.error || 'Nie udało się pobrać mediów.');
                        }
                        return payload;
                    });
                })
                .then(renderMediaItems)
                .catch(function (error) { showMediaError(error.message); });
        }

        function getMediaDialogPanel() {
            return mediaDialog.querySelector('.tipi-media-dialog-panel');
        }

        function getFocusableMediaElements() {
            var panel = getMediaDialogPanel();
            if (!panel) {
                return [];
            }
            var nodes = panel.querySelectorAll(
                'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
            );
            return Array.prototype.filter.call(nodes, function (node) {
                if (node.hidden || node.getAttribute('aria-hidden') === 'true') {
                    return false;
                }
                var style = window.getComputedStyle(node);
                return style.display !== 'none' && style.visibility !== 'hidden';
            });
        }

        function trapMediaFocus(event) {
            if (mediaDialog.hidden || event.key !== 'Tab') {
                return;
            }
            var panel = getMediaDialogPanel();
            var focusable = getFocusableMediaElements();
            if (!focusable.length) {
                event.preventDefault();
                if (panel) {
                    panel.focus();
                }
                return;
            }
            var first = focusable[0];
            var last = focusable[focusable.length - 1];
            var active = window.document.activeElement;
            if (event.shiftKey && (active === first || !panel.contains(active))) {
                event.preventDefault();
                last.focus();
                return;
            }
            if (!event.shiftKey && (active === last || !panel.contains(active))) {
                event.preventDefault();
                first.focus();
            }
        }

        function keepMediaFocus(event) {
            if (mediaDialog.hidden) {
                return;
            }
            var panel = getMediaDialogPanel();
            if (!panel || panel.contains(event.target)) {
                return;
            }
            var focusable = getFocusableMediaElements();
            (focusable[0] || panel).focus();
        }

        function openMedia(target) {
            mediaState.target = target;
            mediaState.selectedUrl = '';
            root.querySelector('[data-media-confirm]').disabled = true;
            mediaPreviousFocus = window.document.activeElement;
            mediaDialog.hidden = false;
            loadMedia(1);
            window.setTimeout(function () {
                var search = root.querySelector('[data-media-search]');
                if (search) {
                    search.focus();
                    return;
                }
                var panel = getMediaDialogPanel();
                if (panel) {
                    panel.focus();
                }
            }, 0);
        }

        function closeMedia(restoreFocus) {
            mediaDialog.hidden = true;
            mediaState.selectedUrl = '';
            root.querySelector('[data-media-confirm]').disabled = true;
            if (restoreFocus && mediaPreviousFocus && window.document.contains(mediaPreviousFocus)) {
                mediaPreviousFocus.focus();
            }
            mediaPreviousFocus = null;
        }

        function selectImage(url) {
            serialize();
            var target = mediaState.target;
            if (target && target.kind === 'row-background' && documentData.rows[target.row]) {
                documentData.rows[target.row].settings = documentData.rows[target.row].settings || {};
                documentData.rows[target.row].settings.background_image = url;
                closeMedia(false);
                render();
                serialize();
                markDirty();
                schedulePreview();
                root.focus();
                return;
            }
            if (!target || !documentData.rows[target.row] || !documentData.rows[target.row].columns[target.column]) {
                return;
            }
            var blocks = documentData.rows[target.row].columns[target.column].blocks;
            var image = {
                type: 'image',
                src: url,
                alt: '',
                decorative: false,
                caption: '',
                link: '',
                size: 'original',
                ratio: 'auto',
                fit: 'cover'
            };
            if (target.block === null || !blocks[target.block]) {
                blocks.push(image);
            } else {
                image.alt = blocks[target.block].alt || '';
                image.decorative = !!blocks[target.block].decorative;
                if (image.decorative) {
                    image.alt = '';
                }
                image.caption = blocks[target.block].caption || '';
                image.link = blocks[target.block].link || '';
                image.size = blocks[target.block].size || 'original';
                image.ratio = blocks[target.block].ratio || 'auto';
                image.fit = blocks[target.block].fit || 'cover';
                blocks[target.block] = image;
            }
            closeMedia(false);
            render();
            serialize();
            markDirty();
            schedulePreview();
            root.focus();
        }

        function selectMediaCandidate(item, url) {
            mediaState.selectedUrl = url;
            mediaGrid.querySelectorAll('.tipi-media-item').forEach(function (card) {
                card.classList.remove('is-selected');
            });
            mediaGrid.querySelectorAll('[data-media-url]').forEach(function (button) {
                button.setAttribute('aria-pressed', 'false');
            });
            item.setAttribute('aria-pressed', 'true');
            var card = item.closest('.tipi-media-item');
            if (card) {
                card.classList.add('is-selected');
            }
            root.querySelector('[data-media-confirm]').disabled = false;
        }

        mode.addEventListener('change', function () {
            updateMode();
            if (previousMode === 'builder' && mode.value === 'wysiwyg') {
                setDraftStatus('Przenoszenie układu Builder DIV do WYSIWYG...', 'text-warning');
                renderBuilderHtmlForWysiwyg().then(function (html) {
                    setWysiwygHtml(html);
                    previousMode = mode.value;
                    markDirty();
                    setDraftStatus('Układ Builder DIV został przeniesiony do WYSIWYG. Zapisz formularz, aby opublikować zmianę trybu.', 'text-warning');
                }).catch(function (error) {
                    mode.value = 'builder';
                    previousMode = 'builder';
                    updateMode();
                    setDraftStatus(error.message, 'text-danger');
                });
                return;
            }
            previousMode = mode.value;
            markDirty();
            schedulePreview();
        });
        if (rendererProfile) {
            rendererProfile.addEventListener('change', function () {
                markDirty();
                schedulePreview();
            });
        }

        var previewLayoutKey = 'tipicms.content-builder.preview-layout';
        var previewMinimizedKey = 'tipicms.content-builder.preview-minimized';
        var previewMinimize = root.querySelector('[data-preview-minimize]');
        var previewClose = root.querySelector('[data-preview-close]');
        var previewRestoreFab = root.querySelector('[data-preview-restore]');
        var previewPanel = root.querySelector('[data-builder-preview]');
        var previewPortalState = {parent: null, nextSibling: null, fabParent: null, fabNextSibling: null};
        var previewLayout = 'side';
        var previewMinimized = false;
        try {
            var storedLayout = window.localStorage.getItem(previewLayoutKey);
            previewLayout = storedLayout === 'below' || storedLayout === 'window' ? storedLayout : 'side';
            previewMinimized = window.localStorage.getItem(previewMinimizedKey) === '1';
        } catch (layoutError) {
            previewLayout = 'side';
            previewMinimized = false;
        }

        function getPreviewLayoutButtons() {
            return previewPanel ? previewPanel.querySelectorAll('button[data-preview-layout]') : [];
        }

        function getPreviewWidthButtons() {
            return previewPanel ? previewPanel.querySelectorAll('[data-preview-width]') : [];
        }

        function applyPreviewWidth(width) {
            if (!previewFrame) {
                return;
            }
            var normalizedWidth = String(width || '1320px');
            previewFrame.style.width = normalizedWidth;
            previewFrame.style.maxWidth = normalizedWidth === '1320px' ? '1320px' : normalizedWidth;
            getPreviewWidthButtons().forEach(function (button) {
                button.classList.toggle('active', button.getAttribute('data-preview-width') === normalizedWidth);
            });
        }

        function syncPreviewPortal() {
            if (!previewPanel) {
                return;
            }

            var shouldPortal = previewLayout === 'window';
            if (shouldPortal && previewPanel.parentNode !== window.document.body) {
                previewPortalState.parent = previewPanel.parentNode;
                previewPortalState.nextSibling = previewPanel.nextSibling;
                window.document.body.appendChild(previewPanel);
            } else if (!shouldPortal && previewPortalState.parent && previewPanel.parentNode === window.document.body) {
                previewPortalState.parent.insertBefore(previewPanel, previewPortalState.nextSibling);
            }

            if (previewRestoreFab) {
                if (shouldPortal && previewRestoreFab.parentNode !== window.document.body) {
                    previewPortalState.fabParent = previewRestoreFab.parentNode;
                    previewPortalState.fabNextSibling = previewRestoreFab.nextSibling;
                    window.document.body.appendChild(previewRestoreFab);
                } else if (!shouldPortal && previewPortalState.fabParent && previewRestoreFab.parentNode === window.document.body) {
                    previewPortalState.fabParent.insertBefore(previewRestoreFab, previewPortalState.fabNextSibling);
                }
            }
        }

        function syncPreviewChrome() {
            if (!previewPanel) {
                return;
            }

            previewPanel.classList.toggle('is-preview-window', previewLayout === 'window');
            previewPanel.classList.toggle('is-preview-minimized', previewLayout === 'window' && previewMinimized);
            syncPreviewPortal();

            if (previewLayout === 'window' && !previewMinimized) {
                window.document.body.classList.add('tipi-builder-preview-open');
            } else {
                window.document.body.classList.remove('tipi-builder-preview-open');
            }
        }

        function setPreviewMinimized(minimized) {
            previewMinimized = !!minimized;
            if (editor) {
                editor.setAttribute('data-preview-minimized', previewMinimized ? 'true' : 'false');
            }
            if (previewMinimize) {
                previewMinimize.hidden = previewLayout !== 'window' || previewMinimized;
            }
            if (previewClose) {
                previewClose.hidden = previewLayout !== 'window' || previewMinimized;
            }
            if (previewRestoreFab) {
                previewRestoreFab.hidden = previewLayout !== 'window' || !previewMinimized;
            }
            syncPreviewChrome();
            try {
                window.localStorage.setItem(previewMinimizedKey, previewMinimized ? '1' : '0');
            } catch (minimizeSaveError) {
                // Brak dostepu do localStorage — ignoruj.
            }
        }

        function applyPreviewLayout(layout, options) {
            options = options || {};
            var normalizedLayout = layout === 'below' || layout === 'window' ? layout : 'side';
            previewLayout = normalizedLayout;
            if (editor) {
                editor.setAttribute('data-preview-layout', normalizedLayout);
            }
            getPreviewLayoutButtons().forEach(function (button) {
                button.classList.toggle('active', button.getAttribute('data-preview-layout') === normalizedLayout);
            });
            if (normalizedLayout !== 'window') {
                setPreviewMinimized(false);
            } else if (options.restoreWindow === true) {
                setPreviewMinimized(false);
            } else if (options.minimizeWindow === true) {
                setPreviewMinimized(true);
            } else {
                setPreviewMinimized(previewMinimized);
            }
            try {
                window.localStorage.setItem(previewLayoutKey, normalizedLayout);
            } catch (layoutSaveError) {
                // Brak dostepu do localStorage — ignoruj.
            }
        }

        function bindPreviewControls() {
            getPreviewWidthButtons().forEach(function (button) {
                button.addEventListener('click', function () {
                    applyPreviewWidth(button.getAttribute('data-preview-width'));
                });
            });

            getPreviewLayoutButtons().forEach(function (button) {
                button.addEventListener('click', function () {
                    applyPreviewLayout(button.getAttribute('data-preview-layout'), {restoreWindow: true});
                });
            });

            if (previewMinimize) {
                previewMinimize.addEventListener('click', function () {
                    if (previewLayout === 'window') {
                        applyPreviewLayout('window', {minimizeWindow: true});
                    }
                });
            }

            if (previewClose) {
                previewClose.addEventListener('click', function () {
                    applyPreviewLayout('side', {restoreWindow: true});
                });
            }

            if (previewRestoreFab) {
                previewRestoreFab.addEventListener('click', function () {
                    if (previewLayout === 'window') {
                        applyPreviewLayout('window', {restoreWindow: true});
                    }
                });
            }

            window.document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape' || previewLayout !== 'window' || previewMinimized) {
                    return;
                }
                if (!mediaDialog.hidden) {
                    return;
                }
                event.preventDefault();
                applyPreviewLayout('side', {restoreWindow: true});
            });
        }

        bindPreviewControls();
        applyPreviewLayout(previewLayout);
        applyPreviewWidth('1320px');
        root.querySelectorAll('[data-add-row]').forEach(function (button) {
            button.addEventListener('click', function () {
                serialize();
                var widths = button.getAttribute('data-add-row').split(',').map(Number);
                documentData.rows.push({columns: widths.map(function (width) {
                    return {width: width, widths: responsiveWidths(width), blocks: [{type: 'text', content: ''}]};
                })});
                render();
                serialize();
                markDirty();
                schedulePreview();
            });
        });

        root.querySelectorAll('[data-add-preset]').forEach(function (button) {
            button.addEventListener('click', function () {
                var preset = presets[button.getAttribute('data-add-preset')];
                if (!preset) {
                    return;
                }
                serialize();
                cloneData(preset).forEach(function (row) {
                    documentData.rows.push(row);
                });
                render();
                serialize();
                markDirty();
                schedulePreview();
            });
        });

        if (undoButton) {
            undoButton.addEventListener('click', function () { undo(); });
        }
        if (redoButton) {
            redoButton.addEventListener('click', function () { redo(); });
        }
        window.document.addEventListener('keydown', function (event) {
            if (!(event.ctrlKey || event.metaKey) || mode.value !== 'builder') {
                return;
            }
            var node = event.target;
            var tag = (node && node.tagName ? node.tagName : '').toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select'
                || (node && node.closest && node.closest('[data-builder-text], .cke'))) {
                return;
            }
            var key = (event.key || '').toLowerCase();
            if (key === 'z' && !event.shiftKey) {
                event.preventDefault();
                undo();
            } else if (key === 'y' || (key === 'z' && event.shiftKey)) {
                event.preventDefault();
                redo();
            }
        });

        rowsNode.addEventListener('mousedown', function (event) {
            if (event.target.closest('[data-builder-command]')) {
                event.preventDefault();
            }
        });
        rowsNode.addEventListener('dragstart', function (event) {
            var handle = event.target.closest('[data-drag-kind]');
            if (!handle) {
                event.preventDefault();
                return;
            }

            serialize();
            var target = currentTarget(handle);
            dragState = {
                kind: handle.getAttribute('data-drag-kind'),
                row: target.row,
                column: target.column,
                block: target.block
            };
            var draggedNode = dragState.kind === 'row'
                ? handle.closest('[data-builder-row]')
                : (dragState.kind === 'column'
                    ? handle.closest('[data-builder-column]')
                    : handle.closest('[data-builder-block]'));
            if (draggedNode) {
                draggedNode.classList.add('is-dragging');
            }
            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', dragState.kind);
            }
        });
        rowsNode.addEventListener('dragover', function (event) {
            if (!dragState) {
                return;
            }

            rowsNode.querySelectorAll('.is-drag-over-before, .is-drag-over-after, .is-drag-over-end').forEach(function (node) {
                node.classList.remove('is-drag-over-before', 'is-drag-over-after', 'is-drag-over-end');
            });
            var dropNode = null;
            var after = false;
            if (dragState.kind === 'row') {
                dropNode = event.target.closest('[data-builder-row]');
            } else if (dragState.kind === 'column') {
                dropNode = event.target.closest('[data-builder-column]');
                if (dropNode && parseInt(dropNode.closest('[data-builder-row]').getAttribute('data-row-index'), 10) !== dragState.row) {
                    dropNode = null;
                }
                after = dropNode ? dropAfterMiddle(event, dropNode, true) : false;
            } else if (dragState.kind === 'block') {
                dropNode = event.target.closest('[data-builder-block]');
                if (!dropNode) {
                    dropNode = event.target.closest('[data-builder-column]');
                    if (dropNode) {
                        dropNode.classList.add('is-drag-over-end');
                    }
                }
            }
            if (!dropNode) {
                return;
            }

            event.preventDefault();
            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = 'move';
            }
            if (!dropNode.classList.contains('is-drag-over-end')) {
                after = dragState.kind === 'column' ? after : dropAfterMiddle(event, dropNode, false);
                dropNode.classList.toggle('is-drag-over-before', !after);
                dropNode.classList.toggle('is-drag-over-after', after);
            }
        });
        rowsNode.addEventListener('drop', function (event) {
            if (!dragState) {
                return;
            }
            event.preventDefault();

            var changed = false;
            if (dragState.kind === 'row') {
                var targetRowNode = event.target.closest('[data-builder-row]');
                if (targetRowNode) {
                    var targetRow = parseInt(targetRowNode.getAttribute('data-row-index'), 10);
                    changed = moveToInsertion(documentData.rows, dragState.row, targetRow + (dropAfterMiddle(event, targetRowNode, false) ? 1 : 0));
                }
            } else if (dragState.kind === 'column') {
                var targetColumnNode = event.target.closest('[data-builder-column]');
                if (targetColumnNode) {
                    var columnTarget = currentTarget(targetColumnNode);
                    if (columnTarget.row === dragState.row) {
                        var columnList = documentData.rows[dragState.row].columns;
                        changed = moveToInsertion(columnList, dragState.column, columnTarget.column + (dropAfterMiddle(event, targetColumnNode, true) ? 1 : 0));
                    }
                }
            } else if (dragState.kind === 'block') {
                var destinationColumnNode = event.target.closest('[data-builder-column]');
                if (destinationColumnNode) {
                    var destination = currentTarget(destinationColumnNode);
                    var destinationBlockNode = event.target.closest('[data-builder-block]');
                    var sourceList = documentData.rows[dragState.row].columns[dragState.column].blocks;
                    var destinationList = documentData.rows[destination.row].columns[destination.column].blocks;
                    var insertion = destinationBlockNode
                        ? parseInt(destinationBlockNode.getAttribute('data-block-index'), 10) + (dropAfterMiddle(event, destinationBlockNode, false) ? 1 : 0)
                        : destinationList.length;
                    var movedBlock = sourceList.splice(dragState.block, 1)[0];
                    if (sourceList === destinationList && dragState.block < insertion) {
                        insertion -= 1;
                    }
                    insertion = Math.max(0, Math.min(destinationList.length, insertion));
                    destinationList.splice(insertion, 0, movedBlock);
                    changed = sourceList !== destinationList || insertion !== dragState.block;
                }
            }
            finishDrop(changed);
        });
        rowsNode.addEventListener('dragend', function () {
            clearDragClasses();
            dragState = null;
        });
        rowsNode.addEventListener('click', function (event) {
            var button = event.target.closest('button');
            if (!button) {
                return;
            }
            if (button.hasAttribute('data-builder-command')) {
                window.document.execCommand(button.getAttribute('data-builder-command'), false, null);
                serialize();
                markDirty();
                schedulePreview();
            } else if (button.hasAttribute('data-remove-row')) {
                button.closest('[data-builder-row]').remove();
                serialize();
                markDirty();
                schedulePreview();
            } else if (button.hasAttribute('data-select-row-background')) {
                openMedia({
                    kind: 'row-background',
                    row: parseInt(button.closest('[data-builder-row]').getAttribute('data-row-index'), 10),
                    column: null,
                    block: null
                });
            } else if (button.hasAttribute('data-move-row')) {
                serialize();
                var rowIndex = parseInt(button.closest('[data-builder-row]').getAttribute('data-row-index'), 10);
                var rowDirection = button.getAttribute('data-move-row') === 'up' ? -1 : 1;
                if (moveItem(documentData.rows, rowIndex, rowIndex + rowDirection)) {
                    render();
                    focusMovedButton('[data-builder-row][data-row-index="' + (rowIndex + rowDirection) + '"]', 'data-move-row', button.getAttribute('data-move-row'));
                    serialize();
                    markDirty();
                }
                schedulePreview();
            } else if (button.hasAttribute('data-copy-row')) {
                serialize();
                var copyRowIndex = parseInt(button.closest('[data-builder-row]').getAttribute('data-row-index'), 10);
                if (documentData.rows[copyRowIndex]) {
                    documentData.rows.splice(copyRowIndex + 1, 0, cloneData(documentData.rows[copyRowIndex]));
                    render();
                    serialize();
                    markDirty();
                }
                schedulePreview();
            } else if (button.hasAttribute('data-add-column')) {
                serialize();
                var addColumnIndex = parseInt(button.closest('[data-builder-row]').getAttribute('data-row-index'), 10);
                if (addColumn(addColumnIndex)) {
                    render();
                    serialize();
                    markDirty();
                }
                schedulePreview();
            } else if (button.hasAttribute('data-move-column')) {
                serialize();
                var moveColumnTarget = currentTarget(button);
                var columnDirection = button.getAttribute('data-move-column') === 'left' ? -1 : 1;
                var columns = documentData.rows[moveColumnTarget.row].columns;
                if (moveItem(columns, moveColumnTarget.column, moveColumnTarget.column + columnDirection)) {
                    render();
                    focusMovedButton('[data-builder-row][data-row-index="' + moveColumnTarget.row + '"] [data-builder-column][data-column-index="' + (moveColumnTarget.column + columnDirection) + '"]', 'data-move-column', button.getAttribute('data-move-column'));
                    serialize();
                    markDirty();
                }
                schedulePreview();
            } else if (button.hasAttribute('data-copy-column')) {
                serialize();
                if (duplicateColumn(currentTarget(button))) {
                    render();
                    serialize();
                    markDirty();
                }
                schedulePreview();
            } else if (button.hasAttribute('data-remove-column')) {
                serialize();
                if (removeColumn(currentTarget(button))) {
                    render();
                    serialize();
                    markDirty();
                }
                schedulePreview();
            } else if (button.hasAttribute('data-remove-block')) {
                button.closest('[data-builder-block]').remove();
                serialize();
                markDirty();
                schedulePreview();
            } else if (button.hasAttribute('data-move-block')) {
                serialize();
                var blockTarget = currentTarget(button);
                var blockDirection = button.getAttribute('data-move-block') === 'up' ? -1 : 1;
                var blockList = documentData.rows[blockTarget.row].columns[blockTarget.column].blocks;
                if (moveItem(blockList, blockTarget.block, blockTarget.block + blockDirection)) {
                    render();
                    focusMovedButton('[data-builder-row][data-row-index="' + blockTarget.row + '"] [data-builder-column][data-column-index="' + blockTarget.column + '"] [data-builder-block][data-block-index="' + (blockTarget.block + blockDirection) + '"]', 'data-move-block', button.getAttribute('data-move-block'));
                    serialize();
                    markDirty();
                }
                schedulePreview();
            } else if (button.hasAttribute('data-copy-block')) {
                serialize();
                if (duplicateBlock(currentTarget(button))) {
                    render();
                    serialize();
                    markDirty();
                }
                schedulePreview();
            } else if (button.hasAttribute('data-add-text')) {
                serialize();
                var textTarget = currentTarget(button);
                documentData.rows[textTarget.row].columns[textTarget.column].blocks.push({type: 'text', content: ''});
                render();
                serialize();
                markDirty();
                schedulePreview();
            } else if (button.hasAttribute('data-add-image') || button.hasAttribute('data-change-image')) {
                openMedia(currentTarget(button));
            } else if (button.hasAttribute('data-add-widget')) {
                serialize();
                var widgetTarget = currentTarget(button);
                documentData.rows[widgetTarget.row].columns[widgetTarget.column].blocks.push({
                    type: 'widget',
                    tag: widgetTags.length ? widgetTags[0] : '',
                    params: {}
                });
                render();
                serialize();
                markDirty();
                schedulePreview();
            } else if (button.hasAttribute('data-add-block')) {
                serialize();
                var addBlockTarget = currentTarget(button);
                var newBlock = createEmptyBlock(button.getAttribute('data-add-block'));
                if (newBlock && documentData.rows[addBlockTarget.row] && documentData.rows[addBlockTarget.row].columns[addBlockTarget.column]) {
                    documentData.rows[addBlockTarget.row].columns[addBlockTarget.column].blocks.push(newBlock);
                    render();
                    serialize();
                    markDirty();
                    schedulePreview();
                }
            } else if (button.hasAttribute('data-faq-add-item')) {
                serialize();
                var faqAddTarget = currentTarget(button);
                var faqAddBlock = documentData.rows[faqAddTarget.row].columns[faqAddTarget.column].blocks[faqAddTarget.block];
                if (faqAddBlock && faqAddBlock.type === 'faq') {
                    faqAddBlock.items = Array.isArray(faqAddBlock.items) ? faqAddBlock.items : [];
                    faqAddBlock.items.push({question: '', answer: ''});
                    render();
                    serialize();
                    markDirty();
                    schedulePreview();
                }
            } else if (button.hasAttribute('data-faq-remove-item')) {
                serialize();
                var faqRemoveTarget = currentTarget(button);
                var faqRemoveBlock = documentData.rows[faqRemoveTarget.row].columns[faqRemoveTarget.column].blocks[faqRemoveTarget.block];
                if (faqRemoveBlock && Array.isArray(faqRemoveBlock.items)) {
                    faqRemoveBlock.items.splice(parseInt(button.getAttribute('data-faq-remove-item'), 10), 1);
                    if (!faqRemoveBlock.items.length) {
                        faqRemoveBlock.items.push({question: '', answer: ''});
                    }
                    render();
                    serialize();
                    markDirty();
                    schedulePreview();
                }
            }
        });
        rowsNode.addEventListener('input', function () {
            serialize();
            markDirty();
            schedulePreview();
        });
        rowsNode.addEventListener('change', function (event) {
            var widthSelect = event.target.closest('[data-column-width]');
            if (!widthSelect) {
                if (event.target.closest('[data-image-decorative]')) {
                    var imageBlock = event.target.closest('[data-builder-block]');
                    var altField = imageBlock ? imageBlock.querySelector('[data-image-alt]') : null;
                    var help = imageBlock ? imageBlock.querySelector('.tipi-builder-help') : null;
                    var isDecorative = !!event.target.checked;
                    if (altField) {
                        altField.disabled = isDecorative;
                        if (isDecorative) {
                            altField.value = '';
                        }
                    }
                    if (help) {
                        help.textContent = isDecorative
                            ? 'Obraz oznaczony jako dekoracyjny zostanie opublikowany z pustym alt.'
                            : 'Wymagany dla obrazów treściowych. Zaznacz „dekoracyjny”, jeśli obraz nie niesie informacji.';
                    }
                    serialize();
                    markDirty();
                    schedulePreview();
                    return;
                }
                if (event.target.closest('[data-row-container], [data-row-spacing], [data-row-align], [data-row-anchor], [data-row-background], [data-row-background-image], [data-row-background-size], [data-row-background-position], [data-row-theme-class], [data-row-hidden], [data-column-vertical-align], [data-column-mobile-order], [data-column-theme-class], [data-column-hidden], [data-image-size], [data-image-ratio], [data-image-fit], [data-heading-level], [data-heading-align], [data-button-style], [data-button-size], [data-button-align], [data-button-new-tab], [data-spacer-size], [data-embed-ratio]')) {
                    serialize();
                    markDirty();
                    schedulePreview();
                }
                return;
            }

            serialize();
            var target = currentTarget(widthSelect);
            if (!documentData.rows[target.row] || !documentData.rows[target.row].columns[target.column]) {
                return;
            }

            var breakpoint = widthSelect.getAttribute('data-breakpoint') || 'md';
            var width = clampColumnWidth(
                documentData.rows[target.row],
                target.column,
                widthSelect.value,
                breakpoint
            );
            var column = documentData.rows[target.row].columns[target.column];
            column.widths = column.widths && typeof column.widths === 'object' ? column.widths : {};
            column.widths[breakpoint] = width;
            if (breakpoint === 'md') {
                column.width = width;
            }
            render();
            serialize();
            markDirty();
            schedulePreview();
        });

        root.querySelector('[data-media-close]').addEventListener('click', function () { closeMedia(true); });
        root.querySelector('[data-media-confirm]').addEventListener('click', function () {
            if (mediaState.selectedUrl) {
                selectImage(mediaState.selectedUrl);
            }
        });
        mediaDialog.addEventListener('click', function (event) {
            if (event.target === mediaDialog) {
                closeMedia(true);
            }
        });
        window.document.addEventListener('keydown', function (event) {
            if (mediaDialog.hidden) {
                return;
            }
            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                closeMedia(true);
                return;
            }
            trapMediaFocus(event);
        }, true);
        window.document.addEventListener('focusin', keepMediaFocus);
        function searchMedia() {
            mediaState.query = root.querySelector('[data-media-search]').value.trim();
            mediaState.type = root.querySelector('[data-media-type]').value;
            mediaState.date = root.querySelector('[data-media-date]').value;
            loadMedia(1);
        }
        root.querySelector('[data-media-search-button]').addEventListener('click', searchMedia);
        root.querySelector('[data-media-search]').addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                searchMedia();
            }
        });
        root.querySelector('[data-media-type]').addEventListener('change', searchMedia);
        root.querySelector('[data-media-date]').addEventListener('change', searchMedia);
        root.querySelector('[data-media-prev]').addEventListener('click', function () { loadMedia(mediaState.page - 1); });
        root.querySelector('[data-media-next]').addEventListener('click', function () { loadMedia(mediaState.page + 1); });
        mediaGrid.addEventListener('click', function (event) {
            var deleteButton = event.target.closest('[data-media-delete]');
            if (deleteButton) {
                if (!window.confirm('Usunąć ten obraz? Operacja jest możliwa tylko, gdy plik nie jest używany.')) {
                    return;
                }
                var form = root.closest('form');
                var keyform = form ? form.querySelector('input[name="keyform"]') : null;
                if (!keyform) {
                    showMediaError('Brak tokenu bezpieczeństwa. Odśwież formularz.');
                    return;
                }
                var deleteData = new window.FormData();
                deleteData.append('keyform', keyform.value);
                deleteData.append('action', 'delete');
                deleteData.append('url', deleteButton.getAttribute('data-media-delete'));
                window.fetch(mediaEndpoint, {method: 'POST', body: deleteData, credentials: 'same-origin', headers: {'Accept': 'application/json'}})
                    .then(function (response) {
                        return response.json().then(function (payload) {
                            if (!response.ok) {
                                throw new Error(payload.error || 'Nie udało się usunąć obrazu.');
                            }
                            return payload;
                        });
                    })
                    .then(function () { loadMedia(mediaState.page); })
                    .catch(function (error) { showMediaError(error.message); });
                return;
            }
            var item = event.target.closest('[data-media-url]');
            if (item) {
                selectMediaCandidate(item, item.getAttribute('data-media-url'));
            }
        });
        root.querySelector('[data-media-upload-button]').addEventListener('click', function () {
            showMediaError('');
            var form = root.closest('form');
            var keyform = form ? form.querySelector('input[name="keyform"]') : null;
            var file = root.querySelector('[data-media-file]').files[0];
            if (!file || !keyform) {
                showMediaError('Wybierz obraz i odśwież formularz, jeżeli brakuje tokenu bezpieczeństwa.');
                return;
            }
            var data = new window.FormData();
            data.append('image', file);
            data.append('keyform', keyform.value);
            window.fetch(mediaEndpoint, {method: 'POST', body: data, credentials: 'same-origin', headers: {'Accept': 'application/json'}})
                .then(function (response) {
                    return response.json().then(function (payload) {
                        if (!response.ok) {
                            throw new Error(payload.error || 'Upload nie powiódł się.');
                        }
                        return payload;
                    });
                })
                .then(function (payload) { selectImage(payload.item.url); })
                .catch(function (error) { showMediaError(error.message); });
        });


        var form = root.closest('form');
        if (form) {
            form.addEventListener('submit', function (event) {
                serialize();
                if (mode.value === 'builder') {
                    var errors = collectAccessibilityIssues(documentData).filter(function (issue) {
                        return issue.severity === 'error';
                    });
                    if (errors.length) {
                        event.preventDefault();
                        setDraftStatus(errors[0].message, 'text-danger');
                        if (accessibilityReport) {
                            accessibilityReport.focus();
                        }
                        saveDraft().catch(function () {
                            // Komunikat błędu zapisu szkicu jest już pokazany w edytorze.
                        });
                        return;
                    }
                }
                window.clearTimeout(autosaveTimer);
                isDirty = false;
                if (entityId <= 0) {
                    window.localStorage.removeItem(localDraftKey);
                }
            });
        }
        window.addEventListener('beforeunload', function (event) {
            if (!isDirty) {
                return;
            }

            event.preventDefault();
            event.returnValue = '';
        });
        render();
        updateMode();
        schedulePreview();
        recordHistory();
    }

    window.document.addEventListener('DOMContentLoaded', function () {
        window.document.querySelectorAll('[data-content-builder]').forEach(init);
    });
}());
