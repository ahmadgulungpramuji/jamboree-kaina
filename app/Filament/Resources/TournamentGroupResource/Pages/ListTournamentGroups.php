<?php

declare(strict_types=1);

namespace App\Filament\Resources\TournamentGroupResource\Pages;

use App\Actions\DrawGroups;
use App\Actions\GenerateKnockoutBracket;
use App\Enums\CompetitionDivision;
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
                ->label('Drawing Fase Grup (Divisi Undangan)')
                ->icon('heroicon-o-arrow-path-rounded-square')
                ->color('success')
                ->form([
                    Select::make('category_id')
                        ->label('Pilih Kategori Turnamen')
                        ->options(fn (): array => Category::query()->get()->pluck('display_name', 'id')->all())
                        ->required(),
                    TextInput::make('group_count')
                        ->label('Jumlah Grup yang Dibuat')
                        ->numeric()
                        ->default(2)
                        ->minValue(1)
                        ->maxValue(8)
                        ->required(),
                ])
                ->action(function (array $data, DrawGroups $drawer): void {
                    $category = Category::query()->findOrFail((int) $data['category_id']);
                    $groups = $drawer->execute($category, (int) $data['group_count'], CompetitionDivision::INVITED);

                    Notification::make()
                        ->title('Drawing Grup Selesai')
                        ->body("Berhasil mengundi {$groups->count()} grup (Divisi Undangan) untuk kategori {$category->display_name}.")
                        ->success()
                        ->send();
                }),
            Action::make('generateKnockout')
                ->label('Generate Bagan Gugur (Divisi Umum)')
                ->icon('heroicon-o-bolt')
                ->color('info')
                ->form([
                    Select::make('category_id')
                        ->label('Pilih Kategori Turnamen')
                        ->options(fn (): array => Category::query()->get()->pluck('display_name', 'id')->all())
                        ->required(),
                ])
                ->action(function (array $data, GenerateKnockoutBracket $bracketGenerator): void {
                    $category = Category::query()->findOrFail((int) $data['category_id']);
                    $matches = $bracketGenerator->execute($category, CompetitionDivision::OPEN);

                    Notification::make()
                        ->title('Bagan Sistem Gugur Dibuat')
                        ->body("Berhasil membuat {$matches->count()} pertandingan bagan gugur (Divisi Umum) untuk kategori {$category->display_name}.")
                        ->success()
                        ->send();
                }),
        ];
    }
}
