<?php

declare(strict_types=1);

namespace App\Mail\Domain\Entities;

class MailTemplateVersion
{
    public ?int $id = null;
    public int $template_id = 0;
    public int $version = 1;
    public string $layout_id = 'minimal';
    public int $schema_version = 1;
    public array $subject_translations = [];
    public ?array $preheader_translations = null;
    public array $documents = [];
    public int $is_published = 0;
    public ?string $published_at = null;
    public ?int $created_by = null;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }

    public function isPublished(): bool
    {
        return $this->is_published === 1;
    }

    public function getSubject(string $locale = 'tr', string $fallbackLocale = 'en'): string
    {
        if (!empty($this->subject_translations[$locale])) {
            return (string)$this->subject_translations[$locale];
        }

        if (!empty($this->subject_translations[$fallbackLocale])) {
            return (string)$this->subject_translations[$fallbackLocale];
        }

        return reset($this->subject_translations) ?: '';
    }

    public function getPreheader(string $locale = 'tr', string $fallbackLocale = 'en'): ?string
    {
        if ($this->preheader_translations === null) {
            return null;
        }

        if (!empty($this->preheader_translations[$locale])) {
            return (string)$this->preheader_translations[$locale];
        }

        if (!empty($this->preheader_translations[$fallbackLocale])) {
            return (string)$this->preheader_translations[$fallbackLocale];
        }

        return reset($this->preheader_translations) ?: null;
    }

    public function getDocument(string $locale = 'tr', string $fallbackLocale = 'en'): array
    {
        if (isset($this->documents[$locale]) && is_array($this->documents[$locale])) {
            return $this->documents[$locale];
        }

        if (isset($this->documents[$fallbackLocale]) && is_array($this->documents[$fallbackLocale])) {
            return $this->documents[$fallbackLocale];
        }

        if (isset($this->documents[0])) {
            return $this->documents;
        }

        $first = reset($this->documents);
        return is_array($first) ? $first : [];
    }
}
