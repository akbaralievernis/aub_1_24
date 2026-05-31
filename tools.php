<?php
require_once 'bootstrap.php';
include 'includes/header.php';
?>

<style>
.tools-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 24px;
    margin-bottom: 40px;
}
.tool-card {
    background: rgba(255,255,255,0.78);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,0.5);
    border-radius: 22px;
    padding: 28px;
    transition: all 0.3s;
}
.tool-card:hover {
    box-shadow: 0 12px 40px rgba(0,0,0,0.08);
    transform: translateY(-2px);
}
.tool-head {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 20px;
}
.tool-icon {
    width: 52px; height: 52px;
    border-radius: 16px;
    display: flex; align-items: center; justify-content: center;
    font-size: 24px; flex-shrink: 0;
}
.tool-title  { font-size: 17px; font-weight: 700; margin-bottom: 2px; }
.tool-desc   { font-size: 13px; color: var(--text-muted); }
.tool-card textarea,
.tool-card input[type=text],
.tool-card input[type=number] {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid rgba(0,0,0,0.08);
    border-radius: 12px;
    font-size: 14px;
    font-family: inherit;
    resize: vertical;
    background: rgba(0,0,0,0.02);
    transition: border 0.2s;
    box-sizing: border-box;
}
.tool-card textarea:focus,
.tool-card input:focus {
    outline: none;
    border-color: rgba(229,9,20,0.3);
    background: white;
}
.tool-output {
    background: #0f172a;
    color: #e2e8f0;
    border-radius: 12px;
    padding: 14px 16px;
    font-family: monospace;
    font-size: 13px;
    min-height: 48px;
    word-break: break-all;
    margin-top: 12px;
    white-space: pre-wrap;
}
.tool-btns {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-top: 12px;
}
.tool-stat-row {
    display: flex;
    gap: 16px;
    flex-wrap: wrap;
    margin-top: 12px;
}
.tool-stat {
    background: rgba(0,0,0,0.04);
    border-radius: 10px;
    padding: 6px 14px;
    font-size: 13px;
}
.tool-stat b { color: var(--primary); }
/* Pomodoro */
.pomodoro-display {
    font-size: 56px;
    font-weight: 900;
    text-align: center;
    font-family: monospace;
    color: var(--text-main);
    padding: 20px 0;
    letter-spacing: 2px;
}
.pomodoro-label {
    text-align: center;
    font-size: 13px;
    color: var(--text-muted);
    margin-bottom: 16px;
}
/* Color Picker result */
.color-swatch {
    height: 64px;
    border-radius: 12px;
    margin-top: 12px;
    border: 1px solid rgba(0,0,0,0.08);
    transition: background 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 600;
    color: white;
    text-shadow: 0 1px 3px rgba(0,0,0,0.4);
}
</style>

<div class="section-header">
    <div>
        <h2 class="section-title">🔧 Инструменты студента</h2>
        <p style="color:var(--text-muted);margin-top:8px;">Полезные утилиты для учёбы и работы</p>
    </div>
</div>

