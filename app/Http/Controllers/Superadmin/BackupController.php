<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BackupController extends Controller
{
    public const FOLDER = 'backups';

    public const POLA_NAMA_FILE = '/^backup_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}\.sql$/';

    // Tabel teknis Laravel yang tidak perlu dicadangkan (sesi, cache, antrean).
    private const TABEL_DIKECUALIKAN = [
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'password_reset_tokens',
    ];

    private const BARIS_PER_INSERT = 100;

    public function store(): RedirectResponse
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return back()->withErrors('Backup hanya mendukung database MySQL/MariaDB.');
        }

        $disk = Storage::disk('local');
        $disk->makeDirectory(self::FOLDER);

        $namaFile = 'backup_'.now()->format('Y-m-d_H-i-s').'.sql';
        $path = self::FOLDER.'/'.$namaFile;

        set_time_limit(300);

        try {
            $this->tulisDump($disk->path($path));
        } catch (Throwable $e) {
            report($e);
            $disk->delete($path);

            return back()->withErrors('Backup gagal dibuat. Periksa log aplikasi untuk detailnya.');
        }

        return back()->with('success', "Backup {$namaFile} berhasil dibuat.");
    }

    public function download(string $file): StreamedResponse
    {
        return Storage::disk('local')->download($this->pathBackupValid($file), $file);
    }

    public function destroy(string $file): RedirectResponse
    {
        Storage::disk('local')->delete($this->pathBackupValid($file));

        return back()->with('success', "Backup {$file} berhasil dihapus.");
    }

    private function pathBackupValid(string $file): string
    {
        abort_unless(preg_match(self::POLA_NAMA_FILE, $file) === 1, 404);

        $path = self::FOLDER.'/'.$file;

        abort_unless(Storage::disk('local')->exists($path), 404);

        return $path;
    }

    private function tulisDump(string $pathLengkap): void
    {
        $pdo = DB::getPdo();
        $handle = fopen($pathLengkap, 'wb');

        if ($handle === false) {
            throw new \RuntimeException("Tidak bisa menulis file backup: {$pathLengkap}");
        }

        try {
            fwrite($handle, "-- Backup database ".DB::getDatabaseName()."\n");
            fwrite($handle, '-- Dibuat pada '.now()->toDateTimeString()."\n\n");
            fwrite($handle, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

            foreach ($this->daftarTabel() as $tabel) {
                $this->tulisTabel($handle, $pdo, $tabel);
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return list<string>
     */
    private function daftarTabel(): array
    {
        return collect(DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"))
            ->map(fn ($baris) => (string) array_values((array) $baris)[0])
            ->reject(fn (string $tabel) => in_array($tabel, self::TABEL_DIKECUALIKAN, true))
            ->values()
            ->all();
    }

    /**
     * @param  resource  $handle
     */
    private function tulisTabel($handle, \PDO $pdo, string $tabel): void
    {
        $namaTabel = '`'.str_replace('`', '``', $tabel).'`';
        $buatTabel = (array) DB::selectOne("SHOW CREATE TABLE {$namaTabel}");

        fwrite($handle, "-- Tabel {$namaTabel}\n");
        fwrite($handle, "DROP TABLE IF EXISTS {$namaTabel};\n");
        fwrite($handle, array_values($buatTabel)[1].";\n\n");

        $kolom = null;
        $kumpulan = [];

        foreach (DB::table($tabel)->cursor() as $baris) {
            $baris = (array) $baris;
            $kolom ??= implode(', ', array_map(fn (string $k) => '`'.str_replace('`', '``', $k).'`', array_keys($baris)));

            $nilai = array_map(function ($v) use ($pdo) {
                return match (true) {
                    $v === null => 'NULL',
                    is_int($v), is_float($v) => (string) $v,
                    default => $pdo->quote((string) $v),
                };
            }, array_values($baris));

            $kumpulan[] = '('.implode(', ', $nilai).')';

            if (count($kumpulan) >= self::BARIS_PER_INSERT) {
                $this->tulisInsert($handle, $namaTabel, $kolom, $kumpulan);
                $kumpulan = [];
            }
        }

        if ($kumpulan !== []) {
            $this->tulisInsert($handle, $namaTabel, $kolom, $kumpulan);
        }

        fwrite($handle, "\n");
    }

    /**
     * @param  resource  $handle
     * @param  list<string>  $kumpulan
     */
    private function tulisInsert($handle, string $namaTabel, string $kolom, array $kumpulan): void
    {
        fwrite($handle, "INSERT INTO {$namaTabel} ({$kolom}) VALUES\n".implode(",\n", $kumpulan).";\n");
    }
}
