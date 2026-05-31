export class WaveCompare{
  constructor({toast}){
    this.toast=toast;
    this.native=null; this.user=null;
    this.#init();
    document.addEventListener('DOMContentLoaded', ()=>this.#init());
  }
  #init(){
    if(this._inited) return;
    const WaveSurfer=window.WaveSurfer;
    if(!WaveSurfer) return;
    const n=document.getElementById('waveNative');
    const u=document.getElementById('waveUser');
    if(!n && !u) return;
    this._inited=true;
    if(n) this.native=WaveSurfer.create({container:'#waveNative', height:110, barWidth:2});
    if(u) this.user=WaveSurfer.create({container:'#waveUser', height:110, barWidth:2});

    document.getElementById('nativeAudio')?.addEventListener('change', (e)=>{
      const f=e.target.files?.[0]; if(!f || !this.native) return;
      this.native.loadBlob(f);
      this.toast?.show('Загружено: Native audio','success',1600);
    });
    document.getElementById('playNative')?.addEventListener('click', ()=>this.native?.play());
    document.getElementById('pauseNative')?.addEventListener('click', ()=>this.native?.pause());

    let mediaRecorder=null, chunks=[];
    document.getElementById('recStart')?.addEventListener('click', async ()=>{
      try{
        const stream=await navigator.mediaDevices.getUserMedia({audio:true});
        chunks=[];
        mediaRecorder=new MediaRecorder(stream);
        mediaRecorder.ondataavailable=(ev)=>chunks.push(ev.data);
        mediaRecorder.onstop=()=>{
          const blob=new Blob(chunks,{type:'audio/webm'});
          this.user?.loadBlob(blob);
          stream.getTracks().forEach(t=>t.stop());
          this.toast?.show('Запись готова','success',1600);
        };
        mediaRecorder.start();
        this.toast?.show('Запись началась…','info',1400);
      }catch(_){ this.toast?.show('Нет доступа к микрофону','error'); }
    });
    document.getElementById('recStop')?.addEventListener('click', ()=>{ try{ mediaRecorder?.stop(); }catch(_){ } });
    document.getElementById('playUser')?.addEventListener('click', ()=>this.user?.play());
    document.getElementById('pauseUser')?.addEventListener('click', ()=>this.user?.pause());
  }
}