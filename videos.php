<?php
require_once 'bootstrap.php';
include 'includes/header.php';
?>

<div class="video-learning-container">
    <!-- Back Button -->
    <a href="index.php" class="mono" style="color: var(--rf-text-muted); text-decoration: none; display: flex; align-items: center; gap: 8px; margin-bottom: 24px; font-size: 12px;">
        <i class="fi fi-rr-arrow-small-left"></i> BACK_TO_DASHBOARD
    </a>

    <div class="blitz-video-grid">
        <!-- Left: Video Player Area -->
        <div class="video-main">
            <div class="video-wrapper">
                <!-- Custom Video Placeholder -->
                <video id="blitzVideo" controls>
                    <source src="https://www.w3schools.com/html/mov_bbb.mp4" type="video/mp4">
                    Your browser does not support HTML5 video.
                </video>
                
                <!-- Dual Subtitles Overlay -->
                <div class="subtitles-overlay">
                    <div class="sub-source" id="subSource">
                        <span class="word" onclick="showDef('habe', 'Глагол (haben) в 1-м лице ед.ч. настоящего времени.')">habe</span>
                        <span class="word" onclick="showDef('ich', 'Личное местоимение 1-го лица ед.ч. (Я)')">ich</span>
                        <span class="word" onclick="showDef('ihn', 'Местоимение (er) в винительном падеже (Akkusativ) - Его.')">ihn</span>
                        <span class="word" onclick="showDef('etwa', 'Наречие, выражающее сомнение или удивление (разве, неужели).')">etwa</span>
                        <span class="word" onclick="showDef('verjagt', 'Причастие II от глагола verjagen (прогнать, спугнуть).')">verjagt?</span>
                    </div>
                    <div class="sub-translation" id="subTranslation">Неужели я его спугнул?</div>
                </div>

                <!-- Word Detail Popup (Hidden by default) -->
                <div id="wordPopup" class="word-popup">
                    <div class="mono" style="font-size: 10px; color: var(--rf-primary); margin-bottom: 8px;">DEFINITION</div>
                    <div class="popup-content">
                        <p id="popupTerm" style="font-weight: 700; font-size: 18px; margin-bottom: 12px;">verjagt</p>
                        <p id="popupDef" style="color: var(--rf-text-muted); font-size: 14px; line-height: 1.6;">
                            General: причастие прошедшего времени от глагола 'verjagen' (прогнать, спугнуть).
                        </p>
                    </div>
                    <div class="popup-footer mono">
                        GRAMMAR_ROLE: VERB_PARTICIPLE
                    </div>
                </div>
            </div>

            <div class="video-controls-bottom mono">
                <div style="display: flex; gap: 20px; align-items: center;">
                    <span style="color: var(--rf-primary);">ENJOYING IT?</span>
                    <span style="color: var(--rf-text-muted);">TRY WITH YOUR OWN MEDIA.</span>
                </div>
                <button class="btn btn-sm">TRY_IT_NOW</button>
            </div>
        </div>

        <!-- Right: Transcript Sidebar -->
        <div class="transcript-sidebar">
            <div class="sidebar-tabs">
                <button class="sidebar-tab active mono">SOURCE_TEXT</button>
                <button class="sidebar-tab mono">TRANSLATION</button>
            </div>

            <div class="transcript-list">
                <!-- Example Slices -->
                <div class="transcript-slice active" onclick="seekTo(10)">
                    <div class="mono" style="font-size: 9px; color: var(--rf-primary); margin-bottom: 4px;">SLICE_008</div>
                    <div class="slice-text">habe ich ihn etwa verjagt?</div>
                    <div class="slice-translation">Неужели я его спугнул?</div>
                </div>
                <div class="transcript-slice" onclick="seekTo(15)">
                    <div class="mono" style="font-size: 9px; color: var(--rf-text-muted); margin-bottom: 4px;">SLICE_009</div>
                    <div class="slice-text">Das ist ein Kampf zwischen dir und mir.</div>
                    <div class="slice-translation">Это битва между тобой и мной.</div>
                </div>
                <div class="transcript-slice" onclick="seekTo(20)">
                    <div class="mono" style="font-size: 9px; color: var(--rf-text-muted); margin-bottom: 4px;">SLICE_010</div>
                    <div class="slice-text">So soll es also sein.</div>
                    <div class="slice-translation">Пусть будет так.</div>
                </div>
                <div class="transcript-slice" onclick="seekTo(25)">
                    <div class="mono" style="font-size: 9px; color: var(--rf-text-muted); margin-bottom: 4px;">SLICE_011</div>
                    <div class="slice-text">Ja, so muss es sein.</div>
                    <div class="slice-translation">Да, так должно быть.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.video-learning-container {
    max-width: 1440px;
    margin: 0 auto;
    padding: 0 20px;
}

