<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use Marketplace\Application\MarketplaceAuthService;
use Marketplace\Application\MarketplaceCatalogService;
use Marketplace\Http\MarketplaceApiHandler;
use Marketplace\Infrastructure\MarketplaceDatabase;

$pdo = MarketplaceDatabase::getConnection();
$authService = new MarketplaceAuthService($pdo);
$catalogService = new MarketplaceCatalogService($pdo);
$handler = new MarketplaceApiHandler($authService, $catalogService);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$headers = getallheaders() ?: [];
$queryParams = $_GET;

$rawBody = file_get_contents('php://input');
$body = ($rawBody !== '' && $rawBody !== false) ? json_decode($rawBody, true) : null;

$response = $handler->handleRequest($method, $uri, $headers, $queryParams, $body);

http_response_code($response['status']);
if ($response['status'] >= 400) {
    header('Content-Type: application/problem+json; charset=utf-8');
} else {
    header('Content-Type: application/json; charset=utf-8');
}

echo json_encode($response['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
