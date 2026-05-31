/**
 * DeutschBlitz - Video Player Logic
 */
let isPlaying = false;
let currentTime = 0;
let totalDuration = 25;
let playbackSpeed = 1.0;
let showRuSubs = true;
let activeSubtitleIndex = -1;
let currentTooltipWordData = null;
let useSimulatorMode = true;
let animationFrameId = null;

const videoSubtitlesDB = [];

async function openVideoPlayer(videoKey) {
    const modal = document.getElementById('video-modal');
    if (!modal) return;
    
    modal.classList.remove('hidden');
    modal.style.display = 'flex';
    currentTime = 0;
    activeSubtitleIndex = -1;
    hideTooltip();

    const videoId = typeof videoKey === 'number' ? videoKey : 1;
    const data = await apiRequest(`${API_CONFIG.ENDPOINTS.SUBTITLES}?video_id=${videoId}`);
    
    if (data && data.subtitles) {
        videoSubtitlesDB.length = 0;
        data.subtitles.forEach(s => videoSubtitlesDB.push(s));
        if (data.video) {
            totalDuration = data.video.duration_sec || 25;
            document.getElementById('video-title').innerText = data.video.title_ru;
        }
        buildSceneQuickDict();
    }
    
    startPlayback();
}

function startPlayback() {
    const icon = document.getElementById('icon-play-pause');
    const video = document.getElementById('main-video');
    
    if (useSimulatorMode) {
        isPlaying = true;
        if (icon) icon.className = "fa-solid fa-pause text-sm";
    } else if (video) {
        video.currentTime = 0;
        video.play().then(() => {
            isPlaying = true;
            if (icon) icon.className = "fa-solid fa-pause text-sm";
        }).catch(() => {
            isPlaying = false;
            if (icon) icon.className = "fa-solid fa-play ml-0.5 text-sm";
        });
    }
}

function closeVideoPlayer() {
    const modal = document.getElementById('video-modal');
    if (modal) {
        modal.classList.add('hidden');
        modal.style.display = 'none';
    }
    isPlaying = false;
    const video = document.getElementById('main-video');
    if (!useSimulatorMode && video) video.pause();
    hideTooltip();
}

function toggleVideoSourceMode() {
    useSimulatorMode = !useSimulatorMode;
    const modeBtnText = document.getElementById('source-mode-text');
    const video = document.getElementById('main-video');
    const canvas = document.getElementById('video-canvas');
    
    isPlaying = false;
    document.getElementById('icon-play-pause').className = "fa-solid fa-play ml-0.5 text-sm";
    hideTooltip();

    if (useSimulatorMode) {
        if (video) { video.pause(); video.classList.add('hidden'); }
        if (canvas) canvas.classList.remove('hidden');
        if (modeBtnText) modeBtnText.innerText = "Режим: Симулятор";
    } else {
        if (canvas) canvas.classList.add('hidden');
        if (video) video.classList.remove('hidden');
        if (modeBtnText) modeBtnText.innerText = "Режим: Реальное видео";
    }
}

function togglePlayPause() {
    isPlaying = !isPlaying;
    const icon = document.getElementById('icon-play-pause');
    const video = document.getElementById('main-video');

    if (isPlaying) {
        if (icon) icon.className = "fa-solid fa-pause text-sm";
        hideTooltip();
        if (!useSimulatorMode && video) video.play();
    } else {
        if (icon) icon.className = "fa-solid fa-play ml-0.5 text-sm";
        if (!useSimulatorMode && video) video.pause();
    }
}

function skipTime(seconds) {
    currentTime = Math.max(0, Math.min(totalDuration, currentTime + seconds));
    const video = document.getElementById('main-video');
    if (!useSimulatorMode && video) video.currentTime = currentTime;
    updatePlayerUI();
    checkSubtitles();
}

function seekVideo(event) {
    const rect = event.currentTarget.getBoundingClientRect();
    const clickX = event.clientX - rect.left;
    currentTime = (clickX / rect.width) * totalDuration;
    const video = document.getElementById('main-video');
    if (!useSimulatorMode && video) video.currentTime = currentTime;
    updatePlayerUI();
    checkSubtitles();
}

function updatePlayerUI() {
    const format = s => `${Math.floor(s/60).toString().padStart(2,'0')}:${Math.floor(s%60).toString().padStart(2,'0')}`;
    const curEl = document.getElementById('player-time-current');
    const totEl = document.getElementById('player-time-total');
    if (curEl) curEl.innerText = format(currentTime);
    if (totEl) totEl.innerText = format(totalDuration);

    const progress = (currentTime / totalDuration) * 100;
    const bar = document.getElementById('player-progress');
    const thumb = document.getElementById('player-progress-thumb');
    if (bar) bar.style.width = `${progress}%`;
    if (thumb) thumb.style.left = `${progress}%`;
}

