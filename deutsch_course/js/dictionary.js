/**
 * DeutschBlitz - Dictionary & Quiz Logic
 */
let userSavedWords = [];

async function loadUserWords() {
    const data = await apiRequest(`${API_CONFIG.ENDPOINTS.USER_WORDS}?action=user_words&user_id=${API_CONFIG.USER_ID}`);
    if (data && data.words) {
        userSavedWords = data.words.map(w => ({
            word: w.word_text,
            translation: w.translation,
            pos: w.part_of_speech || '',
            date: new Date(w.created_at).toLocaleDateString('ru-RU')
        }));
        renderDictionary();
        updateDictionaryBadge();
    }
}

function renderDictionary() {
    const list = document.getElementById('dictionary-list');
    if (!list) return;
    list.innerHTML = userSavedWords.map((item, idx) => `
        <tr class="hover:bg-gray-900/40 transition">
            <td class="py-3 px-6 font-bold text-white flex items-center gap-2">
                <button onclick="speakWord('${item.word}')" class="text-gray-500 hover:text-pink-400"><i class="fa-solid fa-volume-low text-[10px]"></i></button>
                <span class="text-sm glow-text-pink">${item.word}</span>
            </td>
            <td class="py-3 px-6 text-gray-300 font-medium">${item.translation}</td>
            <td class="py-3 px-6 text-gray-500 text-[11px]"><span class="bg-purple-950/60 px-2 py-0.5 rounded border border-purple-900">${item.pos}</span></td>
            <td class="py-3 px-6 text-right">
                <button onclick="deleteWord(${idx})" class="text-gray-600 hover:text-red-400 p-1"><i class="fa-solid fa-trash-can text-xs"></i></button>
            </td>
        </tr>
    `).join("") || '<tr><td colspan="4" class="py-8 text-center text-gray-600 italic">Слова не найдены</td></tr>';
}

function updateDictionaryBadge() {
    const badge = document.getElementById('dict-badge');
    if (badge) badge.innerText = userSavedWords.length;
}

async function addTooltipWordToDict() {
    if (!currentTooltipWordData) return;
    const res = await apiRequest(API_CONFIG.ENDPOINTS.SAVE_WORD, {
        method: 'POST',
        body: JSON.stringify({ ...currentTooltipWordData, user_id: API_CONFIG.USER_ID })
    });
    if (res) {
        userSavedWords.unshift({ ...currentTooltipWordData, date: "Только что" });
        renderDictionary();
        updateDictionaryBadge();
        showToast("Слово сохранено!", "success");
    }
}

function speakWord(text) {
    if ('speechSynthesis' in window) {
        window.speechSynthesis.cancel();
        const u = new SpeechSynthesisUtterance(text);
        u.lang = 'de-DE';
        window.speechSynthesis.speak(u);
    }
}

function buildSceneQuickDict() {
    const container = document.getElementById('scene-quick-dict');
    if (!container) return;
    const keys = ["Hallo", "Kaffee", "bitte", "begeistert"];
    container.innerHTML = keys.map(k => `
        <button onclick="speakWord('${k}')" class="bg-gray-900 hover:bg-pink-950 border border-gray-800 px-3 py-1 rounded-lg text-xs text-gray-300 flex items-center gap-1.5">
            <span class="font-bold text-pink-400">${k}</span>
        </button>
    `).join("");
}

// Quiz logic
let quizPool = [], quizIdx = 0, quizScore = 0;

function startVocabularyQuiz() {
    if (userSavedWords.length < 3) return showToast("Нужно хотя бы 3 слова", "error");
    quizPool = [...userSavedWords].sort(() => 0.5 - Math.random()).slice(0, 5);
    quizIdx = 0; quizScore = 0;
    const modal = document.getElementById('quiz-modal');
    if (modal) { modal.classList.remove('hidden'); modal.style.display = 'flex'; renderQuizCard(); }
}

function renderQuizCard() {
    const item = quizPool[quizIdx];
    document.getElementById('quiz-word').innerText = item.word;
    document.getElementById('quiz-score').innerText = `Счет: ${quizScore}`;
    const opts = document.getElementById('quiz-options');
    opts.innerHTML = [item.translation, "яблоко", "дом"].sort(() => 0.5-Math.random()).map(t => `
        <button onclick="handleQuizAnswer('${t}', '${item.translation}', this)" class="w-full py-3 bg-gray-900 border border-gray-800 rounded-xl text-xs font-bold text-gray-200 text-left px-4">${t}</button>
    `).join("");
}

function handleQuizAnswer(ans, correct, btn) {
    if (ans === correct) { quizScore += 20; btn.classList.add('bg-emerald-600'); }
    else btn.classList.add('bg-red-600');
    setTimeout(() => {
        quizIdx++;
        if (quizIdx < quizPool.length) renderQuizCard();
        else { document.getElementById('quiz-options').innerHTML = `<h4 class="text-white text-center">Финиш! Счет: ${quizScore}</h4><button onclick="closeQuiz()" class="mt-4 w-full py-2 bg-pink-500 text-white rounded-lg">Закрыть</button>`; }
    }, 1000);
}

function closeQuiz() { document.getElementById('quiz-modal').classList.add('hidden'); }
