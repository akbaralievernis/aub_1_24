<?php
declare(strict_types=1);

/**
 * Простая реализация TOTP (RFC 6238) для двухфакторной аутентификации.
 *  - Совместима с Google Authenticator, Authy, 1Password, FreeOTP.
 *  - Не требует внешних библиотек.
 *  - Алгоритм: HMAC-SHA1, период 30 с, 6 цифр.
 */

if (!class_exists('Totp', false)) {

final class Totp
{
    private const PERIOD = 30;
    private const DIGITS = 6;

    /**
     * Сгенерировать новый секрет (Base32-строка, 16 символов).
     */
    public static function generateSecret(int $length = 16): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= $alphabet[random_int(0, 31)];
        }
        return $secret;
    }

    /**
     * Сформировать otpauth://-URI для QR-кода.
     *
     * @param string $issuer       Имя сервиса (показывается в приложении)
     * @param string $accountName  E-mail или логин пользователя
     */
    public static function provisioningUri(string $secret, string $accountName, string $issuer): string
    {
        $label = rawurlencode($issuer . ':' . $accountName);
        $params = http_build_query([
            'secret'    => $secret,
            'issuer'    => $issuer,
            'algorithm' => 'SHA1',
            'digits'    => self::DIGITS,
            'period'    => self::PERIOD,
        ]);
        return "otpauth://totp/{$label}?{$params}";
    }

    /**
     * Получить текущий код. Можно передать смещение (±N периодов) для проверки.
     */
    public static function code(string $secret, int $timestamp = null, int $offset = 0): string
    {
        $time = (int) floor((($timestamp ?? time()) / self::PERIOD)) + $offset;
        $hash = hash_hmac('sha1', pack('N*', 0, $time), self::base32Decode($secret), true);
        $byte = ord($hash[19]) & 0x0F;
        $value = ((ord($hash[$byte]) & 0x7F) << 24)
               | ((ord($hash[$byte + 1]) & 0xFF) << 16)
               | ((ord($hash[$byte + 2]) & 0xFF) << 8)
               | ( ord($hash[$byte + 3]) & 0xFF);
        return str_pad((string) ($value % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * Проверить введённый пользователем код. Учитывает ±1 окно (для рассинхрона часов).
     */
    public static function verify(string $secret, string $userCode, int $tolerance = 1): bool
    {
        $userCode = preg_replace('/\s+/', '', $userCode);
        if (!ctype_digit($userCode) || strlen($userCode) !== self::DIGITS) return false;

        for ($i = -$tolerance; $i <= $tolerance; $i++) {
            if (hash_equals(self::code($secret, null, $i), $userCode)) return true;
        }
        return false;
    }

    /** Base32 → binary (для секрета) */
    private static function base32Decode(string $input): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $input    = strtoupper(rtrim($input, '='));
        $output   = '';
        $buffer   = 0;
        $bitsLeft = 0;

        for ($i = 0, $len = strlen($input); $i < $len; $i++) {
            $val = strpos($alphabet, $input[$i]);
            if ($val === false) continue;
            $buffer   = ($buffer << 5) | $val;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output   .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }
        return $output;
    }
}

} // class_exists guard
