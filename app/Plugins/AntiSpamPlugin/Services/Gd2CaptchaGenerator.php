<?php

declare(strict_types=1);

namespace App\Plugins\AntiSpamPlugin\Services;

final class Gd2CaptchaGenerator
{
    public function generateCaptcha(int $length = 5): array
    {
        $chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $code = '';
        $max = strlen($chars) - 1;
        for ($i = 0; $i < $length; $i++) {
            $code .= $chars[random_int(0, $max)];
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $_SESSION['gd2_captcha_phrase'] = strtolower($code);
        $_SESSION['gd2_captcha_expires'] = time() + 600;

        $width = 160;
        $height = 50;

        if (extension_loaded('gd') && function_exists('imagecreatetruecolor')) {
            $image = imagecreatetruecolor($width, $height);
            if ($image !== false) {
                $bg = imagecolorallocate($image, 15, 23, 42);
                $textColor = imagecolorallocate($image, 99, 102, 241);
                $noiseColor = imagecolorallocate($image, 51, 65, 85);
                $gridColor = imagecolorallocate($image, 30, 41, 59);

                $bgVal = is_int($bg) ? $bg : 0;
                $textVal = is_int($textColor) ? $textColor : 0;
                $noiseVal = is_int($noiseColor) ? $noiseColor : 0;
                $gridVal = is_int($gridColor) ? $gridColor : 0;

                imagefill($image, 0, 0, $bgVal);

                for ($i = 0; $i < 10; $i++) {
                    imageline($image, random_int(0, $width), random_int(0, $height), random_int(0, $width), random_int(0, $height), $gridVal);
                }

                for ($i = 0; $i < 150; $i++) {
                    imagesetpixel($image, random_int(0, $width), random_int(0, $height), $noiseVal);
                }

                for ($i = 0; $i < $length; $i++) {
                    $char = substr($code, $i, 1);
                    $x = 20 + ($i * 24) + random_int(-2, 2);
                    $y = random_int(12, 18);
                    imagechar($image, 5, $x, $y, $char, $textVal);
                }

                ob_start();
                imagepng($image);
                $pngData = (string)ob_get_clean();
                imagedestroy($image);

                $base64 = 'data:image/png;base64,' . base64_encode($pngData);
            } else {
                $svg = "<svg xmlns='http://www.w3.org/2000/svg' width='{$width}' height='{$height}' viewBox='0 0 {$width} {$height}'>";
                $svg .= "<rect width='100%' height='100%' fill='#0f172a'/>";
                $svg .= "<text x='50%' y='60%' dominant-baseline='middle' text-anchor='middle' fill='#818cf8' font-family='monospace' font-size='22' font-weight='bold' letter-spacing='6'>{$code}</text>";
                $svg .= "</svg>";
                $base64 = 'data:image/svg+xml;base64,' . base64_encode($svg);
            }
        } else {
            $svg = "<svg xmlns='http://www.w3.org/2000/svg' width='{$width}' height='{$height}' viewBox='0 0 {$width} {$height}'>";
            $svg .= "<rect width='100%' height='100%' fill='#0f172a'/>";
            $svg .= "<text x='50%' y='60%' dominant-baseline='middle' text-anchor='middle' fill='#818cf8' font-family='monospace' font-size='22' font-weight='bold' letter-spacing='6'>{$code}</text>";
            $svg .= "</svg>";
            $base64 = 'data:image/svg+xml;base64,' . base64_encode($svg);
        }

        return [
            'image' => $base64,
            'code' => $code,
        ];
    }

    public function verify(?string $input): bool
    {
        if (empty($input)) {
            return false;
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $stored = (string)($_SESSION['gd2_captcha_phrase'] ?? '');
        $expires = (int)($_SESSION['gd2_captcha_expires'] ?? 0);

        unset($_SESSION['gd2_captcha_phrase'], $_SESSION['gd2_captcha_expires']);

        if ($stored === '' || time() > $expires) {
            return false;
        }

        return hash_equals(strtolower(trim($stored)), strtolower(trim($input)));
    }

    public function generatePhrase(int $length = 5): string
    {
        $res = $this->generateCaptcha($length);
        return (string)($res['code'] ?? '');
    }
}
