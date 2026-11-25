<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\File as HttpFile;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database {--keep=14 : Number of daily backup files to retain}';
    protected $description = 'Create a compressed database backup and prune old backup files';

    public function handle(): int
    {
        $connection = config('database.default');
        $config = config('database.connections.'.$connection);
        $directory = storage_path('app/backups/daily');
        File::ensureDirectoryExists($directory);
        $base = 'database-'.now()->format('Ymd-His');
        $target = $directory.DIRECTORY_SEPARATOR.$base.($connection === 'sqlite' ? '.sqlite' : '.sql.gz');

        try {
            if ($connection === 'sqlite') {
                $source = $config['database'] ?? null;
                if (!$source || $source === ':memory:' || !is_file($source)) {
                    $this->error('A file-backed SQLite database is required for a filesystem backup.');
                    return self::FAILURE;
                }
                if (!copy($source, $target)) {
                    throw new \RuntimeException('Could not copy the SQLite database file.');
                }
            } elseif (in_array($connection, ['mysql', 'mariadb'], true)) {
                $this->dumpMysql($config, $target);
            } elseif ($connection === 'pgsql') {
                $this->dumpPostgres($config, $target);
            } else {
                $this->error('Backup is configured for SQLite, MySQL/MariaDB, and PostgreSQL.');
                return self::FAILURE;
            }
        } catch (\Throwable $exception) {
            @unlink($target);
            report($exception);
            $this->error('Database backup failed: '.$exception->getMessage());
            return self::FAILURE;
        }

        $this->prune($directory, max(1, (int) $this->option('keep')));
        $backupDisk = config('backup.disk', 'local');
        if ($backupDisk !== 'local') {
            $remoteDirectory = config('backup.remote_directory', 'database-backups');
            $stored = Storage::disk($backupDisk)->putFileAs($remoteDirectory, new HttpFile($target), basename($target));
            if (!$stored) {
                $this->error('Local backup succeeded, but upload to backup disk "'.$backupDisk.'" failed.');
                return self::FAILURE;
            }
            $remoteFiles = Storage::disk($backupDisk)->files($remoteDirectory);
            rsort($remoteFiles, SORT_STRING);
            Storage::disk($backupDisk)->delete(array_slice($remoteFiles, max(1, (int) $this->option('keep'))));
        }
        $this->info('Backup created: '.$target);
        return self::SUCCESS;
    }

    private function dumpMysql(array $config, string $target): void
    {
        $handle = gzopen($target, 'wb9');
        if (!$handle) {
            throw new \RuntimeException('Could not open the compressed backup file.');
        }
        try {
            $command = new Process([
                'mysqldump', '--single-transaction', '--quick', '--routines', '--triggers',
                '--host='.($config['host'] ?? '127.0.0.1'), '--port='.($config['port'] ?? '3306'),
                '--user='.($config['username'] ?? ''), $config['database'] ?? '',
            ], base_path(), ['MYSQL_PWD' => (string) ($config['password'] ?? '')], null, null);
            $command->run(function (string $type, string $buffer) use ($handle): void {
                if ($type === Process::OUT) {
                    gzwrite($handle, $buffer);
                } else {
                    logger()->warning('Database dump reported a warning', ['message' => trim($buffer)]);
                }
            });
            if (!$command->isSuccessful()) {
                throw new \RuntimeException('mysqldump exited with status '.$command->getExitCode());
            }
        } finally {
            gzclose($handle);
        }
    }

    private function dumpPostgres(array $config, string $target): void
    {
        $handle = gzopen($target, 'wb9');
        if (!$handle) {
            throw new \RuntimeException('Could not open the compressed backup file.');
        }
        try {
            $command = new Process([
                'pg_dump', '--no-owner', '--no-privileges',
                '--host='.($config['host'] ?? '127.0.0.1'), '--port='.($config['port'] ?? '5432'),
                '--username='.($config['username'] ?? ''), $config['database'] ?? '',
            ], base_path(), ['PGPASSWORD' => (string) ($config['password'] ?? '')], null, null);
            $command->run(function (string $type, string $buffer) use ($handle): void {
                if ($type === Process::OUT) {
                    gzwrite($handle, $buffer);
                } else {
                    logger()->warning('Database dump reported a warning', ['message' => trim($buffer)]);
                }
            });
            if (!$command->isSuccessful()) {
                throw new \RuntimeException('pg_dump exited with status '.$command->getExitCode());
            }
        } finally {
            gzclose($handle);
        }
    }

    private function prune(string $directory, int $keep): void
    {
        $files = glob($directory.DIRECTORY_SEPARATOR.'database-*') ?: [];
        usort($files, fn (string $left, string $right) => filemtime($right) <=> filemtime($left));
        foreach (array_slice($files, $keep) as $file) {
            @unlink($file);
        }
    }
}
