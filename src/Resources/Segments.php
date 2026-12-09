<?php

declare(strict_types=1);

namespace Pushee\Resources;

/**
 * Saved segments (docs/api.md, "GET /api/v1/segments"). `retrieve` adds `estimated_count`.
 */
final class Segments extends Resource
{
    /**
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return $this->listWithMeta()['data'];
    }

    /**
     * Like `list()`, plus `truncated`: the API returns at most 500 segments.
     *
     * @return array{data: list<array<string, mixed>>, truncated: bool}
     */
    public function listWithMeta(): array
    {
        $response = $this->fetch('segments');

        return [
            'data' => array_values($response['data'] ?? []),
            'truncated' => (bool) ($response['truncated'] ?? false),
        ];
    }

    /**
     * @param  array<string, mixed>  $params  `name` and `definition` (`{"match": "all", "rules": [...]}`)
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->send('POST', 'segments', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('segments', $id));
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function update(string $id, array $params): array
    {
        return $this->send('PATCH', self::path('segments', $id), self::object($params));
    }

    public function delete(string $id): void
    {
        $this->transport->request('DELETE', self::path('segments', $id));
    }
}
