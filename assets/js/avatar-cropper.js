/*!
 * OkuSpace · мини-кроппер аватара (без зависимостей)
 *  - Открывается при выборе файла в <input type="file" data-avatar-cropper>
 *  - Квадратная область кадрирования с drag и pinch-zoom
 *  - На выходе — Blob 512×512 webp/jpeg, кладётся обратно в input через DataTransfer
 *
 * Использование:
 *   <input type="file" name="avatar" accept="image/*" data-avatar-cropper>
 */
(function () {
    'use strict';

    var inputs = document.querySelectorAll('input[data-avatar-cropper]');
    if (!inputs.length) return;

    inputs.forEach(function (input) {
        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (!file || !file.type.startsWith('image/')) return;
            openCropper(file, input);
        });
    });

    function openCropper(file, originalInput) {
        var reader = new FileReader();
        reader.onload = function (e) {
            var img = new Image();
            img.onload = function () { showModal(img, originalInput); };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    }

    function showModal(img, originalInput) {
        // ── overlay ──────────────────────────────────────────────────────
        var overlay = document.createElement('div');
        overlay.className = 'av-overlay';
        overlay.innerHTML =
            '<div class="av-modal" role="dialog" aria-modal="true" aria-label="Обрезка аватара">' +
                '<div class="av-head">' +
                    '<h3>Обрезка аватара</h3>' +
                    '<button class="av-close" type="button" aria-label="Закрыть">✕</button>' +
                '</div>' +
                '<div class="av-canvas-wrap">' +
                    '<canvas class="av-canvas"></canvas>' +
                    '<div class="av-mask"></div>' +
                '</div>' +
                '<div class="av-controls">' +
                    '<label class="av-zoom-label">Масштаб</label>' +
                    '<input class="av-zoom" type="range" min="1" max="3" step="0.01" value="1" aria-label="Масштаб">' +
                '</div>' +
                '<div class="av-actions">' +
                    '<button class="btn btn-ghost" type="button" data-action="cancel">Отмена</button>' +
                    '<button class="btn" type="button" data-action="save">Сохранить</button>' +
                '</div>' +
            '</div>';
        document.body.appendChild(overlay);
        document.body.style.overflow = 'hidden';

        var canvas = overlay.querySelector('.av-canvas');
        var ctx    = canvas.getContext('2d');
        var size   = Math.min(400, window.innerWidth - 60);
        canvas.width  = size;
        canvas.height = size;

        // ── состояние ────────────────────────────────────────────────────
        var state = {
            scale: 1,
            tx: 0,
            ty: 0,
            dragging: false,
            startX: 0,
            startY: 0,
            startTx: 0,
            startTy: 0,
        };

        // подгоняем картинку, чтобы покрыть canvas (cover)
        var ratio = Math.max(canvas.width / img.naturalWidth, canvas.height / img.naturalHeight);
        var baseW = img.naturalWidth  * ratio;
        var baseH = img.naturalHeight * ratio;

        function draw() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            var w = baseW * state.scale;
            var h = baseH * state.scale;
            var x = (canvas.width  - w) / 2 + state.tx;
            var y = (canvas.height - h) / 2 + state.ty;
            ctx.drawImage(img, x, y, w, h);
        }
        draw();

        // ── события мыши/тача ────────────────────────────────────────────
        function pointerDown(e) {
            state.dragging = true;
            state.startX   = (e.touches ? e.touches[0].clientX : e.clientX);
            state.startY   = (e.touches ? e.touches[0].clientY : e.clientY);
            state.startTx  = state.tx;
            state.startTy  = state.ty;
        }
        function pointerMove(e) {
            if (!state.dragging) return;
            var x = (e.touches ? e.touches[0].clientX : e.clientX);
            var y = (e.touches ? e.touches[0].clientY : e.clientY);
            state.tx = state.startTx + (x - state.startX);
            state.ty = state.startTy + (y - state.startY);
            draw();
            if (e.cancelable) e.preventDefault();
        }
        function pointerUp() { state.dragging = false; }

        canvas.addEventListener('mousedown', pointerDown);
        canvas.addEventListener('mousemove', pointerMove);
        document.addEventListener('mouseup', pointerUp);
        canvas.addEventListener('touchstart', pointerDown, { passive: true });
        canvas.addEventListener('touchmove',  pointerMove, { passive: false });
        canvas.addEventListener('touchend',   pointerUp);

        // ── zoom ─────────────────────────────────────────────────────────
        overlay.querySelector('.av-zoom').addEventListener('input', function (e) {
            state.scale = parseFloat(e.target.value);
            draw();
        });

        // ── close/save ───────────────────────────────────────────────────
        function close() {
            document.body.removeChild(overlay);
            document.body.style.overflow = '';
        }
        overlay.querySelector('.av-close').addEventListener('click', close);
        overlay.querySelector('[data-action="cancel"]').addEventListener('click', function () {
            originalInput.value = ''; // сбрасываем — пользователь не подтвердил
            close();
        });

        overlay.querySelector('[data-action="save"]').addEventListener('click', function () {
            // финальный canvas 512×512
            var out = document.createElement('canvas');
            out.width = 512; out.height = 512;
            var octx = out.getContext('2d');
            var scaleOut = out.width / canvas.width;
            octx.drawImage(canvas, 0, 0, canvas.width, canvas.height, 0, 0, out.width * scaleOut, out.height * scaleOut);
            // Перерисуем напрямую с правильным разрешением
            octx.clearRect(0, 0, 512, 512);
            var ratio2 = Math.max(out.width / img.naturalWidth, out.height / img.naturalHeight);
            var w = img.naturalWidth  * ratio2 * state.scale;
            var h = img.naturalHeight * ratio2 * state.scale;
            var x = (out.width  - w) / 2 + state.tx * (out.width  / canvas.width);
            var y = (out.height - h) / 2 + state.ty * (out.height / canvas.height);
            octx.drawImage(img, x, y, w, h);

            out.toBlob(function (blob) {
                if (!blob) { close(); return; }
                // оборачиваем как File и кладём в input через DataTransfer
                try {
                    var f = new File([blob], 'avatar.webp', { type: blob.type });
                    var dt = new DataTransfer();
                    dt.items.add(f);
                    originalInput.files = dt.files;
                    if (window.toast) window.toast('Аватар готов — нажмите «Сохранить»', { type: 'success' });
                } catch (e) {
                    if (window.toast) window.toast('Не удалось обработать аватар', { type: 'error' });
                }
                close();
            }, 'image/webp', 0.9);
        });

        // Esc → cancel
        document.addEventListener('keydown', function escHandler(e) {
            if (e.key === 'Escape') { close(); document.removeEventListener('keydown', escHandler); }
        });
    }
})();
