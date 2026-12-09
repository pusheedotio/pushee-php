<?php

declare(strict_types=1);

namespace Pushee\Resources;

/**
 * OneSignal CSV imports (docs/api.md, "Imports").
 */
final class Imports extends Resource
{
    /**
     * Starts an import of a OneSignal CSV export (at most 5 MiB as a string).
     *
     * @param  array{platform?: string, app_identifier?: string, csv: string, file_name?: string|null}  $params
     * @return array<string, mixed> the import
     */
    public function create(array $params): array
    {
        return $this->send('POST', 'imports', $params);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->fetch(self::path('imports', $id));
    }

    /**
     * The error report as CSV text (`row,onesignal_id,reason,message`).
     */
    public function errors(string $id): string
    {
        return (string) $this->transport->request('GET', self::path('imports', $id, 'errors'), [], null, ['Accept' => 'text/csv'])->getBody();
    }
}
