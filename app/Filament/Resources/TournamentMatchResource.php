<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Actions\UpdateMatchScore;
use App\Enums\MatchRound;
use App\Enums\MatchStatus;
use App\Filament\Resources\TournamentMatchResource\Pages;
use App\Models\TournamentMatch;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class TournamentMatchResource extends Resource
{
    protected static ?string $model = TournamentMatch::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|UnitEnum|null $navigationGroup = 'Pertandingan';

    protected static ?string $navigationLabel = 'Jadwal & Skor Pertandingan';

    protected static ?string $modelLabel = 'Pertandingan';

    protected static ?string $pluralModelLabel = 'Jadwal & Skor Pertandingan';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('match_number')
                    ->label('Laga #')
                    ->sortable()
                    ->weight('bold')
                    ->alignCenter(),
                TextColumn::make('category.display_name')
                    ->label('Kategori')
                    ->badge()
                    ->color('primary'),
                TextColumn::make('round')
                    ->label('Babak')
                    ->badge(),
                TextColumn::make('scheduled_at')
                    ->label('Jadwal Laga')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('court')
                    ->label('Lapangan')
                    ->limit(25),
                TextColumn::make('homeTeam.registration.school.name')
                    ->label('Tim Tuan Rumah')
                    ->placeholder('Menunggu')
                    ->weight('bold'),
                TextColumn::make('score_display')
                    ->label('Skor')
                    ->state(fn (TournamentMatch $record): string => $record->status === MatchStatus::COMPLETED || $record->status === MatchStatus::IN_PROGRESS
                        ? "{$record->home_score} - {$record->away_score}"
                        : 'VS'
                    )
                    ->alignCenter()
                    ->weight('bold')
                    ->color(fn (TournamentMatch $record): string => $record->status === MatchStatus::COMPLETED ? 'success' : 'gray'),
                TextColumn::make('awayTeam.registration.school.name')
                    ->label('Tim Tamu')
                    ->placeholder('Menunggu')
                    ->weight('bold'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('round')
                    ->options(MatchRound::class)
                    ->label('Babak Pertandingan'),
                SelectFilter::make('status')
                    ->options(MatchStatus::class)
                    ->label('Status Pertandingan'),
            ])
            ->actions([
                Action::make('updateScore')
                    ->label('Input Skor')
                    ->icon('heroicon-o-pencil-square')
                    ->color('success')
                    ->form([
                        TextInput::make('home_score')
                            ->label(fn (TournamentMatch $record): string => 'Skor '.($record->homeTeam?->registration?->school->name ?? 'Home'))
                            ->numeric()
                            ->default(fn (TournamentMatch $record): int => $record->home_score)
                            ->required(),
                        TextInput::make('away_score')
                            ->label(fn (TournamentMatch $record): string => 'Skor '.($record->awayTeam?->registration?->school->name ?? 'Away'))
                            ->numeric()
                            ->default(fn (TournamentMatch $record): int => $record->away_score)
                            ->required(),
                    ])
                    ->action(function (TournamentMatch $record, array $data, UpdateMatchScore $scorer) {
                        $user = auth()->user();
                        $scorer->execute(
                            $record,
                            (int) $data['home_score'],
                            (int) $data['away_score'],
                            $user
                        );

                        Notification::make()
                            ->title('Skor Pertandingan Diperbarui')
                            ->body("Skor Game #{$record->match_number} tercatat: {$data['home_score']} - {$data['away_score']}.")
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
            'index' => Pages\ListTournamentMatches::route('/'),
        ];
    }
}
