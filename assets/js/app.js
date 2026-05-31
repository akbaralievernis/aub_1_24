/*!
 * OkuSpace · клиентская логика
 *  • Мобильный drawer + focus-trap + Escape
 *  • Переключатель темы (синхрон с media-query, без вспышки)
 *  • Dropdown «Сервисы» (hover на десктопе, click на тач-устройствах)
 *  • Lazy-loading изображений (полифилл для старых браузеров)
 *  • Авто-исчезновение flash-сообщений
 *  • Last-seen ping (если пользователь авторизован)
 */
(function () {
    'use strict';

    var $  = function (s, ctx) { return (ctx || document).querySelector(s); };
    var $$ = function (s, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(s)); };

    /* ─── 1. Mobile drawer + focus-trap ──────────────────────────────────── */
    var ham      = $('#hamBtn');
    var drawer   = $('#mobileDrawer');
    var panel    = drawer && drawer.querySelector('.mobile-drawer-panel');
    var closeBtn = $('#drawerClose');
    var backdrop = $('#drawerBackdrop');
    var lastFocus = null;

    function focusables() {
        if (!panel) return [];
        return $$('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])', panel);
    }

    function openDrawer() {
        if (!drawer) return;
        lastFocus = document.activeElement;
        drawer.classList.add('open');
        drawer.setAttribute('aria-hidden', 'false');
        if (ham) { ham.classList.add('active'); ham.setAttribute('aria-expanded', 'true'); }
        document.body.style.overflow = 'hidden';
        var first = focusables()[0];
        if (first) setTimeout(function () { first.focus(); }, 50);
    }

    function closeDrawer() {
        if (!drawer) return;
        drawer.classList.remove('open');
        drawer.setAttribute('aria-hidden', 'true');
        if (ham) { ham.classList.remove('active'); ham.setAttribute('aria-expanded', 'false'); }
        document.body.style.overflow = '';
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    if (ham)      ham.addEventListener('click', openDrawer);
    if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
    if (backdrop) backdrop.addEventListener('click', closeDrawer);

    document.addEventListener('keydown', function (e) {
        if (!drawer || !drawer.classList.contains('open')) return;
        if (e.key === 'Escape') { e.preventDefault(); closeDrawer(); return; }
        if (e.key === 'Tab') {
            var list = focusables();
            if (!list.length) return;
            var first = list[0], last = list[list.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
    });

    if (drawer) {
        $$('a, .btn', drawer).forEach(function (el) {
            el.addEventListener('click', function () {
                // Закрываем только для in-page ссылок и кнопок выхода — не для якорей
                if (el.tagName === 'A') closeDrawer();
            });
        });
    }

    /* ─── 2. Theme toggle ────────────────────────────────────────────────── */
    var themeBtn  = $('#themeToggle');
    var themeIcon = $('#themeIcon');

    function updateIcon() {
        if (!themeIcon) return;
        var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        themeIcon.className = isDark ? 'fi fi-rr-sun' : 'fi fi-rr-moon-stars';
    }
    updateIcon();

    if (themeBtn) {
        themeBtn.addEventListener('click', function () {
            var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            if (isDark) {
                document.documentElement.removeAttribute('data-theme');
                try { localStorage.setItem('theme', 'light'); } catch (_) {}
            } else {
                document.documentElement.setAttribute('data-theme', 'dark');
                try { localStorage.setItem('theme', 'dark'); } catch (_) {}
            }
            updateIcon();
        });
    }

    /* ─── 3. Dropdown «Сервисы» (touch-friendly) ─────────────────────────── */
    $$('.nav-dropdown').forEach(function (wrap) {
        var trigger = wrap.querySelector('.nav-dropdown-trigger');
        var menu    = wrap.querySelector('.nav-dropdown-content');
        if (!trigger || !menu) return;

        function open()  { wrap.classList.add('open');    trigger.setAttribute('aria-expanded', 'true');  }
        function close() { wrap.classList.remove('open'); trigger.setAttribute('aria-expanded', 'false'); }

        trigger.addEventListener('click', function (e) {
            e.preventDefault();
            wrap.classList.contains('open') ? close() : open();
        });
        document.addEventListener('click', function (e) {
            if (!wrap.contains(e.target)) close();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') close();
        });
    });

    /* ─── 4. Lazy-loading images (нативный + IO fallback) ────────────────── */
    $$('img[data-src]').forEach(function (img) {
        if ('loading' in HTMLImageElement.prototype) {
            img.src = img.getAttribute('data-src');
            img.loading = 'lazy';
        } else if ('IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries, ob) {
                entries.forEach(function (en) {
                    if (en.isIntersecting) {
                        en.target.src = en.target.getAttribute('data-src');
                        ob.unobserve(en.target);
                    }
                });
            });
            io.observe(img);
        } else {
            img.src = img.getAttribute('data-src');
        }
    });

    /* ─── 5. Auto-dismiss flash messages через 6s ────────────────────────── */
    $$('.msg.ok, .msg.info').forEach(function (m) {
        setTimeout(function () {
            m.style.transition = 'opacity .4s, transform .4s';
            m.style.opacity = '0';
            m.style.transform = 'translateY(-8px)';
            setTimeout(function () { m.remove(); }, 450);
        }, 6000);
    });

    /* ─── 6. Last-seen ping ─────────────────────────────────────────────── */
    if (document.body.dataset.authenticated === '1' || $('a[href*="logout.php"]')) {
        setInterval(function () {
            fetch('/api_ping.php', { method: 'POST', credentials: 'same-origin' }).catch(function () {});
        }, 120000);
    }

    /* ─── 7. Внешние ссылки → rel noopener ───────────────────────────────── */
    $$('a[target="_blank"]').forEach(function (a) {
        var rel = (a.getAttribute('rel') || '').split(/\s+/);
        if (rel.indexOf('noopener') === -1) rel.push('noopener');
        if (rel.indexOf('noreferrer') === -1) rel.push('noreferrer');
        a.setAttribute('rel', rel.filter(Boolean).join(' '));
    });

    /* ─── 8. Глобальный Toast API ────────────────────────────────────────── */
    function ensureToastContainer() {
        var c = document.getElementById('toast-container');
        if (!c) {
            c = document.createElement('div');
            c.id = 'toast-container';
            c.className = 'toast-container';
            c.setAttribute('role', 'status');
            c.setAttribute('aria-live', 'polite');
            document.body.appendChild(c);
        }
        return c;
    }

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
        });
    }

    /**
     * window.toast(message, options?)
     * options = { type: 'success'|'error'|'info'|'warning', duration: 4000 }
     */
    window.toast = function (message, options) {
        options = options || {};
        var type = options.type || 'info';
        var dur  = options.duration || 4000;

        var el = document.createElement('div');
        el.className = 'toast toast-' + type;
        el.innerHTML = escapeHtml(message);

        // Цвет линейки по типу
        var borders = { success: '#10b981', error: '#ef4444', warning: '#f59e0b', info: 'var(--primary)' };
        el.style.borderLeftColor = borders[type] || borders.info;

        ensureToastContainer().appendChild(el);

        setTimeout(function () {
            el.style.transition = 'opacity .4s, transform .4s';
            el.style.opacity = '0';
            el.style.transform = 'translateX(40px)';
            setTimeout(function () { el.remove(); }, 450);
        }, dur);
    };

    /* ─── 9. Кнопки [data-copy] ──────────────────────────────────────────── */
    $$('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var text = btn.dataset.copy || btn.getAttribute('href') || '';
            if (!text) return;
            (navigator.clipboard
                ? navigator.clipboard.writeText(text)
                : Promise.reject()
            ).then(function () {
                window.toast('Скопировано', { type: 'success', duration: 2000 });
            }).catch(function () {
                window.toast('Не удалось скопировать', { type: 'error' });
            });
        });
    });

    /* ─── 10. Подтверждение через [data-confirm] ─────────────────────────── */
    $$('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(el.dataset.confirm || 'Вы уверены?')) {
                e.preventDefault();
                e.stopPropagation();
            }
        });
    });

    /* ─── 11. Global search Ctrl+K ───────────────────────────────────────── */
    var searchModal = null;
    var searchAbort = null;
    var searchTimer = null;
    var searchIndex = 0;

    function buildSearchModal() {
        if (searchModal) return searchModal;
        searchModal = document.createElement('div');
        searchModal.className = 'search-overlay';
        searchModal.innerHTML =
            '<div class="search-modal" role="dialog" aria-modal="true" aria-label="Поиск по сайту">' +
                '<div class="search-input-wrap">' +
                    '<i class="fi fi-rr-search" aria-hidden="true"></i>' +
                    '<input type="search" class="search-input" placeholder="Найти студентов, проекты, задания…" autocomplete="off" spellcheck="false">' +
                    '<kbd>Esc</kbd>' +
                '</div>' +
                '<div class="search-results" role="listbox"></div>' +
                '<div class="search-hint">' +
                    '<span><kbd>↑</kbd><kbd>↓</kbd> навигация</span>' +
                    '<span><kbd>↵</kbd> открыть</span>' +
                    '<span><kbd>Esc</kbd> закрыть</span>' +
                '</div>' +
            '</div>';
        document.body.appendChild(searchModal);

        var input  = searchModal.querySelector('.search-input');
        var resBox = searchModal.querySelector('.search-results');

        input.addEventListener('input', function () {
            var q = input.value.trim();
            if (searchTimer) clearTimeout(searchTimer);
            if (q.length < 2) { resBox.innerHTML = '<div class="search-empty">Введите минимум 2 символа</div>'; return; }
            resBox.innerHTML = '<div class="search-empty">Ищу…</div>';
            searchTimer = setTimeout(function () { fetchResults(q, resBox); }, 200);
        });

        input.addEventListener('keydown', function (e) {
            var items = resBox.querySelectorAll('.search-item');
            if (!items.length) return;
            if (e.key === 'ArrowDown') { e.preventDefault(); searchIndex = Math.min(searchIndex + 1, items.length - 1); highlight(items); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); searchIndex = Math.max(searchIndex - 1, 0); highlight(items); }
            else if (e.key === 'Enter')   { e.preventDefault(); var a = items[searchIndex]; if (a) window.location.href = a.dataset.url; }
        });

        searchModal.addEventListener('click', function (e) {
            if (e.target === searchModal) closeSearch();
        });

        return searchModal;
    }

    function highlight(items) {
        items.forEach(function (it, i) { it.classList.toggle('active', i === searchIndex); });
        var active = items[searchIndex];
        if (active && active.scrollIntoView) active.scrollIntoView({ block: 'nearest' });
    }

    function fetchResults(q, resBox) {
        if (searchAbort) searchAbort.abort();
        searchAbort = new AbortController();

        fetch('/api/search.php?q=' + encodeURIComponent(q), {
            credentials: 'same-origin',
            signal: searchAbort.signal,
        })
            .then(function (r) { return r.ok ? r.json() : Promise.reject(r.status); })
            .then(function (data) {
                var items = data.results || [];
                if (!items.length) {
                    resBox.innerHTML = '<div class="search-empty">Ничего не найдено по запросу «' + escapeHtml(q) + '»</div>';
                    return;
                }
                searchIndex = 0;
                resBox.innerHTML = items.map(function (it, idx) {
                    var avatar = it.avatar
                        ? '<img src="' + escapeHtml(it.avatar) + '" alt="">'
                        : '<span class="search-item-icon">' + (it.icon || '🔍') + '</span>';
                    var meta = it.meta ? '<div class="search-item-meta">' + escapeHtml(it.meta) + '</div>' : '';
                    return (
                        '<a href="' + escapeHtml(it.url) + '" class="search-item' + (idx === 0 ? ' active' : '') + '" data-url="' + escapeHtml(it.url) + '" role="option">' +
                            avatar +
                            '<div class="search-item-body"><div class="search-item-title">' + escapeHtml(it.title) + '</div>' + meta + '</div>' +
                            '<span class="search-item-type">' + escapeHtml(it.type) + '</span>' +
                        '</a>'
                    );
                }).join('');
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') return;
                resBox.innerHTML = '<div class="search-empty">Ошибка поиска. Попробуйте позже.</div>';
            });
    }

    function openSearch() {
        buildSearchModal();
        searchModal.classList.add('open');
        document.body.style.overflow = 'hidden';
        var input = searchModal.querySelector('.search-input');
        setTimeout(function () { input.focus(); }, 30);
    }
    function closeSearch() {
        if (!searchModal) return;
        searchModal.classList.remove('open');
        document.body.style.overflow = '';
        searchModal.querySelector('.search-input').value = '';
        searchModal.querySelector('.search-results').innerHTML = '';
    }

    // Global hotkey
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            openSearch();
        } else if (e.key === 'Escape' && searchModal && searchModal.classList.contains('open')) {
            closeSearch();
        } else if (e.key === '/' && document.activeElement === document.body) {
            e.preventDefault();
            openSearch();
        }
    });

    // Search trigger buttons
    $$('[data-search-trigger]').forEach(function (el) {
        el.addEventListener('click', function (e) { e.preventDefault(); openSearch(); });
    });

    /* ─── 12. Service Worker registration ────────────────────────────────── */
    if ('serviceWorker' in navigator && window.location.protocol === 'https:') {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function (e) {
                console.warn('[OkuSpace] SW failed:', e);
            });
        });
    }

})();
