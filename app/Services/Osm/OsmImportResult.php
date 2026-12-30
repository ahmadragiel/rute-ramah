<?php

namespace App\Services\Osm;

class OsmImportResult
{
    public int $total = 0;

    public int $imported = 0;

    public int $updated = 0;

    public int $skipped = 0;

    public int $failed = 0;

    /**
     * @var list<array{status: string, index: int, type: string|null, id: string|null, reason: string}>
     */
    public array $issues = [];

    public function skip(int $index, ?string $type, ?string $id, string $reason): void
    {
        $this->skipped++;
        $this->issues[] = [
            'status' => 'skipped',
            'index' => $index,
            'type' => $type,
            'id' => $id,
            'reason' => $reason,
        ];
    }

    public function fail(int $index, ?string $type, ?string $id, string $reason): void
    {
        $this->failed++;
        $this->issues[] = [
            'status' => 'failed',
            'index' => $index,
            'type' => $type,
            'id' => $id,
            'reason' => $reason,
        ];
    }
}
