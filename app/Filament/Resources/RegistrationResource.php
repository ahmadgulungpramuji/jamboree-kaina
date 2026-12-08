<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Actions\GenerateInvoice;
use App\Actions\RegenerateInvoice;
use App\Enums\EntryPath;
use App\Enums\RegistrationStatus;
use App\Filament\Resources\RegistrationResource\Pages;
use App\Models\Registration;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class RegistrationResource extends Resource
{
    protected static ?string $model = Registration::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?string $navigationLabel = 'Pendaftaran Sekolah';

    protected static ?string $modelLabel = 'Pendaftaran Sekolah';

    protected static ?string $pluralModelLabel = 'Daftar Pendaftaran Sekolah';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::query()
            ->where('status', RegistrationStatus::LOI_SUBMITTED)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'primary';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->sortable()->label('ID'),
                TextColumn::make('school.name')
                    ->label('Nama Sekolah')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('entry_path')
                    ->label('Jalur')
                    ->badge()
                    ->color(fn (EntryPath $state): string => match ($state) {
                        EntryPath::INVITED => 'primary',
                        EntryPath::OPEN => 'gray',
                    }),
                TextColumn::make('status')
                    ->label('Status LOI')
                    ->badge()
                    ->color(fn (RegistrationStatus $state): string => match ($state) {
                        RegistrationStatus::DRAFT => 'gray',
                        RegistrationStatus::LOI_SUBMITTED => 'warning',
                        RegistrationStatus::CONFIRMED => 'success',
                        RegistrationStatus::REJECTED, RegistrationStatus::WITHDRAWN => 'danger',
                    }),
                TextColumn::make('teams_count')
                    ->label('Jml Tim')
                    ->counts('teams')
                    ->alignCenter(),
                TextColumn::make('manager_name')
                    ->label('Manajer')
                    ->description(fn (Registration $record): string => (string) ($record->manager_phone ?? '-'))
                    ->searchable(),
                TextColumn::make('latestInvoice.invoice_number')
                    ->label('No. Invoice')
                    ->placeholder('Belum Terbit')
                    ->fontFamily('mono')
                    ->color('primary'),
                TextColumn::make('latestInvoice.status')
                    ->label('Status Bayar')
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('loi_submitted_at')
                    ->label('Tgl LOI')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(RegistrationStatus::class)
                    ->label('Status Pendaftaran'),
                SelectFilter::make('entry_path')
                    ->options(EntryPath::class)
                    ->label('Jalur Pendaftaran'),
            ])
            ->actions([
                Action::make('generateInvoice')
                    ->label('Terbitkan Invoice')
                    ->icon('heroicon-o-document-currency-bangladeshi')
                    ->color('warning')
                    ->visible(fn (Registration $record): bool => $record->teams()->exists() && (! $record->latestInvoice || $record->latestInvoice->status->value === 'cancelled'))
                    ->requiresConfirmation()
                    ->modalHeading('Terbitkan Invoice Tagihan')
                    ->modalDescription('Sistem akan mengambil snapshot aturan harga saat ini untuk menghasilkan invoice resmi.')
                    ->action(function (Registration $record, GenerateInvoice $action) {
                        $invoice = $action->execute($record);
                        Notification::make()
                            ->title('Invoice Berhasil Diterbitkan')
                            ->body("Invoice {$invoice->invoice_number} telah diterbitkan untuk {$record->school->name}.")
                            ->success()
                            ->send();
                    }),
                Action::make('regenerateInvoice')
                    ->label('Terbitkan Ulang')
                    ->icon('heroicon-o-arrow-path')
                    ->color('danger')
                    ->visible(fn (Registration $record): bool => auth()->user()?->hasRole('super_admin') && $record->latestInvoice && $record->latestInvoice->status->value !== 'paid')
                    ->form([
                        Textarea::make('reason')
                            ->label('Alasan Penerbitan Ulang')
                            ->required()
                            ->placeholder('Contoh: Penyesuaian diskon kontingen atau penambahan tim'),
                    ])
                    ->action(function (Registration $record, array $data, RegenerateInvoice $action) {
                        $user = auth()->user();
                        if ($user && $record->latestInvoice) {
                            $newInvoice = $action->execute($record->latestInvoice, $user, (string) $data['reason']);
                            Notification::make()
                                ->title('Invoice Berhasil Diterbitkan Ulang')
                                ->body("Invoice baru {$newInvoice->invoice_number} telah terbit menggantikan invoice lama.")
                                ->success()
                                ->send();
                        }
                    }),
                Action::make('downloadPdf')
                    ->label('Unduh PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->visible(fn (Registration $record): bool => (bool) $record->latestInvoice)
                    ->url(fn (Registration $record): string => route('invoices.pdf', $record->latestInvoice))
                    ->openUrlInNewTab(),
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
            'index' => Pages\ListRegistrations::route('/'),
        ];
    }
}
