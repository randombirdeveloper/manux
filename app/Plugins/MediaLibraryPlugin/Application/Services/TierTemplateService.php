<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Application\Services;

use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierTemplate;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\TierTemplateStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierTemplateRepositoryInterface;
use InvalidArgumentException;

class TierTemplateService
{
    public function __construct(
        private MediaTierTemplateRepositoryInterface $templateRepo
    ) {
    }

    public function create(
        int $userId,
        string $title,
        string $slug,
        ?string $description,
        string $category,
        array $defaultTiers,
        array $entryPool,
        ?string $tenantId = 'default'
    ): MediaTierTemplate {
        if (trim($title) === '') {
            throw new InvalidArgumentException(__('media.validation.title_required'));
        }

        if (empty($defaultTiers)) {
            $defaultTiers = [
                ['id' => 's', 'label' => 'media.tier.s', 'color' => '#ff7f7f'],
                ['id' => 'a', 'label' => 'media.tier.a', 'color' => '#ffbf7f'],
                ['id' => 'b', 'label' => 'media.tier.b', 'color' => '#ffff7f'],
                ['id' => 'c', 'label' => 'media.tier.c', 'color' => '#7fff7f'],
                ['id' => 'd', 'label' => 'media.tier.d', 'color' => '#7fbfff'],
            ];
        }

        $now = date('Y-m-d H:i:s');
        $template = new MediaTierTemplate(
            null,
            $tenantId,
            $userId,
            $title,
            $slug,
            $description,
            $category,
            $defaultTiers,
            $entryPool,
            TierTemplateStatus::DRAFT,
            null,
            null,
            null,
            0,
            $now,
            $now
        );

        $id = $this->templateRepo->save($template);
        $template->setId($id);

        return $template;
    }

    public function update(int $userId, int $templateId, array $data): MediaTierTemplate
    {
        $template = $this->templateRepo->findById($templateId);
        if ($template === null || $template->getCreatedBy() !== $userId) {
            throw new InvalidArgumentException(__('media.errors.template_not_found'));
        }

        if (isset($data['title'])) {
            $title = trim((string)$data['title']);
            if ($title === '') {
                throw new InvalidArgumentException(__('media.validation.title_required'));
            }
            $template->setTitle($title);
        }

        if (isset($data['slug'])) {
            $template->setSlug((string)$data['slug']);
        }

        if (array_key_exists('description', $data)) {
            $template->setDescription($data['description'] !== null ? (string)$data['description'] : null);
        }

        if (isset($data['category'])) {
            $template->setCategory((string)$data['category']);
        }

        if (isset($data['default_tiers']) && is_array($data['default_tiers'])) {
            $template->setDefaultTiers($data['default_tiers']);
        }

        if (isset($data['entry_pool']) && is_array($data['entry_pool'])) {
            $template->setEntryPool($data['entry_pool']);
        }

        $template->setUpdatedAt(date('Y-m-d H:i:s'));
        $this->templateRepo->update($template);

        return $template;
    }

    public function submitForApproval(int $userId, int $templateId): MediaTierTemplate
    {
        $template = $this->templateRepo->findById($templateId);
        if ($template === null || $template->getCreatedBy() !== $userId) {
            throw new InvalidArgumentException(__('media.errors.template_not_found'));
        }

        $template->setStatus(TierTemplateStatus::PENDING_APPROVAL);
        $template->setUpdatedAt(date('Y-m-d H:i:s'));
        $this->templateRepo->update($template);

        return $template;
    }

    public function approve(int $reviewerId, int $templateId): MediaTierTemplate
    {
        $template = $this->templateRepo->findById($templateId);
        if ($template === null) {
            throw new InvalidArgumentException(__('media.errors.template_not_found'));
        }

        $now = date('Y-m-d H:i:s');
        $template->setStatus(TierTemplateStatus::APPROVED);
        $template->setApprovedBy($reviewerId);
        $template->setApprovedAt($now);
        $template->setRejectionReason(null);
        $template->setUpdatedAt($now);
        $this->templateRepo->update($template);

        return $template;
    }

    public function reject(int $reviewerId, int $templateId, string $rejectionReason): MediaTierTemplate
    {
        $template = $this->templateRepo->findById($templateId);
        if ($template === null) {
            throw new InvalidArgumentException(__('media.errors.template_not_found'));
        }

        $now = date('Y-m-d H:i:s');
        $template->setStatus(TierTemplateStatus::REJECTED);
        $template->setApprovedBy($reviewerId);
        $template->setApprovedAt($now);
        $template->setRejectionReason($rejectionReason);
        $template->setUpdatedAt($now);
        $this->templateRepo->update($template);

        return $template;
    }

    public function delete(int $userId, int $templateId): void
    {
        $template = $this->templateRepo->findById($templateId);
        if ($template === null || $template->getCreatedBy() !== $userId) {
            throw new InvalidArgumentException(__('media.errors.template_not_found'));
        }

        $this->templateRepo->delete($templateId);
    }
}
