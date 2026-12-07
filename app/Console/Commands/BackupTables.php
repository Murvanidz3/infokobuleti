<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

#[Signature('db:table-backup {--tables=categories,classifieds,properties,vacancies,amenityables : Comma-separated tables}')]
#[Description('Write a JSON backup of listing tables into storage/app/backups')]
class BackupTables extends Command
{
    public function handle(): int
    {
        $tables = array_values(array_filter(array_map(
            trim(...),
            explode(',', (string) $this->option('tables')),
        )));

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                $this->error("Table [{$table}] does not exist.");

                return self::FAILURE;
            }
        }

        $directory = storage_path('app/backups');

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            $this->error('Could not create the backup directory.');

            return self::FAILURE;
        }

        $path = $directory.DIRECTORY_SEPARATOR.'listings-'.now()->format('Ymd-His').'.json';
        $handle = fopen($path, 'w');

        if ($handle === false) {
            $this->error('Could not open the backup file.');

            return self::FAILURE;
        }

        fwrite($handle, "{\n");

        foreach ($tables as $index => $table) {
            fwrite($handle, '  '.json_encode($table).": [\n");
            $this->writeRows($handle, $table);
            fwrite($handle, "\n  ]".($index === array_key_last($tables) ? "\n" : ",\n"));
        }

        fwrite($handle, "}\n");
        fclose($handle);

        $this->info($path);

        return self::SUCCESS;
    }

    /**
     * @param  resource  $handle
     */
    private function writeRows(mixed $handle, string $table): void
    {
        $first = true;
        $write = function (object $row) use ($handle, &$first): void {
            if (! $first) {
                fwrite($handle, ",\n");
            }

            fwrite($handle, '    '.json_encode($row, JSON_UNESCAPED_UNICODE));
            $first = false;
        };

        $query = DB::table($table);

        if (Schema::hasColumn($table, 'id')) {
            $query->orderBy('id')->chunk(200, function ($rows) use ($write): void {
                foreach ($rows as $row) {
                    $write($row);
                }
            });

            return;
        }

        foreach ($query->get() as $row) {
            $write($row);
        }
    }
}
