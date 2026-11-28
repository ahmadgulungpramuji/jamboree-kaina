<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\CommunicationChannel;
use App\Filament\Resources\MessageTemplateResource\Pages;
use App\Models\MessageTemplate;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class MessageTemplateResource extends Resource
{
    protected static ?string $model = MessageTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan & Aturan';

    protected static ?string $navigationLabel = 'Template Pesan';

    protected static ?string $modelLabel = 'Template Pesan';

    protected static ?string $pluralModelLabel = 'Daftar Template Pesan';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informasi Template Pesan')
                    ->description('Draf pesan cepat untuk WhatsApp / Email panitia ke sekolah.')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('key')
                                ->label('Kunci Unik (Key)')
                                ->required()
                                ->unique(MessageTemplate::class, 'key', ignoreRecord: true),
                            Select::make('channel')
                                ->label('Saluran')
                                ->options([
                                    CommunicationChannel::WA->value => CommunicationChannel::WA->label(),
                                    CommunicationChannel::EMAIL->value => CommunicationChannel::EMAIL->label(),
                                ])
                                ->default(CommunicationChannel::WA->value)
                                ->required(),
                            TextInput::make('title')
                                ->label('Judul Template')
                                ->required()
                                ->maxLength(255),
                        ]),
                        Textarea::make('body')
                            ->label('Isi Pesan')
                            ->rows(8)
                            ->required()
                            ->helperText('Placeholder yang didukung: {{nama_sekolah}}, {{nama_kontak}}, {{nama_pelatih}}, {{nomor_surat}}, {{tautan_undangan}}, {{tenggat_loi}}, {{pot_rekomendasi}}'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Judul Template')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('key')
                    ->label('Kunci')
                    ->badge(),
                TextColumn::make('channel')
                    ->label('Saluran')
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
            'index' => Pages\ListMessageTemplates::route('/'),
            'create' => Pages\CreateMessageTemplate::route('/create'),
            'edit' => Pages\EditMessageTemplate::route('/{record}/edit'),
        ];
    }
}
