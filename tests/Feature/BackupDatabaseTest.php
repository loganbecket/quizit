<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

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
