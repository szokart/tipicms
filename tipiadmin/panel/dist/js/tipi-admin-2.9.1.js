(function () {
    'use strict';

    var body = document.body;
    var desktopQuery = window.matchMedia('(min-width: 992px)');
    var sidebar = document.getElementById('tipi-sidebar');

    function setMobileSidebar(open) {
        body.classList.toggle('tipi-sidebar-open', open);
        document.querySelectorAll('[data-admin-sidebar-toggle]').forEach(function (button) {
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        if (open && sidebar) {
            var firstLink = sidebar.querySelector('a, button');
            if (firstLink) {
                firstLink.focus();
            }
        }
    }

    document.querySelectorAll('[data-admin-sidebar-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            setMobileSidebar(!body.classList.contains('tipi-sidebar-open'));
        });
    });

    document.querySelectorAll('[data-admin-sidebar-close]').forEach(function (button) {
        button.addEventListener('click', function () { setMobileSidebar(false); });
    });

    document.querySelectorAll('[data-admin-sidebar-collapse]').forEach(function (button) {
        button.addEventListener('click', function () {
            var collapsed = body.classList.toggle('tipi-sidebar-collapsed');
            try { window.localStorage.setItem('tipi-admin-sidebar-collapsed', collapsed ? '1' : '0'); } catch (error) { /* storage optional */ }
        });
    });

    try {
        if (desktopQuery.matches && window.localStorage.getItem('tipi-admin-sidebar-collapsed') === '1') {
            body.classList.add('tipi-sidebar-collapsed');
        }
    } catch (error) { /* storage optional */ }

    document.querySelectorAll('[data-admin-submenu-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var target = document.getElementById(button.getAttribute('aria-controls'));
            if (!target) { return; }
            var expanded = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            target.hidden = expanded;
        });
    });

    document.querySelectorAll('.modal[class*="removeBox"]').forEach(function (modal) {
        var trigger = null;
        modal.addEventListener('show.bs.modal', function (event) {
            trigger = event.relatedTarget;
        });
        modal.addEventListener('hidden.bs.modal', function () {
            if (trigger && trigger.isConnected) {
                trigger.focus();
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && body.classList.contains('tipi-sidebar-open')) {
            setMobileSidebar(false);
        }
    });

    document.querySelectorAll('[data-widget="collapse"]').forEach(function (button) {
        button.addEventListener('click', function () {
            var box = button.closest('.box');
            if (!box) { return; }
            var collapsed = box.classList.toggle('collapsed-box');
            button.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            var icon = button.querySelector('.fa');
            if (icon) {
                icon.classList.toggle('fa-plus', collapsed);
                icon.classList.toggle('fa-minus', !collapsed);
            }
        });
    });

    document.querySelectorAll('.box-body table.table, .box-body table.dataTable').forEach(function (table) {
        var parent = table.parentElement;
        if (parent && !parent.classList.contains('table-responsive') && !parent.classList.contains('table-mobile-scroll')) {
            var wrapper = document.createElement('div');
            wrapper.className = 'table-responsive table-mobile-scroll';
            parent.insertBefore(wrapper, table);
            wrapper.appendChild(table);
        } else if (parent) {
            parent.classList.add('table-mobile-scroll');
        }
    });

    document.querySelectorAll('.btn').forEach(function (button) {
        if (!button.textContent.trim() && !button.getAttribute('aria-label')) {
            var icon = button.querySelector('.fa');
            if (icon) {
                var label = button.getAttribute('title') || 'Akcja';
                button.setAttribute('aria-label', label);
            }
        }
    });

    var searchRoot = document.querySelector('[data-admin-search]');
    if (searchRoot) {
        var searchInput = searchRoot.querySelector('[data-admin-search-input]');
        var results = searchRoot.querySelector('[data-admin-search-results]');
        var searchStatus = searchRoot.querySelector('[data-admin-search-status]');
        var navItems = Array.prototype.slice.call(document.querySelectorAll('[data-admin-nav] a[href]')).map(function (link) {
            return { label: link.textContent.trim(), href: link.href };
        });
        document.querySelectorAll('[data-admin-nav] [data-admin-submenu-toggle]').forEach(function (button) {
            var submenu = document.getElementById(button.getAttribute('aria-controls'));
            var firstLink = submenu ? submenu.querySelector('a[href]') : null;
            if (firstLink) {
                navItems.push({ label: button.textContent.trim(), href: firstLink.href });
            }
        });
        var activeIndex = -1;

        function setExpanded(open) {
            searchInput.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        function setStatus(message) {
            if (searchStatus) {
                searchStatus.textContent = message;
            }
        }

        function getOptions() {
            return Array.prototype.slice.call(results.querySelectorAll('[role="option"]'));
        }

        function setActiveOption(index) {
            var options = getOptions();
            activeIndex = index;
            options.forEach(function (option, optionIndex) {
                var selected = optionIndex === index;
                option.setAttribute('aria-selected', selected ? 'true' : 'false');
                option.classList.toggle('is-active', selected);
            });
            if (index >= 0 && options[index]) {
                searchInput.setAttribute('aria-activedescendant', options[index].id);
                if (typeof options[index].scrollIntoView === 'function') {
                    options[index].scrollIntoView({ block: 'nearest' });
                }
            } else {
                searchInput.removeAttribute('aria-activedescendant');
            }
        }

        function closeSearch() {
            results.hidden = true;
            results.innerHTML = '';
            activeIndex = -1;
            setExpanded(false);
            searchInput.removeAttribute('aria-activedescendant');
            setStatus('');
        }

        function activateOption(option) {
            if (!option || !option.href) { return; }
            window.location.href = option.href;
        }

        function renderSearch() {
            var query = searchInput.value.trim().toLocaleLowerCase('pl');
            results.innerHTML = '';
            activeIndex = -1;
            searchInput.removeAttribute('aria-activedescendant');
            if (!query) {
                closeSearch();
                return;
            }
            var matches = navItems.filter(function (item) {
                return item.label.toLocaleLowerCase('pl').indexOf(query) !== -1;
            }).slice(0, 8);
            if (!matches.length) {
                var empty = document.createElement('div');
                empty.className = 'tipi-panel-search-empty';
                empty.setAttribute('role', 'option');
                empty.setAttribute('aria-disabled', 'true');
                empty.id = 'tipi-panel-search-empty';
                empty.textContent = 'Brak pasujących modułów';
                results.appendChild(empty);
                setStatus('Brak pasujących modułów');
            } else {
                matches.forEach(function (link, index) {
                    var item = document.createElement('a');
                    item.href = link.href;
                    item.id = 'tipi-panel-search-option-' + index;
                    item.setAttribute('role', 'option');
                    item.setAttribute('aria-selected', 'false');
                    item.textContent = link.label;
                    results.appendChild(item);
                });
                setStatus(matches.length === 1
                    ? 'Znaleziono 1 moduł'
                    : (matches.length >= 2 && matches.length <= 4
                        ? 'Znaleziono ' + matches.length + ' moduły'
                        : 'Znaleziono ' + matches.length + ' modułów'));
                setActiveOption(0);
            }
            results.hidden = false;
            setExpanded(true);
        }

        searchInput.addEventListener('input', renderSearch);
        searchInput.addEventListener('keydown', function (event) {
            var options = getOptions().filter(function (option) {
                return option.getAttribute('aria-disabled') !== 'true';
            });
            if (event.key === 'ArrowDown') {
                if (results.hidden) {
                    renderSearch();
                    options = getOptions().filter(function (option) {
                        return option.getAttribute('aria-disabled') !== 'true';
                    });
                }
                if (!options.length) { return; }
                event.preventDefault();
                setActiveOption(activeIndex < options.length - 1 ? activeIndex + 1 : 0);
            } else if (event.key === 'ArrowUp') {
                if (!options.length) { return; }
                event.preventDefault();
                setActiveOption(activeIndex > 0 ? activeIndex - 1 : options.length - 1);
            } else if (event.key === 'Home' && options.length) {
                event.preventDefault();
                setActiveOption(0);
            } else if (event.key === 'End' && options.length) {
                event.preventDefault();
                setActiveOption(options.length - 1);
            } else if (event.key === 'Enter') {
                if (!options.length) { return; }
                event.preventDefault();
                activateOption(options[activeIndex >= 0 ? activeIndex : 0]);
            } else if (event.key === 'Escape') {
                if (!results.hidden || searchInput.value) {
                    event.preventDefault();
                    searchInput.value = '';
                    closeSearch();
                }
            }
        });
        results.addEventListener('click', function (event) {
            var option = event.target.closest('[role="option"]');
            if (option && option.getAttribute('aria-disabled') !== 'true') {
                event.preventDefault();
                activateOption(option);
            }
        });
        document.addEventListener('click', function (event) {
            if (!searchRoot.contains(event.target)) { closeSearch(); }
        });
        document.addEventListener('keydown', function (event) {
            if ((event.ctrlKey || event.metaKey) && event.key === '/') {
                event.preventDefault();
                searchInput.focus();
            }
        });
    }
}());
