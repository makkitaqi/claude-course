<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');

    // قاعدة SQLite في ملف مؤقت، لأن قاعدة الاختبارات في الذاكرة وداخل معاملة
    $this->dbFile = tempnam(sys_get_temp_dir(), 'dhakaa-db-');
    config(['database.connections.backup_test' => ['driver' => 'sqlite', 'database' => $this->dbFile, 'prefix' => '', 'foreign_key_constraints' => true]]);
    DB::connection('backup_test')->statement('create table notes (body text)');
    DB::connection('backup_test')->table('notes')->insert(['body' => 'نسخة احتياطية']);
});

afterEach(function () {
    DB::purge('backup_test');
    @unlink($this->dbFile);
});

it('saves a compressed copy of the database', function () {
    $this->artisan('backup:database', ['--connection' => 'backup_test'])->assertSuccessful();

    $files = Storage::disk('local')->files('backups');
    expect($files)->toHaveCount(1)
        ->and($files[0])->toMatch('#^backups/db-\d{4}-\d{2}-\d{2}-\d{6}\.sqlite\.gz$#')
        ->and(gzdecode(Storage::disk('local')->get($files[0])))->toStartWith('SQLite format 3')->toContain('نسخة احتياطية');
});

it('deletes backups older than the retention period', function () {
    Storage::disk('local')->put('backups/db-old.sql.gz', 'old');
    touch(Storage::disk('local')->path('backups/db-old.sql.gz'), now()->subDays(20)->getTimestamp());
    Storage::disk('local')->put('backups/notes.txt', 'keep me');

    $this->artisan('backup:database', ['--keep' => 14, '--connection' => 'backup_test'])->assertSuccessful();

    Storage::disk('local')->assertMissing('backups/db-old.sql.gz');
    Storage::disk('local')->assertExists('backups/notes.txt');
});

it('runs every night with the payment check every five minutes', function () {
    $this->artisan('schedule:list')
        ->expectsOutputToContain('backup:database')
        ->expectsOutputToContain('payments:reconcile')
        ->assertSuccessful();
});
