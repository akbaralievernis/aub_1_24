/**
 * DeutschBlitz - UI & Initialization
 */
document.addEventListener('DOMContentLoaded', () => {
    if (API_CONFIG.USE_BACKEND) {
        loadUserWords();
        loadVideosFromAPI();
    }
    setupCanvasSimulator();
    
    // Global close tooltip
    document.addEventListener('click', (e) => {
        const tooltip = document.getElementById('word-tooltip');
        if (tooltip && !tooltip.contains(e.target) && !e.target.classList.contains('interactive-word')) {
            hideTooltip();
        }
    });
});

async function loadVideosFromAPI() {
    const videos = await apiRequest(API_CONFIG.ENDPOINTS.VIDEOS);
    if (videos) {
        renderVideoCatalog(videos);
        renderDashboardVideos(videos.slice(0, 3));
    }
}

function renderVideoCatalog(videos) {
    const container = document.querySelector('#tab-videos .grid');
    if (!container) return;
    container.innerHTML = videos.map(v => `
        <div class="card-glass rounded-xl overflow-hidden border border-gray-800 p-4 flex flex-col justify-between group">
            <div class="aspect-video bg-gray-900 rounded-lg overflow-hidden relative mb-3">
                <img src="${v.thumbnail_url || ''}" class="w-full h-full object-cover opacity-80">
            </div>
            <h4 class="font-bold text-sm text-white">${v.title_ru}</h4>
            <button onclick="openVideoPlayer(${v.id})" class="mt-4 w-full py-2 bg-purple-600 text-white font-bold text-xs rounded-lg">Смотреть</button>
        </div>
    `).join("");
}

function renderDashboardVideos(videos) {
    const container = document.querySelector('#tab-dashboard .grid-cols-1.sm\\:grid-cols-2');
    if (!container) return;
    container.innerHTML = videos.map(v => `
        <div class="card-glass rounded-xl overflow-hidden border border-gray-800 p-4 group">
            <h4 class="font-bold text-sm text-white">${v.title_ru}</h4>
            <button onclick="openVideoPlayer(${v.id})" class="mt-2 text-pink-500 text-xs font-bold">Запустить</button>
        </div>
    `).join("");
}

function switchTab(tabId) {
    document.querySelectorAll('[id^="tab-"]').forEach(el => el.classList.add('hidden'));
    const target = document.getElementById(`tab-${tabId}`);
    if (target) target.classList.remove('hidden');

    document.querySelectorAll('.nav-btn').forEach(btn => {
        btn.classList.remove('bg-purple-950/30', 'text-white', 'glow-purple');
        const bar = btn.querySelector('span.absolute');
        if (bar) bar.style.height = '0';
    });

    const activeBtn = document.getElementById(`nav-${tabId}`);
    if (activeBtn) {
        activeBtn.classList.add('bg-purple-950/30', 'text-white', 'glow-purple');
        const bar = activeBtn.querySelector('span.absolute');
        if (bar) bar.style.height = '1.5rem';
    }
}

function showToast(message, type = 'info') {
    const container = document.getElementById('toast-container');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = `px-4 py-3 rounded-xl border backdrop-blur-md shadow-xl text-xs font-medium transition-all duration-300 ${type === 'success' ? 'bg-emerald-950 text-emerald-200' : 'bg-gray-900 text-gray-200'}`;
    toast.innerText = message;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}
