<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ComplianceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class BackupAndVerifyCommand extends Command
{
    protected $signature = 'ops:backup-verify {--keep=10 : Number of recent snapshot files to retain}';

    protected $description = 'Create a SHA-256 verified database snapshot and run restore readability verification';

    public function __construct(
        private readonly ComplianceService $complianceService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $result = $this->complianceService->runSystemBackupSnapshot();
        $data = $result->data;

        $this->info($result->message);
        $this->table(
            ['Property', 'Value'],
            [
                ['Snapshot File', (string) ($data['filename'] ?? '')],
                ['Path', (string) ($data['path'] ?? '')],
                ['SHA-256', (string) ($data['sha256'] ?? '')],
                ['Size (bytes)', (string) ($data['bytes'] ?? 0)],
            ],
        );

        $keep = max(1, (int) $this->option('keep'));
        $backupDir = storage_path('app/backups');

        if (File::isDirectory($backupDir)) {
            $files = collect(File::files($backupDir))
                ->filter(static fn ($file): bool => str_ends_with($file->getFilename(), '.json'))
                ->sortByDesc(static fn ($file): int => $file->getMTime())
                ->values();

            foreach ($files->slice($keep) as $stale) {
                File::delete($stale->getPathname());
            }
        }

        return self::SUCCESS;
    }
}
