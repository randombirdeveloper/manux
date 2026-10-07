<?php

declare(strict_types=1);

namespace App\Application\Admin\Localization;

use App\Core\Routing\LocalizedPathResolver;
use App\Core\Routing\RouteCatalog;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Domain\Entities\LocalizationPolicy;
use App\I18n\DateTimeFormatterInterface;
use App\I18n\IntlDateTimeFormatterAdapter;
use App\Modules\Operations\Domain\Repository\LocalizationPolicyRepositoryInterface;
use Throwable;

final class LocalizationPolicyQueryService
{
    public function __construct(
        private readonly ?LocalizationPolicyRepositoryInterface $policyRepository = null,
        private readonly ?RouteCatalog $catalog = null,
        private readonly ?DateTimeFormatterInterface $dateFormatter = null
    ) {
    }

    public function getDateFormatter(): ?DateTimeFormatterInterface
    {
        return $this->dateFormatter;
    }

    public function getPolicyForTenant(string $tenantId = 'default'): LocalizationPolicy
    {
        if ($this->policyRepository !== null) {
            try {
                $policy = $this->policyRepository->findByTenantId($tenantId);
                if ($policy !== null) {
                    return $policy;
                }
            } catch (Throwable) {
                return LocalizationPolicy::createDefault($tenantId);
            }
        }

        return LocalizationPolicy::createDefault($tenantId);
    }

    public function generatePreview(array $draftData, string $tenantId = 'default'): array
    {
        $currentPolicy = $this->getPolicyForTenant($tenantId);
        $draftPolicy = LocalizationPolicy::fromArray(array_merge($currentPolicy->toArray(), $draftData, [
            'tenant_id' => $tenantId,
            'url_behavior_version' => 'managed',
            'date_behavior_version' => 'managed',
        ]));

        $errors = $this->validateDraft($draftPolicy);
        $isValid = empty($errors);

        $urlResolver = new LocalizedPathResolver(supported_locales(), $draftPolicy);
        $formatter = new IntlDateTimeFormatterAdapter();
        $formatter->setPolicy($draftPolicy);

        $catalog = $this->catalog ?? RouteCatalog::getDefaultInstance();
        $sampleUrls = $this->generateSampleUrls($urlResolver, $catalog);

        $sampleDates = $this->generateSampleDates($formatter);

        $changes = [];
        $currentArray = $currentPolicy->toArray();
        $draftArray = $draftPolicy->toArray();
        foreach ($draftArray as $k => $v) {
            if ($k === 'updated_at' || $k === 'revision') {
                continue;
            }
            if (($currentArray[$k] ?? null) !== $v) {
                $changes[$k] = [
                    'old' => $currentArray[$k] ?? null,
                    'new' => $v,
                ];
            }
        }

        return [
            'is_valid' => $isValid,
            'errors' => $errors,
            'policy' => $draftPolicy->toArray(),
            'current_revision' => $currentPolicy->revision,
            'url_samples' => $sampleUrls,
            'date_samples' => $sampleDates,
            'changes' => $changes,
            'has_url_changes' => isset($changes['url_mode']) || isset($changes['url_fixed_locale']) || isset($changes['url_prefix_mode']) || isset($changes['url_default_locale']),
        ];
    }

    private function validateDraft(LocalizationPolicy $policy): array
    {
        $errors = [];
        $validUrlModes = ['follow_interface', 'fixed'];
        if (!in_array($policy->url_mode, $validUrlModes, true)) {
            $errors['url_mode'] = 'Invalid URL mode.';
        }

        $validPrefixModes = ['all', 'except_default', 'none'];
        if (!in_array($policy->url_prefix_mode, $validPrefixModes, true)) {
            $errors['url_prefix_mode'] = 'Invalid prefix mode.';
        }

        $validDateModes = ['interface', 'fixed_locale', 'numeric'];
        if (!in_array($policy->date_mode, $validDateModes, true)) {
            $errors['date_mode'] = 'Invalid date mode.';
        }

        $validDateStyles = ['short', 'medium', 'long', 'full'];
        if (!in_array($policy->date_style, $validDateStyles, true)) {
            $errors['date_style'] = 'Invalid date style.';
        }

        if (!in_array($policy->date_timezone, timezone_identifiers_list(), true)) {
            $errors['date_timezone'] = 'Invalid timezone.';
        }

        return $errors;
    }

    private function generateSampleUrls(LocalizedPathResolver $resolver, RouteCatalog $catalog): array
    {
        $samples = [];
        $locales = supported_locales();

        $routesToSample = [
            'home' => ['name' => 'home', 'params' => [], 'label' => 'admin.localization.sample.home'],
            'categories.show' => ['name' => 'categories.show', 'params' => ['slug' => 'genel-tartisma', 'id' => 1], 'label' => 'admin.localization.sample.category'],
            'threads.show' => ['name' => 'threads.show', 'params' => ['id' => 42, 'slug' => 'topluluk-kurallari'], 'label' => 'admin.localization.sample.thread'],
            'user.profile' => ['name' => 'user.profile', 'params' => ['id' => 10, 'username' => 'ahmet'], 'label' => 'admin.localization.sample.profile'],
        ];

        foreach ($routesToSample as $key => $info) {
            $routeDef = $catalog->get($info['name']) ?? new RouteDefinition(
                $info['name'],
                null,
                ['GET'],
                RouteScope::WEB,
                null,
                'routes.' . str_replace('.', '_', $info['name']),
                null,
                '/' . str_replace('.', '/', $info['name'])
            );

            $item = ['label' => $info['label']];
            foreach ($locales as $loc) {
                $item[$loc] = $resolver->resolveUrl($routeDef, $info['params'], $loc);
            }
            $samples[$key] = $item;
        }

        $searchDef = $catalog->get('search.index') ?? new RouteDefinition(
            'search.index',
            null,
            ['GET'],
            RouteScope::WEB,
            null,
            'routes.search',
            null,
            '/search'
        );

        $searchItem = ['label' => 'admin.localization.sample.search'];
        foreach ($locales as $loc) {
            $url = $resolver->resolveUrl($searchDef, [], $loc);
            $searchItem[$loc] = $url . (str_contains($url, '?') ? '&' : '?') . 'q=destek&page=2';
        }
        $samples['search'] = $searchItem;

        return $samples;
    }

    private function generateSampleDates(IntlDateTimeFormatterAdapter $formatter): array
    {
        $testTimestamp = '2026-09-21 14:35:00';
        $midnightTimestamp = '2026-09-21 00:00:00';
        $dstTimestamp = '2026-03-29 03:00:00';

        $locales = supported_locales();

        $samples = [
            'standard_date' => ['label' => 'admin.localization.sample.date'],
            'standard_datetime' => ['label' => 'admin.localization.sample.datetime'],
            'midnight' => ['label' => 'admin.localization.sample.midnight'],
            'dst_transition' => ['label' => 'admin.localization.sample.dst_transition'],
        ];

        foreach ($locales as $loc) {
            $samples['standard_date'][$loc] = $formatter->format($testTimestamp, DateTimeFormatterInterface::ROLE_DATE, $loc);
            $samples['standard_datetime'][$loc] = $formatter->format($testTimestamp, DateTimeFormatterInterface::ROLE_DATE_TIME, $loc);
            $samples['midnight'][$loc] = $formatter->format($midnightTimestamp, DateTimeFormatterInterface::ROLE_DATE_TIME, $loc);
            $samples['dst_transition'][$loc] = $formatter->format($dstTimestamp, DateTimeFormatterInterface::ROLE_DATE_TIME, $loc);
        }

        return $samples;
    }
}
