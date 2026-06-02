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

        // Озвучить
        if (e.target.closest('.dh-speak-card')) {
            e.stopPropagation();
            const text = e.target.closest('.dh-speak-card').dataset.speak;
            speak(text);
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
        if (!lesson) {
            console.error('[deutsch] урок не найден:', id, 'lessons:', lessons);
            window.toast && window.toast('Ошибка: урок не найден', { type: 'error' });
            return;
        }
        console.debug('[deutsch] открываю урок', lesson);
        currentLessonId = id;

        // Заполняем элементы (с гарантией, что они есть)
        if (modalTitle) modalTitle.textContent = lesson.de || '—';
        if (modalRu)    modalRu.textContent    = lesson.ru || '';
        if (modalTr)    {
            modalTr.textContent = lesson.translit ? '[' + lesson.translit + ']' : '';
            modalTr.style.display = lesson.translit ? '' : 'none';
        }
        if (modalNote) {
            modalNote.textContent = lesson.note || '';
            modalNote.style.display = lesson.note ? '' : 'none';
        }
        if (modalLevel) {
            modalLevel.textContent = lesson.level || '';
            modalLevel.className   = 'dh-level-badge dh-lv-' + (lesson.level || '').toLowerCase();
            modalLevel.style.display = lesson.level ? '' : 'none';
        }
        if (modalTopic) {
            modalTopic.textContent = lesson.topic || '';
            modalTopic.style.display = lesson.topic ? '' : 'none';
        }

        // Видео
        if (player && lesson.path) {
            let videoSrc = lesson.path;
            if (videoSrc && !videoSrc.startsWith('/') && !videoSrc.startsWith('http')) {
                videoSrc = '/' + videoSrc;
            }
            player.src = videoSrc;
            player.load();

            // Если видео не загрузилось — подключаем фолбэк через Web Speech API
            player.onerror = () => {
                console.error('[deutsch] видео не загрузилось:', videoSrc);
                window.toast && window.toast('⚠️ Видео недоступно — используйте кнопку 🔊 ниже', { type: 'warn', duration: 3500 });
                showSpeechFallback(lesson);
            };
        } else {
            showSpeechFallback(lesson);
        }

        modal.hidden = false;
        document.body.style.overflow = 'hidden';

        setTimeout(() => {
            player && player.play && player.play().catch(() => {});
            modalClose && modalClose.focus();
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

    // ─── Web Speech API fallback (если видео не работает) ───────────
    function speak(text, lang = 'de-DE') {
        if (!('speechSynthesis' in window)) {
            window.toast && window.toast('Ваш браузер не поддерживает озвучку', { type: 'error' });
            return;
        }
        window.speechSynthesis.cancel();
        const utter = new SpeechSynthesisUtterance(text);
        utter.lang = lang;
        utter.rate = 0.85;
        window.speechSynthesis.speak(utter);
    }
    function showSpeechFallback(lesson) {
        // Не вставляем дубликаты
        if ($('.dh-speak-btn', modal)) return;
        const btn = document.createElement('button');
        btn.className = 'btn btn-secondary dh-speak-btn';
        btn.innerHTML = '<i class="fi fi-rr-volume"></i> Озвучить (TTS)';
        btn.addEventListener('click', () => speak(lesson.de));
        modalRepeatBtn.parentNode.insertBefore(btn, modalRepeatBtn);
    }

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
