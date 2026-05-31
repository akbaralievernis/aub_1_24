<?php
declare(strict_types=1);

/**
 * Лёгкий почтовый клиент.
 *  - Использует встроенную mail() (доступна на InfinityFree)
 *  - Заголовки From / Reply-To берёт из portal_settings:
 *      mail_from_name, mail_from_address, mail_reply_to
 *  - HTML-сообщения с базовой обёрткой
 *  - Никогда не блокирует поток: при ошибке возвращает false и пишет в error_log
 */

if (!function_exists('send_mail')) {

function _oku_mail_from(): array
{
    $name = trim(get_setting('mail_from_name', 'OkuSpace'));
    $addr = trim(get_setting('mail_from_address', ''));
    if ($addr === '') {
        // дефолт: noreply@<host>
        $host = $_SERVER['HTTP_HOST'] ?? 'okuspace.local';
        $addr = 'noreply@' . preg_replace('/[^a-z0-9.\-]/i', '', $host);
    }
    return [$name, $addr];
}

function _oku_mail_template(string $subject, string $bodyHtml): string
{
    return <<<HTML
<!doctype html>
<html lang="ru"><head><meta charset="UTF-8"><title>{$subject}</title></head>
<body style="margin:0;padding:0;background:#f8fafc;font-family:'Segoe UI',Arial,sans-serif;color:#0f172a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f8fafc;padding:32px 16px;">
  <tr><td align="center">
    <table role="presentation" width="100%" style="max-width:600px;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,.04);">
      <tr><td style="background:#e50914;padding:20px 28px;color:#fff;font-weight:800;font-size:22px;letter-spacing:-0.4px;">
        OkuSpace
      </td></tr>
      <tr><td style="padding:32px 28px;font-size:15px;line-height:1.6;">
        {$bodyHtml}
      </td></tr>
      <tr><td style="padding:18px 28px;background:#f1f5f9;font-size:12px;color:#64748b;text-align:center;">
        Это автоматическое письмо OkuSpace · МФТИТ ОшГУ.<br>
        Если оно пришло вам по ошибке — просто игнорируйте.
      </td></tr>
    </table>
  </td></tr>
</table>
</body></html>
HTML;
}

/**
 * Отправка письма.
 *
 * @param string $to        E-mail получателя
 * @param string $subject   Тема
 * @param string $bodyHtml  HTML-тело (без <html>, оборачивается в шаблон)
 * @param string $altText   Резервный plain-text
 * @return bool             Успех / ошибка
 */
function send_mail(string $to, string $subject, string $bodyHtml, string $altText = ''): bool
{
    $to = trim($to);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        error_log('[OkuSpace mail] invalid recipient: ' . $to);
        return false;
    }

    // Не отправляем письма в dev-режиме — пишем в лог
    if (defined('DEBUG') && DEBUG) {
        error_log("[OkuSpace mail · DEV-MODE] to={$to} subject={$subject}");
        return true;
    }

    [$fromName, $fromAddr] = _oku_mail_from();
    $replyTo = trim(get_setting('mail_reply_to', $fromAddr));

    // MIME boundary
    $boundary = '=_OKU_' . bin2hex(random_bytes(8));

    $html = _oku_mail_template($subject, $bodyHtml);
    $text = $altText !== '' ? $altText : strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $bodyHtml));

    $headers   = [];
    $headers[] = 'From: ' . _oku_mail_encode($fromName) . ' <' . $fromAddr . '>';
    $headers[] = 'Reply-To: ' . $replyTo;
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
    $headers[] = 'X-Mailer: OkuSpace';

    $body  = "--{$boundary}\r\n";
    $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $body .= $text . "\r\n\r\n";
    $body .= "--{$boundary}\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $body .= $html . "\r\n\r\n";
    $body .= "--{$boundary}--";

    $ok = @mail($to, _oku_mail_encode($subject), $body, implode("\r\n", $headers));
    if (!$ok) {
        error_log("[OkuSpace mail] mail() returned false for {$to}");
    }
    return $ok;
}

function _oku_mail_encode(string $str): string
{
    return '=?UTF-8?B?' . base64_encode($str) . '?=';
}

} // function_exists guard
