<?php

declare(strict_types=1);

namespace App\Security;

class HoneypotProtection
{
    private string $honeyFieldName;
    private string $timeFieldName;
    private int $minimumSeconds;

    public function __construct(string $honeyFieldName = 'my_name_field', string $timeFieldName = '_form_time', int $minimumSeconds = 2)
    {
        $this->honeyFieldName = $honeyFieldName;
        $this->timeFieldName = $timeFieldName;
        $this->minimumSeconds = $minimumSeconds;
    }

    public function generateFormFields(): string
    {
        $time = time();
        return sprintf(
            '<div class="honeypot-field" aria-hidden="true"><input type="text" name="%s" value="" tabindex="-1" autocomplete="off"><input type="hidden" name="%s" value="%d"></div>',
            htmlspecialchars($this->honeyFieldName),
            htmlspecialchars($this->timeFieldName),
            $time
        );
    }

    public function isSpam(array $data): bool
    {

        if (!empty($data[$this->honeyFieldName])) {
            return true;
        }

        if (isset($data[$this->timeFieldName])) {
            $submittedTime = (int)$data[$this->timeFieldName];
            if ((time() - $submittedTime) < $this->minimumSeconds) {
                return true;
            }
        }

        return false;
    }
}
