</main>

<footer class="site-footer" role="contentinfo">
    <div class="container footer-grid">

        <div class="footer-brand">
            <div class="footer-logo">
                <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" width="40" height="40">
                    <circle cx="50" cy="50" r="22" fill="url(#grad_logo_f)"/>
                    <ellipse cx="50" cy="50" rx="42" ry="14" transform="rotate(-25 50 50)" stroke="var(--primary)" stroke-width="4" stroke-linecap="round" fill="none"/>
                    <defs>
                        <linearGradient id="grad_logo_f" x1="28" y1="28" x2="72" y2="72" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="var(--primary)"/>
                            <stop offset="100%" stop-color="#ff4d4d"/>
                        </linearGradient>
                    </defs>
                </svg>
                <span class="footer-logo-text">
                    <span class="logo-accent">Oku</span><span class="logo-text-space">Space</span>
                </span>
            </div>
            <p class="footer-tagline">Студенческий портал МФТИТ&nbsp;ОшГУ — учись, твори, побеждай.</p>
        </div>

        <nav class="footer-col" aria-label="Платформа">
            <h4>Платформа</h4>
            <a href="/index.php"      class="footer-link"><?= __('home') ?></a>
            <a href="/students.php"   class="footer-link"><?= __('students') ?></a>
            <a href="/projects.php"   class="footer-link"><?= __('projects') ?></a>
            <a href="/leaderboard.php" class="footer-link"><?= __('leaderboard') ?></a>
        </nav>

        <nav class="footer-col" aria-label="Сервисы">
            <h4>Сервисы</h4>
            <a href="/deutsch.php"   class="footer-link"><?= __('german_course') ?></a>
            <a href="/gallery.php"   class="footer-link"><?= __('gallery') ?></a>
            <a href="/help_board.php" class="footer-link"><?= __('help_board') ?></a>
            <a href="/premium.php"   class="footer-link">Premium · ИИ</a>
        </nav>

        <div class="footer-col footer-meta">
            <h4>Контакты</h4>
            <p class="footer-link">МФТИТ ОшГУ · АУБ-1-24</p>
            <p class="footer-link" style="font-size:12px;opacity:.7;">PHP <?= PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION ?> · v<?= e(defined('APP_VERSION') ? APP_VERSION : '1.0.0') ?></p>
        </div>
    </div>

    <div class="container footer-bottom">
        <p>&copy; <?= date('Y') ?> OkuSpace. Все права защищены.</p>
        <p class="footer-bottom-meta">
            <a href="/index.php" class="footer-link">Главная</a>
            <span aria-hidden="true">·</span>
            <a href="/login.php" class="footer-link">Войти</a>
        </p>
    </div>
</footer>

<?php if (isset($_SESSION['user_id'])): ?>
<script>document.body.dataset.authenticated = '1';</script>
<?php endif; ?>

</body>
</html>
