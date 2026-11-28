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
}
