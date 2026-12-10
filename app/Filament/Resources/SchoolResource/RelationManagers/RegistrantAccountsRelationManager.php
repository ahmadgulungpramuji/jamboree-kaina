<?php

declare(strict_types=1);

namespace App\Filament\Resources\SchoolResource\RelationManagers;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class RegistrantAccountsRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    protected static ?string $title = 'Akun Pendaftar Sekolah';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Grid::make(2)->schema([
                    TextInput::make('name')
                        ->label('Nama Lengkap')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('email')
                        ->label('Email (Google)')
                        ->email()
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(255),
                    TextInput::make('phone')
                        ->label('Nomor WhatsApp')
                        ->tel()
                        ->maxLength(50),
                ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->weight('bold')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('phone')
                    ->label('WhatsApp')
                    ->placeholder('-'),
                TextColumn::make('created_at')
                    ->label('Ditambahkan')
                    ->dateTime('d M Y H:i'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Akun Pendaftar')
                    ->modalHeading('Tambah Akun Pendaftar')
                    ->modalDescription('Akun masuk menggunakan Google dengan email ini. Default sistem: satu sekolah satu akun; tambahan akun hanya lewat panel admin.')
                    ->visible(fn (): bool => $this->canManageAccounts())
                    ->after(function (User $record): void {
                        if (! $record->hasRole(UserRole::REGISTRANT->value)) {
                            $record->assignRole(UserRole::REGISTRANT->value);
                        }
                    }),
            ])
            ->actions([
                EditAction::make()->label('Ubah'),
                Action::make('detachAccount')
                    ->label('Lepas Tautan')
                    ->icon('heroicon-o-link-slash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Lepas tautan akun dari sekolah')
                    ->modalDescription('Akun ini akan kehilangan akses ke data sekolah. Data pendaftaran sekolah tetap utuh.')
                    ->visible(fn (): bool => $this->canManageAccounts())
                    ->action(function (User $record): void {
                        $record->update(['school_id' => null]);

                        Notification::make()
                            ->title('Tautan Akun Dilepas')
                            ->body($record->email.' tidak lagi terhubung dengan sekolah ini.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    private function canManageAccounts(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasRole(UserRole::SUPER_ADMIN->value);
    }
}
