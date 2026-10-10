<?php

declare(strict_types=1);

namespace App\Security;

class HoneypotProtection
{
    private string $honeyFieldName;
    private string $timeFieldName;
    private string $sigFieldName;
    private int $minimumSeconds;
    private int $maximumSeconds;
    private string $secretKey;

    public function __construct(
        string $honeyFieldName = 'my_name_field',
        string $timeFieldName = '_form_time',
        string|int $sigFieldName = '_form_time_sig',
        int $minimumSeconds = 2,
        int $maximumSeconds = 7200,
        ?string $secretKey = null
    ) {
        $this->honeyFieldName = $honeyFieldName;
        $this->timeFieldName = $timeFieldName;
        if (is_int($sigFieldName)) {
            $this->sigFieldName = '_form_time_sig';
            $this->minimumSeconds = $sigFieldName;
        } else {
            $this->sigFieldName = $sigFieldName;
            $this->minimumSeconds = $minimumSeconds;
        }
        $this->maximumSeconds = $maximumSeconds;
        $this->secretKey = $secretKey ?? (string)($_ENV['APP_KEY'] ?? ($_ENV['JWT_SECRET'] ?? 'default-honeypot-secret-key'));
    }

    public function generateFormFields(): string
    {
        $time = time();
        $sig = hash_hmac('sha256', (string)$time, $this->secretKey);

        return sprintf(
            '<div class="honeypot-field" aria-hidden="true" style="display:none !important;"><input type="text" name="%s" value="" tabindex="-1" autocomplete="off"><input type="hidden" name="%s" value="%d"><input type="hidden" name="%s" value="%s"></div>',
            sanitize($this->honeyFieldName),
            sanitize($this->timeFieldName),
            $time,
            sanitize($this->sigFieldName),
            $sig
        );
    }

    public function isSpam(array $data): bool
    {
        if (!empty($data[$this->honeyFieldName])) {
            return true;
        }

        if (isset($data[$this->timeFieldName])) {
            $submittedTime = (int)$data[$this->timeFieldName];
            $now = time();
            $elapsed = $now - $submittedTime;

            if ($elapsed < $this->minimumSeconds || $elapsed > $this->maximumSeconds) {
                return true;
            }

            if (isset($data[$this->sigFieldName])) {
                $expectedSig = hash_hmac('sha256', (string)$submittedTime, $this->secretKey);
                if (!hash_equals($expectedSig, (string)$data[$this->sigFieldName])) {
                    return true;
                }
            }
        }

        return false;
    }
}
