<?php

declare(strict_types=1);

namespace App\Filament\Resources\TeamVerificationResource\RelationManagers;

use App\Actions\VerifyDocument;
use App\Enums\VerificationStatus;
use App\Models\Player;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlayersRelationManager extends RelationManager
{
    protected static string $relationship = 'players';

    protected static ?string $title = 'Daftar Pemain & Verifikasi Berkas';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Grid::make(2)->schema([
                    TextInput::make('full_name')
                        ->label('Nama Lengkap')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('nisn')
                        ->label('NISN')
                        ->required()
                        ->maxLength(20),
                    TextInput::make('birth_place')
                        ->label('Tempat Lahir')
                        ->required()
                        ->maxLength(100),
                    DatePicker::make('birth_date')
                        ->label('Tanggal Lahir')
                        ->required(),
                    TextInput::make('grade')
                        ->label('Kelas')
                        ->required()
                        ->maxLength(20),
                    TextInput::make('jersey_number')
                        ->label('Nomor Punggung')
                        ->numeric()
                        ->required(),
                    Select::make('position')
                        ->label('Posisi')
                        ->options([
                            'PG' => 'Point Guard (PG)',
                            'SG' => 'Shooting Guard (SG)',
                            'SF' => 'Small Forward (SF)',
                            'PF' => 'Power Forward (PF)',
                            'C' => 'Center (C)',
                        ]),
                    Toggle::make('is_loan_player')
                        ->label('Pemain Pinjaman'),
                ]),
                Textarea::make('verification_note')
                    ->label('Catatan Verifikasi Pemain')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('jersey_number')
                    ->label('#')
                    ->sortable()
                    ->alignCenter()
                    ->weight('bold'),
                TextColumn::make('full_name')
                    ->label('Nama Pemain')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('nisn')
                    ->label('NISN')
                    ->searchable(),
                TextColumn::make('birth_date')
                    ->label('Tgl Lahir')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('grade')
                    ->label('Kelas'),
                TextColumn::make('position')
                    ->label('Posisi')
                    ->badge(),
                IconColumn::make('is_loan_player')
                    ->label('Pinjaman')
                    ->boolean()
                    ->alignCenter(),
                TextColumn::make('documents_status')
                    ->label('Status Berkas')
                    ->state(function (Player $record): string {
                        $docs = $record->documents;
                        if ($docs->isEmpty()) {
                            return 'Belum Ada Berkas';
                        }

                        $approved = $docs->where('status', VerificationStatus::APPROVED)->count();

                        return "{$approved}/{$docs->count()} Disetujui";
                    })
                    ->badge()
                    ->color(function (Player $record): string {
                        $docs = $record->documents;
                        if ($docs->isEmpty()) {
                            return 'gray';
                        }

                        $approved = $docs->where('status', VerificationStatus::APPROVED)->count();

                        return $approved === $docs->count() ? 'success' : 'warning';
                    }),
            ])
            ->actions([
                EditAction::make()->label('Edit Pemain'),
                Action::make('approveDocuments')
                    ->label('Setujui Berkas')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Player $record): bool => $record->documents->isNotEmpty())
                    ->requiresConfirmation()
                    ->action(function (Player $record, VerifyDocument $verifier): void {
                        $user = Filament::auth()->user();
                        if (! $user instanceof User) {
                            return;
                        }

                        foreach ($record->documents as $doc) {
                            $verifier->execute($doc, $user, VerificationStatus::APPROVED);
                        }

                        $record->update([
                            'verification_status' => VerificationStatus::APPROVED->value,
                            'verification_note' => null,
                        ]);

                        Notification::make()
                            ->title('Berkas Pemain Disetujui')
                            ->body("Seluruh berkas milik {$record->full_name} telah disetujui.")
                            ->success()
                            ->send();
                    }),
                Action::make('rejectDocuments')
                    ->label('Tolak Berkas')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Player $record): bool => $record->documents->isNotEmpty())
                    ->form([
                        Textarea::make('note')
                            ->label('Alasan Penolakan Berkas')
                            ->required()
                            ->placeholder('Contoh: Foto akta kelahiran buram atau terpotong.'),
                    ])
                    ->action(function (Player $record, array $data, VerifyDocument $verifier): void {
                        $user = Filament::auth()->user();
                        if (! $user instanceof User) {
                            return;
                        }

                        $note = (string) $data['note'];
                        foreach ($record->documents as $doc) {
                            $verifier->execute($doc, $user, VerificationStatus::REJECTED, $note);
                        }

                        $record->update([
                            'verification_status' => VerificationStatus::REJECTED->value,
                            'verification_note' => $note,
                        ]);

                        Notification::make()
                            ->title('Berkas Pemain Ditolak')
                            ->body("Catatan penolakan untuk {$record->full_name} telah disimpan.")
                            ->danger()
                            ->send();
                    }),
            ]);
    }
}
