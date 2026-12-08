<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\ServiceType;
use App\Enums\UserRole;
use App\Filament\Resources\ServicePackageResource\Pages;
use App\Models\ServicePackage;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ServicePackageResource extends Resource
{
    protected static ?string $model = ServicePackage::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Paket Layanan & Akomodasi';

    protected static ?string $modelLabel = 'Paket Layanan';

    protected static ?string $pluralModelLabel = 'Daftar Paket Layanan & Akomodasi';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return auth('admin')->user()?->hasRole(UserRole::SUPER_ADMIN->value) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth('admin')->user()?->hasRole(UserRole::SUPER_ADMIN->value) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth('admin')->user()?->hasRole(UserRole::SUPER_ADMIN->value) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Detail Paket Layanan Kontingen')
                    ->description('Kelola tarif hotel rekanan, shuttle lokal, dan konsumsi kontingen luar daerah.')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('tournament_id')
                                ->relationship('tournament', 'name')
                                ->label('Turnamen')
                                ->required(),
                            Select::make('type')
                                ->label('Jenis Layanan')
                                ->options([
                                    ServiceType::HOTEL->value => ServiceType::HOTEL->label(),
                                    ServiceType::SHUTTLE->value => ServiceType::SHUTTLE->label(),
                                    ServiceType::MEAL->value => ServiceType::MEAL->label(),
                                ])
                                ->required(),
                            TextInput::make('name')
                                ->label('Nama Paket Layanan')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('unit')
                                ->label('Satuan')
                                ->placeholder('kamar/malam, porsi, kontingen/event')
                                ->required()
                                ->maxLength(50),
                            TextInput::make('unit_price')
                                ->label('Harga Satuan (Rp)')
                                ->numeric()
                                ->prefix('Rp')
                                ->minValue(0)
                                ->required(),
                            Toggle::make('is_active')
                                ->label('Status Aktif')
                                ->default(true),
                        ]),
                        Textarea::make('description')
                            ->label('Keterangan Layanan')
                            ->rows(3)
                            ->columnSpanFull(),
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
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge(),
                TextColumn::make('name')
                    ->label('Nama Layanan')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('unit_price')
                    ->label('Harga Satuan')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('unit')
                    ->label('Satuan'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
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
            'index' => Pages\ListServicePackages::route('/'),
            'create' => Pages\CreateServicePackage::route('/create'),
            'edit' => Pages\EditServicePackage::route('/{record}/edit'),
        ];
    }
}
