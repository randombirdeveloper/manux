<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum SocialPlatform: string
{
    case Instagram = 'instagram';
    case Facebook = 'facebook';
    case X = 'x';
    case Twitter = 'twitter';
    case Threads = 'threads';
    case Discord = 'discord';
    case Youtube = 'youtube';
    case Tiktok = 'tiktok';
    case Github = 'github';
    case Linkedin = 'linkedin';
    case Twitch = 'twitch';
    case Telegram = 'telegram';
    case Reddit = 'reddit';
    case Pinterest = 'pinterest';
    case Snapchat = 'snapchat';
    case Whatsapp = 'whatsapp';
    case Steam = 'steam';
    case Spotify = 'spotify';
    case Medium = 'medium';
    case Patreon = 'patreon';
    case Dribbble = 'dribbble';
    case Behance = 'behance';
    case Kick = 'kick';
    case Mastodon = 'mastodon';
    case Bluesky = 'bluesky';
    case Gitlab = 'gitlab';
    case Bitbucket = 'bitbucket';
    case Stackoverflow = 'stackoverflow';
    case Vimeo = 'vimeo';
    case Soundcloud = 'soundcloud';
    case Website = 'website';

    public function label(): string
    {
        return match ($this) {
            self::Instagram => 'Instagram',
            self::Facebook => 'Facebook',
            self::X => 'X',
            self::Twitter => 'Twitter',
            self::Threads => 'Threads',
            self::Discord => 'Discord',
            self::Youtube => 'YouTube',
            self::Tiktok => 'TikTok',
            self::Github => 'GitHub',
            self::Linkedin => 'LinkedIn',
            self::Twitch => 'Twitch',
            self::Telegram => 'Telegram',
            self::Reddit => 'Reddit',
            self::Pinterest => 'Pinterest',
            self::Snapchat => 'Snapchat',
            self::Whatsapp => 'WhatsApp',
            self::Steam => 'Steam',
            self::Spotify => 'Spotify',
            self::Medium => 'Medium',
            self::Patreon => 'Patreon',
            self::Dribbble => 'Dribbble',
            self::Behance => 'Behance',
            self::Kick => 'Kick',
            self::Mastodon => 'Mastodon',
            self::Bluesky => 'Bluesky',
            self::Gitlab => 'GitLab',
            self::Bitbucket => 'Bitbucket',
            self::Stackoverflow => 'Stack Overflow',
            self::Vimeo => 'Vimeo',
            self::Soundcloud => 'SoundCloud',
            self::Website => 'Website',
        };
    }

    public function iconClass(): string
    {
        return match ($this) {
            self::Instagram => 'fa-brands fa-instagram',
            self::Facebook => 'fa-brands fa-facebook-f',
            self::X => 'fa-brands fa-x-twitter',
            self::Twitter => 'fa-brands fa-twitter',
            self::Threads => 'fa-brands fa-threads',
            self::Discord => 'fa-brands fa-discord',
            self::Youtube => 'fa-brands fa-youtube',
            self::Tiktok => 'fa-brands fa-tiktok',
            self::Github => 'fa-brands fa-github',
            self::Linkedin => 'fa-brands fa-linkedin-in',
            self::Twitch => 'fa-brands fa-twitch',
            self::Telegram => 'fa-brands fa-telegram',
            self::Reddit => 'fa-brands fa-reddit-alien',
            self::Pinterest => 'fa-brands fa-pinterest-p',
            self::Snapchat => 'fa-brands fa-snapchat',
            self::Whatsapp => 'fa-brands fa-whatsapp',
            self::Steam => 'fa-brands fa-steam',
            self::Spotify => 'fa-brands fa-spotify',
            self::Medium => 'fa-brands fa-medium',
            self::Patreon => 'fa-brands fa-patreon',
            self::Dribbble => 'fa-brands fa-dribbble',
            self::Behance => 'fa-brands fa-behance',
            self::Kick => 'fa-solid fa-gamepad',
            self::Mastodon => 'fa-brands fa-mastodon',
            self::Bluesky => 'fa-solid fa-cloud',
            self::Gitlab => 'fa-brands fa-gitlab',
            self::Bitbucket => 'fa-brands fa-bitbucket',
            self::Stackoverflow => 'fa-brands fa-stack-overflow',
            self::Vimeo => 'fa-brands fa-vimeo-v',
            self::Soundcloud => 'fa-brands fa-soundcloud',
            self::Website => 'fa-solid fa-globe',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Instagram => '#E4405F',
            self::Facebook => '#1877F2',
            self::X, self::Threads, self::Tiktok => '#000000',
            self::Twitter => '#1DA1F2',
            self::Discord => '#5865F2',
            self::Youtube => '#FF0000',
            self::Github => '#24292e',
            self::Linkedin => '#0A66C2',
            self::Twitch => '#9146FF',
            self::Telegram => '#26A5E4',
            self::Reddit => '#FF4500',
            self::Pinterest => '#BD081C',
            self::Snapchat => '#FFFC00',
            self::Whatsapp => '#25D366',
            self::Steam => '#171a21',
            self::Spotify => '#1DB954',
            self::Medium => '#00ab6c',
            self::Patreon => '#FF424D',
            self::Dribbble => '#EA4C89',
            self::Behance => '#1769FF',
            self::Kick => '#53FC18',
            self::Mastodon => '#6364FF',
            self::Bluesky => '#0085FF',
            self::Gitlab => '#FC6D26',
            self::Bitbucket => '#0052CC',
            self::Stackoverflow => '#F58025',
            self::Vimeo => '#1AB7EA',
            self::Soundcloud => '#FF5500',
            self::Website => '#6366F1',
        };
    }

    public function textColor(): string
    {
        return match ($this) {
            self::Snapchat, self::Kick => '#000000',
            default => '#ffffff',
        };
    }

    public static function isValid(string $value): bool
    {
        return self::tryFrom(strtolower(trim($value))) !== null;
    }

    public static function fromSafe(string $value): self
    {
        $platform = self::tryFrom(strtolower(trim($value)));
        if ($platform === null) {
            throw new \InvalidArgumentException(__('admin.modules.social.invalid_platform'));
        }
        return $platform;
    }

    public static function options(): array
    {
        $result = [];
        foreach (self::cases() as $case) {
            $result[] = [
                'value' => $case->value,
                'label' => $case->label(),
                'icon' => $case->iconClass(),
                'color' => $case->color(),
                'textColor' => $case->textColor(),
            ];
        }
        return $result;
    }
}
