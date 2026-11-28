<?php

declare(strict_types=1);

namespace App\Filament\Resources\TournamentMatchResource\Pages;

use App\Filament\Resources\TournamentMatchResource;
use Filament\Resources\Pages\ListRecords;

class ListTournamentMatches extends ListRecords
{
    protected static string $resource = TournamentMatchResource::class;
}
