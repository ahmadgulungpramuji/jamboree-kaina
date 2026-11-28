<?php

declare(strict_types=1);

namespace App\Filament\Resources\InvitationResource\RelationManagers;

use App\Enums\CommunicationChannel;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LogsRelationManager extends RelationManager
{
    protected static string $relationship = 'logs';

    protected static ?string $title = 'Riwayat Follow-up & Komunikasi';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Grid::make(2)->schema([
                    Select::make('channel')
                        ->label('Saluran Komunikasi')
                        ->options([
                            CommunicationChannel::WA->value => CommunicationChannel::WA->label(),
                            CommunicationChannel::PHONE->value => CommunicationChannel::PHONE->label(),
                            CommunicationChannel::EMAIL->value => CommunicationChannel::EMAIL->label(),
                            CommunicationChannel::VISIT->value => CommunicationChannel::VISIT->label(),
                        ])
                        ->default(CommunicationChannel::WA->value)
                        ->required(),
                    DateTimePicker::make('followed_up_at')
                        ->label('Waktu Komunikasi')
                        ->default(now())
                        ->required(),
                ]),
                Textarea::make('note')
                    ->label('Catatan Hasil Komunikasi')
                    ->rows(3)
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('note')
            ->columns([
                TextColumn::make('channel')
                    ->label('Saluran')
                    ->badge(),
                TextColumn::make('note')
                    ->label('Catatan Komunikasi')
                    ->wrap(),
                TextColumn::make('user.name')
                    ->label('Petugas Panitia')
                    ->default('-'),
                TextColumn::make('followed_up_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['user_id'] = auth()->id() ?? 1;

                        return $data;
                    }),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
