<?php

declare(strict_types=1);

namespace App\Database\Pagination;

final class KeysetPaginator
{
    public function encodeCursor(string $createdAt, int|string $id): string
    {
        $payload = [
            'c' => $createdAt,
            'i' => (string)$id,
        ];

        return rtrim(strtr(base64_encode((string)json_encode($payload)), '+/', '-_'), '=');
    }

    public function decodeCursor(?string $cursor): ?array
    {
        if ($cursor === null || trim($cursor) === '') {
            return null;
        }

        $normalized = strtr($cursor, '-_', '+/');
        $padding = strlen($normalized) % 4;
        if ($padding > 0) {
            $normalized .= str_repeat('=', 4 - $padding);
        }

        $json = base64_decode($normalized, true);
        if ($json === false) {
            return null;
        }

        $data = json_decode($json, true);
        if (!is_array($data) || !isset($data['c'], $data['i'])) {
            return null;
        }

        return [
            'created_at' => (string)$data['c'],
            'id' => is_numeric($data['i']) ? (int)$data['i'] : (string)$data['i'],
        ];
    }

    public function buildWhereClause(
        string $cursorColumn,
        string $idColumn,
        string $direction = 'DESC',
        ?string $cursor = null,
        string $paramPrefix = 'cursor_'
    ): array {
        $decoded = $this->decodeCursor($cursor);
        if ($decoded === null) {
            return [
                'sql' => '',
                'params' => [],
            ];
        }

        $dir = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';
        $operator = $dir === 'ASC' ? '>' : '<';

        $cParam = ':' . $paramPrefix . 'created_at';
        $idParam = ':' . $paramPrefix . 'id';

        $sql = "({$cursorColumn} {$operator} {$cParam} OR ({$cursorColumn} = {$cParam} AND {$idColumn} {$operator} {$idParam}))";

        return [
            'sql' => $sql,
            'params' => [
                $paramPrefix . 'created_at' => $decoded['created_at'],
                $paramPrefix . 'id' => $decoded['id'],
            ],
        ];
    }

    public function paginate(
        array $items,
        int $limit,
        string $cursorColumnKey = 'created_at',
        string $idColumnKey = 'id'
    ): array {
        $hasMore = count($items) > $limit;
        $sliced = $hasMore ? array_slice($items, 0, $limit) : $items;

        $nextCursor = null;
        if ($hasMore && !empty($sliced)) {
            $lastItem = end($sliced);
            $createdAt = is_array($lastItem) ? (string)($lastItem[$cursorColumnKey] ?? '') : (string)($lastItem->{$cursorColumnKey} ?? '');
            $id = is_array($lastItem) ? ($lastItem[$idColumnKey] ?? 0) : ($lastItem->{$idColumnKey} ?? 0);

            if ($createdAt !== '') {
                $nextCursor = $this->encodeCursor($createdAt, $id);
            }
        }

        return [
            'items' => $sliced,
            'has_more' => $hasMore,
            'next_cursor' => $nextCursor,
            'count' => count($sliced),
        ];
    }
}
