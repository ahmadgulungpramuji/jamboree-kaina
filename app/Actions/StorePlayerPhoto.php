<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\DocumentType;
use App\Models\Document;
use App\Models\Player;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class StorePlayerPhoto
{
    public function __construct(
        private readonly UploadPrivateDocument $uploader,
    ) {}

    /**
     * Store (or replace) the single profile photo document for a player.
     *
     * The photo reuses the documents table on the private disk so that
     * authorization, random filenames, and download auditing stay consistent
     * with the other private documents. A player has at most one active photo.
     */
    public function execute(Player $player, UploadedFile $file): Document
    {
        $this->remove($player);

        return $this->uploader->execute($player, $file, DocumentType::PHOTO);
    }

    /**
     * Remove the player's profile photo record and its stored file.
     *
     * @return bool whether a photo existed and was removed
     */
    public function remove(Player $player): bool
    {
        /** @var Document|null $photo */
        $photo = $player->documents()
            ->where('type', DocumentType::PHOTO->value)
            ->first();

        if ($photo === null) {
            return false;
        }

        if (Storage::disk($photo->disk)->exists($photo->path)) {
            Storage::disk($photo->disk)->delete($photo->path);
        }

        $photo->delete();

        return true;
    }
}
