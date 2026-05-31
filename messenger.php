<?php
require_once 'bootstrap.php';
requireAuth();

$pdo = db();
$currentUserId = currentUserId();
$receiverId = (int)($_GET['id'] ?? 0);

// Handle sending message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $receiverId) {
    if (csrf_validate($_POST['csrf_token'] ?? '')) {
        $msg = trim($_POST['message'] ?? '');
        $filePath = null;
        if (!empty($_FILES['attachment']['name'])) {
            $up = upload_file('attachment', 'uploads/chat');
            if ($up) $filePath = $up['path'];
        }
        
        if ($msg !== '' || $filePath !== null) {
            $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, file_path) VALUES (?, ?, ?, ?)")
                ->execute([$currentUserId, $receiverId, $msg, $filePath]);
            
            // Notify receiver
            notify($receiverId, 'message', 'Новое сообщение', 'У вас новое сообщение от ' . currentUserName(), 'messenger.php?id=' . $currentUserId);
            
            redirect('messenger.php?id=' . $receiverId);
        }
    }
}

// Mark as read
if ($receiverId) {
    $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ?")
        ->execute([$currentUserId, $receiverId]);
}

// Fetch chat list (conversations)
$chatList = db_all("
    SELECT DISTINCT 
        CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END as other_user_id,
        MAX(created_at) as last_msg_time
    FROM messages 
    WHERE sender_id = ? OR receiver_id = ?
    GROUP BY other_user_id
    ORDER BY last_msg_time DESC
", [$currentUserId, $currentUserId, $currentUserId]);

$conversations = [];
foreach ($chatList as $c) {
    $u = db_first("SELECT id, full_name, role, last_seen FROM users WHERE id = ?", [$c['other_user_id']]);
    if ($u) {
        $u['last_time'] = $c['last_msg_time'];
        $u['unread'] = (int)db_value("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND sender_id = ? AND is_read = 0", [$currentUserId, $c['other_user_id']]);
        $conversations[] = $u;
    }
}

// Fetch specific chat messages
$messages = [];
$otherUser = null;
$onlineStatus = '';
$isOnline = false;

if ($receiverId) {
    $otherUser = db_first("SELECT id, full_name, role, last_seen FROM users WHERE id = ?", [$receiverId]);
    if ($otherUser) {
        $messages = db_all("
            SELECT * FROM messages 
            WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
            ORDER BY created_at ASC
        ", [$currentUserId, $receiverId, $receiverId, $currentUserId]);
        
        $lastSeen = $otherUser['last_seen'] ?? null;
        if ($lastSeen) {
            $diff = time() - strtotime($lastSeen);
            if ($diff < 300) {
                $isOnline = true;
                $onlineStatus = 'В СЕТИ';
            } else {
                $onlineStatus = 'Был(а) ' . time_ago($lastSeen);
            }
        } else {
            $onlineStatus = 'Давно не был(а) в сети';
        }
    }
}

const PAGE_TITLE = 'Мессенджер';
include 'includes/header.php';
?>
<style>
    .chat-layout { display: grid; grid-template-columns: 320px 1fr; height: calc(100vh - 120px); background: var(--surface); border-radius: 20px; overflow: hidden; border: 1px solid var(--border); box-shadow: var(--shadow-md); margin-top: -10px; margin-bottom: 20px; }
    .chat-sidebar { border-right: 1px solid var(--border); display: flex; flex-direction: column; background: var(--surface-2); }
    .chat-main { display: flex; flex-direction: column; background: var(--surface); position: relative; }
    .chat-item { padding: 16px 20px; border-bottom: 1px solid var(--border); cursor: pointer; transition: 0.2s; display: flex; align-items: center; gap: 14px; text-decoration: none; color: inherit; }
    .chat-item:hover { background: rgba(0,0,0,0.03); }
    .chat-item.active { background: var(--primary-light); border-right: 4px solid var(--primary); }
    .chat-messages { flex: 1; overflow-y: auto; padding: 24px; display: flex; flex-direction: column; gap: 12px; background: #f9f9f9; }
    [data-theme="dark"] .chat-messages { background: #0f172a; }
    
    .msg-bubble { max-width: 65%; padding: 14px 18px; border-radius: 20px; font-size: 15px; line-height: 1.5; position: relative; box-shadow: 0 1px 2px rgba(0,0,0,0.05); word-break: break-word; }
    .msg-sent { align-self: flex-end; background: var(--primary); color: white; border-bottom-right-radius: 4px; }
    .msg-received { align-self: flex-start; background: var(--surface); color: var(--text); border-bottom-left-radius: 4px; border: 1px solid var(--border); }
    
    .chat-input-area { padding: 20px; background: var(--surface); border-top: 1px solid var(--border); }
    .chat-form { display: flex; gap: 12px; align-items: center; background: var(--surface-2); padding: 8px 12px; border-radius: 30px; border: 1px solid var(--border); }
    .chat-form input[type="text"] { flex: 1; border: none; background: transparent; outline: none; padding: 8px 12px; font-size: 15px; color: var(--text); }
    
    .attach-btn { cursor: pointer; padding: 8px; color: var(--text-muted); transition: 0.2s; display: flex; align-items: center; justify-content: center; border-radius: 50%; }
    .attach-btn:hover { color: var(--primary); background: rgba(0,0,0,0.05); }
    
    .send-btn { border-radius: 50%; width: 44px; height: 44px; padding: 0; display: flex; align-items: center; justify-content: center; background: var(--primary); color: white; border: none; cursor: pointer; transition: 0.2s; box-shadow: 0 4px 12px rgba(229, 9, 20, 0.3); }
    .send-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(229, 9, 20, 0.4); }
    
    .unread-badge { background: var(--primary); color: white; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 800; box-shadow: 0 2px 5px rgba(229,9,20,0.3); }
    
    .status-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; }
    .status-online { background: #10b981; box-shadow: 0 0 8px rgba(16, 185, 129, 0.4); }
    .status-offline { background: #9ca3af; }
    
    .msg-media { max-width: 100%; border-radius: 12px; margin-bottom: 8px; cursor: pointer; border: 1px solid rgba(0,0,0,0.1); }
    
    @media (max-width: 768px) {
        .chat-layout { grid-template-columns: 1fr; height: calc(100vh - 80px); margin-top: 0; border-radius: 0; border: none; border-top: 1px solid var(--border); }
        .chat-sidebar { display: <?= $receiverId ? 'none' : 'flex' ?>; }
        .chat-main { display: <?= $receiverId ? 'flex' : 'none' ?>; }
        .container { padding: 0; max-width: 100%; }
    }
</style>

<div class="chat-layout">
    <!-- Sidebar -->
    <div class="chat-sidebar">
        <div style="padding: 24px 20px; border-bottom: 1px solid var(--border); font-weight: 800; font-size: 20px; display: flex; align-items: center; justify-content: space-between;">
            <div>💬 Сообщения</div>
        </div>
        <div style="flex: 1; overflow-y: auto;">
            <?php if (empty($conversations)): ?>
                <div style="padding: 40px 20px; text-align: center; color: var(--text-muted);">
                    <i class="fi fi-rr-comment-alt" style="font-size: 48px; opacity: 0.5; margin-bottom: 16px; display: block;"></i>
                    Нет активных переписок
                </div>
            <?php else: ?>
                <?php foreach ($conversations as $conv): ?>
                    <?php 
                        $cIsOnline = false;
                        if ($conv['last_seen']) {
                            $cIsOnline = (time() - strtotime($conv['last_seen'])) < 300;
                        }
                    ?>
                    <a href="messenger.php?id=<?= $conv['id'] ?>" class="chat-item <?= $receiverId === $conv['id'] ? 'active' : '' ?>">
                        <div style="position: relative;">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($conv['full_name']) ?>&background=random&size=100" style="width: 48px; height: 48px; border-radius: 50%; box-shadow: var(--shadow-sm);">
                            <span class="status-dot <?= $cIsOnline ? 'status-online' : 'status-offline' ?>" style="position: absolute; bottom: 2px; right: 2px; border: 2px solid var(--surface-2);"></span>
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <div style="font-weight: 700; font-size: 15px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-bottom: 2px;"><?= e($conv['full_name']) ?></div>
                            <div style="font-size: 12px; color: var(--text-muted);"><?= $conv['role'] === 'teacher' ? '👨‍🏫 Преподаватель' : '🎓 Студент' ?></div>
                        </div>
                        <?php if ($conv['unread'] > 0): ?>
                            <span class="unread-badge"><?= $conv['unread'] ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Main Chat -->
    <div class="chat-main">
        <?php if (!$receiverId): ?>
            <div style="flex: 1; display: flex; flex-direction: column; justify-content: center; align-items: center; color: var(--text-muted); background: #f9f9f9;">
                <div style="font-size: 80px; margin-bottom: 24px; opacity: 0.5;">💬</div>
                <h2 style="font-size: 20px; font-weight: 800; color: var(--text);">Выберите чат для общения</h2>
                <p style="margin-top: 8px;">Выберите пользователя слева, чтобы начать диалог</p>
            </div>
        <?php elseif (!$otherUser): ?>
            <div style="padding: 40px; text-align: center;">Пользователь не найден</div>
        <?php else: ?>
            <!-- Header -->
            <div style="padding: 16px 24px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 16px; background: var(--surface); z-index: 10; box-shadow: 0 2px 10px rgba(0,0,0,0.02);">
                <a href="messenger.php" class="btn btn-ghost btn-sm" style="padding: 8px; min-width: 40px; display: none;" id="mobileBack"><i class="fi fi-rr-arrow-left"></i></a>
                <div style="position: relative;">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($otherUser['full_name']) ?>&background=random&size=100" style="width: 44px; height: 44px; border-radius: 50%;">
                </div>
                <div>
                    <div style="font-weight: 800; font-size: 16px; margin-bottom: 2px;"><?= e($otherUser['full_name']) ?></div>
                    <div style="font-size: 12px; <?= $isOnline ? 'color: #10b981; font-weight: 700;' : 'color: var(--text-muted);' ?>">
                        <?= $onlineStatus ?>
                    </div>
                </div>
                <div style="margin-left: auto;">
                    <a href="student.php?id=<?= $otherUser['id'] ?>" class="btn btn-ghost btn-sm" title="Профиль"><i class="fi fi-rr-user"></i></a>
                </div>
            </div>

            <!-- Messages -->
            <div class="chat-messages" id="chatWindow">
                <?php if (empty($messages)): ?>
                    <div style="text-align: center; color: var(--text-muted); margin-top: auto; margin-bottom: auto;">
                        <div style="font-size: 40px; margin-bottom: 16px;">👋</div>
                        Напишите первое сообщение, чтобы начать диалог.
                    </div>
                <?php else: ?>
                    <?php 
                        $lastDate = '';
                        foreach ($messages as $m): 
                            $currDate = date('d.m.Y', strtotime($m['created_at']));
                            if ($currDate !== $lastDate):
                    ?>
                        <div style="text-align: center; margin: 16px 0;">
                            <span style="background: rgba(0,0,0,0.05); padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 700; color: var(--text-muted);">
                                <?= $currDate === date('d.m.Y') ? 'Сегодня' : $currDate ?>
                            </span>
                        </div>
                    <?php 
                            $lastDate = $currDate;
                            endif; 
                    ?>
                        <div class="msg-bubble <?= $m['sender_id'] == $currentUserId ? 'msg-sent' : 'msg-received' ?>">
                            
                            <?php if ($m['file_path']): ?>
                                <?php $ext = strtolower(pathinfo($m['file_path'], PATHINFO_EXTENSION)); ?>
                                <div style="margin-bottom: <?= $m['message'] ? '8px' : '0' ?>;">
                                    <?php if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])): ?>
                                        <img src="<?= e($m['file_path']) ?>" class="msg-media" onclick="window.open(this.src, '_blank')">
                                    <?php elseif (in_array($ext, ['mp4', 'webm', 'mov'])): ?>
                                        <video controls class="msg-media" style="max-height: 250px;">
                                            <source src="<?= e($m['file_path']) ?>" type="video/<?= $ext ?>">
                                        </video>
                                    <?php elseif (in_array($ext, ['mp3', 'wav', 'ogg', 'm4a'])): ?>
                                        <audio controls style="max-width: 100%; height: 40px;">
                                            <source src="<?= e($m['file_path']) ?>">
                                        </audio>
                                    <?php else: ?>
                                        <a href="<?= e($m['file_path']) ?>" target="_blank" style="color: inherit; text-decoration: none; display: flex; align-items: center; gap: 8px; background: rgba(0,0,0,0.1); padding: 8px 12px; border-radius: 8px;">
                                            <i class="fi fi-rr-document" style="font-size: 20px;"></i>
                                            <div>
                                                <div style="font-weight: 700; font-size: 13px;">Файл вложения</div>
                                                <div style="font-size: 11px; opacity: 0.8;"><?= strtoupper($ext) ?></div>
                                            </div>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($m['message'] !== ''): ?>
                                <div><?= nl2br(e($m['message'])) ?></div>
                            <?php endif; ?>
                            
                            <div style="font-size: 10px; opacity: 0.8; margin-top: 6px; text-align: right; display: flex; justify-content: flex-end; align-items: center; gap: 4px;">
                                <?= date('H:i', strtotime($m['created_at'])) ?>
                                <?php if ($m['sender_id'] == $currentUserId): ?>
                                    <span><?= $m['is_read'] ? '✓✓' : '✓' ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Input Area -->
            <div class="chat-input-area">
                <form method="POST" enctype="multipart/form-data" class="chat-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    
                    <label class="attach-btn" title="Прикрепить фото, видео или голос">
                        <i class="fi fi-rr-clip" style="font-size: 20px;"></i>
                        <input type="file" name="attachment" style="display: none;" accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.zip">
                    </label>
                    
                    <input type="text" name="message" placeholder="Напишите сообщение..." autocomplete="off" autofocus>
                    
                    <button type="submit" class="send-btn" title="Отправить">
                        <i class="fi fi-rr-paper-plane"></i>
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    const chatWindow = document.getElementById('chatWindow');
    if (chatWindow) {
        chatWindow.scrollTop = chatWindow.scrollHeight;
    }
    
    // Auto-refresh chat every 15 seconds if a chat is open
    <?php if ($receiverId): ?>
    setInterval(() => {
        // location.reload(); 
    }, 15000);
    <?php endif; ?>
    
    // File input visual feedback
    const fileInput = document.querySelector('input[name="attachment"]');
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            if (this.files && this.files.length > 0) {
                const attachBtn = this.parentElement;
                attachBtn.style.color = 'var(--primary)';
                attachBtn.style.background = 'rgba(229,9,20,0.1)';
            }
        });
    }

    // Handle mobile back button
    if (window.innerWidth <= 768) {
        const backBtn = document.getElementById('mobileBack');
        if (backBtn) {
            backBtn.style.display = 'inline-flex';
        }
    }
</script>

<?php include 'includes/footer.php'; ?>
