<?php
require_once 'bootstrap.php';
require_once 'includes/ai_service.php';
requireAuth();

$pdo = db();
$currentUserId = currentUserId();

// Check if user is premium
$stmt = $pdo->prepare("SELECT is_premium FROM users WHERE id = ?");
$stmt->execute([$currentUserId]);
$isPremium = (bool)$stmt->fetchColumn();

if (!$isPremium && !isAdmin()) {
    flash_set('error', 'ИИ-Ассистент доступен только для пользователей с Premium статуsem.');
    redirect('premium.php');
}

$response = '';
$prompt = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['prompt'])) {
    if (csrf_validate($_POST['csrf_token'] ?? '')) {
        $prompt = trim($_POST['prompt']);
        if ($prompt !== '') {
            $systemPrompt = "Ты - опытный наставник и помощник студента в IT университете (ОшГУ). Твоя цель - не просто дать готовый ответ или код, а направить студента, указать на ошибки, объяснить концепцию или создать структуру программы/презентации, чтобы он сам понял суть.";
            $response = callOpenAI($prompt, $systemPrompt);
            
            // Format response as HTML safe markdown
            $response = htmlspecialchars($response);
            // Replace markdown code blocks
            $response = preg_replace('/```(.*?)```/s', '<pre><code>$1</code></pre>', $response);
            $response = preg_replace('/`(.*?)`/', '<code>$1</code>', $response);
            // Replace newlines
            $response = nl2br($response);
        }
    }
}

include 'includes/header.php';
?>

<style>
/* Override default container to make it full width */
main.container {
    max-width: 100% !important;
    padding: 0 !important;
    margin: 0 !important;
    height: calc(100vh - 65px) !important; /* Adjust based on your header height */
    display: flex;
    flex-direction: column;
}

/* Hide footer for full-screen experience */
footer {
    display: none !important;
}

body {
    overflow: hidden; /* Prevent body scrolling */
}

