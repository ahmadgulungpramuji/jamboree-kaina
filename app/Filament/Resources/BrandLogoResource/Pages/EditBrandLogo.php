<?php

declare(strict_types=1);

namespace App\Filament\Resources\BrandLogoResource\Pages;

use App\Filament\Resources\BrandLogoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBrandLogo extends EditRecord
{
    protected static string $resource = BrandLogoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->label('Sembunyikan')
                ->icon('heroicon-o-eye-slash')
                ->modalHeading('Sembunyikan logo?')
                ->modalDescription('Logo akan disembunyikan sementara dan dapat dipulihkan kapan saja. Berkas gambar tidak dihapus.')
                ->modalSubmitActionLabel('Sembunyikan'),
        ];
    }
}
