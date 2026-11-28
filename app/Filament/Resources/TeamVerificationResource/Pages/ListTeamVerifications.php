<?php

declare(strict_types=1);

namespace App\Filament\Resources\TeamVerificationResource\Pages;

use App\Filament\Resources\TeamVerificationResource;
use Filament\Resources\Pages\ListRecords;

class ListTeamVerifications extends ListRecords
{
    protected static string $resource = TeamVerificationResource::class;
}