.ai-container {
    width: 100%;
    background: var(--bg);
    display: flex;
    flex-direction: column;
    flex: 1;
    position: relative;
    border: none;
    border-radius: 0;
    box-shadow: none;
    height: 100%;
    max-height: none;
}
.ai-container::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: linear-gradient(90deg, #7928ca, #ff007f, #7928ca);
    background-size: 200% auto;
    animation: shine 3s linear infinite;
    z-index: 20;
}
@keyframes shine {
    to { background-position: 200% center; }
}
.ai-header {
    background: var(--surface);
    border-bottom: 1px solid var(--border);
    padding: 20px 30px;
    display: flex;
    align-items: center;
    gap: 20px;
    z-index: 10;
}
.ai-header-icon {
    width: 48px; height: 48px;
    border-radius: 14px;
    background: linear-gradient(135deg, #7928ca, #ff007f);
    display: flex; align-items: center; justify-content: center;
    font-size: 24px;
    box-shadow: 0 8px 16px rgba(121, 40, 202, 0.25);
    color: white;
}
.ai-header-info h2 {
    margin: 0; font-size: 20px; font-weight: 800;
    background: linear-gradient(135deg, #7928ca, #ff007f);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    letter-spacing: -0.5px;
}
.ai-header-info p {
    margin: 2px 0 0; font-size: 13px; color: var(--text-muted); font-weight: 500;
}
.ai-chat-area {
    flex: 1;
    overflow-y: auto;
    padding: 30px;
    display: flex;
    flex-direction: column;
    gap: 24px;
    background: var(--bg);
    scroll-behavior: smooth;
    max-width: 1000px;
    width: 100%;
    margin: 0 auto;
}
.ai-message {
    max-width: 82%;
    padding: 18px 24px;
    border-radius: 24px;
    line-height: 1.6;
    font-size: 15px;
    position: relative;
    box-shadow: var(--shadow-sm);
    animation: slideUp 0.3s var(--ease) forwards;
    opacity: 0;
    transform: translateY(10px);
}
@keyframes slideUp {
    to { opacity: 1; transform: translateY(0); }
}
.ai-message.bot {
    background: var(--surface);
    border: 1px solid var(--border);
    border-bottom-left-radius: 6px;
    align-self: flex-start;
    color: var(--text);
}
.ai-message.user {
    background: linear-gradient(135deg, #7928ca, #ff007f);
    color: white;
    border-bottom-right-radius: 6px;
    align-self: flex-end;
    box-shadow: 0 10px 25px rgba(121, 40, 202, 0.2);
}
.ai-message pre {
    background: #0f172a;
    color: #e2e8f0;
    padding: 16px;
    border-radius: 12px;
    overflow-x: auto;
    margin-top: 12px;
    border: 1px solid rgba(255,255,255,0.1);
}
.ai-message code {
    font-family: 'Consolas', monospace;
    font-size: 13.5px;
}
.ai-message:not(pre) > code {
    background: rgba(121, 40, 202, 0.1);
    color: #7928ca;
    padding: 2px 6px;
    border-radius: 6px;
}
.ai-message.user:not(pre) > code {
    background: rgba(255,255,255,0.2);
    color: white;
}
.ai-input-wrapper {
    background: var(--surface);
    border-top: 1px solid var(--border);
    padding: 20px 30px;
    display: flex;
    justify-content: center;
}
.ai-input-area {
    width: 100%;
    max-width: 1000px;
}
.ai-form {
    display: flex;
    gap: 12px;
    background: var(--bg);
    padding: 8px;
    border-radius: 20px;
    border: 1px solid var(--border);
    transition: all 0.3s ease;
}
.ai-form:focus-within {
    border-color: rgba(121, 40, 202, 0.4);
    box-shadow: 0 0 0 4px rgba(121, 40, 202, 0.1);
    background: var(--surface);
}
.ai-textarea {
    flex: 1;
    background: transparent;
    border: none;
    padding: 12px 16px;
    font-family: inherit;
    font-size: 15px;
    color: var(--text);
    resize: none;
    outline: none;
}
.ai-submit {
    background: linear-gradient(135deg, #7928ca, #ff007f);
    color: white;
    border: none;
    border-radius: 16px;
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s;
    align-self: flex-end;
}
.ai-submit:hover {
    transform: translateY(-2px) scale(1.05);
    box-shadow: 0 8px 20px rgba(121, 40, 202, 0.3);
}
.ai-submit svg {
    transition: transform 0.2s;
}
.ai-submit:hover svg {
    transform: translate(2px, -2px);
}
</style>

<div class="ai-container">
    <div class="ai-header">
        <div class="ai-header-icon">✨</div>
        <div class="ai-header-info">
            <h2>AI Tutor</h2>
            <p>Ваш персональный нейро-наставник</p>
        </div>
    </div>
    
    <div class="ai-chat-area" id="chatArea">
        <div class="ai-message bot">
            Привет! Я твой продвинутый ИИ-Ассистент. Опиши мне задачу, скинь кусок кода или задай любой вопрос по учебе. Я проанализирую всё и помогу найти идеальное решение! 🚀
        </div>
        
        <?php if ($prompt): ?>
            <div class="ai-message user" style="animation-delay: 0s;">
                <?= nl2br(htmlspecialchars($prompt)) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($response): ?>
            <div class="ai-message bot" style="animation-delay: 0.1s;">
                <?= $response ?>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="ai-input-wrapper">
        <div class="ai-input-area">
            <form method="POST" class="ai-form" onsubmit="document.getElementById('sendBtn').innerHTML = '<span style=\'font-size:18px;\'>⏳</span>';">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <textarea name="prompt" class="ai-textarea" rows="2" placeholder="Опишите задачу или вставьте код..." required></textarea>
                <button type="submit" id="sendBtn" class="ai-submit">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
// Auto scroll chat to bottom
const chatArea = document.getElementById('chatArea');
chatArea.scrollTop = chatArea.scrollHeight;

// Submit on Enter
document.querySelector('.ai-textarea').addEventListener('keypress', function (e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        this.closest('form').submit();
        document.getElementById('sendBtn').innerHTML = '⏳';
    }
});
</script>

<?php include 'includes/footer.php'; ?>
