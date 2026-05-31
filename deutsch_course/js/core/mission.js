export class MissionTimer{
  constructor({countdownEl, barEl, startISO, endISO}){
    this.countdownEl=countdownEl; this.barEl=barEl;
    this.start=new Date(startISO).getTime();
    this.end=new Date(endISO).getTime();
    this.tick();
    setInterval(()=>this.tick(), 1000*30);
  }
  tick(){
    const now=Date.now();
    const total=Math.max(1, this.end-this.start);
    const done=Math.min(total, Math.max(0, now-this.start));
    const pct=Math.round((done/total)*100);
    if(this.barEl) this.barEl.style.width=`${pct}%`;
    const left=Math.max(0, this.end-now);
    const d=Math.floor(left/(24*3600*1000));
    const h=Math.floor((left%(24*3600*1000))/(3600*1000));
    const m=Math.floor((left%(3600*1000))/(60*1000));
    if(this.countdownEl){
      this.countdownEl.textContent = left===0 ? '• цель достигнута' : `• осталось: ${d}д ${h}ч ${m}м`;
    }
  }
}