<?php

declare(strict_types=1);

namespace Pushee\Resources;

/**
 * Recurring notifications (docs/api.md, "Recurring notifications"). Each run is an ordinary
 * notification: list them with `notifications->list(['recurrence_id' => $id])`.
 */
final class Recurrences extends Resource
{
    /**
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return array_values($this->fetch('recurrences')['data'] ?? []);
    }

    /**
     * @param  array<string, mixed>  $params  `name`, `schedule` (`frequency`, `time`, ...), the content
     *                                        (or `template_id`) and one audience, as for a notification
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->send('POST', 'recurrences', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('recurrences', $id));
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function update(string $id, array $params): array
    {
        return $this->send('PATCH', self::path('recurrences', $id), self::object($params));
    }

    public function delete(string $id): void
    {
        $this->transport->request('DELETE', self::path('recurrences', $id));
    }

    /**
     * @return array<string, mixed>
     */
    public function pause(string $id): array
    {
        return $this->send('POST', self::path('recurrences', $id, 'pause'));
    }

    /**
     * @return array<string, mixed>
     */
    public function resume(string $id): array
    {
        return $this->send('POST', self::path('recurrences', $id, 'resume'));
    }
}
