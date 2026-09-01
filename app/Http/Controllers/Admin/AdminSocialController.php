<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Enums\SocialPlatform;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminSocialController
{
    private TemplateEngine $view;
    private Translator $translator;
    private SettingsSchemaManager $settingsManager;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?SettingsSchemaManager $settingsManager = null)
    {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->settingsManager = $settingsManager ?? app(SettingsSchemaManager::class);
    }

    public function getLinks(): array
    {
        $raw = $this->settingsManager->getSetting('social_links_data', '');
        $links = [];

        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $links = $decoded;
            }
        }

        if (empty($links)) {
            $githubUrl = trim((string)$this->settingsManager->getSetting('social_github', ''));
            if ($githubUrl === '') {
                $githubUrl = 'https://github.com/enterprise-forum';
            }
            $twitterUrl = trim((string)$this->settingsManager->getSetting('social_twitter', ''));
            if ($twitterUrl === '') {
                $twitterUrl = 'https://x.com/forum_official';
            }
            $linkedinUrl = trim((string)$this->settingsManager->getSetting('social_linkedin', ''));
            if ($linkedinUrl === '') {
                $linkedinUrl = 'https://linkedin.com/company/forum-tech';
            }

            $links = [
                ['id' => 'soc_github', 'platform' => 'github', 'url' => $githubUrl, 'sort_order' => 1],
                ['id' => 'soc_twitter', 'platform' => 'x', 'url' => $twitterUrl, 'sort_order' => 2],
                ['id' => 'soc_linkedin', 'platform' => 'linkedin', 'url' => $linkedinUrl, 'sort_order' => 3],
            ];
        }

        usort($links, static fn(array $a, array $b): int => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));

        $result = [];
        foreach ($links as $item) {
            $platformKey = strtolower((string)($item['platform'] ?? 'website'));
            $platformEnum = SocialPlatform::tryFrom($platformKey) ?? SocialPlatform::Website;

            $result[] = [
                'id' => (string)($item['id'] ?? ('soc_' . md5($platformKey . ($item['url'] ?? '')))),
                'platform' => $platformEnum->value,
                'label' => $platformEnum->label(),
                'icon' => $platformEnum->iconClass(),
                'color' => $platformEnum->color(),
                'textColor' => $platformEnum->textColor(),
                'url' => (string)($item['url'] ?? ''),
                'sort_order' => (int)($item['sort_order'] ?? 0),
                'is_active' => array_key_exists('is_active', $item) ? !empty($item['is_active']) : true,
            ];
        }

        return $result;
    }

    public function saveLinks(array $links): void
    {
        usort($links, static fn(array $a, array $b): int => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));

        $sanitized = [];
        $order = 1;
        $syncLegacy = [];

        foreach ($links as $link) {
            $platformKey = strtolower(trim((string)($link['platform'] ?? '')));
            if (!SocialPlatform::isValid($platformKey)) {
                continue;
            }

            $url = trim((string)($link['url'] ?? ''));

            $id = trim((string)($link['id'] ?? ''));
            if ($id === '') {
                $id = 'soc_' . bin2hex(random_bytes(6));
            }

            $sanitized[] = [
                'id' => $id,
                'platform' => $platformKey,
                'url' => $url,
                'sort_order' => $order++,
                'is_active' => array_key_exists('is_active', $link) ? !empty($link['is_active']) : true,
            ];

            if ($platformKey === 'github') {
                $syncLegacy['social_github'] = $url;
            } elseif ($platformKey === 'x' || $platformKey === 'twitter') {
                $syncLegacy['social_twitter'] = $url;
            } elseif ($platformKey === 'linkedin') {
                $syncLegacy['social_linkedin'] = $url;
            }
        }

        $this->settingsManager->updateSetting('social_links_data', (string)json_encode($sanitized, JSON_UNESCAPED_UNICODE));
        if (!empty($syncLegacy)) {
            $this->settingsManager->updateSettings($syncLegacy);
        }
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $socialLinks = $this->getLinks();

        $editLabel = htmlspecialchars($this->translator->trans('admin.common.edit'));
        $deleteLabel = htmlspecialchars($this->translator->trans('admin.common.delete'));
        $confirmDel = htmlspecialchars($this->translator->trans('admin.modules.social.confirm_delete'));
        $moveUpLabel = htmlspecialchars($this->translator->trans('admin.modules.social.move_up'));
        $moveDownLabel = htmlspecialchars($this->translator->trans('admin.modules.social.move_down'));

        $totalSocial = count($socialLinks);
        $activeSocial = count(array_filter($socialLinks, fn($l) => !empty($l['url'])));
        $supportedPlatforms = count(\App\Domain\Enums\SocialPlatform::cases());

        $tableBuilder = TableBuilder::create()
            ->enableBulkActions(route('admin.social.bulk'))
            ->addStatCard('Sosyal Bağlantılar', $totalSocial, 'fa-share-nodes', 'brand')
            ->addStatCard('Aktif Linkler', $activeSocial, 'fa-link', 'emerald')
            ->addStatCard('Desteklenen Platform', $supportedPlatforms, 'fa-globe', 'purple')
            ->addColumn('order', $this->translator->trans('admin.modules.social.order'), function($val, $row) use ($moveUpLabel, $moveDownLabel) {
                $reorderUpUrl = route('admin.social.reorder');
                $reorderDownUrl = route('admin.social.reorder');
                $id = htmlspecialchars((string)$row['id']);

                return "<div class='flex items-center gap-2' data-sort-id='{$id}'>
                    <button type='button' class='p-1 text-dark-muted hover:text-white cursor-grab active:cursor-grabbing transition-colors' data-drag-handle title='{$this->translator->trans('admin.modules.social.order')}'>
                        <i class='fa-solid fa-grip-vertical text-sm'></i>
                    </button>
                    <span class='font-mono text-xs font-bold text-dark-muted px-2 py-0.5 bg-dark-bg rounded border border-dark-border data-order-badge'>#{$val}</span>
                    <div class='hidden sm:flex flex-col gap-0.5 opacity-40 hover:opacity-100 transition-opacity'>
                        <form action='{$reorderUpUrl}' method='POST' class='inline m-0 p-0'>" . csrf_field() . "
                            <input type='hidden' name='id' value='{$id}'>
                            <input type='hidden' name='direction' value='up'>
                            <button type='submit' title='{$moveUpLabel}' class='px-1.5 py-0.5 text-[10px] bg-dark-bg hover:bg-brand-600/30 text-dark-muted hover:text-white rounded border border-dark-border cursor-pointer transition-all leading-none'>
                                <i class='fa-solid fa-chevron-up'></i>
                            </button>
                        </form>
                        <form action='{$reorderDownUrl}' method='POST' class='inline m-0 p-0'>" . csrf_field() . "
                            <input type='hidden' name='id' value='{$id}'>
                            <input type='hidden' name='direction' value='down'>
                            <button type='submit' title='{$moveDownLabel}' class='px-1.5 py-0.5 text-[10px] bg-dark-bg hover:bg-brand-600/30 text-dark-muted hover:text-white rounded border border-dark-border cursor-pointer transition-all leading-none'>
                                <i class='fa-solid fa-chevron-down'></i>
                            </button>
                        </form>
                    </div>
                </div>";
            }, 'left')
            ->addColumn('platform', $this->translator->trans('admin.modules.social.platform'), function($val, $row) {
                $icon = htmlspecialchars((string)($row['icon'] ?? 'fa-solid fa-globe'));
                $color = htmlspecialchars((string)($row['color'] ?? '#6366F1'));
                $textColor = htmlspecialchars((string)($row['textColor'] ?? (($color === '#FFFC00' || $color === '#53FC18') ? '#000000' : '#ffffff')));
                $label = htmlspecialchars((string)$val);
                return "<div class='flex items-center gap-3'>
                    <div class='platform-icon-badge w-8 h-8 rounded-lg flex items-center justify-center shadow-sm' style='background-color: {$color}; color: {$textColor};' data-color='{$color}'>
                        <i class='{$icon} text-sm'></i>
                    </div>
                    <span class='font-bold text-white text-xs'>{$label}</span>
                </div>";
            })
            ->addColumn('url', $this->translator->trans('admin.modules.social.url'), function($val) {
                $safeUrl = htmlspecialchars((string)$val);
                return "<a href='{$safeUrl}' target='_blank' rel='noopener noreferrer' class='font-mono text-xs text-brand-400 hover:text-brand-300 hover:underline inline-flex items-center gap-1.5 max-w-[180px] sm:max-w-xs truncate min-w-0'>
                    <span class='truncate min-w-0'>{$safeUrl}</span>
                    <i class='fa-solid fa-arrow-up-right-from-square text-[10px] opacity-70 shrink-0'></i>
                </a>";
            })
            ->addColumn('status', $this->translator->trans('admin.common.status'), function($val) {
                if (!empty($val)) {
                    return "<span class='inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20'><span class='w-1.5 h-1.5 rounded-full bg-emerald-400'></span>" . htmlspecialchars(__('admin.common.active')) . "</span>";
                }
                return "<span class='inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-zinc-500/10 text-zinc-400 border border-zinc-500/20'><span class='w-1.5 h-1.5 rounded-full bg-zinc-400'></span>" . htmlspecialchars(__('admin.common.inactive')) . "</span>";
            })
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($editLabel, $deleteLabel, $confirmDel) {
                $editUrl = route('admin.social.edit', ['id' => $row['id']]);
                $delUrl = route('admin.social.delete', ['id' => $row['id']]);

                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$editUrl}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white transition-all shadow-sm shadow-brand-600/30 inline-flex items-center gap-1.5 no-underline'>
                        <i class='fa-solid fa-pen-to-square text-[11px]'></i>
                        <span>{$editLabel}</span>
                    </a>
                    <form action='{$delUrl}' method='POST' class='inline' data-confirm='{$confirmDel}' " . confirmation_dataset($delUrl, 'DELETE') . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all cursor-pointer border-0'>{$deleteLabel}</button>
                    </form>
                </div>";
            }, 'right');

        foreach ($socialLinks as $link) {
            $tableBuilder->addRow([
                'id' => $link['id'],
                'order' => $link['sort_order'],
                'platform' => $link['label'],
                'icon' => $link['icon'],
                'color' => $link['color'],
                'url' => $link['url'],
                'status' => !empty($link['is_active']),
            ]);
        }

        $html = $this->view->render('admin/social/index', [
            'pageTitle' => $this->translator->trans('admin.modules.social.title'),
            'activeRoute' => 'social',
            'socialLinks' => $socialLinks,
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $platforms = SocialPlatform::options();

        $html = $this->view->render('admin/social/add', [
            'pageTitle' => $this->translator->trans('admin.modules.social.add_link'),
            'activeRoute' => 'social',
            'platforms' => $platforms,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        if (isset($body['social']) && is_array($body['social'])) {
            $existing = $this->getLinks();
            foreach ($body['social'] as $index => $item) {
                if (isset($existing[$index]) && isset($item['url'])) {
                    $existing[$index]['url'] = (string)$item['url'];
                }
            }
            $this->saveLinks($existing);
            return new Psr7Response(302, ['Location' => route('admin.social')]);
        }

        $platform = trim((string)($body['platform'] ?? ''));
        if (!SocialPlatform::isValid($platform)) {
            $_SESSION['flash_error'] = $this->translator->trans('admin.modules.social.invalid_platform');
            return new Psr7Response(302, ['Location' => route('admin.social.add')]);
        }

        $url = trim((string)($body['url'] ?? ''));
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            $_SESSION['flash_error'] = $this->translator->trans('admin.modules.social.invalid_url');
            return new Psr7Response(302, ['Location' => route('admin.social.add')]);
        }

        $sortOrder = (int)($body['sort_order'] ?? (count($this->getLinks()) + 1));
        $links = $this->getLinks();

        $links[] = [
            'id' => 'soc_' . bin2hex(random_bytes(6)),
            'platform' => strtolower($platform),
            'url' => $url,
            'sort_order' => $sortOrder > 0 ? $sortOrder : (count($links) + 1),
            'is_active' => array_key_exists('is_active', $body) ? !empty($body['is_active']) : true,
        ];

        $this->saveLinks($links);
        $_SESSION['flash_success'] = $this->translator->trans('admin.modules.social.link_added');

        return new Psr7Response(302, ['Location' => route('admin.social')]);
    }

    public function edit(Psr7Request $request, string $id): Psr7Response
    {
        $links = $this->getLinks();
        $target = null;

        foreach ($links as $link) {
            if ($link['id'] === $id) {
                $target = $link;
                break;
            }
        }

        if ($target === null) {
            return new Psr7Response(302, ['Location' => route('admin.social')]);
        }

        $platforms = SocialPlatform::options();

        $html = $this->view->render('admin/social/edit', [
            'pageTitle' => $this->translator->trans('admin.modules.social.edit_link'),
            'activeRoute' => 'social',
            'link' => $target,
            'platforms' => $platforms,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, string $id): Psr7Response
    {
        $links = $this->getLinks();
        $foundIndex = null;

        foreach ($links as $idx => $link) {
            if ($link['id'] === $id) {
                $foundIndex = $idx;
                break;
            }
        }

        if ($foundIndex === null) {
            return new Psr7Response(302, ['Location' => route('admin.social')]);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $platform = trim((string)($body['platform'] ?? ''));

        if (!SocialPlatform::isValid($platform)) {
            $_SESSION['flash_error'] = $this->translator->trans('admin.modules.social.invalid_platform');
            return new Psr7Response(302, ['Location' => route('admin.social.edit', ['id' => $id])]);
        }

        $url = trim((string)($body['url'] ?? ''));
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            $_SESSION['flash_error'] = $this->translator->trans('admin.modules.social.invalid_url');
            return new Psr7Response(302, ['Location' => route('admin.social.edit', ['id' => $id])]);
        }

        $sortOrder = isset($body['sort_order']) ? (int)$body['sort_order'] : $links[$foundIndex]['sort_order'];

        $links[$foundIndex]['platform'] = strtolower($platform);
        $links[$foundIndex]['url'] = $url;
        $links[$foundIndex]['sort_order'] = $sortOrder;
        $links[$foundIndex]['is_active'] = !empty($body['is_active']);

        $this->saveLinks($links);
        $_SESSION['flash_success'] = $this->translator->trans('admin.modules.social.link_updated');

        return new Psr7Response(302, ['Location' => route('admin.social')]);
    }

    public function destroy(Psr7Request $request, string $id): Psr7Response
    {
        $links = $this->getLinks();
        $filtered = array_values(array_filter($links, static fn(array $item): bool => $item['id'] !== $id));

        $this->saveLinks($filtered);
        $_SESSION['flash_success'] = $this->translator->trans('admin.modules.social.link_deleted');

        return new Psr7Response(302, ['Location' => route('admin.social')]);
    }

    public function reorder(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $id = trim((string)($body['id'] ?? ''));
        $direction = strtolower(trim((string)($body['direction'] ?? '')));

        $links = $this->getLinks();

        if ($id !== '' && ($direction === 'up' || $direction === 'down')) {
            $index = null;
            foreach (array_values($links) as $idx => $link) {
                if ($link['id'] === $id) {
                    $index = $idx;
                    break;
                }
            }

            if ($index !== null) {
                if ($direction === 'up' && $index > 0) {
                    $temp = $links[$index];
                    $links[$index] = $links[$index - 1];
                    $links[$index - 1] = $temp;
                } elseif ($direction === 'down' && $index < count($links) - 1) {
                    $temp = $links[$index];
                    $links[$index] = $links[$index + 1];
                    $links[$index + 1] = $temp;
                }

                foreach ($links as $k => $item) {
                    $links[$k]['sort_order'] = $k + 1;
                }

                $this->saveLinks($links);
                $_SESSION['flash_success'] = $this->translator->trans('admin.modules.social.order_updated');
            }
        }

        return new Psr7Response(302, ['Location' => route('admin.social')]);
    }

    public function reorderAjax(Psr7Request $request): Psr7Response
    {
        $parsedBody = $request->getParsedBody();
        if (!is_array($parsedBody) || empty($parsedBody['order'])) {
            $raw = (string)$request->getBody();
            if ($raw === '') {
                $raw = (string)file_get_contents('php://input');
            }
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $parsedBody = $decoded;
            }
        }

        $orderIds = $parsedBody['order'] ?? [];
        if (!is_array($orderIds) || empty($orderIds)) {
            return new Psr7Response(400, ['Content-Type' => 'application/json'], (string)json_encode([
                'success' => false,
                'error' => 'Invalid or empty order list',
            ]));
        }

        $links = $this->getLinks();
        $linkMap = [];
        foreach ($links as $link) {
            $linkMap[$link['id']] = $link;
        }

        $reordered = [];
        $order = 1;

        foreach ($orderIds as $id) {
            $id = (string)$id;
            if (isset($linkMap[$id])) {
                $item = $linkMap[$id];
                $item['sort_order'] = $order++;
                $reordered[] = $item;
                unset($linkMap[$id]);
            }
        }

        foreach ($linkMap as $item) {
            $item['sort_order'] = $order++;
            $reordered[] = $item;
        }

        $this->saveLinks($reordered);

        return new Psr7Response(200, ['Content-Type' => 'application/json'], (string)json_encode([
            'success' => true,
            'message' => $this->translator->trans('admin.modules.social.order_updated'),
        ]));
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $action = (string)($body['bulk_action'] ?? '');
        $ids = (array)($body['selected_ids'] ?? []);

        $links = $this->getLinks();
        $idSet = array_flip(array_map('strval', $ids));

        $filtered = [];
        foreach ($links as $link) {
            $linkId = (string)($link['id'] ?? '');
            if (isset($idSet[$linkId])) {
                if ($action === 'activate') {
                    $link['is_active'] = true;
                    $filtered[] = $link;
                } elseif ($action === 'deactivate') {
                    $link['is_active'] = false;
                    $filtered[] = $link;
                } elseif ($action === 'trash' || $action === 'delete') {
                    continue;
                } else {
                    $filtered[] = $link;
                }
            } else {
                $filtered[] = $link;
            }
        }

        $this->saveLinks($filtered);

        return new Psr7Response(302, ['Location' => route('admin.social')]);
    }
}
