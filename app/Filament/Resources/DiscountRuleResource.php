<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\DiscountAppliesTo;
use App\Enums\DiscountStatus;
use App\Enums\DiscountType;
use App\Filament\Resources\DiscountRuleResource\Pages;
use App\Models\DiscountRule;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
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
use UnitEnum;

class DiscountRuleResource extends Resource
{
    protected static ?string $model = DiscountRule::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-receipt-percent';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan & Aturan';

    protected static ?string $navigationLabel = 'Aturan Diskon';

    protected static ?string $modelLabel = 'Aturan Diskon';

    protected static ?string $pluralModelLabel = 'Daftar Aturan Diskon';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Detail Aturan Diskon Multi-Tim')
                    ->description('Dikelola dinamis oleh admin. Mengatur potongan biaya pendaftaran.')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('tournament_id')
                                ->relationship('tournament', 'name')
                                ->label('Turnamen')
                                ->required(),
                            TextInput::make('name')
                                ->label('Nama Aturan Diskon')
                                ->placeholder('Contoh: Diskon Kontingen ≥ 2 Tim')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('min_teams')
                                ->label('Minimal Jumlah Tim')
                                ->numeric()
                                ->default(2)
                                ->required(),
                            Select::make('applies_to')
                                ->label('Penerapan Diskon')
                                ->options([
                                    DiscountAppliesTo::SECOND_TEAM_ONWARD->value => DiscountAppliesTo::SECOND_TEAM_ONWARD->label(),
                                    DiscountAppliesTo::ALL->value => DiscountAppliesTo::ALL->label(),
                                ])
                                ->default(DiscountAppliesTo::SECOND_TEAM_ONWARD->value)
                                ->required(),
                            Select::make('type')
                                ->label('Jenis Diskon')
                                ->options([
                                    DiscountType::PERCENT->value => DiscountType::PERCENT->label(),
                                    DiscountType::FIXED->value => DiscountType::FIXED->label(),
                                ])
                                ->default(DiscountType::PERCENT->value)
                                ->required(),
                            TextInput::make('value')
                                ->label('Nilai Diskon')
                                ->numeric()
                                ->required()
                                ->helperText('Jika persentase: masukkan angka 10-100 (mis. 15 untuk 15%). Jika nominal tetap: masukkan rupiah (mis. 250000).'),
                            TextInput::make('priority')
                                ->label('Prioritas')
                                ->numeric()
                                ->default(0),
                            Toggle::make('stackable')
                                ->label('Bisa Digabung dengan Diskon Lain')
                                ->default(false),
                            Select::make('status')
                                ->label('Status Aturan')
                                ->options([
                                    DiscountStatus::DRAFT->value => DiscountStatus::DRAFT->label(),
                                    DiscountStatus::ACTIVE->value => DiscountStatus::ACTIVE->label(),
                                ])
                                ->default(DiscountStatus::ACTIVE->value)
                                ->required(),
                            DateTimePicker::make('valid_from')
                                ->label('Berlaku Dari'),
                            DateTimePicker::make('valid_until')
                                ->label('Berlaku Sampai'),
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
                TextColumn::make('name')
                    ->label('Nama Diskon')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('min_teams')
                    ->label('Min. Tim')
                    ->sortable(),
                TextColumn::make('applies_to')
                    ->label('Penerapan')
                    ->badge(),
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge(),
                TextColumn::make('value')
                    ->label('Nilai')
                    ->formatStateUsing(fn ($record) => $record->type === DiscountType::PERCENT ? "{$record->value}%" : 'Rp '.number_format((float) $record->value, 0, ',', '.')),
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
            'index' => Pages\ListDiscountRules::route('/'),
            'create' => Pages\CreateDiscountRule::route('/create'),
            'edit' => Pages\EditDiscountRule::route('/{record}/edit'),
        ];
    }
}
