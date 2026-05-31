export class LivesSystem{
  constructor({root, max=5, storageKey='db:lives', dailyReset=true, onEmpty=null}){
    this.root=root; this.max=max; this.storageKey=storageKey; this.dailyReset=dailyReset; this.onEmpty=onEmpty;
    this.state={ lives:max, lastResetYMD:this.#ymd(new Date()) };
    this.#load(); this.#render();
  }
  lose(n=1){
    this.#maybeResetDaily();
    this.state.lives=Math.max(0, this.state.lives-n);
    this.#save(); this.#render();
    if(this.state.lives===0 && typeof this.onEmpty==='function') this.onEmpty();
  }
  #maybeResetDaily(){
    if(!this.dailyReset) return;
    const today=this.#ymd(new Date());
    if(this.state.lastResetYMD!==today){
      this.state.lastResetYMD=today;
      this.state.lives=this.max;
      this.#save();
    }
  }
  #render(){
    if(!this.root) return;
    this.root.innerHTML='';
    for(let i=0;i<this.max;i++){
      const el=document.createElement('span');
      const full=i<this.state.lives;
      el.className=`heart ${full?'':'empty'}`.trim();
      el.innerHTML=`<i class="fa-solid fa-heart"></i>`;
      this.root.appendChild(el);
    }
  }
  #load(){
    try{
      const raw=localStorage.getItem(this.storageKey);
      if(!raw){ this.#maybeResetDaily(); return; }
      const p=JSON.parse(raw);
      if(typeof p?.lives==='number') this.state.lives=p.lives;
      if(typeof p?.lastResetYMD==='string') this.state.lastResetYMD=p.lastResetYMD;
      this.#maybeResetDaily();
    }catch(_){ /* ignore */ }
  }
  #save(){ try{ localStorage.setItem(this.storageKey, JSON.stringify(this.state)); }catch(_){ } }
  #ymd(d){ const y=d.getFullYear(); const m=String(d.getMonth()+1).padStart(2,'0'); const day=String(d.getDate()).padStart(2,'0'); return `${y}-${m}-${day}`; }
}