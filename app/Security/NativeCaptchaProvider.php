<?php

declare(strict_types=1);

namespace App\Security;

use App\Application\Contracts\CaptchaProviderInterface;
use App\Core\Path;

final class NativeCaptchaProvider implements CaptchaProviderInterface
{
    private string $signingKey;
    private int $ttlSeconds;
    private string $nonceStorePath;

    public function __construct(
        ?string $secretKey = null,
        int $ttlSeconds = 600,
        ?string $nonceStorePath = null
    ) {
        $this->signingKey = Encryption::deriveKey('captcha:native:v1', $secretKey);
        $this->ttlSeconds = max(60, $ttlSeconds);
        $this->nonceStorePath = $nonceStorePath ?? Path::storage('framework/cache/captcha_nonces.json');
    }

    public function generateChallenge(?string $remoteIp = null): array
    {
        $left = random_int(3, 19);
        $right = random_int(2, 15);
        $ops = ['+', '-'];
        $op = $ops[random_int(0, 1)];
        if ($op === '-' && $right >= $left) {
            [$left, $right] = [$right + 2, $left];
        }

        $answer = $op === '+' ? (string)($left + $right) : (string)($left - $right);
        $expression = "{$left} {$op} {$right} = ?";
        $nonce = bin2hex(random_bytes(12));
        $expiresAt = time() + $this->ttlSeconds;

        $payload = [
            'n' => $nonce,
            'e' => $expiresAt,
            'ip' => $remoteIp !== null && $remoteIp !== '' ? hash_hmac('sha256', $remoteIp, $this->signingKey) : '',
            'a' => hash_hmac('sha256', $nonce . ':' . $answer, $this->signingKey),
        ];

        $encodedPayload = rtrim(strtr(base64_encode((string)json_encode($payload)), '+/', '-_'), '=');
        $signature = hash_hmac('sha256', $encodedPayload, $this->signingKey);
        $challengeToken = $encodedPayload . '.' . $signature;

        return [
            'challenge_token' => $challengeToken,
            'question' => $expression,
            'svg_data_uri' => $this->renderSvgDataUri($expression),
            'expires_at' => $expiresAt,
        ];
    }

    public function verify(?string $token, ?string $remoteIp = null): bool
    {
        if ($token === null || trim($token) === '' || !str_contains($token, ':')) {
            return false;
        }

        [$challengeToken, $userAnswer] = explode(':', trim($token), 2);
        $userAnswer = trim($userAnswer);
        if ($challengeToken === '' || $userAnswer === '' || !str_contains($challengeToken, '.')) {
            return false;
        }

        [$encodedPayload, $signature] = explode('.', $challengeToken, 2);
        $expectedSig = hash_hmac('sha256', $encodedPayload, $this->signingKey);
        if (!hash_equals($expectedSig, $signature)) {
            return false;
        }

        $rawJson = base64_decode(strtr($encodedPayload, '-_', '+/'), true);
        if (!is_string($rawJson)) {
            return false;
        }

        $payload = json_decode($rawJson, true);
        if (!is_array($payload)) {
            return false;
        }

        $expiresAt = (int)($payload['e'] ?? 0);
        $nonce = (string)($payload['n'] ?? '');
        $expectedAnswerHash = (string)($payload['a'] ?? '');
        $boundIpHash = (string)($payload['ip'] ?? '');

        if ($nonce === '' || $expectedAnswerHash === '' || time() > $expiresAt) {
            return false;
        }

        if ($boundIpHash !== '' && $remoteIp !== null && $remoteIp !== '') {
            $actualIpHash = hash_hmac('sha256', $remoteIp, $this->signingKey);
            if (!hash_equals($boundIpHash, $actualIpHash)) {
                return false;
            }
        }

        $actualAnswerHash = hash_hmac('sha256', $nonce . ':' . $userAnswer, $this->signingKey);
        if (!hash_equals($expectedAnswerHash, $actualAnswerHash)) {
            return false;
        }

        return $this->consumeNonce($nonce, $expiresAt);
    }

    private function consumeNonce(string $nonce, int $expiresAt): bool
    {
        $dir = dirname($this->nonceStorePath);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }

        $handle = @fopen($this->nonceStorePath, 'c+');
        if ($handle === false) {
            return false;
        }

        if (!flock($handle, LOCK_EX)) {
            fclose($handle);
            return false;
        }

        try {
            rewind($handle);
            $raw = stream_get_contents($handle);
            $store = is_string($raw) && $raw !== '' ? (json_decode($raw, true) ?? []) : [];
            if (!is_array($store)) {
                $store = [];
            }

            $now = time();
            foreach ($store as $key => $exp) {
                if ((int)$exp < $now) {
                    unset($store[$key]);
                }
            }

            if (isset($store[$nonce])) {
                return false;
            }

            $store[$nonce] = $expiresAt;
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, (string)json_encode($store));
            fflush($handle);

            return true;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function renderSvgDataUri(string $expression): string
    {
        $escaped = htmlspecialchars($expression, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $y1 = random_int(8, 32);
        $y2 = random_int(10, 34);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="140" height="42" viewBox="0 0 140 42">'
            . '<rect width="140" height="42" rx="6" fill="#18181b"/>'
            . '<line x1="8" y1="' . $y1 . '" x2="132" y2="' . $y2 . '" stroke="#3f3f46" stroke-width="1.5"/>'
            . '<text x="70" y="27" text-anchor="middle" fill="#f4f4f5" font-family="monospace" font-size="18" font-weight="bold">'
            . $escaped
            . '</text></svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
