<?php

declare(strict_types=1);

namespace App\Mail\Domain\Purposes;

use App\Mail\Domain\Contracts\MailPurposeInterface;

abstract class AbstractMailPurpose implements MailPurposeInterface
{
    public function getDefaultLayoutId(): string
    {
        return 'minimal';
    }

    public function getRequiredBlockTypes(): array
    {
        return [];
    }

    public function getDefaultPreheader(string $locale = 'tr'): ?string
    {
        return null;
    }

    public function validateDocument(array $blocks): array
    {
        $errors = [];
        $requiredTypes = $this->getRequiredBlockTypes();

        if (empty($requiredTypes)) {
            return $errors;
        }

        $presentTypes = [];
        foreach ($blocks as $block) {
            if (is_array($block) && !empty($block['type'])) {
                $presentTypes[] = (string)$block['type'];
            }
        }

        foreach ($requiredTypes as $requiredType) {
            if (!in_array($requiredType, $presentTypes, true)) {
                $errors[] = __('mail_templates.required_action_missing');
                break;
            }
        }

        return $errors;
    }
}
