<?php

declare(strict_types=1);

namespace App\View\Composers;

final class CategoryViewComposer
{
    public static function compose(string $key, array $data): array
    {
        return match ($key) {
            'categories/show' => self::composeCategoryShow($data),
            default => $data,
        };
    }

    private static function composeCategoryShow(array $data): array
    {
        $categories = $data['categories'] ?? [];
        if (!empty($data['category']) && empty($categories)) {
            $categories = [$data['category']];
        }
        $data['categories'] = $categories;
        $data['threads'] = $data['threads'] ?? [];
        $data['prefixes'] = $data['prefixes'] ?? [];
        $selectedPrefixId = (int)($data['selectedPrefixId'] ?? 0);
        $data['selectedPrefixId'] = $selectedPrefixId;

        $selectedCat = $data['category'] ?? ($categories[0] ?? null);
        $catTitle = is_object($selectedCat)
            ? localized_value($selectedCat->name ?? '')
            : (is_array($selectedCat) ? localized_value($selectedCat['name'] ?? '') : (string)__('components.navbar.categories'));
        $catDesc = is_object($selectedCat)
            ? localized_value($selectedCat->description ?? '')
            : (is_array($selectedCat) ? localized_value($selectedCat['description'] ?? '') : '');
        $catId = is_object($selectedCat)
            ? (int)($selectedCat->id ?? 0)
            : (is_array($selectedCat) ? (int)($selectedCat['id'] ?? 0) : 0);
        $catSlug = is_object($selectedCat)
            ? (string)($selectedCat->slug ?? $catId)
            : (is_array($selectedCat) ? (string)($selectedCat['slug'] ?? $catId) : (string)$catId);
        $catImage = trim(is_object($selectedCat)
            ? (string)($selectedCat->image ?? '')
            : (is_array($selectedCat) ? (string)($selectedCat['image'] ?? '') : ''));
        $catBannerImage = trim(is_object($selectedCat)
            ? (string)($selectedCat->banner_image ?? '')
            : (is_array($selectedCat) ? (string)($selectedCat['banner_image'] ?? '') : ''));
        $catIcon = trim(is_object($selectedCat)
            ? (string)($selectedCat->icon ?? 'fa-folder-open')
            : (is_array($selectedCat) ? (string)($selectedCat['icon'] ?? 'fa-folder-open') : 'fa-folder-open'));
        $catBaseUrl = function_exists('route') ? route('categories.show', ['slug' => $catSlug, 'id' => $catId]) : '';

        $data['selectedCat'] = $selectedCat;
        $data['catTitle'] = $catTitle;
        $data['catDesc'] = $catDesc;
        $data['catId'] = $catId;
        $data['catSlug'] = $catSlug;
        $data['catImage'] = $catImage;
        $data['catBannerImage'] = $catBannerImage;
        $data['catIcon'] = $catIcon !== '' ? $catIcon : 'fa-folder-open';
        $data['catBaseUrl'] = $catBaseUrl;

        $prefixItems = [];
        foreach ($data['prefixes'] as $p) {
            $pId = is_object($p) ? (int)($p->id ?? 0) : (int)($p['id'] ?? 0);
            $pName = localized_value(is_object($p) ? ($p->name ?? '') : ($p['name'] ?? ''));
            $prefixItems[] = [
                'id' => $pId,
                'name' => $pName,
                'isActive' => $selectedPrefixId === $pId,
                'filterUrl' => $catBaseUrl . '?prefix=' . $pId,
            ];
        }
        $data['prefixItems'] = $prefixItems;

        $categoriesList = [];
        foreach ($categories as $cat) {
            $isCatObj = is_object($cat);
            $cName = localized_value($isCatObj ? ($cat->name ?? '') : ($cat['name'] ?? ''));
            $cDesc = localized_value($isCatObj ? ($cat->description ?? '') : ($cat['description'] ?? ''));
            $catForumsRaw = $isCatObj ? ($cat->forums ?? []) : ($cat['forums'] ?? []);
            $forumsList = [];
            foreach ($catForumsRaw as $forum) {
                $isFObj = is_object($forum);
                $fId = $isFObj ? (int)($forum->id ?? 0) : (int)($forum['id'] ?? 0);
                $fName = localized_value($isFObj ? ($forum->name ?? '') : ($forum['name'] ?? ''));
                $fDesc = localized_value($isFObj ? ($forum->description ?? '') : ($forum['description'] ?? ''));
                $fIcon = $isFObj ? (string)($forum->icon ?? 'fa-comments') : (string)($forum['icon'] ?? 'fa-comments');
                $fThreads = $isFObj ? (int)($forum->thread_count ?? 0) : (int)($forum['thread_count'] ?? 0);
                $fPosts = $isFObj ? (int)($forum->post_count ?? 0) : (int)($forum['post_count'] ?? 0);
                $fSlug = $isFObj ? (string)($forum->slug ?? $fId) : (string)($forum['slug'] ?? $fId);
                $fUrl = function_exists('route') ? route('categories.show', ['slug' => $fSlug, 'id' => $fId]) : '';
                $subforumsRaw = $isFObj ? ($forum->subforums ?? []) : ($forum['subforums'] ?? []);
                $subforumsList = [];
                foreach ($subforumsRaw as $sub) {
                    $isSubObj = is_object($sub);
                    $subId = $isSubObj ? (int)($sub->id ?? 0) : (int)($sub['id'] ?? 0);
                    $subName = localized_value($isSubObj ? ($sub->name ?? '') : ($sub['name'] ?? ''));
                    $subSlug = $isSubObj ? (string)($sub->slug ?? $subId) : (string)($sub['slug'] ?? $subId);
                    $subUrl = function_exists('route') ? route('categories.show', ['slug' => $subSlug, 'id' => $subId]) : '';
                    $subforumsList[] = [
                        'id' => $subId,
                        'name' => $subName,
                        'slug' => $subSlug,
                        'url' => $subUrl,
                    ];
                }
                $lastThreadTitle = localized_value($isFObj ? ($forum->last_thread_title ?? '') : ($forum['last_thread_title'] ?? ''));
                $lastThreadSlug = $isFObj ? (string)($forum->last_thread_slug ?? ($forum->last_thread_id ?? '')) : (string)($forum['last_thread_slug'] ?? ($forum['last_thread_id'] ?? ''));
                $lastThreadId = $isFObj ? (int)($forum->last_thread_id ?? 0) : (int)($forum['last_thread_id'] ?? 0);
                $lastThreadAuthor = $isFObj ? (string)($forum->last_post_author ?? '') : (string)($forum['last_post_author'] ?? '');
                $lastThreadUrl = ($lastThreadId > 0 && function_exists('route')) ? route('threads.show', ['slug' => $lastThreadSlug !== '' ? $lastThreadSlug : (string)$lastThreadId, 'id' => $lastThreadId]) : '';

                $forumsList[] = [
                    'id' => $fId,
                    'name' => $fName,
                    'description' => $fDesc,
                    'icon' => $fIcon,
                    'thread_count' => $fThreads,
                    'post_count' => $fPosts,
                    'url' => $fUrl,
                    'subforums' => $subforumsList,
                    'last_thread_title' => $lastThreadTitle,
                    'last_thread_url' => $lastThreadUrl,
                    'last_thread_author' => $lastThreadAuthor,
                ];
            }
            $categoriesList[] = [
                'name' => $cName,
                'description' => $cDesc,
                'forums' => $forumsList,
            ];
        }
        $data['categoriesList'] = $categoriesList;

        $pagination = is_array($data['pagination'] ?? null) ? $data['pagination'] : [];
        $data['curPage'] = (int)($pagination['page'] ?? 1);
        $data['totalPages'] = (int)($pagination['totalPages'] ?? 1);
        $data['baseUrl'] = $catBaseUrl;
        $data['queryArgs'] = $selectedPrefixId > 0 ? ['prefix' => $selectedPrefixId] : [];

        return $data;
    }
}
