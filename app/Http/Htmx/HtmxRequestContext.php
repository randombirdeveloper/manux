<?php

declare(strict_types=1);

namespace App\Http\Htmx;

use App\Domain\Enums\HtmxHeader;
use App\Domain\Enums\HtmxRequestKind;
use App\Domain\Enums\HtmxRequestType;
use App\Domain\Enums\ViewKind;
use Psr\Http\Message\ServerRequestInterface;

final class HtmxRequestContext
{
    public const ATTRIBUTE = 'htmx_context';

    private function __construct(
        public readonly HtmxRequestKind $kind,
        public readonly bool $isHtmx
    ) {
    }

    public static function of(HtmxRequestKind $kind, bool $isHtmx = true): self
    {
        return new self($kind, $isHtmx);
    }

    public static function fromRequest(ServerRequestInterface $request): self
    {
        $attribute = $request->getAttribute(self::ATTRIBUTE);

        return $attribute instanceof self ? $attribute : self::fromHeaders($request);
    }

    public static function fromHeaders(ServerRequestInterface $request): self
    {
        $isHtmx = self::flag($request, HtmxHeader::Request);
        $kind = self::resolveKind(
            $isHtmx,
            self::flag($request, HtmxHeader::Boosted),
            self::flag($request, HtmxHeader::HistoryRestoreRequest),
            HtmxRequestType::tryFromValue(trim($request->getHeaderLine(HtmxHeader::RequestType->value)))
        );

        return new self($kind, $isHtmx);
    }

    public function isHistoryRestore(): bool
    {
        return $this->kind === HtmxRequestKind::HistoryRestore;
    }

    public function isBoostedNavigation(): bool
    {
        return $this->kind === HtmxRequestKind::Boosted || $this->kind === HtmxRequestKind::HistoryRestore;
    }

    public function isFragment(): bool
    {
        return $this->kind === HtmxRequestKind::Fragment;
    }

    public function wantsFullPage(): bool
    {
        return !$this->isFragment();
    }

    public function resolveLayout(string $fullPageLayout = 'layouts/main'): ?string
    {
        return $this->isFragment() ? null : $fullPageLayout;
    }

    public function viewKind(): ?ViewKind
    {
        if ($this->isFragment()) {
            return ViewKind::Fragment;
        }

        return $this->isHtmx || $this->isBoostedNavigation() ? ViewKind::Page : null;
    }

    private static function resolveKind(bool $isHtmx, bool $isBoosted, bool $isRestore, ?HtmxRequestType $type): HtmxRequestKind
    {
        if ($isRestore) {
            return HtmxRequestKind::HistoryRestore;
        }

        if ($isBoosted) {
            return HtmxRequestKind::Boosted;
        }

        if ($isHtmx && $type !== HtmxRequestType::Full) {
            return HtmxRequestKind::Fragment;
        }

        return HtmxRequestKind::Full;
    }

    private static function flag(ServerRequestInterface $request, HtmxHeader $header): bool
    {
        return strtolower(trim($request->getHeaderLine($header->value))) === 'true';
    }
}

