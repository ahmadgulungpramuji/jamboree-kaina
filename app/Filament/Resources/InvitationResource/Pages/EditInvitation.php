<?php

declare(strict_types=1);

namespace App\Filament\Resources\InvitationResource\Pages;

use App\Actions\ResolveInvitationSchool;
use App\Filament\Resources\InvitationResource;
use App\Models\Invitation;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Validation\ValidationException;

class EditInvitation extends EditRecord
{
    protected static string $resource = InvitationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $school = app(ResolveInvitationSchool::class)->resolve($data['school_id'] ?? null);

        if ($school === null) {
            throw ValidationException::withMessages([
                'data.school_id' => 'Sekolah tidak ditemukan. Silakan cari dan pilih sekolah dari hasil pencarian Kemendikbud.',
            ]);
        }

        $data['school_id'] = $school->id;

        $existing = Invitation::query()
            ->where('tournament_id', $data['tournament_id'] ?? null)
            ->where('school_id', $school->id)
            ->whereKeyNot($this->getRecord()->getKey())
            ->first();

        if ($existing !== null) {
            Notification::make()
                ->title('Sekolah sudah memiliki undangan')
                ->body($school->name.' sudah diundang pada turnamen ini. Anda diarahkan ke undangan yang sudah ada.')
                ->warning()
                ->send();

            $this->redirect(InvitationResource::getUrl('edit', ['record' => $existing]));

            throw new Halt;
        }

        return $data;
    }
}
