<?php

declare(strict_types=1);

namespace Pushee\Resources;

/**
 * Notification templates (docs/api.md, "Templates").
 */
final class Templates extends Resource
{
    /**
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return array_values($this->fetch('templates')['data'] ?? []);
    }

    /**
     * @param  array<string, mixed>  $params  `name`, `title` and the content fields of a notification
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->send('POST', 'templates', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('templates', $id));
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function update(string $id, array $params): array
    {
        return $this->send('PATCH', self::path('templates', $id), self::object($params));
    }

    public function delete(string $id): void
    {
        $this->transport->request('DELETE', self::path('templates', $id));
    }
}