.blitz-video-grid {
    display: grid;
    grid-template-columns: 1fr 380px;
    gap: 1px;
    background: var(--rf-border);
    border: 1px solid var(--rf-border);
}

.video-main {
    background: #000;
    padding: 24px;
}

.video-wrapper {
    position: relative;
    width: 100%;
    aspect-ratio: 16/9;
    background: #000;
    overflow: hidden;
}

#blitzVideo {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.subtitles-overlay {
    position: absolute;
    bottom: 40px;
    left: 0;
    width: 100%;
    text-align: center;
    pointer-events: none;
    z-index: 5;
}

.sub-source {
    font-size: 32px;
    font-weight: 900;
    color: #fff;
    text-shadow: 0 2px 10px rgba(0,0,0,0.8);
    margin-bottom: 8px;
}

.sub-translation {
    font-size: 18px;
    font-weight: 400;
    color: var(--rf-primary);
    text-shadow: 0 2px 8px rgba(0,0,0,0.8);
    font-style: italic;
}

.word-popup {
    position: absolute;
    top: 50px;
    left: 50%;
    transform: translateX(-50%);
    width: 320px;
    background: var(--rf-surface);
    border: 1px solid var(--rf-primary);
    padding: 20px;
    z-index: 20;
    box-shadow: 0 20px 50px rgba(0,0,0,0.8);
    display: none; /* Toggle this */
}

.popup-footer {
    border-top: 1px solid var(--rf-border);
    margin-top: 16px;
    padding-top: 12px;
    font-size: 10px;
    color: #3b82f6; /* Blue tag */
}

.video-controls-bottom {
    margin-top: 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 24px;
    border-top: 1px solid var(--rf-border);
    font-size: 12px;
}

/* Sidebar */
.transcript-sidebar {
    background: var(--rf-bg);
    display: flex;
    flex-direction: column;
}

.sidebar-tabs {
    display: flex;
    border-bottom: 1px solid var(--rf-border);
}

.sidebar-tab {
    flex: 1;
    background: transparent;
    border: none;
    padding: 16px;
    color: var(--rf-text-muted);
    font-size: 11px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.sidebar-tab.active {
    color: var(--rf-primary);
    border-bottom: 2px solid var(--rf-primary);
}

.transcript-list {
    flex: 1;
    overflow-y: auto;
    max-height: 600px;
}

.transcript-slice {
    padding: 20px;
    border-bottom: 1px solid var(--rf-border);
    cursor: pointer;
    transition: all 0.3s ease;
}

.transcript-slice:hover {
    background: rgba(255,255,255,0.03);
}

.transcript-slice.active {
    background: rgba(255,113,139,0.05);
    border-left: 3px solid var(--rf-primary);
}

.slice-text {
    font-weight: 700;
    font-size: 15px;
    margin-bottom: 4px;
}

.slice-translation {
    font-size: 13px;
    color: var(--rf-text-muted);
    font-style: italic;
}

@media (max-width: 1024px) {
    .blitz-video-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<style>
.word {
    cursor: pointer;
    transition: color 0.2s ease;
    display: inline-block;
    padding: 0 4px;
}

.word:hover {
    color: var(--rf-primary);
    background: rgba(255, 113, 139, 0.1);
}
</style>

<script>
function seekTo(seconds) {
    const video = document.getElementById('blitzVideo');
    video.currentTime = seconds;
    video.play();
}

function showDef(word, definition) {
    const popup = document.getElementById('wordPopup');
    const term = document.getElementById('popupTerm');
    const def = document.getElementById('popupDef');
    
    term.innerText = word;
    def.innerText = definition;
    
    popup.style.display = 'block';
    
    // Close on next click anywhere
    setTimeout(() => {
        const closer = () => {
            popup.style.display = 'none';
            document.removeEventListener('click', closer);
        };
        document.addEventListener('click', closer);
    }, 10);
}
</script>

<?php include 'includes/footer.php'; ?>
