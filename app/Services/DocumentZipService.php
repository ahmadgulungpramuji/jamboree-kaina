<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DocumentType;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * Inspects bulk ZIP imports for the portal documents step.
 *
 * Security rules: archives are never extracted wholesale (no extractTo),
 * entries are read one by one via streams, entry types are detected from
 * file contents (finfo) instead of extensions, encrypted entries and
 * oversized archives are rejected, and junk entries (__MACOSX, .DS_Store)
 * are ignored.
 */
class DocumentZipService
{
    /**
     * @var array<string, string>
     */
    private array $allowedMimes = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    /**
     * Inspect a ZIP file and suggest a (player, type) mapping per entry
     * based on NISN and type keywords found in the entry filename.
     *
     * @param  string  $zipPath  Absolute path of the uploaded ZIP file.
     * @param  list<array{id: int, nisn: string}>  $players  Players of the owning registration.
     * @return list<array{index: int, name: string, size: int, mime: string, player_id: ?int, type: ?string, error: ?string}>
     *
     * @throws ValidationException When the archive itself is invalid or exceeds global limits.
     */
    public function inspect(string $zipPath, array $players): array
    {
        $maxEntries = (int) config('documents.max_entries', 100);
        $maxExtractedKb = (int) config('documents.max_extracted_kb', 102_400);
        $maxFileKb = (int) config('documents.max_file_kb', 5_120);

        $zip = new ZipArchive;

        if ($zip->open($zipPath) !== true) {
            throw ValidationException::withMessages([
                'zipFile' => 'Berkas yang diunggah bukan arsip ZIP yang valid.',
            ]);
        }

        try {
            $numFiles = $zip->numFiles;

            if ($numFiles > $maxEntries) {
                throw ValidationException::withMessages([
                    'zipFile' => sprintf('ZIP berisi %d berkas, melebihi batas maksimal %d berkas. Pecah menjadi ZIP per kategori atau per tim.', $numFiles, $maxEntries),
                ]);
            }

            $playersByNisn = [];
            foreach ($players as $player) {
                $playersByNisn[(string) $player['nisn']] = (int) $player['id'];
                $trimmed = ltrim((string) $player['nisn'], '0');
                if ($trimmed !== '') {
                    $playersByNisn[$trimmed] ??= (int) $player['id'];
                }
            }

            $entries = [];
            $totalSize = 0;

            for ($i = 0; $i < $numFiles; $i++) {
                $stat = $zip->statIndex($i);

                if ($stat === false) {
                    continue;
                }

                $rawName = (string) $stat['name'];

                // Skip directories and junk entries produced by macOS/Windows.
                if (str_ends_with($rawName, '/') || str_contains($rawName, '__MACOSX/')) {
                    continue;
                }

                $baseName = basename(str_replace('\\', '/', $rawName));

                if (in_array($baseName, ['.DS_Store', 'Thumbs.db'], true) || str_starts_with($baseName, '.')) {
                    continue;
                }

                $totalSize += (int) $stat['size'];

                if ($totalSize > $maxExtractedKb * 1024) {
                    throw ValidationException::withMessages([
                        'zipFile' => 'Ukuran total isi ZIP melebihi batas maksimal. Pecah menjadi ZIP per kategori atau kirim berkas yang lebih kecil.',
                    ]);
                }

                $entries[] = $this->describeEntry($zip, $i, $baseName, (int) $stat['size'], $maxFileKb, $playersByNisn);
            }

            if ($entries === []) {
                throw ValidationException::withMessages([
                    'zipFile' => 'ZIP tidak berisi berkas dokumen yang dapat dibaca.',
                ]);
            }

            return $entries;
        } finally {
            $zip->close();
        }
    }

