<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\PaymentStatus;
use App\Enums\TeamStatus;
use App\Filament\Resources\PaymentResource;
use App\Filament\Resources\TeamVerificationResource;
use App\Models\Payment;
use App\Models\Team;
use Filament\Widgets\Widget;

class PendingQueueWidget extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 4;

    /**
     * @var int|string|array<string, int|null>
     */
    protected int|string|array $columnSpan = 1;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.pending-queue-widget';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $pendingTeams = Team::query()
            ->where('status', TeamStatus::ROSTER_SUBMITTED)
            ->with(['registration.school', 'category'])
            ->latest('updated_at')
            ->limit(5)
            ->get();

        $pendingPayments = Payment::query()
            ->where('status', PaymentStatus::PENDING)
            ->with(['invoice.registration.school'])
            ->latest('paid_at')
            ->limit(5)
            ->get();

        return [
            'pendingTeams' => $pendingTeams,
            'pendingPayments' => $pendingPayments,
            'teamUrl' => TeamVerificationResource::getUrl('index'),
            'paymentUrl' => PaymentResource::getUrl('index'),
        ];
    }
}
