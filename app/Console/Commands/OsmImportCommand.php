<?php

namespace App\Console\Commands;

use App\Services\Osm\OsmImporter;
use App\Services\Osm\OsmImportFileException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class OsmImportCommand extends Command
{
    protected $signature = 'osm:import
        {path : Path file JSON di dalam storage/app/imports}
        {--dry-run : Simulasi tanpa menulis database}
        {--force : Timpa data OSM yang lebih lama atau pulihkan segmen OSM yang dihapus}
        {--limit= : Batasi jumlah elemen yang diproses}';

    protected $description = 'Impor data way pedestrian OpenStreetMap dari ekspor JSON Overpass secara idempoten';

    public function handle(OsmImporter $importer): int
    {
        $limit = null;
        $rawLimit = $this->option('limit');

        if ($rawLimit !== null) {
            if (! is_string($rawLimit) || ! ctype_digit($rawLimit) || (int) $rawLimit < 1) {
                $this->error('Opsi --limit harus berupa bilangan bulat positif.');

                return self::FAILURE;
            }

            $limit = (int) $rawLimit;
        }

        try {
            $result = $importer->import(
                (string) $this->argument('path'),
                (bool) $this->option('dry-run'),
                (bool) $this->option('force'),
                $limit,
            );
        } catch (OsmImportFileException|InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (Throwable $exception) {
            Log::error('OSM import failed.', ['message' => $exception->getMessage()]);
            $this->error('Impor OSM gagal karena kesalahan internal. Periksa log aplikasi.');

            return self::FAILURE;
        }

        if ((bool) $this->option('dry-run')) {
            $this->info('Mode simulasi (--dry-run): database tidak diubah.');
        }

        $this->line("Elemen diproses: {$result->total}");

        $this->table(
            ['imported', 'updated', 'skipped', 'failed'],
            [[$result->imported, $result->updated, $result->skipped, $result->failed]],
        );

        if ($result->issues !== []) {
            $this->line('Elemen dilewati atau gagal:');

            foreach ($result->issues as $issue) {
                $element = trim(($issue['type'] ?? 'tidak diketahui').'/'.($issue['id'] ?? 'tidak diketahui'), '/');
                $this->line(" - [{$issue['status']}] Elemen #{$issue['index']} ({$element}): {$issue['reason']}");
            }
        }

        return self::SUCCESS;
    }
}
