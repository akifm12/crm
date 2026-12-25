<?php

namespace App\Console\Commands;

use App\Models\BullionClient;
use App\Models\ClientDocument;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;

/**
 * Bulk-attach client documents from a reviewed manifest, with a full undo.
 *
 * Only ever adds: existing records and files are never changed or removed.
 * Every record created is written to a log under storage/app/private/import-logs,
 * and --undo removes exactly those records.
 */
class ImportDocumentManifest extends Command
{
    protected $signature = 'clients:import-manifest
        {tenant : Tenant slug}
        {batch : Name for this import, used for the log file}
        {manifest? : Path to manifest.json (not needed with --undo)}
        {--dry-run : Report what would happen without writing anything}
        {--undo : Remove everything the named batch added}';

    protected $description = 'Import client documents listed in a manifest (add-only, reversible)';

    public function handle(): int
    {
        $tenant = Tenant::where('slug', $this->argument('tenant'))->first();
        if (! $tenant) {
            $this->error('Tenant not found.');
            return self::FAILURE;
        }

        $batch = $this->argument('batch');
        if (! preg_match('/^[A-Za-z0-9_-]+$/', $batch)) {
            $this->error('Batch name may only contain letters, numbers, - and _.');
            return self::FAILURE;
        }
        $log = "import-logs/{$batch}.jsonl";

        return $this->option('undo') ? $this->undo($tenant, $log) : $this->import($tenant, $batch, $log);
    }

    private function import(Tenant $tenant, string $batch, string $log): int
    {
        $disk     = Storage::disk('local');
        $manifest = (string) $this->argument('manifest');
        $items    = is_file($manifest) ? json_decode(file_get_contents($manifest), true) : null;
        if (! is_array($items)) {
            $this->error('Manifest missing or unreadable.');
            return self::FAILURE;
        }

        $dry     = (bool) $this->option('dry-run');
        $clients = BullionClient::withTrashed()->where('tenant_id', $tenant->id)->pluck('id')->flip();   // archived clients keep their records too
        $seen    = []; // client id => [sha256 => true]
        $stats   = ['added' => 0, 'duplicate' => 0, 'failed' => 0];

        if (! $dry) {
            // Snapshot of the tenant's document records as they were before this run.
            $disk->put(
                "import-logs/{$batch}.before-" . now()->format('Ymd-His') . '.json',
                ClientDocument::where('tenant_id', $tenant->id)->get()->toJson()
            );
        }

        foreach ($items as $item) {
            $cid    = (int) $item['client_id'];
            $source = dirname($manifest) . '/' . $item['source'];

            if (! isset($clients[$cid]) || ! is_file($source)) {
                $this->warn("Failed (unknown client or missing file): {$item['name']}");
                $stats['failed']++;
                continue;
            }

            if (! isset($seen[$cid])) {
                $seen[$cid] = [];
                foreach (ClientDocument::where('bullion_client_id', $cid)->pluck('file_path') as $path) {
                    if ($path && $disk->exists($path)) {
                        $seen[$cid][hash_file('sha256', $disk->path($path))] = true;
                    }
                }
            }

            $hash = hash_file('sha256', $source);
            if (isset($seen[$cid][$hash])) {
                $stats['duplicate']++;
                continue;
            }
            $seen[$cid][$hash] = true;

            if ($dry) {
                $stats['added']++;
                continue;
            }

            $path = $disk->putFile("tenants/{$tenant->id}/clients/{$cid}", new File($source));
            if (! $path) {
                $this->warn("Failed to store: {$item['name']}");
                $stats['failed']++;
                continue;
            }

            $doc = ClientDocument::create([
                'bullion_client_id' => $cid,
                'tenant_id'         => $tenant->id,
                'document_type'     => $item['type'],
                'document_label'    => $item['label'],
                'file_path'         => $path,
                'file_name'         => $item['name'],
                'mime_type'         => mime_content_type($source) ?: 'application/octet-stream',
                'file_size'         => filesize($source),
                'is_required'       => false,
            ]);
            $disk->append($log, json_encode(['id' => $doc->id, 'client_id' => $cid, 'path' => $path, 'name' => $item['name']]));
            $stats['added']++;
        }

        $this->info(($dry ? '[dry run] ' : '') . "Added {$stats['added']}, duplicates skipped {$stats['duplicate']}, failed {$stats['failed']}.");

        return $stats['failed'] ? self::FAILURE : self::SUCCESS;
    }

    private function undo(Tenant $tenant, string $log): int
    {
        $disk = Storage::disk('local');
        if (! $disk->exists($log)) {
            $this->error("No log found for that batch ({$log}).");
            return self::FAILURE;
        }

        $dry     = (bool) $this->option('dry-run');
        $removed = 0;
        $kept    = 0;

        foreach (array_filter(explode("\n", $disk->get($log))) as $line) {
            $row = json_decode($line, true);
            $doc = ClientDocument::where('tenant_id', $tenant->id)->where('id', $row['id'])->first();

            // Gone already, or replaced since the import: leave it alone.
            if (! $doc || $doc->file_path !== $row['path']) {
                $kept++;
                continue;
            }

            if (! $dry) {
                $doc->delete();
                $disk->delete($row['path']);
            }
            $removed++;
        }

        $this->info(($dry ? '[dry run] ' : '') . "Removed {$removed}, left alone {$kept}.");

        return self::SUCCESS;
    }
}
