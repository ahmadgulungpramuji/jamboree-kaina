<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\RegistrationMode;
use App\Enums\TournamentStatus;
use App\Filament\Resources\TournamentResource\Pages;
use App\Models\Tournament;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class TournamentResource extends Resource
{
    protected static ?string $model = Tournament::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-trophy';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Turnamen';

    protected static ?string $modelLabel = 'Turnamen';

    protected static ?string $pluralModelLabel = 'Daftar Turnamen';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informasi Dasar Turnamen')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Nama Turnamen')
                                ->required()
                                ->maxLength(255)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug((string) $state))),
                            TextInput::make('slug')
                                ->label('Slug URL')
                                ->required()
                                ->unique(Tournament::class, 'slug', ignoreRecord: true),
                            TextInput::make('edition_year')
                                ->label('Tahun Edisi')
                                ->numeric()
                                ->default(2027)
                                ->required(),
                            TextInput::make('venue')
                                ->label('Lokasi / Venue')
                                ->default('GOR Darma Ayu, Kabupaten Indramayu')
                                ->required(),
                            DatePicker::make('starts_on')
                                ->label('Tanggal Mulai')
                                ->required(),
                            DatePicker::make('ends_on')
                                ->label('Tanggal Selesai')
                                ->required(),
                        ]),
                    ]),
                Section::make('Mode Pendaftaran & Tenggat Waktu')
                    ->description('Dikonfigurasi oleh panitia untuk mengatur masa pendaftaran.')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('registration_mode')
                                ->label('Mode Pendaftaran')
                                ->options([
                                    RegistrationMode::HYBRID->value => RegistrationMode::HYBRID->label(),
                                    RegistrationMode::INVITE_ONLY->value => RegistrationMode::INVITE_ONLY->label(),
                                    RegistrationMode::OPEN->value => RegistrationMode::OPEN->label(),
                                ])
                                ->default(RegistrationMode::HYBRID->value)
                                ->required(),
                            Select::make('status')
                                ->label('Status Turnamen')
                                ->options([
                                    TournamentStatus::DRAFT->value => TournamentStatus::DRAFT->label(),
                                    TournamentStatus::PUBLISHED->value => TournamentStatus::PUBLISHED->label(),
                                    TournamentStatus::ONGOING->value => TournamentStatus::ONGOING->label(),
                                    TournamentStatus::COMPLETED->value => TournamentStatus::COMPLETED->label(),
                                    TournamentStatus::ARCHIVED->value => TournamentStatus::ARCHIVED->label(),
                                ])
                                ->default(TournamentStatus::DRAFT->value)
                                ->required(),
                            DateTimePicker::make('registration_opens_at')
                                ->label('Pendaftaran Dibuka'),
                            DateTimePicker::make('registration_closes_at')
                                ->label('Pendaftaran Ditutup'),
                            DateTimePicker::make('loi_deadline')
                                ->label('Batas Konfirmasi Awal (LOI)'),
                            DateTimePicker::make('roster_deadline')
                                ->label('Batas Akhir Roster & Berkas'),
                            DateTimePicker::make('technical_meeting_at')
                                ->label('Jadwal Technical Meeting'),
                        ]),
                    ]),
                Section::make('Pengaturan Biaya & Deposit Divisi Undangan')
                    ->description('Aturan biaya registrasi & cash deposit untuk tim undangan.')
                    ->schema([
                        Grid::make(2)->schema([
                            Toggle::make('invited_registration_free')
                                ->label('Gratis Biaya Registrasi Tim Undangan')
                                ->default(true),
                            TextInput::make('invited_deposit_amount')
                                ->label('Nominal Cash Deposit per Tim (Rp)')
                                ->numeric()
                                ->prefix('Rp')
                                ->default(500000)
                                ->required(),
                        ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Turnamen')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('edition_year')
                    ->label('Edisi')
                    ->sortable(),
                TextColumn::make('venue')
                    ->label('Lokasi')
                    ->limit(30),
                TextColumn::make('starts_on')
                    ->label('Mulai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('registration_mode')
                    ->label('Mode')
                    ->badge(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->actions([
                EditAction::make(),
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
            'index' => Pages\ListTournaments::route('/'),
            'create' => Pages\CreateTournament::route('/create'),
            'edit' => Pages\EditTournament::route('/{record}/edit'),
        ];
    }
}
