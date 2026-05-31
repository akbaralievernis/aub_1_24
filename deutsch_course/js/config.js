/**
 * DeutschBlitz - Configuration & API Utilities
 */
window.API_CONFIG = window.API_CONFIG || {
    USE_BACKEND: true,
    BASE_URL: './api',
    USER_ID: 1
};

API_CONFIG.ENDPOINTS = {
    SUBTITLES:       `${API_CONFIG.BASE_URL}/subtitles.php`,
    DICTIONARY:      `${API_CONFIG.BASE_URL}/dictionary.php`,
    DICT_BATCH:      `${API_CONFIG.BASE_URL}/dictionary.php`,
    USER_WORDS:      `${API_CONFIG.BASE_URL}/dictionary.php`,
    SAVE_WORD:       `${API_CONFIG.BASE_URL}/dictionary.php`,
    DELETE_WORD:     `${API_CONFIG.BASE_URL}/dictionary.php`,
    VIDEOS:          `${API_CONFIG.BASE_URL}/videos.php`,
};

async function apiRequest(url, options = {}) {
    try {
        const resp = await fetch(url, {
            headers: { 'Content-Type': 'application/json', ...options.headers },
            ...options
        });
        if (!resp.ok) {
            const errorText = await resp.text();
            console.error('API Error:', errorText);
            showToast('Ошибка сервера', 'error');
            return null;
        }
        const data = await resp.json();
        return data.success ? data.data : null;
    } catch (err) {
        console.error('Network Error:', err);
        showToast('Ошибка сети', 'error');
        return null;
    }
}
