<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\ServicePackage;
use App\Models\Tournament;
use App\Models\User;
use App\Services\PricingService;
use BackedEnum;
use Filament\Facades\Filament;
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

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasRole(UserRole::SUPER_ADMIN->value);
    }

    public ?int $tournament_id = null;

    /**
     * @var array<int, int>
     */
    public array $team_counts = [];

    /**
     * @var array<int, int>
     */
    public array $package_counts = [];

    /**
     * @var array{
     *     items: list<array{category_id: int, category_name: string, unit_price: int, count: int, subtotal: int}>,
     *     subtotal: int,
     *     total_teams: int,
     *     discounts: list<array{name: string, description: string, amount: int}>,
     *     discount_total: int,
     *     final_total: int,
     *     package_items: list<array{package_id: int, name: string, unit: string, unit_price: int, count: int, subtotal: int}>,
     *     package_total: int,
     *     grand_total: int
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

        $packages = ServicePackage::query()
            ->where('tournament_id', $this->tournament_id)
            ->where('is_active', true)
            ->get();
        foreach ($packages as $pkg) {
            if (! isset($this->package_counts[$pkg->id])) {
                $this->package_counts[$pkg->id] = 0;
            }
        }

        $this->runSimulation();
    }

    public function updatedTournamentId(): void
    {
        $this->team_counts = [];
        $this->package_counts = [];
        $this->initCategories();
    }

    public function updatedTeamCounts(): void
    {
        $this->runSimulation();
    }

    public function updatedPackageCounts(): void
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

    public function incrementPackageCount(int $packageId): void
    {
        $current = max(0, (int) ($this->package_counts[$packageId] ?? 0));
        $this->package_counts[$packageId] = min(100, $current + 1);
        $this->runSimulation();
    }

    public function decrementPackageCount(int $packageId): void
    {
        $current = max(0, (int) ($this->package_counts[$packageId] ?? 0));
        $this->package_counts[$packageId] = max(0, $current - 1);
        $this->runSimulation();
    }

    public function runSimulation(): void
    {
        if (! $this->tournament_id) {
            $this->simulationResult = null;

            return;
        }

        $pricingService = app(PricingService::class);
        $teamResult = $pricingService->calculate($this->tournament_id, $this->team_counts);

        $packageItems = [];
        $packageTotal = 0;

        $activePackages = ServicePackage::query()
            ->where('tournament_id', $this->tournament_id)
            ->where('is_active', true)
            ->get();

        foreach ($activePackages as $pkg) {
            $count = max(0, (int) ($this->package_counts[$pkg->id] ?? 0));
            if ($count > 0) {
                $subtotal = $pkg->unit_price * $count;
                $packageTotal += $subtotal;
                $packageItems[] = [
                    'package_id' => $pkg->id,
                    'name' => $pkg->name,
                    'unit' => $pkg->unit,
                    'unit_price' => $pkg->unit_price,
                    'count' => $count,
                    'subtotal' => $subtotal,
                ];
            }
        }

        $this->simulationResult = array_merge($teamResult, [
            'package_items' => $packageItems,
            'package_total' => $packageTotal,
            'grand_total' => $teamResult['final_total'] + $packageTotal,
        ]);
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
