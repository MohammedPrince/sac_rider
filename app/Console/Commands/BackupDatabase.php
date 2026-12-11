<?php

namespace App\Console\Commands;

use App\Repositories\Admin\ServerToolsRepository;
use App\Support\Server\DatabaseBackup;
use Illuminate\Console\Command;
use Throwable;

/** Daily database backup (routes/console.php); keeps the newest ones. Also: Server tools > Back up now. */
class BackupDatabase extends Command
{
    protected $signature = 'sac:backup {--keep=' . ServerToolsRepository::KEEP_BACKUPS . ' : How many backups to keep}';

    protected $description = 'Back up the database to storage/app/private/backups (gzipped SQL)';

    public function handle(): int
    {
        try {
            $name = DatabaseBackup::create();
            $pruned = DatabaseBackup::prune((int) $this->option('keep'));
            $this->info("Backup made: {$name}" . ($pruned ? " ({$pruned} old removed)" : ''));

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);
            $this->error('Backup failed: ' . $e->getMessage());

            return self::FAILURE;
        }
    }
}
