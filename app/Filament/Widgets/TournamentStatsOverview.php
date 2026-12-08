<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\InvitationStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TeamStatus;
use App\Filament\Resources\InvitationResource;
use App\Filament\Resources\PaymentResource;
use App\Filament\Resources\RegistrationResource;
use App\Filament\Resources\TeamVerificationResource;
use App\Models\Invitation;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Team;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TournamentStatsOverview extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $invitedCount = Invitation::query()
            ->whereIn('status', [
                InvitationStatus::SENT,
                InvitationStatus::OPENED,
                InvitationStatus::CONFIRMED,
            ])
            ->count();

        $loiSubmittedCount = Registration::query()
            ->whereIn('status', [
                RegistrationStatus::LOI_SUBMITTED,
                RegistrationStatus::CONFIRMED,
            ])
            ->count();

        $teamsPendingVerification = Team::query()
            ->where('status', TeamStatus::ROSTER_SUBMITTED)
            ->count();

        $pendingPayments = Payment::query()
            ->where('status', PaymentStatus::PENDING)
            ->count();

        return [
            Stat::make('Sekolah Diundang', $invitedCount)
                ->description('Undangan aktif & terkonfirmasi')
                ->icon('heroicon-o-envelope')
                ->color('primary')
                ->url(InvitationResource::getUrl('index')),
            Stat::make('LOI Terdaftar', $loiSubmittedCount)
                ->description('Kontingen mengajukan atau terkonfirmasi')
                ->icon('heroicon-o-clipboard-document-check')
                ->color('success')
                ->url(RegistrationResource::getUrl('index')),
            Stat::make('Tim Menunggu Verifikasi', $teamsPendingVerification)
                ->description('Roster sudah dikunci sekolah')
                ->icon('heroicon-o-check-badge')
                ->color($teamsPendingVerification > 0 ? 'warning' : 'gray')
                ->url(TeamVerificationResource::getUrl('index')),
            Stat::make('Pembayaran Pending', $pendingPayments)
                ->description('Bukti transfer menunggu cek bendahara')
                ->icon('heroicon-o-banknotes')
                ->color($pendingPayments > 0 ? 'warning' : 'gray')
                ->url(PaymentResource::getUrl('index')),
        ];
    }
}
