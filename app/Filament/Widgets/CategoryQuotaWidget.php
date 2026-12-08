<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\TeamStatus;
use App\Enums\TournamentStatus;
use App\Filament\Resources\CategoryResource;
use App\Models\Category;
use App\Models\Tournament;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CategoryQuotaWidget extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    /**
     * @var int|string|array<string, int|null>
     */
    protected int|string|array $columnSpan = 1;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.category-quota-widget';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $tournament = Tournament::query()
            ->where('status', TournamentStatus::PUBLISHED)
            ->first()
            ?? Tournament::query()->first();

        /** @var Collection<int, Category> $categories */
        $categories = $tournament instanceof Tournament
            ? Category::query()
                ->where('tournament_id', $tournament->id)
                ->withCount([
                    'teams',
                    'teams as verified_teams_count' => static fn (Builder $query): Builder => $query->where('status', TeamStatus::VERIFIED),
                ])
                ->orderBy('level')
                ->orderBy('gender')
                ->get()
            : new Collection;

        return [
            'categories' => $categories,
            'categoryUrl' => CategoryResource::getUrl('index'),
        ];
    }
}
