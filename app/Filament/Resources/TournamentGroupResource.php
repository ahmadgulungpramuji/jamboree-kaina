<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Actions\GenerateGroupSchedule;
use App\Enums\CompetitionDivision;
use App\Filament\Resources\TournamentGroupResource\Pages;
use App\Models\TournamentGroup;
use App\Services\StandingCalculator;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class TournamentGroupResource extends Resource
{
    protected static ?string $model = TournamentGroup::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-group';

    protected static string|UnitEnum|null $navigationGroup = 'Pertandingan';

    protected static ?string $navigationLabel = 'Bagan & Grup';

    protected static ?string $modelLabel = 'Grup Turnamen';

    protected static ?string $pluralModelLabel = 'Daftar Grup & Bagan Pertandingan';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->sortable()->label('ID'),
                TextColumn::make('category.display_name')
                    ->label('Kategori')
                    ->badge()
                    ->color('primary')
                    ->sortable(),
                TextColumn::make('division')
                    ->label('Divisi')
                    ->badge()
                    ->formatStateUsing(fn (?CompetitionDivision $state): string => $state?->label() ?? 'Divisi Undangan')
                    ->color(fn (?CompetitionDivision $state): string => $state?->color() ?? 'success')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Grup')
                    ->weight('bold')
                    ->searchable(),
                TextColumn::make('teams_count')
                    ->label('Jml Tim')
                    ->counts('teams')
                    ->alignCenter(),
                TextColumn::make('teams.registration.school.name')
                    ->label('Daftar Tim Peserta')
                    ->badge()
                    ->separator(', '),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->relationship('category', 'id')
                    ->label('Filter Kategori'),
                SelectFilter::make('division')
                    ->options([
                        CompetitionDivision::INVITED->value => CompetitionDivision::INVITED->label(),
                        CompetitionDivision::OPEN->value => CompetitionDivision::OPEN->label(),
                    ])
                    ->label('Filter Divisi'),
            ])
            ->actions([
                Action::make('viewStandings')
                    ->label('Klasemen')
                    ->icon('heroicon-o-chart-bar')
                    ->color('info')
                    ->modalHeading(fn (TournamentGroup $record): string => "Klasemen Sementara {$record->name} ({$record->category->display_name})")
                    ->modalDescription(function (TournamentGroup $record, StandingCalculator $calculator): string {
                        $rows = $calculator->calculate($record);
                        if (empty($rows)) {
                            return 'Belum ada tim atau pertandingan selesai di grup ini.';
                        }

                        $lines = ['Pos | Tim | Main | M | K | Poin | Selisih'];
                        $lines[] = '---------------------------------------------';
                        foreach ($rows as $r) {
                            $lines[] = sprintf(
                                '#%d | %s | %d | %d | %d | %d pts | %+d',
                                $r['rank'],
                                $r['team_name'],
                                $r['played'],
                                $r['won'],
                                $r['lost'],
                                $r['points'],
                                $r['goal_diff']
                            );
                        }

                        return implode("\n", $lines);
                    })
                    ->modalSubmitAction(false),
                Action::make('generateSchedule')
                    ->label('Buat Jadwal Grup')
                    ->icon('heroicon-o-calendar')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Jadwalkan Pertandingan Grup')
                    ->modalDescription('Sistem akan membuat jadwal round-robin antar seluruh tim di dalam grup ini.')
                    ->action(function (TournamentGroup $record, GenerateGroupSchedule $scheduler) {
                        $matches = $scheduler->execute($record->category, null, $record->division);
                        Notification::make()
                            ->title('Jadwal Pertandingan Dibuat')
                            ->body("Berhasil menjadwalkan {$matches->count()} pertandingan untuk kategori {$record->category->display_name} ({$record->division->label()}).")
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTournamentGroups::route('/'),
        ];
    }
}
