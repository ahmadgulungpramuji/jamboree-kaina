<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\DocumentType;
use App\Enums\VerificationStatus;
use App\Models\Document;
use App\Models\Official;
use App\Models\Player;
use App\Models\Registration;
use App\Models\Team;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UploadPrivateDocument
{
    /**
     * Securely store document in private disk and link via morph relation.
     */
    public function execute(Registration|Team|Player|Official $documentable, UploadedFile $file, DocumentType $type): Document
    {
        $extension = $file->getClientOriginalExtension() ?: 'bin';
        $randomName = Str::random(40).'.'.$extension;
        $folder = 'documents/'.now()->format('Y/m');

        // Store to private disk
        $path = $file->storeAs($folder, $randomName, 'private');

        /** @var Document $document */
        $document = $documentable->documents()->create([
            'type' => $type,
            'path' => $path,
            'disk' => 'private',
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
            'status' => VerificationStatus::PENDING,
        ]);

        return $document;
    }

    /**
     * Store a document from an already-validated temporary file path
     * (used by the ZIP bulk importer after entry inspection).
     */
    public function createFromPath(Registration|Player $documentable, string $tempPath, string $originalName, string $mime, DocumentType $type): Document
    {
        $extension = pathinfo($originalName, PATHINFO_EXTENSION) ?: 'bin';
        $randomName = Str::random(40).'.'.mb_strtolower($extension);
        $folder = 'documents/'.now()->format('Y/m');
        $size = (int) filesize($tempPath);

        $stream = fopen($tempPath, 'rb');

        if ($stream === false) {
            throw new \RuntimeException('Berkas sementara tidak dapat dibaca.');
        }

        try {
            $stored = Storage::disk('private')->put($folder.'/'.$randomName, $stream);
        } finally {
            fclose($stream);
        }

        if (! $stored) {
            throw new \RuntimeException('Berkas gagal disimpan ke penyimpanan privat.');
        }

        $path = $folder.'/'.$randomName;

        /** @var Document $document */
        $document = $documentable->documents()->create([
            'type' => $type,
            'path' => $path,
            'disk' => 'private',
            'original_name' => $originalName,
            'mime' => $mime,
            'size' => $size,
            'status' => VerificationStatus::PENDING,
        ]);

        return $document;
    }

    /**
     * Latest active document for a (target, type) slot, if any.
     */
    public function findForSlot(Registration|Team|Player|Official $documentable, DocumentType $type): ?Document
    {
        /** @var Document|null $document */
        $document = $documentable->documents()
            ->where('type', $type->value)
            ->latest('id')
            ->first();

        return $document;
    }

    /**
     * Delete the stored file and soft-delete the document record.
     */
    public function remove(Document $document): void
    {
        if (Storage::disk($document->disk)->exists($document->path)) {
            Storage::disk($document->disk)->delete($document->path);
        }

        $document->delete();
    }
}
