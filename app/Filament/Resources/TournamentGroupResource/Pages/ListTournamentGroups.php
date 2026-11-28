<?php

declare(strict_types=1);

namespace App\Filament\Resources\TournamentGroupResource\Pages;

use App\Actions\DrawGroups;
use App\Filament\Resources\TournamentGroupResource;
use App\Models\Category;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListTournamentGroups extends ListRecords
{
    protected static string $resource = TournamentGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('drawGroups')
                ->label('Lakukan Drawing Grup')
                ->icon('heroicon-o-arrow-path-rounded-square')
                ->color('success')
                ->form([
                    Select::make('category_id')
                        ->label('Pilih Kategori Turnamen')
                        ->options(Category::query()->get()->pluck('display_name', 'id'))
                        ->required(),
                    TextInput::make('group_count')
                        ->label('Jumlah Grup yang Dibuat')
                        ->numeric()
                        ->default(2)
                        ->minValue(1)
                        ->maxValue(8)
                        ->required(),
                ])
                ->action(function (array $data, DrawGroups $drawer) {
                    $category = Category::query()->findOrFail((int) $data['category_id']);
                    $groups = $drawer->execute($category, (int) $data['group_count']);

                    Notification::make()
                        ->title('Drawing Grup Selesai')
                        ->body("Berhasil mengundi {$groups->count()} grup untuk kategori {$category->display_name}.")
                        ->success()
                        ->send();
                }),
        ];
    }
}
