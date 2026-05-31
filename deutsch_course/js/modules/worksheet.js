export class Worksheet{
  constructor({toast}){
    this.toast=toast;
    this.form=document.getElementById('worksheetForm');
    this.resetBtn=document.getElementById('worksheetReset');
    this.exportBtn=document.getElementById('worksheetExport');
    this.key='db:worksheet:v2';
    this.#load();
    this.#bind();
  }
  #bind(){
    this.form?.addEventListener('input', ()=>this.#save());
    this.resetBtn?.addEventListener('click', ()=>{
      if(confirm('Сбросить worksheet?')){
        localStorage.removeItem(this.key);
        this.form?.reset();
        this.toast?.show('Сброшено','success',1600);
      }
    });
    this.exportBtn?.addEventListener('click', ()=>this.#export());
  }
  #save(){
    if(!this.form) return;
    const data=Object.fromEntries(new FormData(this.form).entries());
    localStorage.setItem(this.key, JSON.stringify(data));
  }
  #load(){
    if(!this.form) return;
    try{
      const raw=localStorage.getItem(this.key);
      if(!raw) return;
      const data=JSON.parse(raw);
      Object.entries(data).forEach(([k,v])=>{
        const el=this.form.querySelector(`[name="${CSS.escape(k)}"]`);
        if(el) el.value=v;
      });
    }catch(_){}
  }
  #export(){
    if(!this.form) return;
    const data=Object.fromEntries(new FormData(this.form).entries());
    const blob=new Blob([JSON.stringify({exportedAt:new Date().toISOString(), data},null,2)], {type:'application/json;charset=utf-8'});
    const url=URL.createObjectURL(blob);
    const a=document.createElement('a'); a.href=url; a.download=`DeutschBlitz_Worksheet_${new Date().toISOString().slice(0,10)}.json`;
    document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
    this.toast?.show('Экспорт готов','success');
  }
}