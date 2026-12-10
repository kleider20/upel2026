<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

class DocumentsSyncToCloud extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'documents:sync-to-cloud
        {--clean-local : Delete local files after a verified upload}
        {--dry-run : Show what would be synced without uploading}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync local institutional documents to the configured cloud document disk. | Sincroniza documentos institucionales locales al disco cloud configurado.';

    public function handle(): int
    {
        $targetDiskName = (string) config('admissions.documents.disk', 'local');

        if ($targetDiskName === 'local') {
            $this->error('DOCUMENTS_DISK is set to "local". Set it to "b2" before syncing.');

            return self::FAILURE;
        }

        $local = Storage::disk('local');
        $publicLocal = Storage::disk('public');
        $target = Storage::disk($targetDiskName);

        $mappings = [
            ['disk' => $local, 'source' => 'admisiones', 'target' => 'private/admisiones'],
            ['disk' => $local, 'source' => 'estudiantes', 'target' => 'private/estudiantes'],
            ['disk' => $publicLocal, 'source' => '', 'target' => 'public'],
        ];

        $uploaded = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($mappings as $mapping) {
            /** @var Filesystem $sourceDisk */
            $sourceDisk = $mapping['disk'];
            $sourcePrefix = trim((string) $mapping['source'], '/');
            $targetPrefix = trim((string) $mapping['target'], '/');

            $files = $sourcePrefix === '' ? $sourceDisk->allFiles() : $sourceDisk->allFiles($sourcePrefix);

            foreach ($files as $file) {
                $relative = $sourcePrefix === '' ? $file : ltrim(substr($file, strlen($sourcePrefix)), '/');
                $targetPath = $targetPrefix.($relative !== '' ? '/'.$relative : '');

                if ($this->option('dry-run')) {
                    $this->line("[dry-run] {$file} => {$targetDiskName}:{$targetPath}");
                    $uploaded++;

                    continue;
                }

                try {
                    $stream = $sourceDisk->readStream($file);
                    if ($stream === false || $stream === null) {
                        $this->warn("Skip (unreadable): {$file}");
                        $skipped++;

                        continue;
                    }

                    $target->put($targetPath, $stream);
                    if (is_resource($stream)) {
                        fclose($stream);
                    }

                    $exists = $target->exists($targetPath);
                    if (! $exists) {
                        $this->warn("Skip (upload not verified): {$file}");
                        $failed++;

                        continue;
                    }

                    $uploaded++;
                    $this->line("Synced: {$file} => {$targetPath}");

                    if ($this->option('clean-local')) {
                        $sourceDisk->delete($file);
                    }
                } catch (\Throwable $e) {
                    $failed++;
                    $this->error("Failed: {$file} ({$e->getMessage()})");
                }
            }
        }

        $this->info("Done. Uploaded: {$uploaded}. Skipped: {$skipped}. Failed: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
