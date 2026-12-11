<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Actions\ReopenTeam;
use App\Actions\VerifyTeam;
use App\Enums\CompetitionDivision;
use App\Enums\TeamStatus;
use App\Filament\Resources\TeamVerificationResource\Pages;
use App\Filament\Resources\TeamVerificationResource\RelationManagers;
use App\Models\Team;
use App\Models\User;
use App\Services\EligibilityChecker;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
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

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['registration.school', 'registration.latestInvoice', 'category', 'players.documents']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Detail Tim & Status Verifikasi')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('team_label')
                                ->label('Label Tim')
                                ->placeholder('Contoh: Tim A')
                                ->maxLength(100),
                            Select::make('competition_division')
                                ->label('Divisi Kompetisi')
                                ->options([
                                    CompetitionDivision::INVITED->value => CompetitionDivision::INVITED->label(),
                                    CompetitionDivision::OPEN->value => CompetitionDivision::OPEN->label(),
                                ])
                                ->required(),
                            Select::make('status')
                                ->label('Status Roster')
                                ->options(TeamStatus::class)
                                ->required(),
                            Toggle::make('needs_review')
                                ->label('Perlu Tinjauan Khusus'),
                            TextInput::make('home_color')
                                ->label('Warna Jersey Home')
                                ->maxLength(50),
                            TextInput::make('away_color')
                                ->label('Warna Jersey Away')
                                ->maxLength(50),
                        ]),
                        Textarea::make('review_reason')
                            ->label('Catatan Review / Penolakan')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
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
                TextColumn::make('team_label')
                    ->label('Label Tim')
                    ->placeholder('Tim A'),
                TextColumn::make('competition_division')
                    ->label('Divisi')
                    ->badge()
                    ->formatStateUsing(fn (?CompetitionDivision $state): string => $state?->label() ?? 'Divisi Umum')
                    ->color(fn (?CompetitionDivision $state): string => $state?->color() ?? 'info')
                    ->sortable(),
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
                TextColumn::make('readiness')
                    ->label('Syarat Verifikasi Final')
                    ->state(fn (Team $record, VerifyTeam $verifier): string => $verifier->unmetRequirements($record) === [] ? 'Siap Verifikasi' : 'Belum Lengkap')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Siap Verifikasi' ? 'success' : 'warning')
                    ->tooltip(function (Team $record, VerifyTeam $verifier): ?string {
                        $unmet = $verifier->unmetRequirements($record);

                        return $unmet === [] ? null : implode(' | ', $unmet);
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
                SelectFilter::make('competition_division')
                    ->options([
                        CompetitionDivision::INVITED->value => CompetitionDivision::INVITED->label(),
                        CompetitionDivision::OPEN->value => CompetitionDivision::OPEN->label(),
                    ])
                    ->label('Divisi Kompetisi'),
                TernaryFilter::make('needs_review')
                    ->label('Status Tinjauan Khusus'),
            ])
            ->actions([
                EditAction::make()->label('Edit'),
                Action::make('inspectEligibility')
                    ->label('Cek Kelayakan')
                    ->icon('heroicon-o-magnifying-glass')
                    ->color('info')
                    ->modalHeading(fn (Team $record): string => sprintf(
                        'Hasil Pengecekan Kelayakan: %s (%s)',
                        $record->school_display_name,
                        $record->display_name,
                    ))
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
                    ->modalHeading('Setujui Roster Tim (Verifikasi Final)')
                    ->modalDescription('Verifikasi final hanya dapat dilakukan jika LOI terkonfirmasi, seluruh berkas wajib pemain telah disetujui, dan invoice berstatus Lunas.')
                    ->action(function (Team $record, VerifyTeam $verifier) {
                        $user = Filament::auth()->user();
                        if (! $user instanceof User) {
                            return;
                        }

                        try {
                            $verifier->approve($record, $user);
                            Notification::make()
                                ->title('Roster Tim Disetujui')
                                ->body("Tim {$record->display_name} {$record->school_display_name} telah diverifikasi sah.")
                                ->success()
                                ->send();
                        } catch (ValidationException $e) {
                            Notification::make()
                                ->title('Belum Memenuhi Syarat Verifikasi Final')
                                ->body(implode(' ', $e->validator->errors()->all()))
                                ->danger()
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
                        $user = Filament::auth()->user();
                        if ($user instanceof User) {
                            $verifier->reject($record, $user, (string) $data['reason']);
                            Notification::make()
                                ->title('Roster Tim Ditolak')
                                ->body('Catatan revisi telah disimpan untuk diperbaiki pendaftar.')
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('reopenTeam')
                    ->label('Buka Kembali')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->visible(fn (Team $record): bool => $record->status === TeamStatus::REJECTED)
                    ->requiresConfirmation()
                    ->modalHeading('Buka Kembali Roster Tim')
                    ->modalDescription('Tim akan dikembalikan ke status Draf Roster. Pendaftar dapat mengedit susunan pemain dan mengganti berkas yang ditolak, lalu wajib menyerahkan ulang roster untuk diverifikasi. Catatan penolakan tetap terlihat oleh pendaftar sampai penyerahan ulang.')
                    ->action(function (Team $record, ReopenTeam $reopener) {
                        $user = Filament::auth()->user();

                        if (! $user instanceof User) {
                            return;
                        }

                        try {
                            $reopener->execute($record, $user);
                            Notification::make()
                                ->title('Roster Tim Dibuka Kembali')
                                ->body('Tim berstatus Draf Roster dan dapat diperbaiki oleh pendaftar.')
                                ->warning()
                                ->send();
                        } catch (ValidationException $e) {
                            Notification::make()
                                ->title('Tim Tidak Dapat Dibuka Kembali')
                                ->body(implode(' ', $e->validator->errors()->all()))
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('toggleDivision')
                    ->label('Ubah Divisi')
                    ->icon('heroicon-o-arrows-right-left')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('Ubah Divisi Kompetisi Tim')
                    ->modalDescription(fn (Team $record): string => sprintf(
                        'Pindahkan tim %s dari %s ke %s?',
                        $record->school_display_name,
                        $record->competition_division->label(),
                        $record->competition_division === CompetitionDivision::INVITED
                            ? CompetitionDivision::OPEN->label()
                            : CompetitionDivision::INVITED->label()
                    ))
                    ->action(function (Team $record): void {
                        $newDivision = $record->competition_division === CompetitionDivision::INVITED
                            ? CompetitionDivision::OPEN
                            : CompetitionDivision::INVITED;
                        $hadGroup = $record->tournament_group_id !== null;
                        $hasInvoice = $record->registration?->invoices()->exists() ?? false;

                        $record->update([
                            'competition_division' => $newDivision,
                            'tournament_group_id' => null,
                        ]);

                        $body = "Tim {$record->school_display_name} dipindahkan ke {$newDivision->label()}.";

                        if ($hadGroup) {
                            $body .= ' Penempatan grup sebelumnya direset, silakan ulangi drawing grup.';
                        }

                        if ($hasInvoice) {
                            $body .= ' Invoice yang sudah terbit tidak berubah; terbitkan ulang bila perlu.';
                        }

                        Notification::make()
                            ->title('Divisi Tim Diperbarui')
                            ->body($body)
                            ->success()
                            ->send();
                    }),
                Action::make('downloadRosterPdf')
                    ->label('Cetak Form')
                    ->icon('heroicon-o-document-text')
                    ->color('gray')
                    ->url(fn (Team $record): string => route('teams.roster_pdf', $record))
                    ->openUrlInNewTab(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    BulkAction::make('markInvited')
                        ->label('Tandai sebagai Divisi Undangan')
                        ->icon('heroicon-o-star')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $records->each(function (Model $team): void {
                                if ($team instanceof Team) {
                                    $team->update([
                                        'competition_division' => CompetitionDivision::INVITED,
                                        'tournament_group_id' => null,
                                    ]);
                                }
                            });
                            Notification::make()
                                ->title('Divisi Tim Diperbarui')
                                ->body("{$records->count()} tim ditandai sebagai Divisi Undangan. Drawing grup perlu diulang bila sebelumnya sudah dijalankan.")
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('markOpen')
                        ->label('Tandai sebagai Divisi Umum')
                        ->icon('heroicon-o-users')
                        ->color('info')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $records->each(function (Model $team): void {
                                if ($team instanceof Team) {
                                    $team->update([
                                        'competition_division' => CompetitionDivision::OPEN,
                                        'tournament_group_id' => null,
                                    ]);
                                }
                            });
                            Notification::make()
                                ->title('Divisi Tim Diperbarui')
                                ->body("{$records->count()} tim ditandai sebagai Divisi Umum. Drawing grup perlu diulang bila sebelumnya sudah dijalankan.")
                                ->success()
                                ->send();
                        }),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\PlayersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTeamVerifications::route('/'),
            'edit' => Pages\EditTeamVerification::route('/{record}/edit'),
        ];
    }
}
