<?php

declare(strict_types=1);

namespace App\Domain\Entities;
class Role
{
    public const ROLE_SUPER_ADMIN = 1;
    public const ROLE_ADMIN = 2;
    public const ROLE_MODERATOR = 3;
    public const ROLE_VIP = 4;
    public const ROLE_MEMBER = 5;
    public const ROLE_BANNED = 6;
    public const ROLE_GUEST = 7;
    public ?int $id = null;
    public string $name = '';
    public string $slug = '';
    public ?string $display_name = null;
    public ?string $code = null;
    public ?string $description = null;
    public bool $is_system = false;
    public bool $is_default = false;
    public ?string $badge = null;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
    }

    public function getBadgeData(): array
    {
        $design = $this->getBadgeDesign();
        $translator = function_exists('app') ? app(\App\I18n\Translator::class) : null;
        $text = $design->text !== '' ? $design->text : (string)$this->name;

        return array_merge($design->toArray(), [
            'text' => $translator ? $translator->trans($text) : $text,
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
