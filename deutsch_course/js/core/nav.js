export class Nav{
  constructor({sidebar, toggleBtn}){
    this.sidebar=sidebar; this.toggleBtn=toggleBtn;
    this.toggleBtn?.addEventListener('click', ()=> this.sidebar?.classList.toggle('open'));
    document.addEventListener('click', (e)=>{
      if(!this.sidebar) return;
      const inside=e.target.closest('.sidebar');
      const isToggle=e.target.closest('#sidebarToggle');
      if(!inside && !isToggle) this.sidebar.classList.remove('open');
    });
    const file=(location.pathname.split('/').pop()||'index.html').toLowerCase();
    const map={ 'index.html':'home','courses.html':'courses','assistant.html':'assistant','games.html':'games','progress.html':'progress' };
    const current=map[file]||'home';
    document.querySelectorAll('.nav-item').forEach(a=> a.classList.toggle('active', a.dataset.page===current));
  }
}