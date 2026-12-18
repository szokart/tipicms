(() => {
    const editor = document.getElementById('inquiry-editor');
    if (!editor) return;

    const fields = editor.querySelector('[data-fields]');
    const add = editor.querySelector('[data-add]');
    const template = document.getElementById('field-template');

    function refresh() {
        const rows = fields.querySelectorAll('[data-field]');
        add.disabled = rows.length >= 30;
        rows.forEach((row, index) => {
            row.querySelector('legend').textContent = 'Pole ' + (index + 1);
            row.querySelector('[data-remove]').disabled = rows.length === 1;
            const options = row.querySelector('[data-options]');
            const visible = row.querySelector('[data-type]').value === 'select';
            options.classList.toggle('d-none', !visible);
            options.classList.toggle('d-block', visible);
            options.querySelector('textarea').required = visible;
        });
    }

    add.addEventListener('click', () => {
        if (fields.children.length >= 30) return;
        const row = template.content.firstElementChild.cloneNode(true);
        const key = 'field_' + Date.now().toString(36);
        row.querySelectorAll('[name]').forEach(control => {
            control.name = control.name.replace('__key__', key);
        });
        fields.append(row);
        refresh();
        row.querySelector('input').focus();
    });
    fields.addEventListener('change', refresh);
    fields.addEventListener('click', event => {
        const remove = event.target.closest('[data-remove]');
        if (!remove || fields.children.length <= 1) return;
        const row = remove.closest('[data-field]');
        const next = row.nextElementSibling || row.previousElementSibling;
        row.remove();
        refresh();
        next.querySelector('input').focus();
    });
    refresh();
})();
