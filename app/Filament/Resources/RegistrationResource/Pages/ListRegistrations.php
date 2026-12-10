<?php

declare(strict_types=1);

namespace App\Filament\Resources\RegistrationResource\Pages;

use App\Enums\TournamentStatus;
use App\Filament\Resources\RegistrationResource;
use App\Models\Tournament;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListRegistrations extends ListRecords
{
    protected static string $resource = RegistrationResource::class;

    protected function getHeaderActions(): array
    {
        $tournament = Tournament::query()
            ->where('status', TournamentStatus::PUBLISHED)
            ->first()
            ?? Tournament::query()->first();

        return [
            Action::make('exportExcel')
                ->label('Ekspor Rekap Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->visible((bool) $tournament)
                ->url(fn (): string => $tournament ? route('admin.export.registrations', $tournament) : '#')
                ->openUrlInNewTab(),
        ];
    }
}
