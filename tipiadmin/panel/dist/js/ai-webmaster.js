(function () {
    'use strict';

    var widget = document.querySelector('[data-tipi-ai-widget]');
    if (!widget) { return; }

    var launcher = widget.querySelector('[data-ai-open]');
    var task = widget.querySelector('#tipi-ai-task');
    var resultWindow = widget.querySelector('[data-ai-result-window]');
    var form = widget.querySelector('[data-ai-form]');
    var prompt = widget.querySelector('#tipi-ai-prompt');
    var submit = widget.querySelector('[data-ai-submit]');
    var error = widget.querySelector('[data-ai-error]');
    var result = widget.querySelector('[data-ai-result]');
    var copyStatus = widget.querySelector('[data-ai-copy-status]');
    var createForm = widget.querySelector('[data-ai-create-form]');
    var createButton = widget.querySelector('[data-ai-create-submit]');
    var createError = widget.querySelector('[data-ai-create-error]');
    var editLink = widget.querySelector('[data-ai-edit-link]');
    var draftToken = widget.querySelector('[data-ai-draft-token]');
    var target = widget.querySelector('[data-ai-target]');
    var parentField = widget.querySelector('[data-ai-parent-field]');
    var parentSelect = widget.querySelector('#tipi-ai-parent');
    var titleInput = widget.querySelector('#tipi-ai-title');
    var createStatus = widget.querySelector('[data-ai-create-status]');
    var parentsLoaded = false;

    target.addEventListener('change', async function () {
        parentField.hidden = target.value === 'post';
        if (parentField.hidden) {
            createButton.disabled = !draftToken.value;
            createStatus.textContent = '';
            return;
        }
        if (parentsLoaded) {
            createButton.disabled = !draftToken.value;
            return;
        }
        createButton.disabled = true;
        createStatus.textContent = 'Ładowanie stron nadrzędnych…';
        try {
            var response = await fetch(parentField.getAttribute('data-ai-parent-url'), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
            var data = await response.json();
            if (!response.ok || !Array.isArray(data.parents)) { throw new Error('Nie udało się pobrać stron nadrzędnych.'); }
            data.parents.forEach(function (parent) {
                if (!Number.isInteger(parent.id) || typeof parent.name !== 'string') { return; }
                var option = document.createElement('option');
                option.value = String(parent.id);
                option.textContent = parent.name;
                parentSelect.appendChild(option);
            });
            parentsLoaded = true;
            createStatus.textContent = '';
            createButton.disabled = !draftToken.value;
        } catch (failure) {
            createStatus.textContent = 'Nie udało się pobrać stron nadrzędnych. Wybierz ponownie rodzaj treści, aby spróbować jeszcze raz.';
        }
    });

    launcher.addEventListener('click', function () {
        task.hidden = !task.hidden;
        launcher.setAttribute('aria-expanded', String(!task.hidden));
        if (!task.hidden) { prompt.focus(); }
    });

    widget.querySelectorAll('[data-ai-close]').forEach(function (button) {
        button.addEventListener('click', function () {
            var isTask = button.getAttribute('data-ai-close') === 'task';
            (isTask ? task : resultWindow).hidden = true;
            if (isTask) { launcher.setAttribute('aria-expanded', 'false'); launcher.focus(); }
            else { prompt.focus(); }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') { return; }
        if (!resultWindow.hidden) { resultWindow.hidden = true; prompt.focus(); }
        else if (!task.hidden) { task.hidden = true; launcher.setAttribute('aria-expanded', 'false'); launcher.focus(); }
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (submit.disabled) { return; }
        error.hidden = true;
        submit.disabled = true;
        submit.textContent = 'Generowanie…';
        try {
            var response = await fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
            var data = await response.json();
            if (!response.ok || typeof data.result !== 'string') {
                throw new Error(typeof data.error === 'string' ? data.error : 'Nie udało się pobrać propozycji.');
            }
            result.textContent = data.result;
            draftToken.value = typeof data.draft_token === 'string' ? data.draft_token : '';
            var firstLine = data.result.split(/\r?\n/).find(function (line) { return line.trim() !== ''; }) || '';
            titleInput.value = firstLine.replace(/^\s*#+\s*/, '').slice(0, 180);
            createError.hidden = true;
            createStatus.textContent = '';
            editLink.hidden = true;
            createButton.disabled = target.value !== 'post' && !parentsLoaded;
            resultWindow.hidden = false;
            copyStatus.textContent = '';
            result.focus();
        } catch (failure) {
            error.textContent = failure instanceof Error ? failure.message : 'Nie udało się połączyć z serwerem.';
            error.hidden = false;
        } finally {
            submit.disabled = false;
            submit.textContent = 'Wygeneruj propozycję';
        }
    });

    createForm.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (createButton.disabled || !draftToken.value) { return; }
        createError.hidden = true;
        createButton.disabled = true;
        createButton.textContent = 'Tworzenie…';
        try {
            var response = await fetch(createForm.action, { method: 'POST', body: new FormData(createForm), credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
            var data = await response.json();
            if (!response.ok || typeof data.edit_url !== 'string') {
                throw new Error(typeof data.error === 'string' ? data.error : 'Nie udało się utworzyć treści.');
            }
            draftToken.value = '';
            editLink.href = data.edit_url;
            editLink.hidden = false;
            createStatus.textContent = data.kind === 'post' ? 'Nieopublikowany wpis został utworzony.' : 'Podstrona i jej szkic zostały utworzone.';
            editLink.focus();
        } catch (failure) {
            createError.textContent = failure instanceof Error ? failure.message : 'Nie udało się połączyć z serwerem.';
            createError.hidden = false;
            createButton.disabled = false;
        } finally {
            createButton.textContent = 'Utwórz treść';
        }
    });

    widget.querySelector('[data-ai-copy]').addEventListener('click', async function () {
        try {
            await navigator.clipboard.writeText(result.textContent);
            copyStatus.textContent = 'Skopiowano.';
        } catch (failure) {
            copyStatus.textContent = 'Nie udało się skopiować. Zaznacz tekst ręcznie.';
        }
    });

    widget.querySelectorAll('[data-ai-drag]').forEach(function (handle) {
        handle.addEventListener('pointerdown', function (event) {
            if (window.innerWidth <= 600 || event.target.closest('button')) { return; }
            var panel = handle.parentElement;
            var rect = panel.getBoundingClientRect();
            var dx = event.clientX - rect.left;
            var dy = event.clientY - rect.top;
            handle.setPointerCapture(event.pointerId);
            function move(pointer) {
                var x = Math.max(0, Math.min(window.innerWidth - panel.offsetWidth, pointer.clientX - dx));
                var y = Math.max(0, Math.min(window.innerHeight - panel.offsetHeight, pointer.clientY - dy));
                panel.style.left = x + 'px';
                panel.style.top = y + 'px';
                panel.style.right = 'auto';
                panel.style.bottom = 'auto';
            }
            handle.addEventListener('pointermove', move);
            function stop() {
                handle.removeEventListener('pointermove', move);
                handle.removeEventListener('pointerup', stop);
                handle.removeEventListener('pointercancel', stop);
            }
            handle.addEventListener('pointerup', stop);
            handle.addEventListener('pointercancel', stop);
        });
    });
}());