    /**
     * Copy a single ZIP entry to a temporary file (streamed, never extracted
     * to a user-controlled path). The caller must delete the returned path.
     */
    public function extractToTempFile(string $zipPath, int $index): string
    {
        $zip = new ZipArchive;

        if ($zip->open($zipPath) !== true) {
            throw ValidationException::withMessages([
                'zipFile' => 'Arsip ZIP tidak dapat dibuka.',
            ]);
        }

        try {
            $stream = $zip->getStream($zip->getNameIndex($index));

            if ($stream === false) {
                throw ValidationException::withMessages([
                    'zipFile' => 'Salah satu berkas di dalam ZIP tidak dapat dibaca.',
                ]);
            }

            $tempPath = tempnam(sys_get_temp_dir(), 'doczip_');

            if ($tempPath === false) {
                fclose($stream);

                throw ValidationException::withMessages([
                    'zipFile' => 'Berkas sementara tidak dapat dibuat di server.',
                ]);
            }

            $target = fopen($tempPath, 'wb');

            if ($target === false) {
                fclose($stream);

                throw ValidationException::withMessages([
                    'zipFile' => 'Berkas sementara tidak dapat dibuat di server.',
                ]);
            }

            stream_copy_to_stream($stream, $target);
            fclose($target);
            fclose($stream);

            return $tempPath;
        } finally {
            $zip->close();
        }
    }

    /**
     * @param  array<string, int>  $playersByNisn
     * @return array{index: int, name: string, size: int, mime: string, player_id: ?int, type: ?string, error: ?string}
     */
    private function describeEntry(ZipArchive $zip, int $index, string $baseName, int $size, int $maxFileKb, array $playersByNisn): array
    {
        $flags = (int) ($zip->statIndex($index)['flags'] ?? 0);
        $encrypted = ($flags & 0x0001) === 0x0001;

        $suggestion = $this->suggestMapping($baseName, $playersByNisn);

        if ($encrypted) {
            return [
                'index' => $index,
                'name' => $baseName,
                'size' => $size,
                'mime' => '',
                'player_id' => $suggestion['player_id'],
                'type' => $suggestion['type'],
                'error' => 'ZIP terenkripsi tidak didukung.',
            ];
        }

        if ($size > $maxFileKb * 1024) {
            return [
                'index' => $index,
                'name' => $baseName,
                'size' => $size,
                'mime' => '',
                'player_id' => $suggestion['player_id'],
                'type' => $suggestion['type'],
                'error' => sprintf('Berkas melebihi %d MB.', (int) ceil($maxFileKb / 1024)),
            ];
        }

        $content = $zip->getFromIndex($index);

        if ($content === false || $content === '') {
            return [
                'index' => $index,
                'name' => $baseName,
                'size' => $size,
                'mime' => '',
                'player_id' => $suggestion['player_id'],
                'type' => $suggestion['type'],
                'error' => 'Berkas kosong atau tidak dapat dibaca.',
            ];
        }

        $mime = $this->detectMime($content);

        if (! isset($this->allowedMimes[$mime])) {
            return [
                'index' => $index,
                'name' => $baseName,
                'size' => $size,
                'mime' => $mime,
                'player_id' => $suggestion['player_id'],
                'type' => $suggestion['type'],
                'error' => 'Format berkas tidak didukung (hanya PDF, JPG, PNG).',
            ];
        }

        return [
            'index' => $index,
            'name' => $baseName,
            'size' => $size,
            'mime' => $mime,
            'player_id' => $suggestion['player_id'],
            'type' => $suggestion['type'],
            'error' => null,
        ];
    }

    /**
     * @param  array<string, int>  $playersByNisn
     * @return array{player_id: ?int, type: ?string}
     */
    private function suggestMapping(string $filename, array $playersByNisn): array
    {
        $playerId = null;

        if (preg_match('/(\d{6,})/', $filename, $matches) === 1) {
            $candidate = $matches[1];
            $playerId = $playersByNisn[$candidate] ?? $playersByNisn[ltrim($candidate, '0')] ?? null;
        }

        $type = DocumentType::fromFilename($filename);

        return [
            'player_id' => $playerId,
            'type' => $type?->value,
        ];
    }

    private function detectMime(string $content): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($finfo === false) {
            return 'application/octet-stream';
        }

        $mime = finfo_buffer($finfo, $content);
        finfo_close($finfo);

        return $mime === false || $mime === '' ? 'application/octet-stream' : $mime;
    }
}
