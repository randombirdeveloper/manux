<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Application\DTOs\RichContentContext;
use App\Core\UploadPathConfig;
use App\Events\Hook;
use App\Plugins\Registry\ContentBlockRegistry;
use App\Seo\UgcLinkProcessor;
use App\Services\PostbitAuthorStatsEnricher;
use App\View\AvatarIdentityResolver;
use App\View\Editor\MarkdownEditorFormatter;
use App\View\Theme\StyleLoader;

final class PostbitViewComposer
{
    public static function compose(string $key, array $data): array
    {
        if ($key !== 'partials/postbit') {
            return $data;
        }

        StyleLoader::getInstance()->enqueue('theme_postbit_js')->enqueue('theme_code_highlight_js');
        $post = $data['post'] ?? null;
        if ($post === null) {
            return $data;
        }

        $isObj = is_object($post);
        $postId = (int)($isObj ? ($post->id ?? 0) : ($post['id'] ?? 0));
        $postAuthorId = (int)($isObj ? ($post->user_id ?? 0) : ($post['user_id'] ?? 0));
        $anonFallback = (string)__('threads.anonymous_author');
        $postAuthorName = (string)($isObj
            ? ($post->author_name ?? ($post->username ?? ''))
            : ($post['author_name'] ?? ($post['username'] ?? '')));
        if ($postAuthorName === '') {
            $postAuthorName = $anonFallback;
        }
        $postAuthorAvatar = (string)($isObj
            ? ($post->author_avatar ?? ($post->avatar ?? ''))
            : ($post['author_avatar'] ?? ($post['avatar'] ?? '')));
        $postAuthorRole = (string)($isObj ? ($post->role_name ?? '') : ($post['role_name'] ?? ''));
        $postAuthorTitle = (string)($isObj ? ($post->custom_title ?? '') : ($post['custom_title'] ?? ''));
        $postAuthorPostsCount = (int)($isObj ? ($post->author_posts_count ?? 0) : ($post['author_posts_count'] ?? 0));
        $postAuthorJoined = (string)($isObj ? ($post->author_joined ?? '') : ($post['author_joined'] ?? ''));
        $postAuthorRep = (int)($isObj ? ($post->author_reputation ?? 0) : ($post['author_reputation'] ?? 0));
        $hasVerifiedOnline = $isObj ? isset($post->is_online) : isset($post['is_online']);
        $postIsOnline = !empty($isObj ? ($post->is_online ?? false) : ($post['is_online'] ?? false));
        $postCreatedAt = (string)($isObj ? ($post->created_at ?? '') : ($post['created_at'] ?? ''));
        $postNumber = (int)($data['postIndex'] ?? 1);
        $isSolution = !empty($isObj ? ($post->is_solution ?? false) : ($post['is_solution'] ?? false));
        $isFirstPost = $postNumber === 1;
        $postContent = localized_value((string)($isObj ? ($post->content ?? '') : ($post['content'] ?? '')));
        $postSignature = (string)($isObj ? ($post->signature ?? '') : ($post['signature'] ?? ''));

        $currentUserId = current_user_id() ?? 0;
        $currentUserRoleId = (int)($_SESSION['role_id'] ?? 2);
        $currentUserRep = (int)($_SESSION['reputation'] ?? 0);
        $isAuthor = $currentUserId > 0 && $currentUserId === $postAuthorId;

        $thread = $data['thread'] ?? null;
        $isThreadOp = false;
        if ($thread !== null) {
            $tUserId = is_object($thread) ? (int)($thread->user_id ?? 0) : (int)($thread['user_id'] ?? 0);
            $isThreadOp = ($tUserId > 0 && $postAuthorId > 0 && $tUserId === $postAuthorId);
        }

        $postbitConfig = (array)($data['postbitConfig'] ?? []);
        $visibleActions = array_merge([
            'quote' => true, 'reply' => true, 'edit' => true,
            'delete' => true, 'report' => true, 'reactions' => true,
        ], (array)($postbitConfig['visible_actions'] ?? []));

        $visibleUserFields = array_merge([
            'avatar' => true, 'username' => true, 'badge' => true, 'custom_title' => true,
            'posts_count' => true, 'join_date' => true, 'reputation' => true, 'online_status' => true,
        ], (array)($postbitConfig['visible_user_fields'] ?? []));
        $signatureVisible = (bool)($postbitConfig['signature_visible'] ?? true);

        $membersFallback = (string)__('components.navbar.members');
        $authorsMap = $data['authorsMap'] ?? [];
        if ($postAuthorId > 0 && isset($authorsMap[$postAuthorId]) && $authorsMap[$postAuthorId]) {
            $authorObj = $authorsMap[$postAuthorId];
            if ($postAuthorName === $anonFallback || $postAuthorName === '') {
                $postAuthorName = (string)($authorObj->username ?? $postAuthorName);
            }
            if ($postAuthorAvatar === '') {
                $postAuthorAvatar = (string)($authorObj->avatar ?? '');
            }
            if ($postAuthorRole === '') {
                $postAuthorRole = (string)($authorObj->role_name ?? ($authorObj->role ?? ''));
            }
            if ($postAuthorJoined === '') {
                $postAuthorJoined = (string)($authorObj->created_at ?? '');
            }
            if ($postAuthorRep === 0 && isset($authorObj->reputation)) {
                $postAuthorRep = (int)$authorObj->reputation;
            }
            if (isset($authorObj->is_online)) {
                $hasVerifiedOnline = true;
                $postIsOnline = !empty($authorObj->is_online);
            }
        }
        $postAuthorAvatar = UploadPathConfig::getAvatarUrl($postAuthorAvatar);
        $showRoleBadge = !empty($visibleUserFields['badge']) && $postAuthorRole !== '' && $postAuthorRole !== $membersFallback;

        $postContentFormat = (string)($isObj ? ($post->content_format ?? 'legacy_auto') : ($post['content_format'] ?? 'legacy_auto'));
        $threadId = $data['threadId'] ?? ($isObj ? ($post->thread_id ?? null) : ($post['thread_id'] ?? null));
        if ($threadId === null && $thread !== null) {
            $threadId = is_object($thread) ? ($thread->id ?? null) : ($thread['id'] ?? null);
        }
        $richContext = new RichContentContext(
            contentFormat: $postContentFormat,
            viewerUserId: $currentUserId > 0 ? $currentUserId : null,
            threadId: $threadId !== null ? (int)$threadId : null,
            postId: $postId > 0 ? $postId : null
        );
        $renderedMarkdown = (new MarkdownEditorFormatter())->render((string)$postContent, $richContext);
        $filteredContent = Hook::applyFilters('post.content.filter', $renderedMarkdown, [
            'viewer_reputation' => $currentUserRep, 'viewer_role_id' => $currentUserRoleId,
            'user_id' => $currentUserId, 'thread_id' => $threadId, 'post_id' => $postId,
        ]);
        $blockRendered = ContentBlockRegistry::getInstance()->parseAndRender(
            (string)$filteredContent,
            $currentUserId > 0 ? $currentUserId : null,
            ['thread_id' => $threadId, 'post_id' => $postId]
        );
        $renderedContent = (new UgcLinkProcessor())->process($blockRendered);
        $postAttachmentsHtml = function_exists('render_slot') ? render_slot('post.attachments', ['post_id' => $postId]) : '';

        $postAuthorStats = (array)($isObj ? ($post->authorStats ?? ($post->author_stats ?? [])) : ($post['authorStats'] ?? ($post['author_stats'] ?? [])));
        if (empty($postAuthorStats) && $postAuthorId > 0) {
            $batchStats = (new PostbitAuthorStatsEnricher())->enrichBatch([$postAuthorId], $currentUserId, in_array($currentUserRoleId, [1, 2], true));
            $postAuthorStats = $batchStats[$postAuthorId] ?? [];
        }

        $isLocked = is_object($thread) ? !empty($thread->is_locked) : !empty($thread['is_locked'] ?? false);
        $replyAvail = (array)($data['replyAvailability'] ?? []);
        $isGuest = !empty($replyAvail['is_guest']) || ($currentUserId <= 0);
        $canReply = !empty($replyAvail['can_reply']) || (empty($replyAvail) && !$isLocked && $currentUserId > 0);
        $threadTarget = ($thread !== null && is_object($thread)) ? $thread : (int)($isObj ? ($post->thread_id ?? 0) : ($post['thread_id'] ?? 0));
        $threadUrl = function_exists('thread_url') ? thread_url($threadTarget) : '#';
        $loginUrl = (string)($replyAvail['login_url'] ?? (route('login') . '?return_to=' . urlencode($threadUrl . '#reply-editor')));

        $postsPerms = (array)($data['postsPermissions'] ?? []);
        $canManageThreads = !empty($postsPerms['can_manage_threads']);
        $canDeleteAnyPost = !empty($postsPerms['can_delete_any_post']);
        $canEditOwnPost = !empty($postsPerms['can_edit_own_post']) || ($currentUserId > 0);
        $canDeleteOwnPost = !empty($postsPerms['can_delete_own_post']) || ($currentUserId > 0);

        $canEditThis = !empty($visibleActions['edit']) && (($isAuthor && $canEditOwnPost && !$isLocked) || $canManageThreads) && $postId > 0 && $thread !== null && is_object($thread);
        $canDeleteThis = !empty($visibleActions['delete']) && (($isAuthor && $canDeleteOwnPost && !$isLocked) || $canDeleteAnyPost) && $postId > 0 && $postNumber > 1;
        $canReportThis = !empty($visibleActions['report']) && $currentUserId > 0 && !$isAuthor && $postId > 0;
        $hasPostMenu = $canEditThis || $canDeleteThis || $canReportThis;

        $orientation = (string)($data['postbitOrientation'] ?? 'vertical');
        $orientation = in_array($orientation, ['horizontal', 'vertical'], true) ? $orientation : 'vertical';
        $authorJoinedFormatted = function_exists('format_localized_date') ? format_localized_date($postAuthorJoined) : substr($postAuthorJoined, 0, 10);
        $hasExtraStats = (!empty($visibleUserFields['posts_count']) && $postAuthorPostsCount >= 0)
            || !empty($visibleUserFields['reputation'])
            || (!empty($visibleUserFields['join_date']) && $postAuthorJoined !== '');
        $displayDate = function_exists('format_date_role') ? format_date_role($postCreatedAt, 'date_time') : substr($postCreatedAt, 0, 16);
        $authorProfileUrl = (function_exists('route') && $postAuthorId > 0)
            ? route('user.profile', ['username' => ($postAuthorName !== '' ? $postAuthorName : 'user'), 'id' => (string)$postAuthorId])
            : '#';

        $extraPostbitClasses = [$orientation === 'vertical' ? 'postbit--vertical' : 'postbit--horizontal'];
        if ($isSolution) {
            $extraPostbitClasses[] = 'postbit--solution';
        }
        if ($isFirstPost) {
            $extraPostbitClasses[] = 'postbit--first-post';
        }

        $data['postId'] = $postId;
        $data['postAuthorId'] = $postAuthorId;
        $data['postAuthorName'] = $postAuthorName;
        $data['postAuthorAvatar'] = $postAuthorAvatar;
        $data['postAuthorRole'] = $postAuthorRole;
        $data['postAuthorTitle'] = $postAuthorTitle;
        $data['postAuthorPostsCount'] = $postAuthorPostsCount;
        $data['postAuthorJoined'] = $postAuthorJoined;
        $data['postAuthorRep'] = $postAuthorRep;
        $data['hasVerifiedOnline'] = $hasVerifiedOnline;
        $data['postIsOnline'] = $postIsOnline;
        $data['postCreatedAt'] = $postCreatedAt;
        $data['postNumber'] = $postNumber;
        $data['isSolution'] = $isSolution;
        $data['isFirstPost'] = $isFirstPost;
        $data['postContent'] = $postContent;
        $data['postSignature'] = $postSignature;
        $data['currentUserId'] = $currentUserId;
        $data['isAuthor'] = $isAuthor;
        $data['isThreadOp'] = $isThreadOp;
        $data['visibleActions'] = $visibleActions;
        $data['visibleUserFields'] = $visibleUserFields;
        $data['signatureVisible'] = $signatureVisible;
        $data['showRoleBadge'] = $showRoleBadge;
        $data['renderedContent'] = $renderedContent;
        $data['postAttachmentsHtml'] = $postAttachmentsHtml;
        $data['authorInitials'] = AvatarIdentityResolver::resolveInitials($postAuthorName);
        $data['paletteIndex'] = AvatarIdentityResolver::resolvePaletteIndex($postAuthorName, $postAuthorId);
        $data['postAuthorStats'] = $postAuthorStats;
        $data['canViewAuthorStats'] = !empty($postAuthorStats['can_view_stats']);
        $data['isLocked'] = $isLocked;
        $data['isGuest'] = $isGuest;
        $data['canReply'] = $canReply;
        $data['threadUrl'] = $threadUrl;
        $data['loginUrl'] = $loginUrl;
        $data['canEditThis'] = $canEditThis;
        $data['canDeleteThis'] = $canDeleteThis;
        $data['canReportThis'] = $canReportThis;
        $data['hasPostMenu'] = $hasPostMenu;
        $data['orientation'] = $orientation;
        $data['authorJoinedFormatted'] = $authorJoinedFormatted;
        $data['hasExtraStats'] = $hasExtraStats;
        $data['displayDate'] = $displayDate;
        $data['authorProfileUrl'] = $authorProfileUrl;
        $data['postbitClassAttr'] = implode(' ', $extraPostbitClasses);
        return $data;
    }
}
