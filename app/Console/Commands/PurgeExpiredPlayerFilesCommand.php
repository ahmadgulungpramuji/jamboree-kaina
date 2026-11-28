<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Document;
use App\Models\Official;
use App\Models\Player;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\Team;
use App\Models\Tournament;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class PurgeExpiredPlayerFilesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'jamboree:purge-player-files
                            {--days= : Jumlah hari retensi (default membaca setting privacy.retention_days)}
                            {--dry-run : Menjalankan simulasi tanpa menghapus berkas fisik}
                            {--force : Jalankan pembersihan tanpa dialog konfirmasi}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Menghapus dan menganonimkan berkas identitas anak/peserta (UU PDP) setelah melewati masa retensi turnamen.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $daysOption = $this->option('days');
        $retentionDays = is_numeric($daysOption) ? (int) $daysOption : (int) Setting::get('privacy.retention_days', 30);
        $isDryRun = (bool) $this->option('dry-run');
        $isForce = (bool) $this->option('force');

        $cutoffDate = now()->subDays($retentionDays);

        $this->info('=== JAMBOREE KAINA 2027: PEMBERSAIHAN RETENSI DATA (UU PDP) ===');
        $this->line("Batas waktu retensi: {$retentionDays} hari (Turnamen selesai sebelum {$cutoffDate->format('d/m/Y H:i')})");

        if ($isDryRun) {
            $this->warn('[MODE SIMULASI / DRY-RUN] Tidak ada berkas yang akan dihapus secara fisik.');
        } elseif (! $isForce && ! $this->confirm('Apakah Anda yakin ingin menghapus permanen berkas pemain dan menganonimkan data sesuai UU PDP?')) {
            $this->info('Operasi dibatalkan oleh pengguna.');

            return Command::SUCCESS;
        }

        /** @var Collection<int, Document> $documents */
        $documents = Document::query()
            ->whereIn('documentable_type', [Player::class, Official::class])
            ->where('path', '!=', 'purged')
            ->get();

        $purgedCount = 0;
        $totalBytesFreed = 0;
        $anonymizedPlayersCount = 0;

        foreach ($documents as $doc) {
            $shouldPurge = false;
            $tournamentEndsOn = null;

            $documentable = $doc->documentable;

            if ($documentable instanceof Player) {
                $team = Team::withoutGlobalScopes()->find($documentable->team_id);
                if ($team) {
                    $reg = Registration::withoutGlobalScopes()->find($team->registration_id);
                    if ($reg) {
                        $tournament = Tournament::find($reg->tournament_id);
                        $tournamentEndsOn = $tournament?->ends_on;
                    }
                }
            } elseif ($documentable instanceof Official) {
                $team = Team::withoutGlobalScopes()->find($documentable->team_id);
                if ($team) {
                    $reg = Registration::withoutGlobalScopes()->find($team->registration_id);
                    if ($reg) {
                        $tournament = Tournament::find($reg->tournament_id);
                        $tournamentEndsOn = $tournament?->ends_on;
                    }
                }
            }

            if ($tournamentEndsOn instanceof Carbon) {
                if ($tournamentEndsOn->lte($cutoffDate)) {
                    $shouldPurge = true;
                }
            } else {
                // If tournament ends_on is not determined, use document creation date
                if ($doc->created_at && $doc->created_at->lte($cutoffDate)) {
                    $shouldPurge = true;
                }
            }

            if (! $shouldPurge) {
                continue;
            }

            $disk = $doc->disk ?: 'private';
            $exists = Storage::disk($disk)->exists($doc->path);
            $fileSize = $exists ? (int) Storage::disk($disk)->size($doc->path) : 0;

            if (! $isDryRun) {
                if ($exists) {
                    Storage::disk($disk)->delete($doc->path);
                }

                $doc->update([
                    'path' => 'purged',
                    'original_name' => 'purged_pdp_retention',
                    'mime' => 'application/octet-stream',
                ]);
                $doc->delete();

                // Anonymize player NISN if applicable
                if ($documentable instanceof Player && strlen($documentable->nisn) >= 4) {
                    $nisn = $documentable->nisn;
                    if (! str_contains($nisn, '*')) {
                        $masked = substr($nisn, 0, 2).str_repeat('*', max(4, strlen($nisn) - 4)).substr($nisn, -2);
                        $documentable->update(['nisn' => $masked]);
                        $anonymizedPlayersCount++;
                    }
                }

                activity('pdp_retention')
                    ->performedOn($doc)
                    ->withProperties([
                        'document_id' => $doc->id,
                        'type' => $doc->type->value,
                        'file_size' => $fileSize,
                        'retention_days' => $retentionDays,
                    ])
                    ->log('Pembersihan berkas otomatis demi kepatuhan retensi UU PDP');
            }

            $purgedCount++;
            $totalBytesFreed += $fileSize;
        }

        $mbFreed = round($totalBytesFreed / (1024 * 1024), 2);

        $this->table(
            ['Metrik', 'Nilai'],
            [
                ['Dokumen Terpilih untuk Purge', (string) $purgedCount],
                ['Pemain yang Dianonimkan (NISN)', (string) $anonymizedPlayersCount],
                ['Total Ruang Penyimpanan Dibebaskan', "{$mbFreed} MB ({$totalBytesFreed} bytes)"],
                ['Status Eksekusi', $isDryRun ? 'SIMULASI BERHASIL' : 'PEMBERSIHAN SELESAI'],
            ]
        );

        return Command::SUCCESS;
    }
}
