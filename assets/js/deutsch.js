/*!
 * OkuSpace · DeutschBlitz client logic
 *  - Фильтрация по уровню/теме/поиску
 *  - Модальный видео-плеер с навигацией
 *  - Прогресс в localStorage (выучено + избранное)
 *  - Toast-обратная связь
 */
(function () {
    'use strict';

    const STORAGE_KEY_DONE = 'dh_done_v1';
    const STORAGE_KEY_FAV  = 'dh_fav_v1';

    const lessons = window.DH_LESSONS || [];

    // ─── Storage helpers ──────────────────────────────────────────────
    function loadSet(key) {
        try { return new Set(JSON.parse(localStorage.getItem(key) || '[]')); }
        catch (_) { return new Set(); }
    }
    function saveSet(key, set) {
        try { localStorage.setItem(key, JSON.stringify([...set])); }
        catch (_) {}
    }

    const done = loadSet(STORAGE_KEY_DONE);
    const fav  = loadSet(STORAGE_KEY_FAV);

    // ─── DOM refs ─────────────────────────────────────────────────────
    const $  = (s, ctx) => (ctx || document).querySelector(s);
    const $$ = (s, ctx) => [...(ctx || document).querySelectorAll(s)];

    const grid          = $('#dhGrid');
    const emptyState    = $('#dhEmpty');
    const searchInput   = $('#dhSearch');
    const progressWrap  = $('#dhProgressWrap');
    const progressFill  = $('#dhProgressFill');
    const progressText  = $('#dhProgressText');

    const modal         = $('#dhModal');
    const modalClose    = $('#dhModalClose');
    const modalBackdrop = $('.dh-modal-backdrop', modal);
    const player        = $('#dhPlayer');
    const modalTitle    = $('#dhModalTitle');
    const modalRu       = $('#dhModalRu');
    const modalTr       = $('#dhModalTr');
    const modalNote     = $('#dhModalNote');
    const modalLevel    = $('#dhModalLevel');
    const modalTopic    = $('#dhModalTopic');
    const modalDoneBtn  = $('#dhModalDone');
    const modalRepeatBtn= $('#dhModalRepeat');
    const modalNextBtn  = $('#dhModalNext');

    let currentLessonId = null;
    let currentFilter   = { level: 'all', topic: 'all', q: '' };

    // ─── Render: marks & badges ──────────────────────────────────────
    function refreshCards() {
        $$('.dh-card', grid).forEach(card => {
            const id = card.dataset.id;
            card.classList.toggle('is-done', done.has(id));
            card.classList.toggle('is-fav',  fav.has(id));

            const favBtn  = $('.dh-fav-toggle i', card);
            const doneBtn = $('.dh-done-toggle', card);
            if (favBtn)  favBtn.className = fav.has(id)  ? 'fi fi-sr-bookmark' : 'fi fi-rr-bookmark';
            if (doneBtn) doneBtn.innerHTML = done.has(id)
                ? '<i class="fi fi-sr-check"></i> Выучено ✓'
                : '<i class="fi fi-rr-check"></i> Выучено';
        });
    }

    function refreshProgress() {
        const total = lessons.length;
        const ok    = done.size;
        if (total === 0) return;
        progressWrap.hidden = false;
        progressFill.style.width = Math.round(ok / total * 100) + '%';
        progressText.textContent = `${ok} / ${total}`;
    }

    // ─── Filter ──────────────────────────────────────────────────────
    function applyFilter() {
        let visible = 0;
        $$('.dh-card', grid).forEach(card => {
            const lvl   = card.dataset.level;
            const topic = card.dataset.topic;
            const data  = card.dataset.search;
            const id    = card.dataset.id;

            const okLevel  = currentFilter.level === 'all' || currentFilter.level === lvl;
            const okTopic  = currentFilter.topic === 'all'
                          || (currentFilter.topic === '__fav' && fav.has(id))
                          || currentFilter.topic === topic;
            const okSearch = !currentFilter.q || data.includes(currentFilter.q);

            const show = okLevel && okTopic && okSearch;
            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        emptyState.hidden = visible > 0;
    }

    // ─── Chips ───────────────────────────────────────────────────────
    $$('.dh-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            $$('.dh-chip').forEach(c => { c.classList.remove('active'); c.setAttribute('aria-selected', 'false'); });
            chip.classList.add('active');
            chip.setAttribute('aria-selected', 'true');
            currentFilter.level = chip.dataset.level;
            applyFilter();
        });
    });
    $$('.dh-tag').forEach(tag => {
        tag.addEventListener('click', () => {
            $$('.dh-tag').forEach(t => t.classList.remove('active'));
            tag.classList.add('active');
            currentFilter.topic = tag.dataset.topic;
            applyFilter();
        });
    });

    // ─── Search ──────────────────────────────────────────────────────
    let searchTimer;
    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            currentFilter.q = searchInput.value.trim().toLowerCase();
            applyFilter();
        }, 120);
    });

    // ─── Card interactions ───────────────────────────────────────────
    grid.addEventListener('click', e => {
        const card = e.target.closest('.dh-card');
        if (!card) return;
        const id = card.dataset.id;

        // Избранное
        if (e.target.closest('.dh-fav-toggle')) {
            e.stopPropagation();
            fav.has(id) ? fav.delete(id) : fav.add(id);
            saveSet(STORAGE_KEY_FAV, fav);
            refreshCards();
            window.toast && window.toast(fav.has(id) ? '★ В избранном' : 'Удалено из избранного', { type: 'info', duration: 1500 });
            return;
        }

        // Отметка «выучено»
        if (e.target.closest('.dh-done-toggle')) {
            e.stopPropagation();
            done.has(id) ? done.delete(id) : done.add(id);
            saveSet(STORAGE_KEY_DONE, done);
            refreshCards();
            refreshProgress();
            window.toast && window.toast(done.has(id) ? '✓ Выучено!' : 'Снято', { type: done.has(id) ? 'success' : 'info', duration: 1500 });
            return;
        }

        // Любой другой клик по карточке → открыть плеер
        if (e.target.closest('.dh-play-btn') || e.target.closest('.dh-watch-btn') || e.target.closest('.dh-card-thumb')) {
            openModal(id);
        }
    });

    // ─── Modal ───────────────────────────────────────────────────────
    function openModal(id) {
        const lesson = lessons.find(l => l.id === id);
        if (!lesson) return;
        currentLessonId = id;

        modalTitle.textContent  = lesson.de;
        modalRu.textContent     = lesson.ru;
        modalTr.textContent     = lesson.translit ? '[' + lesson.translit + ']' : '';
        modalNote.textContent   = lesson.note || '';
        modalLevel.textContent  = lesson.level || '';
        modalLevel.className    = 'dh-level-badge dh-lv-' + (lesson.level || '').toLowerCase();
        modalTopic.textContent  = lesson.topic || '';

        player.src = lesson.path;
        player.load();

        modal.hidden = false;
        document.body.style.overflow = 'hidden';

        setTimeout(() => {
            player.play().catch(() => {});
            modalClose.focus();
        }, 100);
    }

    function closeModal() {
        modal.hidden = true;
        player.pause();
        player.removeAttribute('src');
        player.load();
        document.body.style.overflow = '';
        currentLessonId = null;
    }

    modalClose.addEventListener('click', closeModal);
    modalBackdrop.addEventListener('click', closeModal);
    document.addEventListener('keydown', e => {
        if (!modal.hidden && e.key === 'Escape') closeModal();
        if (!modal.hidden && (e.key === 'ArrowRight' || e.key === 'n')) gotoNext();
    });

    modalRepeatBtn.addEventListener('click', () => {
        player.currentTime = 0;
        player.play().catch(() => {});
    });

    modalDoneBtn.addEventListener('click', () => {
        if (!currentLessonId) return;
        done.add(currentLessonId);
        saveSet(STORAGE_KEY_DONE, done);
        refreshCards();
        refreshProgress();
        window.toast && window.toast('✓ Выучено — переходим к следующему', { type: 'success' });
        gotoNext();
    });

    function gotoNext() {
        const idx = lessons.findIndex(l => l.id === currentLessonId);
        const next = lessons[(idx + 1) % lessons.length];
        if (next) openModal(next.id);
    }
    modalNextBtn.addEventListener('click', gotoNext);

    // ─── Random lesson ───────────────────────────────────────────────
    $('#randomLessonBtn').addEventListener('click', () => {
        if (lessons.length === 0) return;
        const visible = lessons.filter(l => !done.has(l.id));
        const pool    = visible.length ? visible : lessons;
        const random  = pool[Math.floor(Math.random() * pool.length)];
        openModal(random.id);
    });

    // ─── Dictionary toggle ───────────────────────────────────────────
    const dictToggle = $('#dictToggle');
    if (dictToggle) {
        let hidden = true;
        const dictGrid = $('#dictGrid');
        dictGrid.classList.add('dh-dict-hidden');
        dictToggle.addEventListener('click', () => {
            hidden = !hidden;
            dictGrid.classList.toggle('dh-dict-hidden', hidden);
            dictToggle.innerHTML = hidden
                ? '<i class="fi fi-rr-eye"></i> Показать переводы'
                : '<i class="fi fi-rr-eye-crossed"></i> Скрыть переводы';
        });
    }

    // ─── Init ────────────────────────────────────────────────────────
    refreshCards();
    refreshProgress();
})();
