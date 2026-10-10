<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Application\Services;

use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierList;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierListRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierTemplateRepositoryInterface;
use InvalidArgumentException;

class TierListService
{
    public function __construct(
        private MediaTierListRepositoryInterface $tierListRepo,
        private MediaTierTemplateRepositoryInterface $templateRepo,
        private ?MediaListProjectionRebuilder $rebuilder = null
    ) {
    }

    public function create(
        int $userId,
        string $title,
        string $slug,
        ?string $description,
        MediaVisibility $visibility,
        ?int $templateId = null,
        array $tiers = [],
        ?string $coverImagePath = null,
        ?int $coverEntryId = null,
        string $tenantId = 'default'
    ): MediaTierList {
        if (trim($title) === '') {
            throw new InvalidArgumentException(__('media.validation.title_required'));
        }

        if (empty($tiers)) {
            $tiers = [
                'rows' => [
                    ['id' => 's', 'label' => 'media.tier.s', 'color' => '#ff7f7f', 'items' => []],
                    ['id' => 'a', 'label' => 'media.tier.a', 'color' => '#ffbf7f', 'items' => []],
                    ['id' => 'b', 'label' => 'media.tier.b', 'color' => '#ffff7f', 'items' => []],
                    ['id' => 'c', 'label' => 'media.tier.c', 'color' => '#7fff7f', 'items' => []],
                    ['id' => 'd', 'label' => 'media.tier.d', 'color' => '#7fbfff', 'items' => []],
                ],
                'pool' => [],
            ];
        }

        $now = date('Y-m-d H:i:s');
        $tierList = new MediaTierList(
            null,
            $tenantId,
            $userId,
            $templateId,
            $title,
            $slug,
            $description,
            $visibility,
            $coverImagePath,
            $coverEntryId,
            $tiers,
            $now,
            $now
        );

        $id = $this->tierListRepo->save($tierList);
        $tierList->setId($id);

        if ($this->rebuilder !== null) {
            $this->rebuilder->rebuildForTierList($id, $tierList->getTenantId());
        }

        return $tierList;
    }

    public function createFromTemplate(
        int $userId,
        int $templateId,
        string $title,
        string $slug,
        MediaVisibility $visibility = MediaVisibility::PUBLIC
    ): MediaTierList {
        $template = $this->templateRepo->findById($templateId);
        if ($template === null) {
            throw new InvalidArgumentException(__('media.errors.template_not_found'));
        }

        $tiers = [
            'rows' => $template->getDefaultTiers(),
            'pool' => $template->getEntryPool(),
        ];

        $tierList = $this->create(
            $userId,
            $title,
            $slug,
            $template->getDescription(),
            $visibility,
            $templateId,
            $tiers,
            null,
            null,
            $template->getTenantId() ?? 'default'
        );

        $template->incrementUsageCount();
        $template->setUpdatedAt(date('Y-m-d H:i:s'));
        $this->templateRepo->update($template);

        return $tierList;
    }

    public function update(int $userId, int $tierListId, array $data): MediaTierList
    {
        $tierList = $this->tierListRepo->findById($tierListId);
        if ($tierList === null || $tierList->getUserId() !== $userId) {
            throw new InvalidArgumentException(__('media.errors.tier_list_not_found'));
        }

        if (isset($data['title'])) {
            $title = trim((string)$data['title']);
            if ($title === '') {
                throw new InvalidArgumentException(__('media.validation.title_required'));
            }
            $tierList->setTitle($title);
        }

        if (isset($data['slug'])) {
            $tierList->setSlug((string)$data['slug']);
        }

        if (array_key_exists('description', $data)) {
            $tierList->setDescription($data['description'] !== null ? (string)$data['description'] : null);
        }

        if (isset($data['visibility'])) {
            $visibility = $data['visibility'] instanceof MediaVisibility
                ? $data['visibility']
                : MediaVisibility::from((string)$data['visibility']);
            $tierList->setVisibility($visibility);
        }

        if (array_key_exists('cover_image_path', $data)) {
            $tierList->setCoverImagePath($data['cover_image_path'] !== null ? (string)$data['cover_image_path'] : null);
        }

        if (array_key_exists('cover_entry_id', $data)) {
            $tierList->setCoverEntryId($data['cover_entry_id'] !== null ? (int)$data['cover_entry_id'] : null);
        }

        if (isset($data['tiers']) && is_array($data['tiers'])) {
            $tierList->setTiers($data['tiers']);
        }

        $tierList->setUpdatedAt(date('Y-m-d H:i:s'));
        $this->tierListRepo->update($tierList);

        if ($this->rebuilder !== null) {
            $this->rebuilder->rebuildForTierList($tierListId, $tierList->getTenantId());
        }

        return $tierList;
    }

    public function delete(int $userId, int $tierListId): void
    {
        $tierList = $this->tierListRepo->findById($tierListId);
        if ($tierList === null || $tierList->getUserId() !== $userId) {
            throw new InvalidArgumentException(__('media.errors.tier_list_not_found'));
        }

        $tenantId = $tierList->getTenantId();
        $this->tierListRepo->delete($tierListId);

        if ($this->rebuilder !== null) {
            $this->rebuilder->deleteForList('tier', $tierListId, $tenantId);
        }
    }

    public function duplicate(int $userId, int $tierListId): MediaTierList
    {
        $source = $this->tierListRepo->findById($tierListId);
        if ($source === null) {
            throw new InvalidArgumentException(__('media.errors.tier_list_not_found'));
        }

        $title = $source->getTitle() . ' (' . __('media.common.copy') . ')';
        $slug = $source->getSlug() . '-copy-' . time();

        return $this->create(
            $userId,
            $title,
            $slug,
            $source->getDescription(),
            MediaVisibility::PRIVATE,
            $source->getTemplateId(),
            $source->getTiers(),
            $source->getCoverImagePath(),
            $source->getCoverEntryId(),
            $source->getTenantId()
        );
    }
}
