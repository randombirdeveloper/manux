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
            'cta_primary_text' => (string)__('components.hero.cta_primary'),
            'cta_primary_url' => '/register',
            'cta_secondary_text' => (string)__('components.hero.cta_secondary'),
            'cta_secondary_url' => '/categories',
            'align' => 'left',
            'background' => 'gradient',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'subtitle' => 'textarea',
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
        $eyebrow = $this->sanitize(mb_strtoupper("{$brand} " . ($community === 'Topluluk' ? 'TOPLULUĞU' : $community), 'UTF-8'));

        $exploreText = !empty($props['cta_secondary_text'])
            ? $this->sanitize((string)$props['cta_secondary_text'])
            : $this->sanitize((string)__('components.hero.cta_secondary'));
        $exploreUrl = !empty($props['cta_secondary_url'])
            ? $this->sanitize(url((string)$props['cta_secondary_url']))
            : (function_exists('route') ? route('categories.index') : $this->sanitize(url('/categories')));

        if ($isLoggedIn) {
            $rawUsername = (string)($_SESSION['username'] ?? ($_SESSION['user']['username'] ?? ''));
            if ($rawUsername === '') {
                $rawUsername = (string)($_SESSION['user']['name'] ?? ($_SESSION['user']['email'] ?? ''));
            }
            $displayName = $rawUsername !== '' ? $rawUsername : (string)__('admin.common.admin_user');
            $greeting = $this->sanitize((string)__('components.hero.welcome_member', ['username' => $displayName]));
            $memberSubtitle = $this->sanitize((string)__('components.hero.member_subtitle'));
            $newTopicText = $this->sanitize((string)__('components.hero.new_topic'));
            $newTopicUrl = function_exists('route') ? route('threads.create') : url('/threads/create');

            return "<section class='hero-card hero-card--member' data-hero-member>
                <div class='hero-card__body hero-card__body--compact'>
                    <div class='hero-card__content'>
                        <span class='hero-card__eyebrow'><span></span>{$eyebrow}</span>
                        <h1 class='hero-card__title hero-card__title--compact'>{$greeting}</h1>
                        <p class='hero-card__subtitle hero-card__subtitle--compact'>{$memberSubtitle}</p>
                    </div>
                    <div class='hero-card__actions hero-card__actions--compact'>
                        <a href='{$newTopicUrl}' class='btn btn--primary btn--sm'>
                            <i class='fa-solid fa-plus' aria-hidden='true'></i><span>{$newTopicText}</span>
                        </a>
                        <a href='{$exploreUrl}' class='hero-card__link'>{$exploreText}</a>
                    </div>
                </div>
            </section>";
        }

        $title = $this->sanitize((string)$p['title']);
        $subtitle = $this->sanitize((string)$p['subtitle']);

        $customUrl = !empty($props['cta_primary_url']) ? (string)$props['cta_primary_url'] : (!empty($props['ctaUrl']) ? (string)$props['ctaUrl'] : '');
        $customText = !empty($props['cta_primary_text']) ? (string)$props['cta_primary_text'] : (!empty($props['ctaText']) ? (string)$props['ctaText'] : '');

        $defaultRegisterUrl = function_exists('route') ? route('register') : url('/register');
        $actionUrl = $this->sanitize($customUrl !== '' ? url($customUrl) : $defaultRegisterUrl);
        $actionText = $this->sanitize($customText !== '' ? $customText : (string)__('components.hero.cta_primary'));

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
                </div>
                <div class='hero-art' aria-hidden='true'>
                    <div class='hero-art__orbit'></div>
                    <div class='hero-art__tile hero-art__tile--back'><i class='fa-solid fa-code'></i></div>
                    <div class='hero-art__tile hero-art__tile--main'><i class='fa-regular fa-comments'></i><span></span><span></span></div>
                    <div class='hero-art__tile hero-art__tile--front'><i class='fa-solid fa-bolt'></i></div>
                    <span class='hero-art__spark'></span>
                </div>
            </div>
        </section>";
    }
}
