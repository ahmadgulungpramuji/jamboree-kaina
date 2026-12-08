<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Category;
use App\Models\Tournament;
use App\Services\PricingService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

class BillSimulation extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calculator';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Simulasi Tagihan';

    protected static ?string $title = 'Simulasi Tagihan & Diskon Pendaftaran';

    protected string $view = 'filament.pages.bill-simulation';

    protected static ?int $navigationSort = 4;

    public ?int $tournament_id = null;

    /**
     * @var array<int, int>
     */
    public array $team_counts = [];

    /**
     * @var array{
     *     items: list<array{category_id: int, category_name: string, unit_price: int, count: int, subtotal: int}>,
     *     subtotal: int,
     *     total_teams: int,
     *     discounts: list<array{name: string, description: string, amount: int}>,
     *     discount_total: int,
     *     final_total: int
     * }|null
     */
    public ?array $simulationResult = null;

    public function mount(): void
    {
        $defaultTournament = Tournament::query()->first();
        if ($defaultTournament) {
            $this->tournament_id = $defaultTournament->id;
            $this->initCategories();
        }
    }

    public function initCategories(): void
    {
        if (! $this->tournament_id) {
            return;
        }

        $categories = Category::query()->where('tournament_id', $this->tournament_id)->get();
        foreach ($categories as $cat) {
            if (! isset($this->team_counts[$cat->id])) {
                $this->team_counts[$cat->id] = 0;
            }
        }

        $this->runSimulation();
    }

    public function updatedTournamentId(): void
    {
        $this->team_counts = [];
        $this->initCategories();
    }

    public function updatedTeamCounts(): void
    {
        $this->runSimulation();
    }

    public function incrementTeamCount(int $categoryId): void
    {
        $current = max(0, (int) ($this->team_counts[$categoryId] ?? 0));
        $this->team_counts[$categoryId] = min(5, $current + 1);
        $this->runSimulation();
    }

    public function decrementTeamCount(int $categoryId): void
    {
        $current = max(0, (int) ($this->team_counts[$categoryId] ?? 0));
        $this->team_counts[$categoryId] = max(0, $current - 1);
        $this->runSimulation();
    }

    public function runSimulation(): void
    {
        if (! $this->tournament_id) {
            $this->simulationResult = null;

            return;
        }

        $pricingService = app(PricingService::class);
        $this->simulationResult = $pricingService->calculate($this->tournament_id, $this->team_counts);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Pilih Turnamen')
                    ->schema([
                        Select::make('tournament_id')
                            ->label('Turnamen Acuan')
                            ->options(Tournament::query()->pluck('name', 'id'))
                            ->live()
                            ->required(),
                    ]),
            ]);
    }
}
