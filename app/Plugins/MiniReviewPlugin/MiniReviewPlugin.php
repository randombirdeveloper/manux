<?php

declare(strict_types=1);

namespace App\Plugins\MiniReviewPlugin;

use App\Core\Container;
use App\Plugins\Contracts\ContentBlockContributorInterface;
use App\Plugins\MiniReviewPlugin\Migrations\CreateMiniReviewsTable;
use App\Plugins\MiniReviewPlugin\Services\MiniReviewService;
use App\Plugins\Registry\ContentBlockRegistry;
use App\Security\XssFilter;

final class MiniReviewPlugin implements ContentBlockContributorInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.minireview.name');
    }

    public function getSlug(): string
    {
        return 'minireview';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.minireview.author');
    }

    public function getDescription(): string
    {
        return __('plugins.minireview.description');
    }

    public function register(Container $container): void
    {
        (new MiniReviewPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        (new MiniReviewPluginServiceProvider())->boot($container);
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
    }

    public function attach(?Container $container = null): void
    {
        self::$attached = true;
    }

    public function detach(): void
    {
        self::$attached = false;
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public function getMigrations(): array
    {
        return [
            CreateMiniReviewsTable::class,
        ];
    }

    public function getContentBlockTypes(): array
    {
        return ['minireview'];
    }

    public function renderContentBlock(string $type, array $attributes, string $content, ?int $userId = null): string
    {
        if (isset($attributes['id']) && is_numeric($attributes['id'])) {
            $id = (int)$attributes['id'];
            $c = function_exists('app') ? app() : new Container();
            if ($c->has(MiniReviewService::class)) {
                $service = $c->get(MiniReviewService::class);
                return $service->renderReviewCard($id, $userId);
            }
        }

        $score = XssFilter::escape((string)($attributes['score'] ?? '10'));
        $series = XssFilter::escape((string)($attributes['series'] ?? ''));
        $pros = XssFilter::escape((string)($attributes['pros'] ?? ''));
        $cons = XssFilter::escape((string)($attributes['cons'] ?? ''));
        $body = $content !== '' ? $content : XssFilter::escape((string)($attributes['summary'] ?? ''));

        $scoreBadge = '<div class="review-score-badge"><span class="review-score-badge__val">' . $score . '</span><span class="review-score-badge__max">/10</span></div>';
        $header = '<div class="minireview-card__header"><div><span class="font-bold text-white">' . $series . '</span></div>' . $scoreBadge . '</div>';
        $prosConsHtml = '';
        if ($pros !== '' || $cons !== '') {
            $prosConsHtml = '<div class="minireview-card__points">';
            if ($pros !== '') {
                $prosConsHtml .= '<div class="text-emerald-400 text-xs"><i class="fa-solid fa-plus-circle mr-1"></i>' . $pros . '</div>';
            }
            if ($cons !== '') {
                $prosConsHtml .= '<div class="text-rose-400 text-xs"><i class="fa-solid fa-minus-circle mr-1"></i>' . $cons . '</div>';
            }
            $prosConsHtml .= '</div>';
        }

        return '<div class="minireview-card">' . $header . '<div class="minireview-card__body">' . $body . '</div>' . $prosConsHtml . '</div>';
    }

    public function renderContentBlockPlaceholder(string $type, array $attributes = []): string
    {
        $text = XssFilter::escape((string)__('plugins.minireview.unavailable'));
        return '<div class="minireview-placeholder"><span class="text-sm text-dark-muted"><i class="fa-solid fa-star-half-stroke mr-1.5"></i>' . $text . '</span></div>';
    }
}
