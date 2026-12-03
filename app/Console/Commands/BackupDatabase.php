<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    protected $signature = 'db:backup {--keep=14 : Jumlah berkas backup terbaru yang disimpan}';

    protected $description = 'Backup database MySQL ke storage/app/backups';

    public function handle(): int
    {
        if (config('database.default') !== 'mysql') {
            $this->error('Perintah ini hanya mendukung koneksi MySQL.');
            return self::FAILURE;
        }

        $c = config('database.connections.mysql');
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);
        $file = $dir . DIRECTORY_SEPARATOR . $c['database'] . '_' . now()->format('Ymd_His') . '.sql';

        $args = [
            config('hanura.mysqldump_path') ?: 'mysqldump',
            '--host=' . $c['host'], '--port=' . $c['port'], '--user=' . $c['username'],
            '--single-transaction', '--routines', '--result-file=' . $file,
        ];
        if (($c['password'] ?? '') !== '') {
            $args[] = '--password=' . $c['password'];
        }
        $args[] = $c['database'];

        $process = new Process($args);
        $process->setTimeout(300);
        $process->run();

        if (!$process->isSuccessful()) {
            $this->error('Backup gagal: ' . trim($process->getErrorOutput() ?: 'mysqldump tidak ditemukan. Isi MYSQLDUMP_PATH di .env.'));
            return self::FAILURE;
        }

        // Hapus backup lama
        $files = collect(File::files($dir))->sortByDesc(fn ($f) => $f->getMTime())->values();
        $files->slice((int) $this->option('keep'))->each(fn ($f) => File::delete($f->getPathname()));

        $this->info('Backup tersimpan: ' . $file);
        return self::SUCCESS;
    }
}