<div class="tools-grid">

    <!-- 1. Word Counter -->
    <div class="tool-card">
        <div class="tool-head">
            <div class="tool-icon" style="background:rgba(229,9,20,0.1);">📊</div>
            <div>
                <div class="tool-title">Счётчик слов и символов</div>
                <div class="tool-desc">Для рефератов, курсовых и эссе</div>
            </div>
        </div>
        <textarea id="wc-input" rows="5" placeholder="Вставьте или напишите текст здесь..."></textarea>
        <div class="tool-stat-row">
            <span class="tool-stat">Символов: <b id="wc-chars">0</b></span>
            <span class="tool-stat">Слов: <b id="wc-words">0</b></span>
            <span class="tool-stat">Без пробелов: <b id="wc-nospace">0</b></span>
            <span class="tool-stat">Абзацев: <b id="wc-para">0</b></span>
        </div>
        <script>
        document.getElementById('wc-input').addEventListener('input', function() {
            var t = this.value;
            document.getElementById('wc-chars').textContent   = t.length;
            document.getElementById('wc-nospace').textContent = t.replace(/\s+/g,'').length;
            document.getElementById('wc-words').textContent   = t.trim() ? t.trim().split(/\s+/).length : 0;
            document.getElementById('wc-para').textContent    = t.trim() ? t.split(/\n+/).filter(function(l){return l.trim();}).length : 0;
        });
        </script>
    </div>

    <!-- 2. Case Converter -->
    <div class="tool-card">
        <div class="tool-head">
            <div class="tool-icon" style="background:rgba(59,130,246,0.1);">🔠</div>
            <div>
                <div class="tool-title">Изменение регистра</div>
                <div class="tool-desc">ВЕРХНИЙ, нижний, С Заглавной</div>
            </div>
        </div>
        <textarea id="case-input" rows="4" placeholder="Введите текст..."></textarea>
        <div class="tool-btns">
            <button class="btn btn-small" onclick="chCase('upper')">ВЕРХНИЙ</button>
            <button class="btn btn-small btn-outline" onclick="chCase('lower')">нижний</button>
            <button class="btn btn-small btn-outline" onclick="chCase('cap')">С Заглавной</button>
            <button class="btn btn-small btn-outline" onclick="chCase('sentence')">Как предложение</button>
        </div>
        <script>
        function chCase(mode) {
            var t = document.getElementById('case-input');
            if (mode === 'upper') t.value = t.value.toUpperCase();
            if (mode === 'lower') t.value = t.value.toLowerCase();
            if (mode === 'cap')   t.value = t.value.toLowerCase().replace(/(?:^|\s)\S/g, function(a){return a.toUpperCase();});
            if (mode === 'sentence') t.value = t.value.charAt(0).toUpperCase() + t.value.slice(1).toLowerCase();
        }
        </script>
    </div>

    <!-- 3. Password Generator -->
    <div class="tool-card">
        <div class="tool-head">
            <div class="tool-icon" style="background:rgba(16,185,129,0.1);">🔐</div>
            <div>
                <div class="tool-title">Генератор паролей</div>
                <div class="tool-desc">Создайте надёжный пароль</div>
            </div>
        </div>
        <div style="display:flex;gap:10px;align-items:center;margin-bottom:12px;flex-wrap:wrap;">
            <label style="font-size:13px;font-weight:600;">Длина:</label>
            <input type="number" id="pwd-len" value="16" min="8" max="64" style="width:80px;">
            <label style="font-size:12px;display:flex;align-items:center;gap:6px;">
                <input type="checkbox" id="pwd-sym" checked> Символы (!@#)
            </label>
            <label style="font-size:12px;display:flex;align-items:center;gap:6px;">
                <input type="checkbox" id="pwd-num" checked> Цифры
            </label>
        </div>
        <button class="btn" onclick="genPwd()" style="width:100%;">🔑 Сгенерировать</button>
        <div class="tool-output" id="pwd-res" style="text-align:center;font-size:18px;cursor:pointer;" onclick="copyText('pwd-res')" title="Нажмите чтобы скопировать">—</div>
        <div id="pwd-copied" style="text-align:center;color:#10b981;font-size:13px;height:18px;margin-top:4px;"></div>
        <script>
        function genPwd() {
            var letters = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ";
            var nums    = "0123456789";
            var syms    = "!@#$%^&*()_+-=[]{}|;:,.<>?";
            var chars   = letters;
            if (document.getElementById('pwd-num').checked) chars += nums;
            if (document.getElementById('pwd-sym').checked) chars += syms;
            var len = Math.max(8, Math.min(64, parseInt(document.getElementById('pwd-len').value) || 16));
            var pwd = "";
            for (var i = 0; i < len; i++) pwd += chars.charAt(Math.floor(Math.random() * chars.length));
            document.getElementById('pwd-res').textContent = pwd;
        }
        function copyText(id) {
            var text = document.getElementById(id).textContent;
            navigator.clipboard.writeText(text).then(function() {
                document.getElementById('pwd-copied').textContent = '✅ Скопировано!';
                setTimeout(function(){ document.getElementById('pwd-copied').textContent = ''; }, 2000);
            });
        }
        </script>
    </div>

    <!-- 4. Pomodoro Timer -->
    <div class="tool-card">
        <div class="tool-head">
            <div class="tool-icon" style="background:rgba(245,158,11,0.1);">🍅</div>
            <div>
                <div class="tool-title">Таймер Помодоро</div>
                <div class="tool-desc">25 мин работы, 5 мин отдыха</div>
            </div>
        </div>
        <div class="pomodoro-display" id="pom-display">25:00</div>
        <div class="pomodoro-label" id="pom-label">🎯 Сессия работы #1</div>
        <div class="tool-btns" style="justify-content:center;">
            <button class="btn" id="pom-btn" onclick="pomToggle()">▶ Старт</button>
            <button class="btn btn-outline" onclick="pomReset()">↩ Сброс</button>
        </div>
        <div style="display:flex;gap:12px;justify-content:center;margin-top:16px;font-size:13px;color:var(--text-muted);">
            <span>🍅 Сессий: <b id="pom-count">0</b></span>
        </div>
        <script>
        var pomRunning = false, pomTimer = null, pomSecs = 25*60, pomWork = true, pomCount = 0;
        function pomTick() {
            pomSecs--;
            if (pomSecs <= 0) {
                pomRunning = false;
                clearInterval(pomTimer);
                pomWork = !pomWork;
                if (pomWork) pomCount++;
                pomSecs = pomWork ? 25*60 : 5*60;
                document.getElementById('pom-count').textContent = pomCount;
                document.getElementById('pom-btn').textContent = '▶ Старт';
                try { new Audio('data:audio/wav;base64,').play(); } catch(e){}
            }
            var m = Math.floor(pomSecs/60), s = pomSecs%60;
            document.getElementById('pom-display').textContent = (m<10?'0':'')+m+':'+(s<10?'0':'')+s;
            document.getElementById('pom-label').textContent = pomWork ? '🎯 Сессия работы #'+(pomCount+1) : '☕ Перерыв';
        }
        function pomToggle() {
            if (pomRunning) {
                clearInterval(pomTimer); pomRunning = false;
                document.getElementById('pom-btn').textContent = '▶ Продолжить';
            } else {
                pomTimer = setInterval(pomTick, 1000); pomRunning = true;
                document.getElementById('pom-btn').textContent = '⏸ Пауза';
            }
        }
        function pomReset() {
            clearInterval(pomTimer); pomRunning = false; pomWork = true; pomSecs = 25*60;
            document.getElementById('pom-display').textContent = '25:00';
            document.getElementById('pom-label').textContent = '🎯 Сессия работы #1';
            document.getElementById('pom-btn').textContent = '▶ Старт';
        }
        </script>
    </div>

    <!-- 5. JSON Formatter -->
    <div class="tool-card">
        <div class="tool-head">
            <div class="tool-icon" style="background:rgba(139,92,246,0.1);">📋</div>
            <div>
                <div class="tool-title">Форматирование JSON</div>
                <div class="tool-desc">Красивый вывод JSON-данных</div>
            </div>
        </div>
        <textarea id="json-in" rows="5" placeholder='{"name":"Мерлан","group":"АУБ-1-24"}'></textarea>
        <div class="tool-btns">
            <button class="btn btn-small" onclick="fmtJson()">✨ Форматировать</button>
            <button class="btn btn-small btn-outline" onclick="minJson()">📦 Минифицировать</button>
        </div>
        <pre class="tool-output" id="json-out" style="overflow:auto;max-height:200px;"></pre>
        <script>
        function fmtJson() {
            try {
                var r = JSON.stringify(JSON.parse(document.getElementById('json-in').value), null, 2);
                document.getElementById('json-out').textContent = r;
            } catch(e) { document.getElementById('json-out').textContent = '❌ Ошибка: ' + e.message; }
        }
        function minJson() {
            try {
                var r = JSON.stringify(JSON.parse(document.getElementById('json-in').value));
                document.getElementById('json-out').textContent = r;
            } catch(e) { document.getElementById('json-out').textContent = '❌ Ошибка: ' + e.message; }
        }
        </script>
    </div>

    <!-- 6. Color Picker -->
    <div class="tool-card">
        <div class="tool-head">
            <div class="tool-icon" style="background:rgba(236,72,153,0.1);">🎨</div>
            <div>
                <div class="tool-title">Цветовой инструмент</div>
                <div class="tool-desc">HEX, RGB конвертер</div>
            </div>
        </div>
        <div style="display:flex;gap:12px;align-items:center;margin-bottom:12px;">
            <input type="color" id="clr-pick" value="#e50914" style="width:64px;height:48px;border-radius:12px;border:none;cursor:pointer;padding:0;">
            <input type="text" id="clr-hex" value="#e50914" placeholder="#FF0000" style="flex:1;">
        </div>
        <div class="color-swatch" id="clr-swatch" style="background:#e50914;">#e50914 · rgb(229, 9, 20)</div>
        <div class="tool-btns" style="margin-top:8px;">
            <button class="btn btn-small btn-outline" onclick="copyClr()">📋 Скопировать HEX</button>
        </div>
        <script>
        var cp = document.getElementById('clr-pick');
        var ch = document.getElementById('clr-hex');
        function updClr(hex) {
            var r = parseInt(hex.slice(1,3),16), g = parseInt(hex.slice(3,5),16), b = parseInt(hex.slice(5,7),16);
            var sw = document.getElementById('clr-swatch');
            sw.style.background = hex;
            sw.textContent = hex + ' · rgb(' + r + ', ' + g + ', ' + b + ')';
            var bright = (r*299+g*587+b*114)/1000;
            sw.style.color = bright > 128 ? '#333' : '#fff';
        }
        cp.addEventListener('input', function() { ch.value = this.value; updClr(this.value); });
        ch.addEventListener('input', function() {
            if (/^#[0-9a-f]{6}$/i.test(this.value)) { cp.value = this.value; updClr(this.value); }
        });
        function copyClr() { navigator.clipboard.writeText(ch.value); }
        </script>
    </div>

    <!-- 7. Base64 Encoder -->
    <div class="tool-card">
        <div class="tool-head">
            <div class="tool-icon" style="background:rgba(16,185,129,0.1);">🔁</div>
            <div>
                <div class="tool-title">Base64 Кодирование</div>
                <div class="tool-desc">Кодировать / декодировать текст</div>
            </div>
        </div>
        <textarea id="b64-in" rows="3" placeholder="Введите текст..."></textarea>
        <div class="tool-btns">
            <button class="btn btn-small" onclick="b64enc()">🔒 Кодировать</button>
            <button class="btn btn-small btn-outline" onclick="b64dec()">🔓 Декодировать</button>
        </div>
        <div class="tool-output" id="b64-out">—</div>
        <script>
        function b64enc() {
            try { document.getElementById('b64-out').textContent = btoa(unescape(encodeURIComponent(document.getElementById('b64-in').value))); }
            catch(e) { document.getElementById('b64-out').textContent = '❌ Ошибка: ' + e.message; }
        }
        function b64dec() {
            try { document.getElementById('b64-out').textContent = decodeURIComponent(escape(atob(document.getElementById('b64-in').value))); }
            catch(e) { document.getElementById('b64-out').textContent = '❌ Ошибка: ' + e.message; }
        }
        </script>
    </div>

    <!-- 8. Random Name Picker -->
    <div class="tool-card">
        <div class="tool-head">
            <div class="tool-icon" style="background:rgba(245,158,11,0.1);">🎲</div>
            <div>
                <div class="tool-title">Выбор случайного имени</div>
                <div class="tool-desc">Для жеребьёвки в группе</div>
            </div>
        </div>
        <textarea id="names-in" rows="4" placeholder="Введите имена, каждое с новой строки:&#10;Мерлан&#10;Айгюль&#10;Бектур"></textarea>
        <button class="btn" onclick="pickName()" style="width:100%;margin-top:12px;">🎲 Выбрать случайно</button>
        <div id="names-result" style="margin-top:16px;text-align:center;font-size:24px;font-weight:800;color:var(--primary);min-height:36px;"></div>
        <script>
        function pickName() {
            var lines = document.getElementById('names-in').value.split('\n').map(function(l){return l.trim();}).filter(function(l){return l;});
            if (!lines.length) { document.getElementById('names-result').textContent = 'Введите имена!'; return; }
            var pick = lines[Math.floor(Math.random() * lines.length)];
            var el = document.getElementById('names-result');
            el.style.transform = 'scale(0.8)';
            el.textContent = '🎉 ' + pick + '!';
            setTimeout(function(){ el.style.transform = 'scale(1)'; el.style.transition = 'transform 0.3s'; }, 50);
        }
        </script>
    </div>

</div>

<?php include 'includes/footer.php'; ?>