function checkSubtitles() {
    let found = videoSubtitlesDB.find(s => currentTime >= s.time && currentTime <= (s.time + s.duration));
    let index = videoSubtitlesDB.indexOf(found);

    if (index !== activeSubtitleIndex) {
        activeSubtitleIndex = index;
        const deContainer = document.getElementById('subtitles-de-container');
        const ruContainer = document.getElementById('subtitles-ru-container');
        
        if (found) {
            if (ruContainer) {
                ruContainer.innerText = found.text_ru;
                ruContainer.style.opacity = showRuSubs ? "1" : "0";
            }
            if (deContainer) {
                deContainer.innerHTML = found.text_de.split(" ").map((w, i) => {
                    const clean = w.replace(/[.,!?":;()]/g, "");
                    return `<span class="interactive-word" data-clean="${clean}" onclick="handleWordClick(this, '${clean}', event)">${w}</span>`;
                }).join(" ");
            }
        } else {
            if (deContainer) deContainer.innerHTML = '<span class="text-gray-700 text-sm italic">[Пауза]</span>';
            if (ruContainer) ruContainer.style.opacity = "0";
        }
    }
}

async function handleWordClick(el, clean, e) {
    e.stopPropagation();
    if (document.getElementById('setting-autopause')?.checked && isPlaying) togglePlayPause();

    document.querySelectorAll('.interactive-word').forEach(w => w.classList.remove('active-word'));
    el.classList.add('active-word');

    let wordData = await apiRequest(`${API_CONFIG.ENDPOINTS.DICTIONARY}?word=${encodeURIComponent(clean)}`);
    if (!wordData) wordData = { translation: "[Уточняется]", pos: "Слово" };

    currentTooltipWordData = { word: clean, translation: wordData.translation, pos: wordData.pos };
    showTooltip(el, currentTooltipWordData);
    speakWord(clean);
}

function showTooltip(el, data) {
    const tooltip = document.getElementById('word-tooltip');
    if (!tooltip) return;

    document.getElementById('tooltip-word').innerText = data.word;
    document.getElementById('tooltip-pos').innerText = data.pos;
    document.getElementById('tooltip-translation').innerText = data.translation;

    tooltip.classList.remove('opacity-0', 'pointer-events-none');
    tooltip.classList.add('opacity-100', 'pointer-events-auto');
    tooltip.style.transform = 'scale(1)';

    const rect = el.getBoundingClientRect();
    const tRect = tooltip.getBoundingClientRect();
    let top = rect.top - tRect.height - 12;
    let left = rect.left + (rect.width / 2) - (tRect.width / 2);

    if (top < 20) top = rect.bottom + 12;
    left = Math.max(16, Math.min(left, window.innerWidth - tRect.width - 16));

    tooltip.style.top = `${top}px`;
    tooltip.style.left = `${left}px`;
}

function hideTooltip() {
    const tooltip = document.getElementById('word-tooltip');
    if (tooltip) {
        tooltip.classList.add('opacity-0', 'pointer-events-none');
        tooltip.style.transform = 'scale(0.95)';
    }
    document.querySelectorAll('.interactive-word').forEach(w => w.classList.remove('active-word'));
}

function setupCanvasSimulator() {
    const canvas = document.getElementById('video-canvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    let frame = 0;

    function loop() {
        if (isPlaying && useSimulatorMode) {
            currentTime += 0.03 * playbackSpeed;
            if (currentTime >= totalDuration) currentTime = 0;
            updatePlayerUI();
            checkSubtitles();
        }
        frame++;
        const w = canvas.width = canvas.clientWidth;
        const h = canvas.height = canvas.clientHeight;

        ctx.fillStyle = '#0f172a';
        ctx.fillRect(0,0,w,h);
        
        ctx.fillStyle = '#c084fc';
        ctx.beginPath();
        ctx.arc(w*0.3, h*0.6 + Math.sin(frame*0.05)*5, w*0.08, 0, Math.PI*2);
        ctx.fill();

        ctx.fillStyle = '#f43f5e';
        ctx.beginPath();
        ctx.arc(w*0.7, h*0.65 + Math.cos(frame*0.04)*5, w*0.07, 0, Math.PI*2);
        ctx.fill();

        animationFrameId = requestAnimationFrame(loop);
    }
    loop();
}
