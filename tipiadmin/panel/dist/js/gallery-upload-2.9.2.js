(function () {
    'use strict';
    var form = document.getElementById('fileupload');
    if (!form) { return; }
    var input = form.querySelector('input[type="file"]');
    var list = form.querySelector('.files');
    var progressBox = form.querySelector('.fileupload-progress');
    var progress = form.querySelector('.progress-bar');
    var toggle = form.querySelector('.toggle');

    function fileSize(bytes) {
        var size = Number(bytes);
        if (!Number.isFinite(size)) { return ''; }
        return size < 1048576 ? (size / 1024).toFixed(1) + ' KB' : (size / 1048576).toFixed(1) + ' MB';
    }

    function removeFile(row, url, confirmDelete) {
        if (confirmDelete && !window.confirm('Usunąć wybrane zdjęcie?')) { return Promise.resolve(); }
        return fetch(url, {method: 'DELETE', headers: {'Accept': 'application/json'}, credentials: 'same-origin'})
            .then(function (response) { if (!response.ok) { throw new Error('HTTP ' + response.status); } row.remove(); })
            .catch(function (error) { window.alert('Usuwanie nie powiodło się: ' + error.message); });
    }

    function renderFile(file) {
        var row = document.createElement('tr');
        var preview = document.createElement('td');
        if (file.thumbnail_url) {
            var image = document.createElement('img');
            image.src = file.thumbnail_url;
            image.alt = '';
            preview.appendChild(image);
        }
        var name = document.createElement('td');
        name.textContent = file.name || '';
        var size = document.createElement('td');
        size.textContent = fileSize(file.size);
        var actions = document.createElement('td');
        if (file.error) {
            actions.className = 'text-danger';
            actions.textContent = file.error;
        } else if (file.delete_url) {
            var checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.className = 'form-check-input me-2 js-gallery-select';
            checkbox.setAttribute('aria-label', 'Zaznacz ' + (file.name || 'zdjęcie'));
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-sm btn-danger';
            button.textContent = 'Usuń';
            button.dataset.url = file.delete_url;
            button.addEventListener('click', function () { removeFile(row, button.dataset.url, true); });
            actions.appendChild(checkbox);
            actions.appendChild(button);
        }
        row.appendChild(preview);
        row.appendChild(name);
        row.appendChild(size);
        row.appendChild(actions);
        list.appendChild(row);
    }

    function loadFiles() {
        fetch(form.action, {headers: {'Accept': 'application/json'}, credentials: 'same-origin'})
            .then(function (response) { if (!response.ok) { throw new Error('HTTP ' + response.status); } return response.json(); })
            .then(function (payload) { list.innerHTML = ''; (payload.files || []).forEach(renderFile); })
            .catch(function (error) { list.innerHTML = '<tr><td class="text-danger">Nie udało się pobrać listy: ' + error.message + '</td></tr>'; });
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (!input.files.length) { return; }
        var data = new FormData();
        Array.prototype.forEach.call(input.files, function (file) { data.append('files[]', file); });
        progressBox.hidden = false;
        progress.style.width = '25%';
        fetch(form.action, {method: 'POST', body: data, headers: {'Accept': 'application/json'}, credentials: 'same-origin'})
            .then(function (response) { if (!response.ok) { throw new Error('HTTP ' + response.status); } progress.style.width = '80%'; return response.json(); })
            .then(function (payload) { (payload.files || []).forEach(renderFile); input.value = ''; progress.style.width = '100%'; })
            .catch(function (error) { window.alert('Wysyłanie nie powiodło się: ' + error.message); })
            .finally(function () { window.setTimeout(function () { progressBox.hidden = true; progress.style.width = '0%'; }, 500); });
    });

    form.addEventListener('reset', function () { window.setTimeout(function () { input.value = ''; }, 0); });
    toggle.addEventListener('change', function () {
        form.querySelectorAll('.js-gallery-select').forEach(function (checkbox) { checkbox.checked = toggle.checked; });
    });
    form.querySelector('[data-gallery-delete-selected]').addEventListener('click', function () {
        var selected = Array.prototype.slice.call(form.querySelectorAll('.js-gallery-select:checked'));
        if (!selected.length || !window.confirm('Usunąć zaznaczone zdjęcia?')) { return; }
        selected.reduce(function (chain, checkbox) {
            var row = checkbox.closest('tr');
            return chain.then(function () { return removeFile(row, row.querySelector('button[data-url]').dataset.url, false); });
        }, Promise.resolve());
    });
    loadFiles();
}());
