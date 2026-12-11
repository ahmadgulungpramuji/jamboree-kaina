<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\DocumentType;
use App\Enums\VerificationStatus;
use App\Models\Player;
use App\Models\Registration;
use Illuminate\Validation\ValidationException;

/**
 * Stores bulk-imported documents from a ZIP archive using the confirmed
 * (player, type) mapping from the portal preview screen.
 *
 * Slot rules (shared with single uploads):
 * - approved document: never replaced, import is skipped;
 * - pending document: skipped unless the user explicitly chose "replace";
 * - rejected document: always replaced;
 * - empty slot: created.
 */
class ImportDocumentsFromZip
{
    public function __construct(
        private readonly UploadPrivateDocument $uploader,
    ) {}

    /**
     * @param  list<array{documentable: Registration|Player, type: DocumentType, temp_path: string, original_name: string, mime: string, replace: bool}>  $items
     * @return array{created: int, replaced: int, skipped: int}
     *
     * @throws ValidationException When a player does not belong to the registration.
     */
    public function execute(Registration $registration, array $items): array
    {
        foreach ($items as $item) {
            $target = $item['documentable'];

            if ($target instanceof Player) {
                $target->loadMissing('team');
            }

            if ($target instanceof Player && $target->team->registration_id !== $registration->id) {
                throw ValidationException::withMessages([
                    'zipFile' => 'Salah satu berkas dipetakan ke pemain dari sekolah lain.',
                ]);
            }
        }

        $created = 0;
        $replaced = 0;
        $skipped = 0;

        foreach ($items as $item) {
            $target = $item['documentable'];
            $type = $item['type'];
            $existing = $this->uploader->findForSlot($target, $type);

            if ($existing !== null && $existing->status === VerificationStatus::APPROVED) {
                $skipped++;

                continue;
            }

            if ($existing !== null && $existing->status === VerificationStatus::PENDING && ! $item['replace']) {
                $skipped++;

                continue;
            }

            if ($existing !== null) {
                $this->uploader->remove($existing);
                $replaced++;
            } else {
                $created++;
            }

            $this->uploader->createFromPath(
                $target,
                $item['temp_path'],
                $item['original_name'],
                $item['mime'],
                $type,
            );
        }

        if ($created + $replaced > 0) {
            activity('documents')
                ->performedOn($registration)
                ->withProperties([
                    'created' => $created,
                    'replaced' => $replaced,
                    'skipped' => $skipped,
                ])
                ->log('Impor berkas dari ZIP');
        }

        return ['created' => $created, 'replaced' => $replaced, 'skipped' => $skipped];
    }
}
