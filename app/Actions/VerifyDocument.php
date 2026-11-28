<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\VerificationStatus;
use App\Models\Document;
use App\Models\User;

class VerifyDocument
{
    /**
     * Approve or reject a private document with note.
     */
    public function execute(Document $document, User $verifier, VerificationStatus $status, ?string $note = null): Document
    {
        $document->update([
            'status' => $status,
            'reviewed_by' => $verifier->id,
            'reviewed_at' => now(),
            'review_note' => $note,
        ]);

        activity()
            ->performedOn($document)
            ->causedBy($verifier)
            ->withProperties([
                'action' => 'verify_document',
                'document_id' => $document->id,
                'status' => $status->value,
                'note' => $note,
            ])
            ->log(sprintf('Memverifikasi berkas dokumen: %s', $status->label()));

        return $document->fresh();
    }
}
