<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\EducationLevel;
use App\Enums\EligibilityStrictness;
use App\Enums\Gender;
use App\Enums\WaitlistPromotion;
use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static string|UnitEnum|null $navigationGroup = 'Turnamen & Kategori';

    protected static ?string $navigationLabel = 'Kategori & Biaya';

    protected static ?string $modelLabel = 'Kategori Turnamen';

    protected static ?string $pluralModelLabel = 'Daftar Kategori & Biaya';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Kategori & Turnamen')
                    ->schema([
                        Grid::make(3)->schema([
                            Select::make('tournament_id')
                                ->relationship('tournament', 'name')
                                ->label('Turnamen')
                                ->required(),
                            Select::make('level')
                                ->label('Jenjang Pendidikan')
                                ->options([
                                    EducationLevel::SD->value => EducationLevel::SD->label(),
                                    EducationLevel::SMP->value => EducationLevel::SMP->label(),
                                    EducationLevel::SMA->value => EducationLevel::SMA->label(),
                                ])
                                ->required(),
                            Select::make('gender')
                                ->label('Kategori Gender')
                                ->options([
                                    Gender::PUTRA->value => Gender::PUTRA->label(),
                                    Gender::PUTRI->value => Gender::PUTRI->label(),
                                ])
                                ->required(),
                        ]),
                    ]),
                Section::make('Biaya & Kuota Pendaftaran')
                    ->description('Dikelola dinamis oleh admin. Nominal akan menjadi acuan saat invoice diterbitkan.')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('fee')
                                ->label('Biaya Pendaftaran (Rp)')
                                ->numeric()
                                ->prefix('Rp')
                                ->default(0)
                                ->required()
                                ->helperText('Masukkan nilai integer rupiah tanpa titik. Contoh: 1500000'),
                            TextInput::make('quota')
                                ->label('Kuota Tim')
                                ->numeric()
                                ->default(16)
                                ->required(),
                            TextInput::make('max_teams_per_school')
                                ->label('Maksimal Tim per Sekolah')
                                ->numeric()
                                ->default(1)
                                ->required(),
                            Toggle::make('waitlist_enabled')
                                ->label('Aktifkan Daftar Tunggu (Waitlist)')
                                ->default(true),
                            Select::make('waitlist_promotion')
                                ->label('Promosi Daftar Tunggu')
                                ->options([
                                    WaitlistPromotion::MANUAL->value => WaitlistPromotion::MANUAL->label(),
                                    WaitlistPromotion::AUTO->value => WaitlistPromotion::AUTO->label(),
                                ])
                                ->default(WaitlistPromotion::MANUAL->value)
                                ->required(),
                        ]),
                    ]),
                Section::make('Aturan Kelayakan & Komposisi Tim')
                    ->description('Validasi roster saat pendaftaran diisi sekolah.')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('min_players')
                                ->label('Minimal Pemain')
                                ->numeric()
                                ->default(8)
                                ->required(),
                            TextInput::make('max_players')
                                ->label('Maksimal Pemain')
                                ->numeric()
                                ->default(12)
                                ->required(),
                            TextInput::make('max_officials')
                                ->label('Maksimal Ofisial')
                                ->numeric()
                                ->default(3)
                                ->required(),
                            DatePicker::make('min_birth_date')
                                ->label('Batas Lahir Termuda'),
                            DatePicker::make('max_birth_date')
                                ->label('Batas Lahir Tertua'),
                            Select::make('eligibility_strictness')
                                ->label('Keketatan Validasi Kelayakan')
                                ->options([
                                    EligibilityStrictness::BLOCK->value => EligibilityStrictness::BLOCK->label(),
                                    EligibilityStrictness::WARN->value => EligibilityStrictness::WARN->label(),
                                ])
                                ->default(EligibilityStrictness::BLOCK->value)
                                ->required(),
                            Toggle::make('allow_loan_players')
                                ->label('Izinkan Pemain Pinjaman')
                                ->default(false),
                        ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tournament.name')
                    ->label('Turnamen')
                    ->sortable(),
                TextColumn::make('level')
                    ->label('Jenjang')
                    ->badge(),
                TextColumn::make('gender')
                    ->label('Gender')
                    ->badge(),
                TextColumn::make('fee')
                    ->label('Biaya Registrasi')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('quota')
                    ->label('Kuota')
                    ->sortable(),
                IconColumn::make('waitlist_enabled')
                    ->label('Waitlist')
                    ->boolean(),
                TextColumn::make('eligibility_strictness')
                    ->label('Validasi')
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
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
