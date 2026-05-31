export class QuotesOfDay {
  constructor({ toast }) {
    this.toast = toast;
    this.quoteDeEl = document.getElementById('quoteDe');
    this.quoteRuEl = document.getElementById('quoteRu');
    this.factDeEl = document.getElementById('factDe');
    this.factRuEl = document.getElementById('factRu');
    this.moreBtn = document.getElementById('moreQuoteBtn');

    if (!this.quoteDeEl || !this.quoteRuEl || !this.factDeEl || !this.factRuEl) return;

    this.quotes = [
      { kind: "quote", de: "„Übung macht den Meister.“", ru: "«Практика делает мастера.»" },
      { kind: "quote", de: "„Wer rastet, der rostet.“", ru: "«Кто стоит на месте — тот ржавеет.»" },
      { kind: "quote", de: "„Aller Anfang ist schwer.“", ru: "«Всё начало — трудное.»" },
      { kind: "quote", de: "„Kleine Schritte bringen dich weit.“", ru: "«Маленькие шаги ведут далеко.»" },
      { kind: "quote", de: "„Sprache ist der Schlüssel zur Welt.“", ru: "«Язык — ключ к миру.»" },

      { kind: "fact", de: "Jedes Nomen hat einen Artikel: der, die oder das.", ru: "У каждого существительного есть артикль: der, die или das." },
      { kind: "fact", de: "Im Deutschen schreibt man Nomen groß: das Haus, die Schule.", ru: "В немецком существительные пишутся с большой буквы: das Haus, die Schule." },
      { kind: "fact", de: "Das Verb steht oft an Position 2 im Aussagesatz.", ru: "В повествовательном предложении глагол часто стоит на 2‑м месте." },
      { kind: "fact", de: "Perfekt ist в разговорной речи важнее, чем Präteritum.", ru: "В разговорной речи Perfekt важнее, чем Präteritum." },
      { kind: "fact", de: "Umlaut‑Vokale: ä, ö, ü — часто меняют значение: schon ≠ schön.", ru: "Умлауты ä, ö, ü меняют значение: schon ≠ schön." },
    ];

    this.stateKey = "db:quoteDay:v1";
    this.#renderForToday();
    this.moreBtn?.addEventListener("click", () => this.#nextQuote());
  }

  #todayKey() {
    const now = new Date();
    // local date key (YYYY-MM-DD)
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, "0");
    const d = String(now.getDate()).padStart(2, "0");
    return `${y}-${m}-${d}`;
  }

  #seedFromString(str) {
    // tiny deterministic hash
    let h = 2166136261;
    for (let i = 0; i < str.length; i++) {
      h ^= str.charCodeAt(i);
      h = Math.imul(h, 16777619);
    }
    return h >>> 0;
  }

  #pick(kind, seedOffset = 0) {
    const list = this.quotes.filter(q => q.kind === kind);
    const seed = this.#seedFromString(this.#todayKey() + ":" + kind) + seedOffset;
    const idx = seed % list.length;
    return { idx, item: list[idx] };
  }

  #renderForToday() {
    let state = null;
    try { state = JSON.parse(localStorage.getItem(this.stateKey) || "null"); } catch (_) {}

    const today = this.#todayKey();
    if (!state || state.day !== today) {
      const q = this.#pick("quote");
      const f = this.#pick("fact");
      state = { day: today, quoteIdx: q.idx, factIdx: f.idx, rotate: 0 };
      localStorage.setItem(this.stateKey, JSON.stringify(state));
    }

    const quotes = this.quotes.filter(q => q.kind === "quote");
    const facts = this.quotes.filter(q => q.kind === "fact");

    const qItem = quotes[state.quoteIdx % quotes.length];
    const fItem = facts[state.factIdx % facts.length];

    this.quoteDeEl.textContent = qItem.de;
    this.quoteRuEl.textContent = qItem.ru;
    this.factDeEl.textContent = fItem.de;
    this.factRuEl.textContent = fItem.ru;
  }

  #nextQuote() {
    let state = null;
    try { state = JSON.parse(localStorage.getItem(this.stateKey) || "null"); } catch (_) {}
    const today = this.#todayKey();
    if (!state || state.day !== today) {
      this.#renderForToday();
      return;
    }

    // rotate through quotes list for the day
    const quotes = this.quotes.filter(q => q.kind === "quote");
    state.rotate = (state.rotate || 0) + 1;
    const nextIdx = (state.quoteIdx + state.rotate) % quotes.length;
    state.quoteIdx = nextIdx;
    localStorage.setItem(this.stateKey, JSON.stringify(state));

    const qItem = quotes[nextIdx];
    this.quoteDeEl.textContent = qItem.de;
    this.quoteRuEl.textContent = qItem.ru;
    this.toast?.show("Новая цитата","success",1200);
  }
}
