<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\Tournament;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SystemHealthCheckCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'jamboree:health-check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pemeriksaan kesiapan sistem, koneksi database, disk privat, dan konfigurasi turnamen.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('=== PEMERIKSAAN KESEHATAN SISTEM JAMBOREE KAINA 2027 ===');

        $checks = [];
        $hasFailure = false;

        // 1. Database Connection
        try {
            DB::connection()->getPdo();
            $checks[] = ['Koneksi Database (MySQL)', 'OK', 'Terkoneksi dengan normal'];
        } catch (\Throwable $e) {
            $checks[] = ['Koneksi Database (MySQL)', 'GAGAL', $e->getMessage()];
            $hasFailure = true;
        }

        // 2. Storage Disk Private
        try {
            Storage::disk('private')->put('.health_check.tmp', 'ok');
            $read = Storage::disk('private')->get('.health_check.tmp');
            Storage::disk('private')->delete('.health_check.tmp');

            if ($read === 'ok') {
                $checks[] = ['Disk Privat (storage/app/private)', 'OK', 'Izin baca/tulis normal (Aman UU PDP)'];
            } else {
                $checks[] = ['Disk Privat (storage/app/private)', 'GAGAL', 'Gagal memverifikasi penulisan berkas'];
                $hasFailure = true;
            }
        } catch (\Throwable $e) {
            $checks[] = ['Disk Privat (storage/app/private)', 'GAGAL', $e->getMessage()];
            $hasFailure = true;
        }

        // 3. Konfigurasi Dinamis Admin (Settings)
        $retention = Setting::get('privacy.retention_days');
        if ($retention !== null) {
            $checks[] = ['Pengaturan Retensi PDP', 'OK', "Terkonfigurasi: {$retention} hari"];
        } else {
            $checks[] = ['Pengaturan Retensi PDP', 'PERINGATAN', 'Kunci privacy.retention_days belum diisi di database'];
        }

        // 4. Data Turnamen
        $tournamentsCount = Tournament::query()->count();
        if ($tournamentsCount > 0) {
            $checks[] = ['Data Master Turnamen', 'OK', "Tersedia {$tournamentsCount} data turnamen"];
        } else {
            $checks[] = ['Data Master Turnamen', 'PERINGATAN', 'Belum ada turnamen yang dibuat di database'];
        }

        $this->table(['Komponen', 'Status', 'Keterangan'], $checks);

        if ($hasFailure) {
            $this->error('Terdapat komponen sistem yang memerlukan perbaikan sebelum rilis produksi!');

            return Command::FAILURE;
        }

        $this->info('Seluruh komponen utama sistem siap beroperasi!');

        return Command::SUCCESS;
    }
}
