(function () {
    'use strict';

    function getCkeditorFuncNum() {
        var match = window.location.search.match(/(?:[\?&]|&)CKEditorFuncNum=([^&]+)/i);
        return match && match[1] ? match[1] : null;
    }

    function applyImageToEditor(url) {
        var funcNum = getCkeditorFuncNum();
        if (!funcNum || !window.opener || !window.opener.CKEDITOR) {
            return false;
        }
        window.opener.CKEDITOR.tools.callFunction(funcNum, url);
        window.close();
        return true;
    }

    function initPicker(root) {
        var mediaEndpoint = root.getAttribute('data-media-endpoint') || '';
        var keyform = root.getAttribute('data-keyform') || '';
        var isDemo = root.getAttribute('data-demo') === '1';
        var mediaGrid = root.querySelector('[data-media-grid]');
        var mediaError = root.querySelector('[data-media-error]');
        var mediaPageNode = root.querySelector('[data-media-page]');
        var confirmButton = root.querySelector('[data-media-confirm]');
        var mediaState = {page: 1, pages: 1, query: '', type: 'all', date: 'all', selectedUrl: ''};

        function showMediaError(message) {
            mediaError.textContent = message || '';
            mediaError.hidden = !message;
        }

        function setSelected(url) {
            mediaState.selectedUrl = url || '';
            confirmButton.disabled = mediaState.selectedUrl === '';
            mediaGrid.querySelectorAll('.tipi-media-item').forEach(function (card) {
                card.classList.remove('is-selected');
            });
            mediaGrid.querySelectorAll('[data-media-url]').forEach(function (button) {
                var active = button.getAttribute('data-media-url') === mediaState.selectedUrl;
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
                if (active) {
                    button.closest('.tipi-media-item').classList.add('is-selected');
                }
            });
        }

        function renderMediaItems(payload) {
            mediaGrid.innerHTML = '';
            (payload.items || []).forEach(function (item) {
                var card = document.createElement('div');
                card.className = 'tipi-media-item';

                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'tipi-media-select';
                button.setAttribute('data-media-url', item.url);
                button.setAttribute('aria-pressed', item.url === mediaState.selectedUrl ? 'true' : 'false');
                if (item.url === mediaState.selectedUrl) {
                    card.classList.add('is-selected');
                }

                var image = document.createElement('img');
                image.src = item.url;
                image.alt = item.name || '';
                image.loading = 'lazy';

                var name = document.createElement('span');
                name.textContent = item.name || '';

                button.appendChild(image);
                button.appendChild(name);
                card.appendChild(button);

                if (!isDemo && item.url.indexOf('/media/content/') === 0) {
                    var deleteButton = document.createElement('button');
                    deleteButton.type = 'button';
                    deleteButton.className = 'btn btn-danger btn-sm tipi-btn-xs';
                    deleteButton.setAttribute('data-media-delete', item.url);
                    deleteButton.textContent = 'Usuń';
                    card.appendChild(deleteButton);
                }

                card.addEventListener('dblclick', function () {
                    if (applyImageToEditor(item.url)) {
                        return;
                    }
                    setSelected(item.url);
                    confirmButton.click();
                });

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
            return fetch(url, {credentials: 'same-origin', headers: {'Accept': 'application/json'}})
                .then(function (response) {
                    return response.json().then(function (payload) {
                        if (!response.ok) {
                            throw new Error(payload.error || 'Nie udało się pobrać mediów.');
                        }
                        return payload;
                    });
                })
                .then(renderMediaItems)
                .catch(function (error) {
                    showMediaError(error.message);
                });
        }

        function searchMedia() {
            mediaState.query = root.querySelector('[data-media-search]').value.trim();
            mediaState.type = root.querySelector('[data-media-type]').value;
            mediaState.date = root.querySelector('[data-media-date]').value;
            loadMedia(1);
        }

        root.querySelector('[data-media-close]').addEventListener('click', function () {
            window.close();
        });

        confirmButton.addEventListener('click', function () {
            if (!mediaState.selectedUrl) {
                return;
            }
            if (!applyImageToEditor(mediaState.selectedUrl)) {
                showMediaError('Nie udało się przekazać obrazu do edytora.');
            }
        });

        root.querySelector('[data-media-search-button]').addEventListener('click', searchMedia);
        root.querySelector('[data-media-search]').addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                searchMedia();
            }
        });
        root.querySelector('[data-media-type]').addEventListener('change', searchMedia);
        root.querySelector('[data-media-date]').addEventListener('change', searchMedia);
        root.querySelector('[data-media-prev]').addEventListener('click', function () {
            loadMedia(mediaState.page - 1);
        });
        root.querySelector('[data-media-next]').addEventListener('click', function () {
            loadMedia(mediaState.page + 1);
        });

        mediaGrid.addEventListener('click', function (event) {
            var deleteButton = event.target.closest('[data-media-delete]');
            if (deleteButton) {
                if (!window.confirm('Usunąć ten obraz? Operacja jest możliwa tylko, gdy plik nie jest używany.')) {
                    return;
                }
                if (!keyform) {
                    showMediaError('Brak tokenu bezpieczeństwa. Odśwież okno.');
                    return;
                }
                var deleteData = new FormData();
                deleteData.append('keyform', keyform);
                deleteData.append('action', 'delete');
                deleteData.append('url', deleteButton.getAttribute('data-media-delete'));
                fetch(mediaEndpoint, {
                    method: 'POST',
                    body: deleteData,
                    credentials: 'same-origin',
                    headers: {'Accept': 'application/json'}
                })
                    .then(function (response) {
                        return response.json().then(function (payload) {
                            if (!response.ok) {
                                throw new Error(payload.error || 'Nie udało się usunąć obrazu.');
                            }
                            return payload;
                        });
                    })
                    .then(function () {
                        if (mediaState.selectedUrl === deleteButton.getAttribute('data-media-delete')) {
                            setSelected('');
                        }
                        loadMedia(mediaState.page);
                    })
                    .catch(function (error) {
                        showMediaError(error.message);
                    });
                return;
            }

            var item = event.target.closest('[data-media-url]');
            if (item) {
                setSelected(item.getAttribute('data-media-url'));
            }
        });

        var uploadButton = root.querySelector('[data-media-upload-button]');
        if (uploadButton) {
            uploadButton.addEventListener('click', function () {
                showMediaError('');
                var fileInput = root.querySelector('[data-media-file]');
                var file = fileInput && fileInput.files ? fileInput.files[0] : null;
                if (!file || !keyform) {
                    showMediaError('Wybierz obraz i odśwież okno, jeżeli brakuje tokenu bezpieczeństwa.');
                    return;
                }
                var data = new FormData();
                data.append('image', file);
                data.append('keyform', keyform);
                fetch(mediaEndpoint, {
                    method: 'POST',
                    body: data,
                    credentials: 'same-origin',
                    headers: {'Accept': 'application/json'}
                })
                    .then(function (response) {
                        return response.json().then(function (payload) {
                            if (!response.ok) {
                                throw new Error(payload.error || 'Upload nie powiódł się.');
                            }
                            return payload;
                        });
                    })
                    .then(function (payload) {
                        fileInput.value = '';
                        if (payload.item && payload.item.url) {
                            setSelected(payload.item.url);
                            loadMedia(1).then(function () {
                                setSelected(payload.item.url);
                            });
                        } else {
                            loadMedia(1);
                        }
                    })
                    .catch(function (error) {
                        showMediaError(error.message);
                    });
            });
        }

        loadMedia(1);
        root.querySelector('[data-media-search]').focus();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-ckeditor-media-picker]').forEach(initPicker);
    });
}());
