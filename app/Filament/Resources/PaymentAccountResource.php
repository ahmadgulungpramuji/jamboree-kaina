<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentAccountResource\Pages;
use App\Models\PaymentAccount;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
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

class PaymentAccountResource extends Resource
{
    protected static ?string $model = PaymentAccount::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan & Aturan';

    protected static ?string $navigationLabel = 'Rekening Pembayaran';

    protected static ?string $modelLabel = 'Rekening Pembayaran';

    protected static ?string $pluralModelLabel = 'Daftar Rekening Pembayaran';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informasi Rekening Bank')
                    ->description('Rekening tujuan transfer biaya pendaftaran yang tampil pada invoice.')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('tournament_id')
                                ->relationship('tournament', 'name')
                                ->label('Turnamen')
                                ->required(),
                            TextInput::make('bank_name')
                                ->label('Nama Bank')
                                ->placeholder('BCA / Mandiri / BRI / BNI')
                                ->required(),
                            TextInput::make('account_number')
                                ->label('Nomor Rekening')
                                ->required(),
                            TextInput::make('account_holder')
                                ->label('Nama Pemilik Rekening')
                                ->required(),
                            TextInput::make('sort_order')
                                ->label('Urutan Tampil')
                                ->numeric()
                                ->default(0),
                            Toggle::make('is_active')
                                ->label('Status Aktif')
                                ->default(true),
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
                TextColumn::make('bank_name')
                    ->label('Bank')
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('account_number')
                    ->label('Nomor Rekening')
                    ->copyable()
                    ->sortable(),
                TextColumn::make('account_holder')
                    ->label('Atas Nama')
                    ->sortable(),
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
            'index' => Pages\ListPaymentAccounts::route('/'),
            'create' => Pages\CreatePaymentAccount::route('/create'),
            'edit' => Pages\EditPaymentAccount::route('/{record}/edit'),
        ];
    }
}
