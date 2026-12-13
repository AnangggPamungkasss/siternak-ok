<?php

namespace App\Console\Commands;

use App\Support\LocalSnapshot;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;
use ZipArchive;

class TransferSiternak extends Command
{
    protected $signature = 'ternak:migrasi-lokal {--buat-paket : Kemas data dari komputer sumber}';

    protected $description = 'Pindahkan data SiTernak ke instalasi baru tanpa impor SQL';

    private const MIGRATION = '2026_12_13_000000_restore_siternak_local';

    private const SNAPSHOT = 'storage/app/private/siternak-local.enc';

    public function handle(): int
    {
        if ($this->option('buat-paket')) {
            return $this->pack();
        }

        $migration = 'database/transfer/'.self::MIGRATION.'.php';
        $database = DB::connection()->getDatabaseName();
        if (Schema::hasTable('migrations') && DB::table('migrations')->where('migration', self::MIGRATION)->exists()) {
            $this->info("Paket sudah diterapkan di $database. Tidak ada perubahan.");

            return self::SUCCESS;
        }
        if (! is_file(base_path($migration)) || ! is_readable(base_path(self::SNAPSHOT))) {
            $this->error('Ekstrak paket terlebih dahulu di direktori yang berisi artisan.');

            return self::FAILURE;
        }
        try {
            LocalSnapshot::checkDestination();
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        try {
            $key = $this->secret('Tempel kunci paket dari komputer lokal', false);
            $snapshot = LocalSnapshot::decrypt(file_get_contents(base_path(self::SNAPSHOT)), $key);
        } catch (Throwable) {
            $this->error('Kunci salah, paket rusak, atau terminal tidak mendukung masukan tersembunyi.');

            return self::FAILURE;
        }

        $this->showCounts($snapshot);
        if (! $this->confirm("Jalankan migrasi dan isi database $database?")) {
            return self::FAILURE;
        }

        $this->laravel->instance(LocalSnapshot::class, $snapshot);
        try {
            $status = $this->call('migrate', [
                '--force' => true,
                '--path' => ['database/migrations', $migration],
            ]);
        } finally {
            $this->laravel->forgetInstance(LocalSnapshot::class);
        }

        if ($status === self::SUCCESS) {
            $this->info('Migrasi selesai. Gunakan akun lokal untuk masuk.');
        }

        return $status;
    }

    private function showCounts(LocalSnapshot $snapshot): void
    {
        $counts = $snapshot->counts();
        $this->info("{$counts['users']} akun, {$counts['farmers']} peternak, {$counts['cows']} sapi, {$counts['pregnancy_records']} IB, {$counts['calves']} pedet.");
    }

    private function pack(): int
    {
        $snapshot = LocalSnapshot::capture();
        $key = base64_encode(random_bytes(32));
        $encrypted = $snapshot->encrypt($key);
        LocalSnapshot::decrypt($encrypted, $key);
        $dir = storage_path('app/private/transfer-'.now()->format('Ymd-His').'-'.Str::random(5));
        if (! mkdir($dir, 0700, true)) {
            throw new \RuntimeException('Tidak bisa membuat folder privat.');
        }
        $zip = new ZipArchive;
        if ($zip->open($dir.'/siternak-vps.zip', ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new \RuntimeException('Tidak bisa membuat ZIP.');
        }
        foreach (['app/Console/Commands/TransferSiternak.php', 'app/Support/LocalSnapshot.php', 'database/transfer/'.self::MIGRATION.'.php'] as $file) {
            if (! $zip->addFile(base_path($file), $file)) {
                throw new \RuntimeException("Gagal mengemas $file.");
            }
        }
        if (! $zip->addFromString(self::SNAPSHOT, $encrypted) || ! $zip->close()
            || ! file_put_contents($dir.'/kunci-lokal.txt', $key.PHP_EOL)) {
            throw new \RuntimeException('Gagal menyimpan paket atau kunci.');
        }

        $this->showCounts($snapshot);
        $this->info($dir);
        $this->warn('Kirim hanya siternak-vps.zip. Simpan kunci-lokal.txt di komputer sumber.');

        return self::SUCCESS;
    }
}
