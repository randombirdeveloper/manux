<?php

declare(strict_types=1);

namespace App\View\Components;

class HeroComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'hero';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'star';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => (string)__('components.hero.title'),
            'subtitle' => (string)__('components.hero.subtitle'),
            'eyebrow' => '',
            'cta_primary_text' => (string)__('components.hero.cta_primary'),
            'cta_primary_url' => route('register'),
            'cta_secondary_text' => (string)__('components.hero.cta_secondary'),
            'cta_secondary_url' => route('categories.index'),
            'align' => 'left',
            'background' => 'gradient',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'subtitle' => 'textarea',
            'eyebrow' => 'text',
            'cta_primary_text' => 'text',
            'cta_primary_url' => 'text',
            'cta_secondary_text' => 'text',
            'cta_secondary_url' => 'text',
            'align' => 'select:left,center,right',
            'background' => 'select:solid,gradient,glass',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $userId = current_user_id() ?? 0;
        $isLoggedIn = $userId > 0;

        $brand = (string)__('components.navbar.brand');
        $community = (string)__('theme.footer.community');
        $defaultEyebrow = mb_strtoupper("{$brand} " . ($community === 'Topluluk' ? 'TOPLULUĞU' : $community), 'UTF-8');
        $eyebrow = !empty($props['eyebrow'])
            ? $this->sanitize((string)$props['eyebrow'])
            : $this->sanitize($defaultEyebrow);

        $exploreText = !empty($props['cta_secondary_text'])
            ? $this->sanitize((string)$props['cta_secondary_text'])
            : $this->sanitize((string)__('components.hero.cta_secondary'));
        $exploreUrl = !empty($props['cta_secondary_url'])
            ? $this->sanitize(url((string)$props['cta_secondary_url']))
            : $this->sanitize(route('categories.index'));

        $stripHtml = render_partial('widgets/latest-members-strip');
        $stripContainer = $stripHtml !== '' ? "<div class='hero-card__members-strip mt-4'>{$stripHtml}</div>" : '';

        if ($isLoggedIn) {
            $rawUsername = (string)($_SESSION['username'] ?? ($_SESSION['user']['username'] ?? ''));
            if ($rawUsername === '') {
                $rawUsername = (string)($_SESSION['user']['name'] ?? ($_SESSION['user']['email'] ?? ''));
            }
            $displayName = $rawUsername !== '' ? $rawUsername : (string)__('admin.common.admin_user');
            $defaultGuestTitle = (string)__('components.hero.title');
            $defaultGuestSubtitle = (string)__('components.hero.subtitle');

            $greeting = (!empty($props['title']) && (string)$props['title'] !== $defaultGuestTitle)
                ? $this->sanitize((string)$props['title'])
                : $this->sanitize((string)__('components.hero.welcome_member', ['username' => $displayName]));
            $memberSubtitle = (!empty($props['subtitle']) && (string)$props['subtitle'] !== $defaultGuestSubtitle)
                ? $this->sanitize((string)$props['subtitle'])
                : $this->sanitize((string)__('components.hero.member_subtitle'));

            $avatarUrl = function_exists('current_user_avatar') ? (string)current_user_avatar($userId) : '';
            $initials = $this->sanitize(mb_strtoupper(mb_substr($displayName, 0, 2, 'UTF-8'), 'UTF-8'));
            $profileUrl = $this->sanitize(route('user.profile', ['username' => $displayName, 'id' => (string)$userId]));
            $safeAvatar = $this->sanitize($avatarUrl);
            $avatarImgHtml = $avatarUrl !== ''
                ? "<img src='{$safeAvatar}' data-src='{$safeAvatar}' alt='{$displayName}' class='hero-card__avatar user-avatar-img' data-media-type='avatar' data-avatar-img loading='lazy' width='52' height='52' />"
                : "";

            $defaultPrimaryText = (string)__('components.hero.cta_primary');
            $memberExploreText = !empty($props['cta_secondary_text'])
                ? $this->sanitize((string)$props['cta_secondary_text'])
                : ((!empty($props['cta_primary_text']) && (string)$props['cta_primary_text'] !== $defaultPrimaryText)
                    ? $this->sanitize((string)$props['cta_primary_text'])
                    : $exploreText);

            return "<section class='hero-card hero-card--member' data-hero-member>
                <div class='hero-card__body hero-card__body--compact'>
                    <div class='hero-card__lead'>
                        <a href='{$profileUrl}' class='hero-card__avatar-link' aria-label='{$displayName}'>
                            <div class='hero-card__avatar-wrap'>
                                {$avatarImgHtml}
                                <div class='hero-card__avatar-fallback avatar-fallback" . ($avatarUrl !== '' ? ' hidden' : '') . "'>{$initials}</div>
                            </div>
                        </a>
                        <div class='hero-card__content'>
                            <span class='hero-card__eyebrow'><span></span>{$eyebrow}</span>
                            <h1 class='hero-card__title hero-card__title--compact'>{$greeting}</h1>
                            <p class='hero-card__subtitle hero-card__subtitle--compact'>{$memberSubtitle}</p>
                        </div>
                    </div>
                    <div class='hero-card__actions hero-card__actions--compact'>
                        <a href='{$exploreUrl}' class='btn btn--secondary btn--sm'>
                            <i class='fa-solid fa-compass mr-1.5' aria-hidden='true'></i><span>{$memberExploreText}</span>
                        </a>
                    </div>
                    {$stripContainer}
                </div>
            </section>";
        }

        $title = $this->sanitize((string)$p['title']);
        $subtitle = $this->sanitize((string)$p['subtitle']);

        $customUrl = !empty($props['cta_primary_url']) ? (string)$props['cta_primary_url'] : (!empty($props['ctaUrl']) ? (string)$props['ctaUrl'] : '');
        $customText = !empty($props['cta_primary_text']) ? (string)$props['cta_primary_text'] : (!empty($props['ctaText']) ? (string)$props['ctaText'] : '');

        $defaultRegisterUrl = route('register');
        $actionUrl = $this->sanitize($customUrl !== '' ? url($customUrl) : $defaultRegisterUrl);
        $actionText = $this->sanitize($customText !== '' ? $customText : (string)__('components.hero.cta_primary'));

        $customImage = !empty($props['image']) ? (string)$props['image'] : (!empty($props['hero_image']) ? (string)$props['hero_image'] : '');
        if ($customImage !== '') {
            $safeImage = $this->sanitize($customImage);
            $heroArtHtml = "<div class='hero-art hero-art--community' aria-hidden='true'>
                    <img src='{$safeImage}' alt='' loading='eager' fetchpriority='high' width='1916' height='821' />
                </div>";
        } else {
            $heroArtHtml = "<div class='hero-art' aria-hidden='true'>
                    <div class='hero-art__orbit'></div>
                    <div class='hero-art__tile hero-art__tile--back'><i class='fa-solid fa-code' aria-hidden='true'></i></div>
                    <div class='hero-art__tile hero-art__tile--main'><i class='fa-regular fa-comments' aria-hidden='true'></i><span></span><span></span></div>
                    <div class='hero-art__tile hero-art__tile--front'><i class='fa-solid fa-bolt' aria-hidden='true'></i></div>
                    <span class='hero-art__spark'></span>
                </div>";
        }

        return "<section class='hero-card hero-card--community' data-hero-guest>
            <div class='hero-card__body'>
                <div class='hero-card__content'>
                    <span class='hero-card__eyebrow'><span></span>{$eyebrow}</span>
                    <h1 class='hero-card__title'>{$title}</h1>
                    <p class='hero-card__subtitle'>{$subtitle}</p>
                    <div class='hero-card__actions'>
                        <a href='{$actionUrl}' class='btn btn--primary'>
                            <i class='fa-solid fa-user-plus' aria-hidden='true'></i><span>{$actionText}</span>
                            <i class='fa-solid fa-arrow-right' aria-hidden='true'></i>
                        </a>
                        <a href='{$exploreUrl}' class='hero-card__link'>{$exploreText}</a>
                    </div>
                    {$stripContainer}
                </div>
                {$heroArtHtml}
            </div>
        </section>";
    }
}
