<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

beforeEach(function () {
    // Tests wrap the default database in a transaction, and SQLite cannot back up
    // inside one, so the backup runs against a separate database file.
    $this->workDirectory = storage_path('framework/testing/backup-'.uniqid());
    File::ensureDirectoryExists($this->workDirectory);
    File::put("{$this->workDirectory}/source.sqlite", '');

    $this->originalConnection = DB::getDefaultConnection();

    config(['database.connections.backup_source' => [
        'driver' => 'sqlite',
        'database' => "{$this->workDirectory}/source.sqlite",
        'prefix' => '',
    ]]);
    DB::setDefaultConnection('backup_source');
    DB::statement('create table notes (body text)');
    DB::table('notes')->insert(['body' => 'hello']);

    $this->app->useStoragePath("{$this->workDirectory}/storage");
});

afterEach(function () {
    DB::setDefaultConnection($this->originalConnection);
    DB::purge('backup_source');
    File::deleteDirectory($this->workDirectory);
});

test('backup copies the database and keeps only the newest copies', function () {
    $directory = storage_path('app/private/backups');
    File::ensureDirectoryExists($directory);

    foreach (['2026-01-01-010000', '2026-01-02-010000', '2026-01-03-010000'] as $stamp) {
        File::put("{$directory}/database-{$stamp}.sqlite", 'old');
    }

    $this->artisan('db:backup', ['--keep' => 2])->assertSuccessful();

    $backups = collect(File::glob("{$directory}/database-*.sqlite"))->sort()->values();

    expect($backups)->toHaveCount(2)
        ->and(basename($backups->first()))->toBe('database-2026-01-03-010000.sqlite');

    $copy = new PDO('sqlite:'.$backups->last());
    expect($copy->query('select body from notes')->fetchColumn())->toBe('hello');
});

test('a MySQL database is dumped and compressed, with the password kept off the command line', function () {
    config(['database.connections.backup_source' => [
        'driver' => 'mysql',
        'host' => '127.0.0.1',
        'port' => 3306,
        'database' => 'quizit',
        'username' => 'quizit',
        'password' => 'se"cret',
    ]]);
    DB::purge('backup_source');

    $optionsFile = null;
    Process::fake(function ($process) use (&$optionsFile) {
        $optionsFile = $process->command[4];
        expect(File::get($optionsFile))->toContain('password="se\"cret"')
            ->and(implode(' ', $process->command))->not->toContain('se"cret');
        File::put($process->command[6], 'dump');

        return Process::result();
    });

    $this->artisan('db:backup')->assertSuccessful();

    expect(File::glob(storage_path('app/private/backups').'/database-*.sql.gz'))->toHaveCount(1)
        ->and(File::exists($optionsFile))->toBeFalse();
});

test('a failed dump leaves no backup behind', function () {
    config(['database.connections.backup_source' => ['driver' => 'mysql', 'database' => 'quizit', 'username' => 'quizit', 'password' => 'x']]);
    DB::purge('backup_source');
    Process::fake(fn () => Process::result(errorOutput: 'Access denied', exitCode: 2));

    $this->artisan('db:backup')->expectsOutputToContain('Access denied')->assertFailed();

    expect(File::glob(storage_path('app/private/backups').'/database-*'))->toBeEmpty();
});
