<?php

declare(strict_types=1);

namespace App\Application\Admin\Languages;

use App\I18n\LanguageManager;

final class LanguageAdminService
{
    private LanguageManager $languageManager;

    public function __construct(?string $langDir = null)
    {
        $this->languageManager = new LanguageManager($langDir);
    }

    public function getLanguages(): array
    {
        $languages = [];
        foreach ($this->languageManager->getLanguages() as $code => $data) {
            $languages[] = [
                'id' => $code,
                'code' => $code,
                'name' => $data['name'],
                'is_default' => !empty($data['is_default']),
                'country' => $data['country'],
            ];
        }

        return $languages;
    }

    public function getDefaultLocale(): string
    {
        return $this->languageManager->getDefaultLocale();
    }
}
