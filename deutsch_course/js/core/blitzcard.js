export class BlitzCard{
  constructor({fab, list, storageKey='db:vocab', toast=null}){
    this.fab=fab; this.list=list; this.storageKey=storageKey; this.toast=toast;
    this.items=this.#load();
    this.#render();
    this.#bindSelection();
    this.#bindFab();
  }
  clear(){ this.items=[]; this.#save(); this.#render(); this.toast?.show('Словарь очищен','success'); }
  export(){
    const blob=new Blob([JSON.stringify({exportedAt:new Date().toISOString(), items:this.items},null,2)], {type:'application/json;charset=utf-8'});
    const url=URL.createObjectURL(blob);
    const a=document.createElement('a'); a.href=url; a.download=`DeutschBlitz_Vocab_${new Date().toISOString().slice(0,10)}.json`;
    document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
    this.toast?.show('Экспорт готов','success');
  }
  #bindSelection(){
    document.addEventListener('selectionchange', ()=>{
      const sel=window.getSelection();
      if(!sel || sel.isCollapsed) return this.#hideFab();
      const text=sel.toString().trim();
      if(!text || text.length<2) return this.#hideFab();
      const anchor=sel.anchorNode?.parentElement;
      if(anchor && (anchor.closest('input,textarea,select,button') || anchor.closest('.vocab'))) return this.#hideFab();
      const rect=sel.getRangeAt(0).getBoundingClientRect();
      if(!rect || !this.fab) return;
      const x=Math.min(window.innerWidth-54, Math.max(10, rect.right+8));
      const y=Math.min(window.innerHeight-54, Math.max(10, rect.top-10));
      this.fab.style.left=`${x}px`;
      this.fab.style.top=`${y}px`;
      this.fab.dataset.selection=text;
      this.fab.classList.remove('hidden');
    });
    document.addEventListener('scroll', ()=>this.#hideFab(), {passive:true});
    document.addEventListener('pointerdown', (e)=>{ if(e.target===this.fab) return; setTimeout(()=>this.#hideFab(),0); });
  }
  #bindFab(){
    this.fab?.addEventListener('click', ()=>{
      const text=(this.fab?.dataset?.selection||'').trim();
      if(!text) return;
      const cleaned=text.replace(/\s+/g,' ').trim();
      const exists=this.items.some(i=>i.text.toLowerCase()===cleaned.toLowerCase());
      if(exists){ this.toast?.show('Уже есть в словаре','info'); return; }
      const id=(crypto.randomUUID?.()||String(Date.now()));
      this.items.unshift({id, text:cleaned, addedAt:Date.now()});
      this.items=this.items.slice(0,200);
      this.#save(); this.#render();
      this.#hideFab();
      window.getSelection()?.removeAllRanges();
      this.toast?.show('Добавлено в словарь ⚡','success');
    });
  }
  #render(){
    if(!this.list) return;
    if(this.items.length===0){
      this.list.innerHTML=`<div class="muted small">Пока пусто. Выдели слово/фразу и нажми ⚡.</div>`;
      return;
    }
    this.list.innerHTML=this.items.map(i=>`
      <div class="vocab-item" data-id="${i.id}">
        <div class="vocab-term">${this.#esc(i.text)}</div>
        <div class="vocab-meta">
          <span class="tag">${new Date(i.addedAt).toLocaleDateString('ru-RU')}</span>
          <div class="vocab-actions">
            <button class="btn-icon" data-act="copy" title="Копировать"><i class="fa-solid fa-copy"></i></button>
            <button class="btn-icon" data-act="del" title="Удалить"><i class="fa-solid fa-trash"></i></button>
          </div>
        </div>
      </div>
    `).join('');
    this.list.querySelectorAll('.vocab-item .btn-icon').forEach(btn=>{
      btn.addEventListener('click', ()=>{
        const act=btn.dataset.act;
        const card=btn.closest('.vocab-item');
        const id=card?.dataset.id;
        const item=this.items.find(x=>x.id===id);
        if(!item) return;
        if(act==='copy'){ navigator.clipboard?.writeText(item.text); this.toast?.show('Скопировано','success',1600); }
        if(act==='del'){ this.items=this.items.filter(x=>x.id!==id); this.#save(); this.#render(); this.toast?.show('Удалено','success',1600); }
      });
    });
  }
  #hideFab(){ if(!this.fab) return; this.fab.classList.add('hidden'); this.fab.dataset.selection=''; }
  #load(){ try{ const raw=localStorage.getItem(this.storageKey); if(!raw) return []; const p=JSON.parse(raw); return Array.isArray(p)?p:(Array.isArray(p.items)?p.items:[]); }catch(_){ return []; } }
  #save(){ try{ localStorage.setItem(this.storageKey, JSON.stringify(this.items)); }catch(_){ } }
  #esc(s){ return String(s).replace(/[&<>"']/g, c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
}