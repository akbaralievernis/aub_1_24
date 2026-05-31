<?php
/**
 * ============================================================================
 * DEUTSCHBLITZ — AIPipelineConfig
 * Класс конфигурации для AI-модуля.
 * ============================================================================
 */

declare(strict_types=1);

namespace Deutschblitz\AI;

class AIPipelineConfig
{
    // ─── API КЛЮЧИ (ЗАГЛУШКИ ПО ТЗ) ─────────────────────────────────────────
    public const OPENAI_API_KEY = 'YOUR_OPENAI_API_KEY';
    public const DEEPL_API_KEY  = 'YOUR_DEEPL_API_KEY';

    // ─── НАСТРОЙКИ БАЗЫ ДАННЫХ ──────────────────────────────────────────────
    public const DB_HOST    = 'localhost';
    public const DB_NAME    = 'deutschblitz';
    public const DB_USER    = 'root';
    public const DB_PASS    = '';
    public const DB_CHARSET = 'utf8mb4';

    // ─── ПУТИ ФАЙЛОВОЙ СИСТЕМЫ ──────────────────────────────────────────────
    public static function getUploadsVideoDir(): string
    {
        $dir = dirname(__DIR__, 2) . '/uploads/videos';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    public static function getUploadsAudioDir(): string
    {
        $dir = dirname(__DIR__, 2) . '/uploads/audio';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    /**
     * Путь к исполняемому файлу FFmpeg в системе.
     * Если FFmpeg добавлен в PATH, достаточно указать 'ffmpeg'.
     */
    public const FFMPEG_BIN = 'ffmpeg';
}
