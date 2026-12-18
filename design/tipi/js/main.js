(function () {
    'use strict';

    function ready(callback) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', callback, { once: true });
            return;
        }

        callback();
    }

    function hideCookieBanner(id) {
        var banner = document.getElementById(id);
        var expires = new Date();
        expires.setFullYear(expires.getFullYear() + 1);
        document.cookie = 'eucookie=1; expires=' + expires.toUTCString() + '; path=/; SameSite=Lax';

        if (!banner) {
            return;
        }

        banner.classList.add('is-hiding');
        if (banner.contains(document.activeElement)) {
            var main = document.getElementById('main');
            if (main) {
                main.focus({ preventScroll: true });
            }
        }
        window.setTimeout(function () {
            banner.remove();
        }, 200);
    }

    // Public API retained for client themes that call it from inline markup.
    window.eucookieHide = hideCookieBanner;

    function initNavigation() {
        var toggle = document.querySelector('.navbar-toggler');
        var navigation = document.querySelector('.navbar-collapse');

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') {
                return;
            }
            document.querySelectorAll('.mobile-menu-child-drop-down[aria-expanded="true"]').forEach(function (control) {
                var item = control.closest('li.dropdown');
                if (item) {
                    item.classList.remove('open');
                    item.classList.add('tipi-submenu-closed');
                }
                control.setAttribute('aria-expanded', 'false');
                control.setAttribute('aria-label', 'Rozwiń podmenu');
                control.focus();
            });
            if (toggle && navigation && navigation.classList.contains('show')) {
                navigation.classList.remove('show');
                toggle.classList.add('collapsed');
                toggle.setAttribute('aria-expanded', 'false');
                toggle.focus();
            }
        });

        if (toggle && navigation) {
            toggle.addEventListener('click', function () {
                var expanded = toggle.getAttribute('aria-expanded') === 'true';
                toggle.setAttribute('aria-expanded', String(!expanded));
                toggle.classList.toggle('collapsed', expanded);
                navigation.classList.toggle('show', !expanded);
            });
        }

        document.querySelectorAll('.mobile-menu-child-drop-down').forEach(function (control, index) {
            var item = control.closest('li.dropdown');
            var submenu = item ? item.querySelector(':scope > .dropdown-menu') : null;

            if (!item || !submenu) {
                return;
            }

            if (!submenu.id) {
                submenu.id = 'tipi-submenu-generated-' + index;
            }
            control.setAttribute('aria-controls', submenu.id);

            var initialOpen = item.classList.contains('open') || item.classList.contains('active');
            control.setAttribute('aria-expanded', String(initialOpen));
            control.setAttribute('aria-label', initialOpen ? 'Zwiń podmenu' : 'Rozwiń podmenu');
            control.addEventListener('click', function (event) {
                if (window.innerWidth >= 992) {
                    return;
                }

                event.preventDefault();
                var open = item.classList.toggle('open');
                item.classList.toggle('tipi-submenu-closed', !open);
                control.setAttribute('aria-expanded', String(open));
                control.setAttribute('aria-label', open ? 'Zwiń podmenu' : 'Rozwiń podmenu');
            });
            item.addEventListener('focusout', function () {
                window.setTimeout(function () {
                    if (!item.contains(document.activeElement)) {
                        item.classList.remove('tipi-submenu-closed');
                    }
                }, 0);
            });
        });
    }

    function initResponsiveVideos() {
        document.querySelectorAll('#video-container iframe, #video-container object, #video-container embed').forEach(function (video) {
            if (video.parentElement && video.parentElement.classList.contains('tipi-video-frame')) {
                return;
            }

            var wrapper = document.createElement('div');
            wrapper.className = 'tipi-video-frame';
            video.parentNode.insertBefore(wrapper, video);
            wrapper.appendChild(video);
        });
    }

    function initReveal() {
        var elements = document.querySelectorAll('.wow');
        if (!elements.length) {
            return;
        }

        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var reveal = function (element) {
            var delay = element.getAttribute('data-wow-delay');
            var duration = element.getAttribute('data-wow-duration');
            if (delay) {
                element.style.animationDelay = delay;
            }
            if (duration) {
                element.style.animationDuration = duration;
            }
            element.classList.add('animated');
        };

        if (reduceMotion || !('IntersectionObserver' in window)) {
            elements.forEach(reveal);
            return;
        }

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    reveal(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });

        elements.forEach(function (element) {
            observer.observe(element);
        });
    }

    function initPortfolioFilters() {
        var controls = Array.from(document.querySelectorAll('.portfolio-filter > li > a[data-filter]'));
        var items = Array.from(document.querySelectorAll('.portfolio-items .portfolio-item'));

        if (!controls.length || !items.length) {
            return;
        }

        controls.forEach(function (control) {
            control.addEventListener('click', function (event) {
                event.preventDefault();
                var selector = control.getAttribute('data-filter') || '*';
                controls.forEach(function (candidate) {
                    candidate.classList.toggle('active', candidate === control);
                });
                items.forEach(function (item) {
                    var visible = selector === '*';
                    if (!visible) {
                        try {
                            visible = item.matches(selector);
                        } catch (error) {
                            visible = true;
                        }
                    }
                    item.hidden = !visible;
                });
            });
        });
    }

    function initCounters() {
        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        document.querySelectorAll('.timer').forEach(function (element) {
            var from = Number(element.getAttribute('data-from') || 0);
            var to = Number(element.getAttribute('data-to') || element.textContent || 0);
            var duration = Number(element.getAttribute('data-speed') || 1000);

            if (!Number.isFinite(from) || !Number.isFinite(to)) {
                return;
            }

            if (reduceMotion) {
                element.textContent = String(Math.round(to));
                return;
            }

            var start;
            var step = function (timestamp) {
                start = start || timestamp;
                var progress = Math.min((timestamp - start) / Math.max(duration, 1), 1);
                element.textContent = String(Math.round(from + ((to - from) * progress)));
                if (progress < 1) {
                    window.requestAnimationFrame(step);
                }
            };
            window.requestAnimationFrame(step);
        });
    }

    function initSearch() {
        var field = document.querySelector('.field-toggle');
        if (!field) {
            return;
        }

        document.querySelectorAll('.fa-search').forEach(function (control) {
            control.setAttribute('role', 'button');
            control.setAttribute('tabindex', '0');
            control.setAttribute('aria-expanded', 'false');

            var toggle = function () {
                var visible = field.classList.toggle('is-visible');
                control.setAttribute('aria-expanded', String(visible));
                if (visible) {
                    var input = field.querySelector('input');
                    if (input) {
                        input.focus();
                    }
                }
            };

            control.addEventListener('click', toggle);
            control.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    toggle();
                }
            });
        });
    }

    function initContactForm() {
        document.addEventListener('invalid', function (event) {
            var field = event.target;
            if (!field.form || field.form.id !== 'contact-form' || !field.id) {
                return;
            }
            var message = field.validity.valueMissing
                ? 'Wypełnij to pole.'
                : 'Podaj poprawny adres e-mail.';
            var errorId = field.id + '-error';
            var error = document.getElementById(errorId);
            if (!error) {
                error = document.createElement('p');
                error.id = errorId;
                error.className = 'text-danger';
                field.insertAdjacentElement('afterend', error);
            }
            error.textContent = message;
            field.setAttribute('aria-invalid', 'true');
            field.setAttribute('aria-describedby', errorId);
            field.setCustomValidity(message);
        }, true);

        document.addEventListener('input', function (event) {
            var field = event.target;
            if (!field.form || field.form.id !== 'contact-form' || field.getAttribute('aria-invalid') !== 'true') {
                return;
            }
            field.setCustomValidity('');
            if (field.checkValidity()) {
                field.removeAttribute('aria-invalid');
                field.removeAttribute('aria-describedby');
                var error = document.getElementById(field.id + '-error');
                if (error) {
                    error.remove();
                }
            }
        });
        document.addEventListener('click', function (event) {
            var close = event.target.closest('[data-bs-dismiss="alert"], [data-dismiss="alert"]');
            if (!close) {
                return;
            }

            var alert = close.closest('.alert');
            if (!alert) {
                return;
            }

            event.preventDefault();
            alert.remove();
        });

        document.addEventListener('submit', function (event) {
            var form = event.target;
            if (!(form instanceof HTMLFormElement) || form.id !== 'contact-form' || !window.fetch) {
                return;
            }

            event.preventDefault();
            var submit = form.querySelector('[type="submit"]');
            var status = document.createElement('div');
            status.className = 'form_status';
            status.setAttribute('role', 'status');
            status.innerHTML = '<p><i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Wysyłanie wiadomości...</p>';
            form.prepend(status);
            if (submit) {
                submit.disabled = true;
            }

            fetch(form.action || window.location.href, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.text();
            }).then(function (html) {
                var responseDocument = new DOMParser().parseFromString(html, 'text/html');
                var replacement = responseDocument.querySelector('.tipi-contact-form-card');
                var current = form.closest('.tipi-contact-form-card');
                if (!replacement || !current || !replacement.querySelector('#contact-form')) {
                    throw new Error('Brak formularza w odpowiedzi serwera.');
                }
                current.replaceWith(document.importNode(replacement, true));
            }).catch(function () {
                status.innerHTML = '<p class="text-danger">Nie udało się wysłać formularza. Sprawdź połączenie i spróbuj ponownie.</p>';
                if (submit) {
                    submit.disabled = false;
                }
            });
        });
    }

    function initProgressBars() {
        document.querySelectorAll('.progress-bar[data-transition]').forEach(function (bar) {
            var value = Math.max(0, Math.min(100, Number(bar.getAttribute('data-transition')) || 0));
            bar.style.width = value + '%';
            bar.setAttribute('aria-valuenow', String(value));
        });
    }

    function initGallery() {
        var links = Array.from(document.querySelectorAll('a[data-lightbox]'));
        if (!links.length) {
            return;
        }

        var dialog = document.createElement('dialog');
        dialog.className = 'tipi-lightbox';
        dialog.setAttribute('aria-label', 'Podgląd zdjęcia');
        dialog.innerHTML = '<button type="button" class="tipi-lightbox-close" aria-label="Zamknij">&times;</button>' +
            '<button type="button" class="tipi-lightbox-prev" aria-label="Poprzednie zdjęcie">&#8249;</button>' +
            '<figure><img alt=""><figcaption><span class="tipi-lightbox-caption"></span><span class="tipi-lightbox-counter"></span></figcaption></figure>' +
            '<button type="button" class="tipi-lightbox-next" aria-label="Następne zdjęcie">&#8250;</button>';
        document.body.appendChild(dialog);

        var image = dialog.querySelector('img');
        var caption = dialog.querySelector('.tipi-lightbox-caption');
        var counter = dialog.querySelector('.tipi-lightbox-counter');
        var closeButton = dialog.querySelector('.tipi-lightbox-close');
        var currentGroup = [];
        var currentIndex = 0;
        var lastTrigger = null;

        var render = function () {
            var link = currentGroup[currentIndex];
            var thumbnail = link ? link.querySelector('img') : null;
            if (!link) {
                return;
            }
            image.src = link.href;
            image.alt = thumbnail ? thumbnail.alt : '';
            caption.textContent = link.getAttribute('data-title') || image.alt;
            counter.textContent = currentGroup.length > 1 ? (currentIndex + 1) + ' / ' + currentGroup.length : '';
            dialog.classList.toggle('has-navigation', currentGroup.length > 1);
        };

        var close = function () {
            if (typeof dialog.close === 'function') {
                dialog.close();
            } else {
                dialog.removeAttribute('open');
            }
        };

        var restoreFocus = function () {
            if (lastTrigger && typeof lastTrigger.focus === 'function') {
                lastTrigger.focus({ preventScroll: true });
            }
            lastTrigger = null;
        };

        var move = function (offset) {
            currentIndex = (currentIndex + offset + currentGroup.length) % currentGroup.length;
            render();
        };

        links.forEach(function (link) {
            link.addEventListener('click', function (event) {
                event.preventDefault();
                lastTrigger = link;
                var group = link.getAttribute('data-lightbox');
                currentGroup = links.filter(function (candidate) {
                    return candidate.getAttribute('data-lightbox') === group;
                });
                currentIndex = currentGroup.indexOf(link);
                render();
                if (typeof dialog.showModal === 'function') {
                    dialog.showModal();
                } else {
                    dialog.setAttribute('open', '');
                }
                if (closeButton && typeof closeButton.focus === 'function') {
                    closeButton.focus({ preventScroll: true });
                }
            });
        });

        closeButton.addEventListener('click', close);
        dialog.querySelector('.tipi-lightbox-prev').addEventListener('click', function () { move(-1); });
        dialog.querySelector('.tipi-lightbox-next').addEventListener('click', function () { move(1); });
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                close();
            }
        });
        dialog.addEventListener('close', restoreFocus);
        dialog.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !dialog.open && lastTrigger) {
                restoreFocus();
                return;
            }
            if (event.key === 'Escape' && dialog.hasAttribute('open') && typeof dialog.showModal !== 'function') {
                event.preventDefault();
                close();
                restoreFocus();
                return;
            }
            if (event.key === 'ArrowLeft' && currentGroup.length > 1) {
                move(-1);
            } else if (event.key === 'ArrowRight' && currentGroup.length > 1) {
                move(1);
            }
        });
    }

    ready(function () {
        initNavigation();
        initResponsiveVideos();
        initReveal();
        initPortfolioFilters();
        initCounters();
        initSearch();
        initContactForm();
        initProgressBars();
        initGallery();

        document.querySelectorAll('[data-cookie-dismiss]').forEach(function (button) {
            button.addEventListener('click', function () {
                hideCookieBanner(button.getAttribute('data-cookie-dismiss'));
            });
        });
    });

    window.addEventListener('load', function () {
        document.querySelectorAll('.main-slider').forEach(function (slider) {
            slider.classList.add('animate-in');
        });
        document.querySelectorAll('.preloader').forEach(function (preloader) {
            preloader.remove();
        });
    }, { once: true });
})();
