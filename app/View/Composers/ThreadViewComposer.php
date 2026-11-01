<?php

declare(strict_types=1);

namespace App\View\Composers;

final class ThreadViewComposer
{
    public static function compose(string $key, array $data): array
    {
        return match ($key) {
            'threads/create' => self::composeThreadForm($data, false),
            'threads/edit' => self::composeThreadForm($data, true),
            'threads/partials/form' => self::composeThreadForm($data, (bool)($data['isEdit'] ?? false)),
            default => $data,
        };
    }

    private static function composeThreadForm(array $data, bool $isEdit): array
    {
        $data['isEdit'] = $isEdit;
        $thread = $data['thread'] ?? null;
        $threadId = is_object($thread) ? (int)($thread->id ?? 0) : (int)($thread['id'] ?? 0);

        $formAction = $data['formAction'] ?? ($isEdit
            ? (function_exists('route') ? route('threads.update', ['id' => $threadId]) : '')
            : (function_exists('route') ? route('threads.store') : ''));

        $rawValTitle = (string)($data['oldTitle'] ?? (is_object($thread) ? ($thread->title ?? '') : ($thread['title'] ?? '')));
        $valTitle = localized_value($rawValTitle);
        $valCategoryId = (int)($data['oldCategoryId'] ?? ($data['selectedCategoryId'] ?? ($data['selectedCategory'] ?? (is_object($thread) ? ($thread->category_id ?? 0) : ($thread['category_id'] ?? 0)))));
        $valPrefixId = (int)($data['oldPrefixId'] ?? ($data['selectedPrefixId'] ?? ($data['selectedPrefix'] ?? (is_object($thread) ? ($thread->prefix_id ?? 0) : ($thread['prefix_id'] ?? 0)))));
        $valPinned = !empty($data['isPinned']) || (is_object($thread) ? !empty($thread->is_pinned) : !empty($thread['is_pinned']));
        $valLocked = !empty($data['isLocked']) || (is_object($thread) ? !empty($thread->is_locked) : !empty($thread['is_locked']));
        $valAdult = !empty($data['isAdult']) || (is_object($thread) ? !empty($thread->is_adult) : !empty($thread['is_adult']));
        $rawValContent = (string)($data['oldContent'] ?? ($data['content'] ?? (is_object($thread) ? ($thread->content ?? '') : ($thread['content'] ?? ''))));
        $valContent = localized_value($rawValContent);
        $isGuest = !empty($data['isGuest']);
        $guestNickname = (string)($data['guestNickname'] ?? ($data['oldGuestNickname'] ?? ''));

        $pageHeaderTitle = (string)($isEdit ? __('theme.postbit.edit') : __('threads.create_title'));
        $pageHeaderDesc = (string)($isEdit ? __('threads.edit_desc') : __('threads.create_desc'));
        $submitButtonText = (string)($isEdit ? __('threads.save_changes') : __('threads.submit_publish'));
        $submitButtonIcon = $isEdit ? 'fa-floppy-disk' : 'fa-paper-plane';

        $authorName = (string)($data['authorName'] ?? ($_SESSION['username'] ?? __('components.forum.author')));
        $authorAvatar = (string)($data['authorAvatar'] ?? ($_SESSION['avatar'] ?? ''));
        $authorInitials = mb_strtoupper(mb_substr($authorName !== '' ? $authorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');

        $selectedCategoryObj = $data['selectedCategoryObj'] ?? null;
        if ($selectedCategoryObj === null && $valCategoryId > 0) {
            $categoryCandidate = $data['category'] ?? null;
            if (is_object($categoryCandidate) && (int)($categoryCandidate->id ?? 0) === $valCategoryId) {
                $selectedCategoryObj = $categoryCandidate;
            } elseif (!empty($data['categories']) && is_iterable($data['categories'])) {
                foreach ($data['categories'] as $cat) {
                    $cId = is_object($cat) ? (int)($cat->id ?? 0) : (int)($cat['id'] ?? 0);
                    if ($cId === $valCategoryId) {
                        $selectedCategoryObj = is_object($cat) ? $cat : (object)$cat;
                        break;
                    }
                }
            }
        }
        $cancelUrl = ($isEdit && $threadId > 0 && function_exists('thread_url'))
            ? thread_url($thread)
            : ($selectedCategoryObj !== null && function_exists('route')
                ? route('categories.show', ['slug' => $selectedCategoryObj->slug ?? $selectedCategoryObj->id, 'id' => (int)($selectedCategoryObj->id ?? 0)])
                : (function_exists('route') ? route('threads.index') : '/'));

        $breadcrumbsList = [['label' => (string)__('theme.breadcrumbs.home'), 'url' => function_exists('route') ? route('forum.index') : '/', 'active' => false]];
        if ($isEdit) {
            if ($selectedCategoryObj !== null && function_exists('route')) {
                $cSlug = $selectedCategoryObj->slug ?? ($selectedCategoryObj->id ?? 0);
                $catUrl = route('categories.show', ['slug' => $cSlug, 'id' => (int)($selectedCategoryObj->id ?? 0)]);
                $breadcrumbsList[] = ['label' => localized_value((string)($selectedCategoryObj->name ?? '')), 'url' => $catUrl, 'active' => false];
            }
            if ($thread !== null && function_exists('thread_url')) {
                $breadcrumbsList[] = ['label' => localized_value((string)(is_object($thread) ? ($thread->title ?? '') : ($thread['title'] ?? ''))), 'url' => thread_url($thread), 'active' => false];
            }
            $breadcrumbsList[] = ['label' => (string)__('theme.postbit.edit'), 'url' => '#', 'active' => true];
        } else {
            if ($selectedCategoryObj !== null && !empty($valCategoryId) && function_exists('route')) {
                $cSlug = $selectedCategoryObj->slug ?? ($selectedCategoryObj->id ?? 0);
                $catUrl = route('categories.show', ['slug' => $cSlug, 'id' => (int)($selectedCategoryObj->id ?? 0)]);
                $breadcrumbsList[] = ['label' => localized_value((string)($selectedCategoryObj->name ?? '')), 'url' => $catUrl, 'active' => false];
            }
            $breadcrumbsList[] = ['label' => (string)__('threads.create_title'), 'url' => '#', 'active' => true];
        }

        $data['categories'] = $data['categories'] ?? [];
        $data['prefixes'] = $data['prefixes'] ?? [];
        $data['formAction'] = $formAction;
        $data['valTitle'] = $valTitle;
        $data['valCategoryId'] = $valCategoryId;
        $data['valPrefixId'] = $valPrefixId;
        $data['valPinned'] = $valPinned;
        $data['valLocked'] = $valLocked;
        $data['valAdult'] = $valAdult;
        $data['valContent'] = $valContent;
        $data['isGuest'] = $isGuest;
        $data['guestNickname'] = $guestNickname;
        $data['pageHeaderTitle'] = $pageHeaderTitle;
        $data['pageHeaderDesc'] = $pageHeaderDesc;
        $data['submitButtonText'] = $submitButtonText;
        $data['submitButtonIcon'] = $submitButtonIcon;
        $data['authorName'] = $authorName;
        $data['authorAvatar'] = $authorAvatar;
        $data['authorInitials'] = $authorInitials;
        $data['cancelUrl'] = $cancelUrl;
        $data['breadcrumbsList'] = $breadcrumbsList;

        return $data;
    }
}
