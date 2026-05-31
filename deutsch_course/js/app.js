import { LivesSystem } from './core/lives.js';
import { BlitzCard } from './core/blitzcard.js';
import { MissionTimer } from './core/mission.js';
import { Toast } from './core/toast.js';
import { Nav } from './core/nav.js';
import { SprechBot } from './modules/sprechbot.js';
import { WaveCompare } from './modules/waves.js';
import { Worksheet } from './modules/worksheet.js';

const toast = new Toast(document.getElementById('toastContainer'));

/* Theme */
(() => {
  const saved = localStorage.getItem('db:theme:v1');
  document.documentElement.setAttribute('data-theme', saved || 'light');
})();
document.getElementById('themeToggleBtn')?.addEventListener('click', () => {
  const root = document.documentElement;
  const next = (root.getAttribute('data-theme') || 'light') === 'light' ? 'dark' : 'light';
  root.setAttribute('data-theme', next);
  localStorage.setItem('db:theme:v1', next);
});

/* Nav */
new Nav({ sidebar: document.getElementById('sidebar'), toggleBtn: document.getElementById('sidebarToggle') });

/* Lives */
const lives = new LivesSystem({
  root: document.getElementById('hearts'),
  max: 5,
  storageKey: 'db:lives:v2',
  dailyReset: true,
  onEmpty: () => toast.show('Жизни закончились. Вернись завтра — восстановятся.', 'warning')
});

/* Mission */
new MissionTimer({
  countdownEl: document.getElementById('missionCountdown'),
  barEl: document.getElementById('missionBar'),
  startISO: '2026-02-22T00:00:00+06:00',
  endISO: '2026-09-01T00:00:00+06:00'
});

/* Blitz vocab */
const blitz = new BlitzCard({
  fab: document.getElementById('blitzFab'),
  list: document.getElementById('vocabList'),
  storageKey: 'db:vocab:v2',
  toast
});
document.getElementById('clearVocabBtn')?.addEventListener('click', () => blitz.clear());
document.getElementById('exportVocabBtn')?.addEventListener('click', () => blitz.export());

/* Life demo buttons */
document.getElementById('loseLifeBtn')?.addEventListener('click', () => lives.lose(1));

/* Per-page modules */
if (document.getElementById('worksheetForm')) new Worksheet({ toast });
if (document.getElementById('chat') && document.getElementById('sendBtn')) new SprechBot({ toast, lives });
if (document.getElementById('waveNative') || document.getElementById('waveUser')) new WaveCompare({ toast });

/* Courses query params -> set video/title/level */
(() => {
  const frame = document.getElementById('courseFrame');
  if (!frame) return;
  const params = new URLSearchParams(location.search);
  const video = params.get('video');
  const level = params.get('level');
  const title = params.get('title');
  if (video) frame.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(video)}`;
  const titleEl = document.getElementById('courseTitle');
  const levelEl = document.getElementById('courseLevel');
  if (titleEl && title) titleEl.textContent = title.replace(/\+/g,' ');
  if (levelEl && level) levelEl.innerHTML = `<i class="fa-solid fa-layer-group"></i> ${level}`;
})();

/* Reveal */
const io = new IntersectionObserver((entries)=>entries.forEach(e=>{ if(e.isIntersecting) e.target.classList.add('is-visible'); }), {threshold:0.12});
document.querySelectorAll('.reveal').forEach(el=>io.observe(el));
