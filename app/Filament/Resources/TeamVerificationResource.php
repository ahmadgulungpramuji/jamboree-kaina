<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Actions\VerifyTeam;
use App\Enums\TeamStatus;
use App\Filament\Resources\TeamVerificationResource\Pages;
use App\Models\Team;
use App\Services\EligibilityChecker;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class TeamVerificationResource extends Resource
{
    protected static ?string $model = Team::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-check-badge';

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?string $navigationLabel = 'Antrian Verifikasi Tim';

    protected static ?string $modelLabel = 'Verifikasi Tim';

    protected static ?string $pluralModelLabel = 'Antrian Verifikasi Roster Tim';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::query()
            ->where('status', TeamStatus::ROSTER_SUBMITTED)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->sortable()->label('ID'),
                TextColumn::make('registration.school.name')
                    ->label('Nama Sekolah')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('category.display_name')
                    ->label('Kategori')
                    ->badge()
                    ->color('primary'),
                TextColumn::make('status')
                    ->label('Status Roster')
                    ->badge()
                    ->color(fn (TeamStatus $state): string => match ($state) {
                        TeamStatus::DRAFT => 'gray',
                        TeamStatus::ROSTER_SUBMITTED => 'warning',
                        TeamStatus::VERIFIED => 'success',
                        TeamStatus::REJECTED => 'danger',
                        TeamStatus::WAITLISTED => 'info',
                    }),
                IconColumn::make('needs_review')
                    ->label('Perlu Tinjauan')
                    ->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->trueColor('danger')
                    ->falseIcon('heroicon-o-check-circle')
                    ->falseColor('success')
                    ->alignCenter(),
                TextColumn::make('players_count')
                    ->label('Jml Pemain')
                    ->counts('players')
                    ->alignCenter(),
                TextColumn::make('officials_count')
                    ->label('Jml Ofisial')
                    ->counts('officials')
                    ->alignCenter(),
                TextColumn::make('review_reason')
                    ->label('Catatan Review')
                    ->placeholder('-')
                    ->limit(30),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(TeamStatus::class)
                    ->label('Status Roster'),
                TernaryFilter::make('needs_review')
                    ->label('Status Tinjauan Khusus'),
            ])
            ->actions([
                Action::make('inspectEligibility')
                    ->label('Cek Kelayakan')
                    ->icon('heroicon-o-magnifying-glass')
                    ->color('info')
                    ->modalHeading(fn (Team $record): string => "Hasil Pengecekan Kelayakan: {$record->registration->school->name} ({$record->category->display_name})")
                    ->modalDescription(function (Team $record, EligibilityChecker $checker): string {
                        $result = $checker->check($record);
                        $summary = [];

                        if (! empty($result['violations'])) {
                            $summary[] = "PELANGGARAN KELAYAKAN:\n- ".implode("\n- ", $result['violations']);
                        }
                        if (! empty($result['warnings'])) {
                            $summary[] = "PERINGATAN / CATATAN:\n- ".implode("\n- ", $result['warnings']);
                        }
                        if (empty($result['violations']) && empty($result['warnings'])) {
                            $summary[] = 'Memenuhi syarat: seluruh pemain dan ofisial sesuai batas usia, kuota tim, serta kelengkapan berkas.';
                        }

                        return implode("\n\n", $summary);
                    })
                    ->modalSubmitAction(false),
                Action::make('approveTeam')
                    ->label('Setujui')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Setujui Roster Tim')
                    ->modalDescription('Pastikan seluruh kelayakan usia dan berkas identitas telah divalidasi.')
                    ->action(function (Team $record, VerifyTeam $verifier) {
                        $user = auth()->user();
                        if ($user) {
                            $verifier->approve($record, $user);
                            Notification::make()
                                ->title('Roster Tim Disetujui')
                                ->body("Tim {$record->category->display_name} {$record->registration->school->name} telah diverifikasi sah.")
                                ->success()
                                ->send();
                        }
                    }),
                Action::make('rejectTeam')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->form([
                        Textarea::make('reason')
                            ->label('Catatan Alasan Penolakan / Revisi')
                            ->required()
                            ->placeholder('Contoh: Scan akta kelahiran pemain #7 buram, mohon unggah ulang.'),
                    ])
                    ->action(function (Team $record, array $data, VerifyTeam $verifier) {
                        $user = auth()->user();
                        if ($user) {
                            $verifier->reject($record, $user, (string) $data['reason']);
                            Notification::make()
                                ->title('Roster Tim Ditolak')
                                ->body('Catatan revisi telah disimpan untuk diperbaiki pendaftar.')
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('downloadRosterPdf')
                    ->label('Cetak Form')
                    ->icon('heroicon-o-document-text')
                    ->color('gray')
                    ->url(fn (Team $record): string => route('teams.roster_pdf', $record))
                    ->openUrlInNewTab(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTeamVerifications::route('/'),
        ];
    }
}
