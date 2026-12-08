<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\TournamentStatus;
use App\Filament\Pages\BillSimulation;
use App\Filament\Resources\PaymentResource;
use App\Filament\Resources\TeamVerificationResource;
use App\Models\Tournament;
use Filament\Widgets\Widget;

class TournamentOverviewBanner extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    /**
     * @var int|string|array<string, int|null>
     */
    protected int|string|array $columnSpan = 'full';

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.tournament-overview-banner';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $tournament = Tournament::query()
            ->where('status', TournamentStatus::PUBLISHED)
            ->first()
            ?? Tournament::query()->first();

        $deadlineLabel = 'Jadwal Turnamen';
        $deadlineDate = null;
        $daysLeft = null;

        if ($tournament instanceof Tournament) {
            if ($tournament->loi_deadline && $tournament->loi_deadline->isFuture()) {
                $deadlineLabel = 'Tenggat LOI';
                $deadlineDate = $tournament->loi_deadline->translatedFormat('d M Y');
                $daysLeft = (int) now()->startOfDay()->diffInDays($tournament->loi_deadline->copy()->startOfDay());
            } elseif ($tournament->roster_deadline && $tournament->roster_deadline->isFuture()) {
                $deadlineLabel = 'Tenggat Roster';
                $deadlineDate = $tournament->roster_deadline->translatedFormat('d M Y');
                $daysLeft = (int) now()->startOfDay()->diffInDays($tournament->roster_deadline->copy()->startOfDay());
            } else {
                $deadlineLabel = 'Pelaksanaan';
                $deadlineDate = $tournament->starts_on->translatedFormat('d')
                    .'–'.$tournament->ends_on->translatedFormat('d M Y');
                if ($tournament->starts_on->isFuture()) {
                    $daysLeft = (int) now()->startOfDay()->diffInDays($tournament->starts_on->copy()->startOfDay());
                }
            }
        }

        $user = auth()->user();

        return [
            'tournament' => $tournament,
            'userName' => $user !== null ? $user->name : 'Panitia',
            'deadlineLabel' => $deadlineLabel,
            'deadlineDate' => $deadlineDate,
            'daysLeft' => $daysLeft,
            'teamVerificationUrl' => TeamVerificationResource::getUrl('index'),
            'paymentUrl' => PaymentResource::getUrl('index'),
            'simulationUrl' => BillSimulation::getUrl(),
        ];
    }
}
