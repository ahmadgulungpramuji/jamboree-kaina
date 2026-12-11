<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DocumentType;
use App\Enums\VerificationStatus;
use App\Models\Document;

/**
 * Central rules for document completeness in the portal documents step.
 *
 * Kept in sync with the lock requirements in SubmitRoster: Akta Kelahiran
 * and Rapor are required per player; a school-level Kartu Keluarga counts
 * as satisfied for every player (configurable via config/documents.php).
 */
class DocumentRequirements
{
    /**
     * Document types every player must have before the documents step
     * (and roster lock) can be considered complete.
     *
     * @return list<DocumentType>
     */
    public static function requiredPlayerTypes(): array
    {
        /** @var list<string> $values */
        $values = config('documents.required_player_types', ['birth_cert', 'report_card']);

        $types = [];
        foreach ($values as $value) {
            $type = DocumentType::tryFrom($value);
            if ($type !== null) {
                $types[] = $type;
            }
        }

        return $types;
    }

    /**
     * A document satisfies its slot when it exists and is not rejected.
     */
    public static function isSatisfied(?Document $document): bool
    {
        return $document !== null && $document->status !== VerificationStatus::REJECTED;
    }

    /**
     * Latest document of a type from a documents collection.
     *
     * @param  iterable<Document>  $documents
     */
    public static function latestOfType(iterable $documents, DocumentType $type): ?Document
    {
        $latest = null;

        foreach ($documents as $document) {
            if ($document->type === $type && ($latest === null || $document->id > $latest->id)) {
                $latest = $document;
            }
        }

        return $latest;
    }
}
