import { highlightGermanErrorsMock, renderHighlighted } from './sprechbot_utils.js';

export class SprechBot {
  constructor({toast, lives}) {
    this.toast = toast; 
    this.lives = lives;
    this.chat = document.getElementById('chat');
    this.chatInput = document.getElementById('chatInput');
    this.sendBtn = document.getElementById('sendBtn');
    this.aiOutput = document.getElementById('aiOutput');
    this.micBtn = document.getElementById('micBtn');

    // API Proxy path - moved to server side
    this.apiProxy = '../deutsch_ai_proxy.php';

    this.#bindChat();
    this.#bindMic();
  }

  #bindChat() {
    this.sendBtn?.addEventListener('click', () => this.#sendChat());
    this.chatInput?.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        this.#sendChat();
      }
    });
  }

  async #sendChat() {
    const text = (this.chatInput?.value || '').trim();
    if (!text) return;
    this.chatInput.value = '';
    this.#append('user', text);

    // Thinking state
    const thinkingId = 'thinking-' + Date.now();
    this.#append('bot', `<div class="typing" id="${thinkingId}"><span>.</span><span>.</span><span>.</span></div>`);
    
    try {
      const response = await fetch(this.apiProxy, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
          message: text, 
          context: 'german_correction' 
        })
      });

      const data = await response.json();
      const thinkingEl = document.getElementById(thinkingId);
      if (thinkingEl) thinkingEl.closest('.chat-msg').remove();

      if (data.error) throw new Error(data.error);

      // If it's a mock response from our proxy (no key set)
      if (data.mock) {
        this.toast?.show('Режим демо: API ключ не настроен в админ-панели', 'info');
      }

      const corrected = data.correctedDe || text;
      const explain = data.explainRu || '';
      const hasErrors = data.hasErrors === true;

      const highlighted = this.#highlightDifferences(text, corrected);
      const html = renderHighlighted(highlighted) + `<div class="muted small" style="margin-top:8px">${explain}</div>`;
      
      this.#append('bot', html);
      if (window.showCorrectionResult) {
          window.showCorrectionResult(corrected, explain, hasErrors);
      }

      if (hasErrors) {
        this.lives?.lose(1);
        this.toast?.show('Есть ошибки. -1 жизнь', 'warning');
      } else if (!data.mock) {
        this.toast?.show('Отлично! Без ошибок.', 'success');
      }

    } catch (e) {
      console.error(e);
      const thinkingEl = document.getElementById(thinkingId);
      if (thinkingEl) thinkingEl.closest('.chat-msg').remove();
      this.toast?.show('Ошибка: ' + e.message, 'error');
      
      // Fallback to local mock
      const mock = highlightGermanErrorsMock(text);
      this.#append('bot', renderHighlighted(mock.correctedHtml) + `<div class="muted small" style="margin-top:8px">${mock.explainRu} (Offline Mode)</div>`);
    }
  }

  #highlightDifferences(original, corrected) {
    if (original === corrected) return corrected;
    const origWords = original.split(/\s+/);
    const corrWords = corrected.split(/\s+/);
    return corrWords.map((word, i) => {
      if (word.toLowerCase() !== (origWords[i] || '').toLowerCase()) {
        return `<span class="error-highlight">${word}</span>`;
      }
      return word;
    }).join(' ');
  }

  #append(who, textOrHtml) {
    if (!this.chat) return;
    const wrap = document.createElement('div');
    wrap.className = `chat-msg ${who}`;
    const av = document.createElement('div');
    av.className = 'avatar';
    av.textContent = who === 'bot' ? '🤖' : '👤';
    const bubble = document.createElement('div');
    bubble.className = 'bubble';
    bubble.innerHTML = (who === 'user') ? this.#escape(textOrHtml) : textOrHtml;
    wrap.appendChild(av);
    wrap.appendChild(bubble);
    this.chat.appendChild(wrap);
    this.chat.scrollTop = this.chat.scrollHeight;
  }

  #bindMic() {
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SR) return;
    const rec = new SR();
    rec.lang = 'de-DE';
    rec.onresult = (e) => {
      const txt = Array.from(e.results).map(r => r[0].transcript).join('');
      if (this.chatInput) this.chatInput.value = txt;
    };
    this.micBtn?.addEventListener('click', () => {
      try { rec.start(); this.toast?.show('Слушаю (DE)...', 'info'); } catch(e) {}
    });
  }

  #escape(str) { return String(str).replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s])); }
}