export class Toast{
  constructor(container){ this.container = container; }
  show(message, type='info', duration=4200){
    if(!this.container) return;
    const el = document.createElement('div');
    el.className = `toast ${type}`;
    el.setAttribute('role','alert');
    const icon = {success:'fa-circle-check', error:'fa-circle-exclamation', warning:'fa-triangle-exclamation', info:'fa-circle-info'}[type] || 'fa-circle-info';
    el.innerHTML = `
      <i class="fa-solid ${icon}" aria-hidden="true"></i>
      <div class="toast-message">${this.#escape(message)}</div>
      <button class="toast-close" aria-label="Закрыть"><i class="fa-solid fa-xmark"></i></button>
    `;
    this.container.appendChild(el);
    requestAnimationFrame(()=> el.classList.add('visible'));
    const close = ()=>{ el.classList.remove('visible'); setTimeout(()=>el.remove(), 260); };
    el.querySelector('.toast-close')?.addEventListener('click', close);
    setTimeout(close, duration);
  }
  #escape(str){ return String(str).replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s])); }
}