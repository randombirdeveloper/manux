<?php

declare(strict_types=1);

namespace App\Plugins\SpaNavigationPlugin\Controllers;

use App\Domain\Enums\HttpHeader;
use App\Http\Psr7Response;
use App\Plugins\SpaNavigationPlugin\Services\SpeculationRulesBuilder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class SpeculationRulesController
{
    public function __construct(
        private readonly SpeculationRulesBuilder $builder
    ) {
    }

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $payload = $this->builder->toJson();

        return new Psr7Response(
            200,
            [
                HttpHeader::ContentType->value => 'application/speculationrules+json',
                HttpHeader::CacheControl->value => 'public, max-age=3600',
            ],
            $payload
        );
    }
}

