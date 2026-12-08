<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Enums\EducationLevel;
use App\Enums\TournamentStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Tournament;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $tournament = Tournament::query()
            ->where('status', TournamentStatus::PUBLISHED)
            ->with(['categories' => fn ($q) => $q->withCount('teams')->orderBy('level')->orderBy('gender')])
            ->first()
            ?? Tournament::query()
                ->with(['categories' => fn ($q) => $q->withCount('teams')->orderBy('level')->orderBy('gender')])
                ->first();

        /** @var Collection<int, Category> $categories */
        $categories = $tournament instanceof Tournament
            ? $tournament->categories
            : new Collection;

        $categoriesByLevel = $categories->groupBy(
            static fn (Category $cat): string => $cat->level->value
        );

        $levels = [];
        foreach (EducationLevel::cases() as $level) {
            $items = $categoriesByLevel->get($level->value, new Collection);
            if ($items->isNotEmpty() || $categories->isEmpty()) {
                $levels[] = [
                    'key' => $level->value,
                    'label' => $level->label(),
                    'categories' => $items,
                ];
            }
        }

        return view('public.home', [
            'tournament' => $tournament,
            'levels' => $levels,
        ]);
    }
}
