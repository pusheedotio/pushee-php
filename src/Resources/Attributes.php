<?php

declare(strict_types=1);

namespace Pushee\Resources;

/**
 * Typed customer attributes: declare the type of a tag key (docs/api.md, "Attributes").
 */
final class Attributes extends Resource
{
    /**
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return array_values($this->fetch('attributes')['data'] ?? []);
    }

    /**
     * @param  array{key: string, type: string, description?: string|null}  $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->send('POST', 'attributes', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('attributes', $id));
    }

    /**
     * @param  array{type?: string, description?: string|null}  $params
     * @return array<string, mixed>
     */
    public function update(string $id, array $params): array
    {
        return $this->send('PATCH', self::path('attributes', $id), self::object($params));
    }

    public function delete(string $id): void
    {
        $this->transport->request('DELETE', self::path('attributes', $id));
    }
}
