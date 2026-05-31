<?php
/**
 * ============================================================================
 * DEUTSCHBLITZ — VideoProcessor
 * Отвечает за:
 *   1. Безопасную валидацию и загрузку видеофайла (.mp4)
 *   2. Локальную конвертацию видео в аудио (.mp3) через FFmpeg
 * ============================================================================
 */

declare(strict_types=1);

namespace Deutschblitz\AI;

use finfo;
use RuntimeException;

require_once __DIR__ . '/AIPipelineConfig.php';

class VideoProcessor
{
    /**
     * Шаг 1: Безопасное сохранение загруженного видеофайла.
     *
     * @param array $fileArray Массив элемента из $_FILES (например, $_FILES['video'])
     * @return string Абсолютный путь к сохраненному видеофайлу
     * @throws RuntimeException При ошибках валидации или сохранения
     */
    public function uploadVideo(array $fileArray): string
    {
        // 1. Проверка наличия системных ошибок загрузки
        if (!isset($fileArray['error']) || $fileArray['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Ошибка загрузки файла. Код ошибки: ' . ($fileArray['error'] ?? 'Неизвестно'));
        }

        $tmpName = $fileArray['tmp_name'];
        if (!is_uploaded_file($tmpName)) {
            throw new RuntimeException('Файл не был загружен через HTTP POST.');
        }

        // 2. Проверка размера файла (лимит 500 МБ для локальной загрузки)
        $maxBytes = 500 * 1024 * 1024;
        if ($fileArray['size'] > $maxBytes) {
            throw new RuntimeException('Превышен максимальный размер файла (500 МБ).');
        }

        // 3. Безопасная проверка MIME-типа через finfo (не доверяем расширению от клиента)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($tmpName);

        $allowedMimes = ['video/mp4', 'video/webm', 'video/quicktime'];
        if (!in_array($mimeType, $allowedMimes, true)) {
            throw new RuntimeException(sprintf('Недопустимый формат файла (%s). Разрешены только MP4, WebM, MOV.', $mimeType));
        }

        // 4. Генерация безопасного случайного имени файла для предотвращения коллизий и атак
        $extension = 'mp4'; // Приводим к стандарту
        $safeFileName = sprintf('%s_%s.%s', date('Ymd_His'), bin2hex(random_bytes(8)), $extension);
        $destination = AIPipelineConfig::getUploadsVideoDir() . '/' . $safeFileName;

        // 5. Перемещение файла
        if (!move_uploaded_file($tmpName, $destination)) {
            throw new RuntimeException('Не удалось сохранить видеофайл в директорию загрузок.');
        }

        return $destination;
    }

    /**
     * Шаг 2: Извлечение аудиодорожки из видео с помощью FFmpeg.
     * Оптимизирует размер файла для быстрой отправки в ИИ-сервис.
     *
     * @param string $videoPath Абсолютный путь к исходному видеофайлу
     * @return string Абсолютный путь к извлеченному аудиофайлу (.mp3)
     * @throws RuntimeException Если FFmpeg не установлен или произошла ошибка конвертации
     */
    public function extractAudio(string $videoPath): string
    {
        if (!file_exists($videoPath)) {
            throw new RuntimeException('Исходный видеофайл для извлечения аудио не найден.');
        }

        // Проверка доступности функции shell_exec в настройках PHP
        if (!function_exists('shell_exec')) {
            throw new RuntimeException('Функция shell_exec отключена в php.ini. Извлечение аудио невозможно.');
        }

        // Формируем путь для выходного файла
        $pathInfo = pathinfo($videoPath);
        $audioFileName = $pathInfo['filename'] . '.mp3';
        $audioDestPath = AIPipelineConfig::getUploadsAudioDir() . '/' . $audioFileName;

        // Удаляем старый файл, если он случайно существует
        if (file_exists($audioDestPath)) {
            unlink($audioDestPath);
        }

        /**
         * Формируем команду FFmpeg.
         * Параметры:
         *   -i          : входной файл
         *   -vn         : отключить обработку видео (video no) — берем только аудио
         *   -acodec libmp3lame : кодек MP3
         *   -ac 1       : свести в 1 канал (моно) — стерео для распознавания речи не нужно
         *   -ar 16000   : частота дискретизации 16 кГц (стандарт для Whisper API, экономит вес)
         *   -b:a 64k    : битрейт 64 кбит/с (достаточно для четкого голоса)
         *   2>&1        : перенаправление потока ошибок в стандартный вывод для логирования
         */
        $cmd = sprintf(
            '%s -i %s -vn -acodec libmp3lame -ac 1 -ar 16000 -b:a 64k %s 2>&1',
            escapeshellcmd(AIPipelineConfig::FFMPEG_BIN),
            escapeshellarg($videoPath),
            escapeshellarg($audioDestPath)
        );

        // Выполняем команду
        $output = shell_exec($cmd);

        // Проверяем, создался ли файл и имеет ли он размер больше 0
        if (!file_exists($audioDestPath) || filesize($audioDestPath) === 0) {
            // Если произошла ошибка, логируем вывод FFmpeg для отладки
            $errorLog = AIPipelineConfig::getUploadsAudioDir() . '/ffmpeg_error.log';
            file_put_contents($errorLog, $output ?? 'Пустой ответ shell_exec');

            throw new RuntimeException('Ошибка FFmpeg при извлечении аудио. Проверьте логи: ' . $errorLog);
        }

        // Whisper API принимает файлы до 25 МБ. Проверим результат сжатия.
        $maxWhisperSize = 25 * 1024 * 1024;
        if (filesize($audioDestPath) > $maxWhisperSize) {
            throw new RuntimeException('Даже после сжатия аудиофайл превышает лимит Whisper API в 25 МБ. Требуется разбиение на чанки.');
        }

        return $audioDestPath;
    }
}
