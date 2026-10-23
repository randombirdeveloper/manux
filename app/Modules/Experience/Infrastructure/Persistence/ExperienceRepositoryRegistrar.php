<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Infrastructure\Persistence\PdoForumLayoutSettingsRepository;
use App\Modules\Experience\Domain\Repository\AttachmentRepositoryInterface;
use App\Modules\Experience\Domain\Repository\CustomPageRepositoryInterface;
use App\Modules\Experience\Domain\Repository\ForumLayoutSettingsRepositoryInterface;
use App\Modules\Experience\Domain\Repository\LayoutRevisionRepositoryInterface;
use App\Modules\Experience\Domain\Repository\MalProfileRepositoryInterface;
use App\Modules\Experience\Domain\Repository\PageLayoutRepositoryInterface;
use App\Modules\Experience\Domain\Repository\ProfileDecorationRepositoryInterface;
use App\Modules\Experience\Domain\Repository\SeoMetadataRepositoryInterface;
use App\Modules\Experience\Domain\Repository\ThemeCustomizationRepositoryInterface;
use App\Modules\Experience\Domain\Repository\TranslationOverrideRepositoryInterface;
use App\Modules\Experience\Domain\Repository\UserThemePreferenceRepositoryInterface;
use Framework\Contracts\Extension\RegistrationContext;

final class ExperienceRepositoryRegistrar
{
    public static function register(RegistrationContext $context): void
    {
        $context->singleton(PageLayoutRepositoryInterface::class, function () use ($context) {
            return new DatabasePageLayoutRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(LayoutRevisionRepositoryInterface::class, function () use ($context) {
            return $context->get(PageLayoutRepositoryInterface::class);
        });

        $context->singleton(ThemeCustomizationRepositoryInterface::class, function () use ($context) {
            return new DatabaseThemeCustomizationRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(TranslationOverrideRepositoryInterface::class, function () use ($context) {
            return new DatabaseTranslationOverrideRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(UserThemePreferenceRepositoryInterface::class, function () use ($context) {
            return new DatabaseUserThemePreferenceRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(SeoMetadataRepositoryInterface::class, function () use ($context) {
            return new DatabaseSeoMetadataRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(AttachmentRepositoryInterface::class, function () use ($context) {
            return new DatabaseAttachmentRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(ProfileDecorationRepositoryInterface::class, function () use ($context) {
            return new DatabaseProfileDecorationRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(CustomPageRepositoryInterface::class, function () use ($context) {
            return new DatabaseCustomPageRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(MalProfileRepositoryInterface::class, function () use ($context) {
            return new DatabaseMalProfileRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(ForumLayoutSettingsRepositoryInterface::class, function () use ($context) {
            return new PdoForumLayoutSettingsRepository($context->get(Connection::class));
        });

        $context->singleton(\App\View\ThemeManager::class, function () {
            return new \App\View\ThemeManager();
        });

        $context->singleton(\App\View\ThemeCustomizer::class, function () use ($context) {
            return new \App\View\ThemeCustomizer(
                $context->has(ThemeCustomizationRepositoryInterface::class)
                    ? $context->get(ThemeCustomizationRepositoryInterface::class)
                    : null
            );
        });

        $context->singleton(\App\Modules\Experience\Application\Service\ThemeDefaultsService::class, function () use ($context) {
            return new \App\Modules\Experience\Application\Service\ThemeDefaultsService(
                $context->has(EntityStoreInterface::class) ? $context->get(EntityStoreInterface::class) : null
            );
        });

        $context->singleton(\App\Domain\Repositories\ForumLayoutRevisionRepositoryInterface::class, function () use ($context) {
            return new \App\Infrastructure\Persistence\PdoForumLayoutRevisionRepository(
                $context->has(EntityStoreInterface::class) ? $context->get(EntityStoreInterface::class) : null
            );
        });
    }
}
