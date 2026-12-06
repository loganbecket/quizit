<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

#[Signature('db:backup {--keep=14 : How many daily backups to keep}')]
#[Description('Copy the SQLite database to storage/app/private/backups and remove old copies')]
class BackupDatabase extends Command
{
    public function handle(): int
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->error('Only SQLite databases can be backed up with this command.');

            return self::FAILURE;
        }

        $directory = storage_path('app/private/backups');
        File::ensureDirectoryExists($directory, 0770);
        File::chmod($directory, 0770);

        $path = $directory.'/database-'.now()->format('Y-m-d-His').'.sqlite';

        // VACUUM INTO makes a consistent copy even while the app is writing.
        DB::statement('VACUUM INTO ?', [$path]);

        // The backup holds emails and password hashes, so other server accounts must not read it.
        File::chmod($path, 0640);

        $this->info("Backed up the database to {$path}.");

        $backups = collect(File::glob($directory.'/database-*.sqlite'))->sort()->values();
        $keep = max(1, (int) $this->option('keep'));

        $backups->slice(0, max(0, $backups->count() - $keep))->each(function (string $old): void {
            File::delete($old);
            $this->line("Removed old backup {$old}.");
        });

        return self::SUCCESS;
    }
}
