<?php

declare(strict_types=1);

namespace Pushee\Resources;

use Pushee\Page;

/**
 * Journeys are built in the dashboard; the API reads them and moves devices in and out (docs/journeys.md).
 */
final class Journeys extends Resource
{
    /**
     * @param  array{limit?: int, cursor?: string, status?: string}  $params
     */
    public function list(array $params = []): Page
    {
        return $this->page('journeys', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('journeys', $id));
    }

    /**
     * @return array<string, mixed>
     */
    public function stats(string $id): array
    {
        return $this->fetch(self::path('journeys', $id, 'stats'));
    }

    /**
     * Puts one device (`['subscriber_id' => ...]`) or every device of a user (`['external_id' => ...]`) into the journey.
     *
     * @param  array{subscriber_id?: string, external_id?: string}  $who
     * @return array<string, mixed>
     */
    public function enroll(string $id, array $who): array
    {
        return $this->send('POST', self::path('journeys', $id, 'enroll'), $who);
    }

    /**
     * @param  array{subscriber_id?: string, external_id?: string}  $who
     * @return array<string, mixed>
     */
    public function exit(string $id, array $who): array
    {
        return $this->send('POST', self::path('journeys', $id, 'exit'), $who);
    }
}
