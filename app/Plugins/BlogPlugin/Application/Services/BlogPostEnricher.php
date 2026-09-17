<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Application\Services;

use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogTagRepositoryInterface;

final class BlogPostEnricher
{
    public function enrichPosts(
        array $posts,
        BlogPostRevisionRepositoryInterface $revisionRepo,
        BlogCategoryService $categoryService,
        BlogTagRepositoryInterface $tagRepo
    ): void {
        foreach ($posts as $post) {
            if ($post instanceof BlogPost) {
                $this->enrichPost($post, $revisionRepo, $categoryService, $tagRepo);
            }
        }
    }

    public function enrichPost(
        BlogPost $post,
        BlogPostRevisionRepositoryInterface $revisionRepo,
        BlogCategoryService $categoryService,
        BlogTagRepositoryInterface $tagRepo
    ): void {
        $revId = $post->getLiveRevisionId() ?? $post->getPublishedRevisionId() ?? $post->getCurrentRevisionId();
        if ($revId !== null) {
            $rev = $revisionRepo->findById($revId);
            if ($rev !== null) {
                $post->setCurrentRevision($rev);
                $post->setLiveRevision($rev);

                $catIds = $revisionRepo->getCategoryIds($revId);
                $categories = [];
                foreach ($catIds as $cid) {
                    $cat = $categoryService->getById($cid);
                    if ($cat !== null) {
                        $categories[] = $cat;
                    }
                }
                $post->setCategories($categories);

                $tagIds = $revisionRepo->getTagIds($revId);
                $tags = [];
                foreach ($tagIds as $tid) {
                    $tag = $tagRepo->findById($tid);
                    if ($tag !== null) {
                        $tags[] = $tag;
                    }
                }
                $post->setTags($tags);
            }
        }

        $post->setAuthorData($this->fetchUserData($post->getAuthorId()));
    }

    public function fetchUserData(int $userId): ?array
    {
        $users = function_exists('app') && app()->has(UserRepositoryInterface::class)
            ? app(UserRepositoryInterface::class)
            : null;

        if ($users !== null) {
            $user = $users->find($userId);
            if ($user !== null) {
                return [
                    'id' => $user->id,
                    'username' => $user->username,
                    'email' => $user->email,
                    'avatar' => $user->avatar,
                    'role_id' => $user->role_id,
                ];
            }
        }

        return null;
    }
}
