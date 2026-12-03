<?php

namespace App\Console\Commands;

use App\Services\Import\LegacyImporter;
use App\Support\Lookups;
use Illuminate\Console\Command;

class ImportLegacyCommand extends Command
{
    protected $signature = 'phs:import-legacy {file : Path to a mysqldump of the old PHS database}
                            {--replace : Erase current members and master data first}
                            {--users : Also import user accounts (existing emails are kept)}';

    protected $description = 'Import the old PHS (phs12) database from a .sql dump';

    public function handle(): int
    {
        $file = $this->argument('file');
        if (! is_file($file)) {
            $this->error("File not found: {$file}");

            return self::FAILURE;
        }
        if ($this->option('replace') && ! $this->confirm('This ERASES all current members, cities, groups, viharas and panditas. Continue?')) {
            return self::FAILURE;
        }

        ini_set('memory_limit', '2048M');
        $r = (new LegacyImporter())->run($file, $this->option('replace') ? 'replace' : 'merge', (bool) $this->option('users'));
        Lookups::forgetAll();

        $this->table(['Table', 'Imported', 'Skipped'], array_map(fn ($t) => [$t['table'], $t['imported'], $t['skipped']], $r['tables']));
        foreach ($r['warnings'] as $w) {
            $this->warn($w);
        }

        return self::SUCCESS;
    }
}
