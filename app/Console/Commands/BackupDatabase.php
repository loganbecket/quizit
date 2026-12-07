<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

#[Signature('db:backup {--keep=14 : How many daily backups to keep}')]
#[Description('Back up the database to storage/app/private/backups and remove old copies')]
class BackupDatabase extends Command
{
    public function handle(): int
    {
        $directory = storage_path('app/private/backups');
        // Group members can read the backups, and new files keep the directory's group.
        File::ensureDirectoryExists($directory, 02770);
        File::chmod($directory, 02770);

        $stamp = now()->format('Y-m-d-His');
        $driver = DB::connection()->getDriverName();

        if (! in_array($driver, ['sqlite', 'mysql', 'mariadb'], true)) {
            $this->error("Backing up a {$driver} database is not supported.");

            return self::FAILURE;
        }

        $path = $driver === 'sqlite'
            ? $this->backUpSqlite("{$directory}/database-{$stamp}.sqlite")
            : $this->backUpMysql("{$directory}/database-{$stamp}.sql.gz");

        if ($path === null) {
            return self::FAILURE;
        }

        // The backup holds emails and password hashes, so other server accounts must not read it.
        File::chmod($path, 0640);

        $this->info("Backed up the database to {$path}.");

        $backups = collect([...File::glob($directory.'/database-*.sqlite'), ...File::glob($directory.'/database-*.sql.gz')])
            ->sortBy(fn (string $backup): string => basename($backup))
            ->values();
        $keep = max(1, (int) $this->option('keep'));

        $backups->slice(0, max(0, $backups->count() - $keep))->each(function (string $old): void {
            File::delete($old);
            $this->line("Removed old backup {$old}.");
        });

        return self::SUCCESS;
    }

    private function backUpSqlite(string $path): string
    {
        // VACUUM INTO makes a consistent copy even while the app is writing.
        DB::statement('VACUUM INTO ?', [$path]);

        return $path;
    }

    /**
     * Dump the database with mysqldump and compress it. The credentials go in a private
     * options file, so they never appear in the server's process list.
     */
    private function backUpMysql(string $path): ?string
    {
        /** @var array{host?: string, port?: int|string, unix_socket?: string, username?: string, password?: string, database: string} $config */
        $config = DB::connection()->getConfig();
        $quote = fn (string $value): string => '"'.addcslashes($value, '\\"').'"';

        $options = array_filter([
            '[client]',
            'user='.$quote((string) ($config['username'] ?? '')),
            'password='.$quote((string) ($config['password'] ?? '')),
            filled($config['unix_socket'] ?? null) ? 'socket='.$quote((string) $config['unix_socket']) : 'host='.$quote((string) ($config['host'] ?? '127.0.0.1')),
            filled($config['unix_socket'] ?? null) ? null : 'port='.(int) ($config['port'] ?? 3306),
        ]);

        $optionsFile = storage_path('app/private/mysqldump-'.uniqid().'.cnf');
        File::put($optionsFile, implode("\n", $options)."\n");
        File::chmod($optionsFile, 0600);

        try {
            $result = Process::run([
                'bash', '-c', 'set -o pipefail; mysqldump --defaults-extra-file="$1" --single-transaction --no-tablespaces "$2" | gzip > "$3"',
                'backup', $optionsFile, $config['database'], $path,
            ]);
        } finally {
            File::delete($optionsFile);
        }

        if ($result->failed()) {
            File::delete($path);
            $this->error(trim($result->errorOutput()) ?: 'mysqldump failed.');

            return null;
        }

        return $path;
    }
}
