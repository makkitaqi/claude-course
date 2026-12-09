<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * نسخة احتياطية يومية لقاعدة البيانات (متطلب في الملحق 5): ملف مضغوط في storage/app/private/backups،
 * وتُحذف النسخ الأقدم من المدة المحددة. انسخ المجلد خارج الخادم دورياً.
 */
#[Signature('backup:database {--keep= : عدد الأيام التي تُحفظ فيها النسخ} {--connection= : اتصال قاعدة البيانات (الافتراضي إن لم يُحدد)}')]
#[Description('Back up the database to a compressed file and prune old backups')]
class BackupDatabase extends Command
{
    public function handle(): int
    {
        $connection = DB::connection($this->option('connection') ?: null);
        $driver = $connection->getDriverName();
        $stamp = now()->format('Y-m-d-His');

        $dump = match ($driver) {
            'mysql', 'mariadb' => $this->dumpMysql($connection->getConfig()),
            'sqlite' => $this->dumpSqlite($connection),
            default => throw new RuntimeException("Backups are not supported for the {$driver} driver."),
        };

        $extension = $driver === 'sqlite' ? 'sqlite' : 'sql';
        $path = "backups/db-{$stamp}.{$extension}.gz";
        Storage::disk('local')->put($path, gzencode($dump, 9));

        $this->info("Saved {$path} (".number_format(Storage::disk('local')->size($path) / 1024, 1).' KB)');

        $this->prune((int) ($this->option('keep') ?: config('platform.backup_keep_days', 14)));

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function dumpMysql(array $config): string
    {
        $result = Process::timeout(900)
            // كلمة المرور في متغير بيئة لا في سطر الأوامر، فلا تظهر في قائمة العمليات
            ->env(['MYSQL_PWD' => (string) ($config['password'] ?? '')])
            ->run(array_values(array_filter([
                'mysqldump',
                '--single-transaction',
                '--quick',
                '--routines',
                '--no-tablespaces',
                '--default-character-set=utf8mb4',
                '--host='.($config['host'] ?? '127.0.0.1'),
                '--port='.($config['port'] ?? 3306),
                filled($config['unix_socket'] ?? null) ? '--socket='.$config['unix_socket'] : null,
                '--user='.($config['username'] ?? ''),
                (string) $config['database'],
            ])));

        if ($result->failed()) {
            throw new RuntimeException('mysqldump failed: '.$result->errorOutput());
        }

        return $result->output();
    }

    private function dumpSqlite(Connection $connection): string
    {
        $path = (string) $connection->getConfig('database');

        // داخل معاملة لا يعمل VACUUM، فيُنسخ ملف القاعدة كما هو
        if ($connection->transactionLevel() > 0 && File::exists($path)) {
            return File::get($path);
        }

        // VACUUM INTO يأخذ نسخة متسقة حتى أثناء الاستخدام
        $tmp = storage_path('app/private/backups/tmp-'.uniqid().'.sqlite');
        File::ensureDirectoryExists(dirname($tmp));
        $connection->statement('VACUUM INTO ?', [$tmp]);

        $contents = File::get($tmp);
        File::delete($tmp);

        return $contents;
    }

    private function prune(int $days): void
    {
        $cutoff = now()->subDays($days)->getTimestamp();

        collect(Storage::disk('local')->files('backups'))
            ->filter(fn (string $file) => str_starts_with(basename($file), 'db-') && Storage::disk('local')->lastModified($file) < $cutoff)
            ->each(function (string $file): void {
                Storage::disk('local')->delete($file);
                $this->line("Deleted {$file}");
            });
    }
}
