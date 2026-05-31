export function renderHighlighted(html){ return html; }
export function highlightGermanErrorsMock(text){
  let corrected = text;
  let hasErrors = false;
  let explainRu = 'Демо‑проверка. Подключи API ключ, чтобы получать точные исправления.';
  if(/\bhabe\b.*\bgehen\b/i.test(text)){
    hasErrors = true;
    corrected = text.replace(/\bgehen\b/i, m => `<span class="error-highlight">${m}</span>`);
    explainRu = 'Похоже на Perfekt: после "haben/sein" нужен Partizip II. Пример: "Ich bin gestern ins Kino gegangen."';
  }
  const correctedHtml = corrected.includes('error-highlight') ? corrected : corrected.replace(/[<>]/g,'');
  return { correctedHtml, explainRu, hasErrors, speakDe: text };
}