<?php

namespace App\Console\Commands;

use App\Services\Admin\RiderImportService;
use Illuminate\Console\Command;

/** The admin page "Import riders" from the command line: php artisan sac:import-riders members.csv [--check] */
class ImportRiders extends Command
{
    protected $signature = 'sac:import-riders {file : The Baserow "Members" export (CSV)} {--check : Only check, save nothing}';

    protected $description = 'Import riders from the club member list (CSV). Medical and passport columns are ignored.';

    public function handle(RiderImportService $service): int
    {
        $file = (string) $this->argument('file');
        if (!is_file($file)) {
            $this->error("File not found: {$file}");

            return self::FAILURE;
        }

        $result = $service->import($file, !$this->option('check'));
        if (!$result['success']) {
            $this->error($result['message']);

            return self::FAILURE;
        }

        $this->info($result['message']);
        foreach ($result['skipped'] as $s) {
            $this->line("  skipped  line {$s['row']}  {$s['member']}: {$s['reason']}");
        }
        foreach ($result['notes'] as $n) {
            $this->line("  note     line {$n['row']}  {$n['member']}: {$n['note']}");
        }
        foreach ($result['abroad'] as $name) {
            $this->line("  abroad   {$name}");
        }

        return self::SUCCESS;
    }
}
