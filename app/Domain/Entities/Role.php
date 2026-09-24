<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\UserRole;

class Role
{
    public const ROLE_SUPER_ADMIN = UserRole::SUPER_ADMIN->value;
    public const ROLE_ADMIN = UserRole::ADMIN->value;
    public const ROLE_MODERATOR = UserRole::MODERATOR->value;
    public const ROLE_VIP = UserRole::VIP->value;
    public const ROLE_MEMBER = UserRole::MEMBER->value;
    public const ROLE_BANNED = UserRole::BANNED->value;
    public const ROLE_GUEST = UserRole::GUEST->value;
    public ?int $id = null;
    public string $name = '';
    public string $slug = '';
    public ?string $display_name = null;
    public ?string $code = null;
    public ?string $description = null;
    public bool $is_system = false;
    public bool $is_default = false;
    public ?string $badge = null;
    public int $max_dm_messages = 100;
    public int $max_dm_conversations = 20;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }

    public function getBadgeData(?\App\I18n\Translator $translator = null): array
    {
        $design = $this->getBadgeDesign();
        $text = $design->text !== '' ? $design->text : (string)$this->name;
        $translatedText = $translator !== null
            ? $translator->trans($text)
            : (function_exists('__') ? (string)__($text) : $text);

        return array_merge($design->toArray(), [
            'text' => $translatedText,
            'css' => $design->css,
            'style' => $design->toCssInlineStyle(),
        ]);
    }

    public function getBadgeDesign(): \App\Domain\ValueObjects\RoleBadgeDesign
    {
        if (!empty($this->badge)) {
            return \App\Domain\ValueObjects\RoleBadgeDesign::fromJson($this->badge);
        }

        return new \App\Domain\ValueObjects\RoleBadgeDesign(
            text: mb_strtoupper((string)$this->name, 'UTF-8'),
            css: 'bg-brand-600 text-white border-brand-600'
        );
    }
}
