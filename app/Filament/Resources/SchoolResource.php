<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\SchoolResource\Pages;
use App\Filament\Resources\SchoolResource\RelationManagers\RegistrantAccountsRelationManager;
use App\Models\School;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class SchoolResource extends Resource
{
    protected static ?string $model = School::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Database Sekolah';

    protected static ?string $modelLabel = 'Sekolah';

    protected static ?string $pluralModelLabel = 'Daftar Sekolah Target';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Identitas Sekolah')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Nama Sekolah')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('npsn')
                                ->label('NPSN')
                                ->placeholder('Opsional (kosongkan jika gabungan jenjang)')
                                ->maxLength(20),
                            TextInput::make('region_group')
                                ->label('Grup Wilayah')
                                ->placeholder('Contoh: Jawa Barat, Wilayah III Cirebon, DI Yogyakarta')
                                ->required(),
                            TextInput::make('province')
                                ->label('Provinsi')
                                ->default('Jawa Barat')
                                ->required(),
                            TextInput::make('city')
                                ->label('Kota / Kabupaten')
                                ->required(),
                            TextInput::make('district')
                                ->label('Kecamatan')
                                ->maxLength(120),
                            TextInput::make('village')
                                ->label('Kelurahan / Desa')
                                ->maxLength(120),
                            TextInput::make('postal_code')
                                ->label('Kode Pos')
                                ->maxLength(10),
                            CheckboxList::make('level_flags')
                                ->label('Jenjang yang Dibina')
                                ->options([
                                    'sd' => 'SD / Sederajat',
                                    'smp' => 'SMP / Sederajat',
                                    'sma' => 'SMA / Sederajat',
                                ])
                                ->columns(3),
                        ]),
                    ]),
                Section::make('Rekam Jejak Prestasi & Kontak')
                    ->schema([
                        Textarea::make('achievement_notes')
                            ->label('Rekam Jejak Prestasi Kompetitif (DBL/POPDA/Kejurda)')
                            ->rows(3),
                        Grid::make(3)->schema([
                            TextInput::make('contact_name')
                                ->label('Nama Narahubung / Pelatih'),
                            TextInput::make('phone')
                                ->label('Nomor Telepon / WhatsApp')
                                ->tel(),
                            TextInput::make('email')
                                ->label('Email Sekolah')
                                ->email(),
                        ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Sekolah')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('region_group')
                    ->label('Wilayah')
                    ->sortable()
                    ->badge(),
                TextColumn::make('city')
                    ->label('Kota')
                    ->sortable(),
                TextColumn::make('achievement_notes')
                    ->label('Prestasi Utama')
                    ->limit(50)
                    ->tooltip(fn ($record) => $record->achievement_notes),
                TextColumn::make('contact_name')
                    ->label('Narahubung')
                    ->toggleable(),
                TextColumn::make('phone')
                    ->label('Telepon/WA')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('region_group')
                    ->label('Filter Wilayah')
                    ->options(fn () => School::query()->pluck('region_group', 'region_group')->unique()->toArray()),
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

    public static function getRelations(): array
    {
        return [
            RegistrantAccountsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSchools::route('/'),
            'create' => Pages\CreateSchool::route('/create'),
            'edit' => Pages\EditSchool::route('/{record}/edit'),
        ];
    }
}
