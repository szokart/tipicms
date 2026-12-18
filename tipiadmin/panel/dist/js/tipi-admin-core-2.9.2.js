(function () {
    'use strict';

    function text(cell) {
        return (cell ? cell.textContent : '').trim().toLocaleLowerCase('pl');
    }

    function compare(a, b) {
        var numberA = Number(a.replace(/\s/g, '').replace(',', '.'));
        var numberB = Number(b.replace(/\s/g, '').replace(',', '.'));
        if (a !== '' && b !== '' && Number.isFinite(numberA) && Number.isFinite(numberB)) {
            return numberA - numberB;
        }
        return a.localeCompare(b, 'pl', {numeric: true, sensitivity: 'base'});
    }

    function enhanceTable(table) {
        if (!table.tBodies.length || table.dataset.tipiTable === 'ready') { return; }
        table.dataset.tipiTable = 'ready';
        var rows = Array.prototype.slice.call(table.tBodies[0].rows);
        var pageLength = Number(table.dataset.tipiPageLength || 0);
        var currentPage = 0;
        var controls = document.createElement('div');
        controls.className = 'tipi-table-controls mb-3';
        var label = document.createElement('label');
        label.className = 'form-label';
        label.textContent = 'Filtruj tabelę';
        var input = document.createElement('input');
        input.type = 'search';
        input.className = 'form-control';
        input.placeholder = 'Wpisz szukaną frazę';
        input.setAttribute('aria-label', 'Filtruj tabelę');
        label.appendChild(input);
        controls.appendChild(label);
        table.parentElement.insertBefore(controls, table);

        var pagination;
        var previous;
        var status;
        var next;
        if (pageLength > 0) {
            pagination = document.createElement('div');
            pagination.className = 'tipi-table-pagination align-items-center gap-2 mt-3';
            previous = document.createElement('button');
            previous.type = 'button';
            previous.className = 'btn btn-outline-secondary btn-sm';
            previous.textContent = 'Poprzednia';
            status = document.createElement('span');
            status.className = 'small text-muted';
            next = document.createElement('button');
            next.type = 'button';
            next.className = 'btn btn-outline-secondary btn-sm';
            next.textContent = 'Następna';
            pagination.appendChild(previous);
            pagination.appendChild(status);
            pagination.appendChild(next);
            table.parentElement.insertBefore(pagination, table.nextSibling);
        }

        function visibleRows() {
            var query = input.value.trim().toLocaleLowerCase('pl');
            return rows.filter(function (row) {
                return query === '' || text(row).indexOf(query) !== -1;
            });
        }

        function renderPagination() {
            var matchingRows = visibleRows();
            var pageCount = pageLength > 0 ? Math.max(1, Math.ceil(matchingRows.length / pageLength)) : 1;
            currentPage = Math.min(currentPage, pageCount - 1);
            var firstRow = currentPage * pageLength;
            var lastRow = firstRow + pageLength;

            rows.forEach(function (row) {
                var rowIndex = matchingRows.indexOf(row);
                row.hidden = rowIndex === -1 || (pageLength > 0 && (rowIndex < firstRow || rowIndex >= lastRow));
            });

            if (!pagination) { return; }
            var hasMultiplePages = matchingRows.length > pageLength;
            pagination.style.display = hasMultiplePages ? 'flex' : 'none';
            if (hasMultiplePages) {
                previous.hidden = currentPage === 0;
                next.hidden = currentPage >= pageCount - 1;
                status.textContent = 'Strona ' + (currentPage + 1) + ' z ' + pageCount;
            }
        }

        input.addEventListener('input', function () {
            currentPage = 0;
            renderPagination();
        });

        if (pagination) {
            previous.addEventListener('click', function () {
                currentPage = Math.max(0, currentPage - 1);
                renderPagination();
            });

            next.addEventListener('click', function () {
                var lastPage = Math.max(0, Math.ceil(visibleRows().length / pageLength) - 1);
                currentPage = Math.min(lastPage, currentPage + 1);
                renderPagination();
            });
        }

        Array.prototype.forEach.call(table.tHead ? table.tHead.rows[0].cells : [], function (heading, index) {
            if (heading.dataset.noSort !== undefined) { return; }
            heading.tabIndex = 0;
            heading.setAttribute('role', 'button');
            heading.setAttribute('aria-sort', 'none');
            function sort() {
                var direction = heading.getAttribute('aria-sort') === 'ascending' ? 'descending' : 'ascending';
                Array.prototype.forEach.call(heading.parentElement.cells, function (cell) {
                    cell.setAttribute('aria-sort', 'none');
                    cell.classList.remove('sorting_asc', 'sorting_desc');
                    cell.classList.add('sorting');
                });
                heading.setAttribute('aria-sort', direction);
                heading.classList.remove('sorting');
                heading.classList.add(direction === 'ascending' ? 'sorting_asc' : 'sorting_desc');
                rows.sort(function (rowA, rowB) {
                    var result = compare(text(rowA.cells[index]), text(rowB.cells[index]));
                    return direction === 'ascending' ? result : -result;
                }).forEach(function (row) { table.tBodies[0].appendChild(row); });
                currentPage = 0;
                renderPagination();
            }
            heading.addEventListener('click', sort);
            heading.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); sort(); }
            });
        });

        var options = window.TipiAdminTableOptions || {};
        var initialHeading = table.tHead && table.tHead.rows[0].cells[Number(options.column || 0)];
        if (initialHeading) {
            initialHeading.setAttribute('aria-sort', options.direction === 'desc' ? 'ascending' : 'descending');
            initialHeading.click();
        }
        renderPagination();
    }

    function initEditor(id, options) {
        if (typeof window.CKEDITOR === 'undefined' || !document.getElementById(id) || CKEDITOR.instances[id]) { return; }
        var editorOptions = options || {extraPlugins: 'imageuploader'};
        if (window.TIPI_CKEDITOR_MEDIA_BROWSER_URL) {
            editorOptions.filebrowserBrowseUrl = window.TIPI_CKEDITOR_MEDIA_BROWSER_URL;
        }
        CKEDITOR.replace(id, editorOptions);
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('#tabeladanych, table[data-tipi-table]').forEach(enhanceTable);
        document.querySelectorAll('input.datepicker').forEach(function (input) {
            input.type = 'date';
            input.readOnly = false;
        });
        initEditor('editprzepis', {extraPlugins: 'imageuploader'});
        initEditor('editor', {extraPlugins: 'imageuploader,justify'});
    });

    window.TipiAdmin = window.TipiAdmin || {};
    window.TipiAdmin.enhanceTable = enhanceTable;
    window.TipiAdmin.initEditor = initEditor;
}());
