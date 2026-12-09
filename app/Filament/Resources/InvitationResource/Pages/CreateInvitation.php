<?php

declare(strict_types=1);

namespace App\Filament\Resources\InvitationResource\Pages;

use App\Actions\ResolveInvitationSchool;
use App\Filament\Resources\InvitationResource;
use App\Models\Invitation;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Validation\ValidationException;

class CreateInvitation extends CreateRecord
{
    protected static string $resource = InvitationResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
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
