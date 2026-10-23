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

    public function resolveContext(array $props = [], array $slots = []): array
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

            $defaultPrimaryText = (string)__('components.hero.cta_primary');
            $memberExploreText = !empty($props['cta_secondary_text'])
                ? $this->sanitize((string)$props['cta_secondary_text'])
                : ((!empty($props['cta_primary_text']) && (string)$props['cta_primary_text'] !== $defaultPrimaryText)
                    ? $this->sanitize((string)$props['cta_primary_text'])
                    : $exploreText);

            return array_merge(parent::resolveContext($props, $slots), [
                'isLoggedIn' => true,
                'profileUrl' => $profileUrl,
                'displayName' => $this->sanitize($displayName),
                'safeAvatar' => $safeAvatar,
                'initials' => $initials,
                'eyebrow' => $eyebrow,
                'greeting' => $greeting,
                'memberSubtitle' => $memberSubtitle,
                'exploreUrl' => $exploreUrl,
                'memberExploreText' => $memberExploreText,
                'stripHtml' => $stripHtml,
            ]);
        }

        $title = $this->sanitize((string)$p['title']);
        $subtitle = $this->sanitize((string)$p['subtitle']);

        $customUrl = !empty($props['cta_primary_url']) ? (string)$props['cta_primary_url'] : (!empty($props['ctaUrl']) ? (string)$props['ctaUrl'] : '');
        $customText = !empty($props['cta_primary_text']) ? (string)$props['cta_primary_text'] : (!empty($props['ctaText']) ? (string)$props['ctaText'] : '');

        $defaultRegisterUrl = route('register');
        $actionUrl = $this->sanitize($customUrl !== '' ? url($customUrl) : $defaultRegisterUrl);
        $actionText = $this->sanitize($customText !== '' ? $customText : (string)__('components.hero.cta_primary'));

        $customImage = !empty($props['image']) ? (string)$props['image'] : (!empty($props['hero_image']) ? (string)$props['hero_image'] : '');
        $safeImage = $customImage !== '' ? $this->sanitize($customImage) : '';

        return array_merge(parent::resolveContext($props, $slots), [
            'isLoggedIn' => false,
            'eyebrow' => $eyebrow,
            'title' => $title,
            'subtitle' => $subtitle,
            'actionUrl' => $actionUrl,
            'actionText' => $actionText,
            'exploreUrl' => $exploreUrl,
            'exploreText' => $exploreText,
            'stripHtml' => $stripHtml,
            'safeImage' => $safeImage,
        ]);
    }

    public function render(array $props = [], array $slots = []): string
    {
        return $this->renderView('theme.default.block.core.hero', $this->resolveContext($props, $slots));
    }
}
