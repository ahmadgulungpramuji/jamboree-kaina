<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Actions\VerifyPayment;
use App\Enums\PaymentStatus;
use App\Filament\Resources\PaymentResource\Pages;
use App\Models\Payment;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?string $navigationLabel = 'Verifikasi Pembayaran';

    protected static ?string $modelLabel = 'Pembayaran Transfer';

    protected static ?string $pluralModelLabel = 'Daftar Pembayaran Transfer';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::query()
            ->where('status', PaymentStatus::PENDING)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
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
                TextColumn::make('invoice.invoice_number')
                    ->label('No. Invoice')
                    ->searchable()
                    ->fontFamily('mono')
                    ->weight('bold'),
                TextColumn::make('invoice.registration.school.name')
                    ->label('Nama Sekolah')
                    ->searchable(),
                TextColumn::make('amount')
                    ->label('Nominal Transfer')
                    ->money('IDR', locale: 'id')
                    ->weight('bold')
                    ->color('success'),
                TextColumn::make('sender_bank')
                    ->label('Bank & Pengirim')
                    ->description(fn (Payment $record): string => (string) ($record->sender_name ?? '-')),
                TextColumn::make('paymentAccount.bank_name')
                    ->label('Rekening Tujuan')
                    ->placeholder('Rekening Utama'),
                TextColumn::make('paid_at')
                    ->label('Tgl Bayar')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (PaymentStatus $state): string => match ($state) {
                        PaymentStatus::PENDING => 'warning',
                        PaymentStatus::VERIFIED => 'success',
                        PaymentStatus::REJECTED => 'danger',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(PaymentStatus::class)
                    ->label('Status Pembayaran'),
            ])
            ->actions([
                Action::make('viewProof')
                    ->label('Bukti Transfer')
                    ->icon('heroicon-o-photo')
                    ->color('info')
                    ->visible(fn (Payment $record): bool => Storage::disk($record->proof_disk)->exists($record->proof_path))
                    ->url(fn (Payment $record): string => Storage::disk($record->proof_disk)->url($record->proof_path))
                    ->openUrlInNewTab(),
                Action::make('verify')
                    ->label('Verifikasi Sah')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Verifikasi Pembayaran')
                    ->modalDescription('Pastikan dana transfer telah masuk ke rekening panitia.')
                    ->action(function (Payment $record, VerifyPayment $verifier) {
                        $user = auth()->user();
                        if ($user) {
                            $verifier->execute($record, $user);
                            Notification::make()
                                ->title('Pembayaran Dinyatakan Sah')
                                ->body('Pembayaran sejumlah Rp '.number_format($record->amount, 0, ',', '.').' berhasil diverifikasi.')
                                ->success()
                                ->send();
                        }
                    }),
                Action::make('reject')
                    ->label('Tolak Bukti')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->form([
                        Textarea::make('reason')
                            ->label('Alasan Penolakan Bukti')
                            ->required()
                            ->placeholder('Contoh: Mutasi belum masuk atau bukti transfer tidak jelas.'),
                    ])
                    ->action(function (Payment $record, array $data, VerifyPayment $verifier) {
                        $user = auth()->user();
                        if ($user) {
                            $verifier->reject($record, $user, (string) $data['reason']);
                            Notification::make()
                                ->title('Bukti Pembayaran Ditolak')
                                ->body('Catatan penolakan telah disimpan.')
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayments::route('/'),
        ];
    }
}
