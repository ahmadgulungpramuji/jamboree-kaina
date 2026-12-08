<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DiscountAppliesTo;
use App\Enums\DiscountStatus;
use App\Enums\DiscountType;
use App\Models\Category;
use App\Models\DiscountRule;
use App\Models\Tournament;

class PricingService
{
    /**
     * Calculate registration invoice projection, separating open and invited teams.
     *
     * @param  array<int, int>  $openCategoryCounts  [category_id => team_count]
     * @param  array<int, int>  $invitedCategoryCounts  [category_id => team_count]
     * @return array{
     *     items: list<array{category_id: int, category_name: string, unit_price: int, count: int, subtotal: int}>,
     *     deposit_items: list<array{category_id: int, category_name: string, unit_price: int, count: int, subtotal: int}>,
     *     deposit_total: int,
     *     subtotal: int,
     *     total_teams: int,
     *     discounts: list<array{name: string, description: string, amount: int}>,
     *     discount_total: int,
     *     final_total: int
     * }
     */
    public function calculate(
        int $tournamentId,
        array $openCategoryCounts,
        array $invitedCategoryCounts = []
    ): array {
        $tournament = Tournament::query()->find($tournamentId);
        $invitedRegistrationFree = $tournament ? (bool) $tournament->invited_registration_free : true;
        $invitedDepositAmount = $tournament ? (int) $tournament->invited_deposit_amount : 500000;

        $allCategoryIds = array_values(array_unique(array_merge(
            array_keys($openCategoryCounts),
            array_keys($invitedCategoryCounts)
        )));

        $categories = Category::query()
            ->where('tournament_id', $tournamentId)
            ->whereIn('id', $allCategoryIds)
            ->get()
            ->keyBy('id');

        $items = [];
        $depositItems = [];
        $openSubtotal = 0;
        $invitedRegistrationSubtotal = 0;
        $depositTotal = 0;
        $openTeamsCount = 0;
        $invitedTeamsCount = 0;
        /** @var list<int> $individualOpenFees */
        $individualOpenFees = [];

        foreach ($openCategoryCounts as $categoryId => $count) {
            $count = (int) $count;
            if ($count <= 0 || ! isset($categories[$categoryId])) {
                continue;
            }

            /** @var Category $category */
            $category = $categories[$categoryId];
            $itemSubtotal = $category->fee * $count;
            $openSubtotal += $itemSubtotal;
            $openTeamsCount += $count;

            for ($i = 0; $i < $count; $i++) {
                $individualOpenFees[] = $category->fee;
            }

            $items[] = [
                'category_id' => $category->id,
                'category_name' => $category->getDisplayNameAttribute(),
                'unit_price' => $category->fee,
                'count' => $count,
                'subtotal' => $itemSubtotal,
            ];
        }

        foreach ($invitedCategoryCounts as $categoryId => $count) {
            $count = (int) $count;
            if ($count <= 0 || ! isset($categories[$categoryId])) {
                continue;
            }

            /** @var Category $category */
            $category = $categories[$categoryId];
            $invitedTeamsCount += $count;

            $regUnitPrice = $invitedRegistrationFree ? 0 : $category->fee;
            $regSubtotal = $regUnitPrice * $count;
            $invitedRegistrationSubtotal += $regSubtotal;

            $items[] = [
                'category_id' => $category->id,
                'category_name' => $category->getDisplayNameAttribute(),
                'unit_price' => $regUnitPrice,
                'count' => $count,
                'subtotal' => $regSubtotal,
            ];

            if ($invitedDepositAmount > 0) {
                $depSubtotal = $invitedDepositAmount * $count;
                $depositTotal += $depSubtotal;

                $depositItems[] = [
                    'category_id' => $category->id,
                    'category_name' => $category->getDisplayNameAttribute(),
                    'unit_price' => $invitedDepositAmount,
                    'count' => $count,
                    'subtotal' => $depSubtotal,
                ];
            }
        }

        // Fetch active discount rules ordered by priority descending (applied to open teams only)
        $discountRules = DiscountRule::query()
            ->where('tournament_id', $tournamentId)
            ->where('status', DiscountStatus::ACTIVE)
            ->orderByDesc('priority')
            ->get();

        $discounts = [];
        $discountTotal = 0;

        foreach ($discountRules as $rule) {
            if ($openTeamsCount < $rule->min_teams) {
                continue;
            }

            $ruleDiscountAmount = 0;

            if ($rule->applies_to === DiscountAppliesTo::SECOND_TEAM_ONWARD) {
                $applicableFees = array_slice($individualOpenFees, 1);
                $applicableSum = array_sum($applicableFees);

                if ($rule->type === DiscountType::PERCENT) {
                    $ruleDiscountAmount = (int) round(($applicableSum * $rule->value) / 100);
                } else {
                    $ruleDiscountAmount = (int) ($rule->value * count($applicableFees));
                }
            } else {
                if ($rule->type === DiscountType::PERCENT) {
                    $ruleDiscountAmount = (int) round(($openSubtotal * $rule->value) / 100);
                } else {
                    $ruleDiscountAmount = (int) ($rule->value * $openTeamsCount);
                }
            }

            $ruleDiscountAmount = min($ruleDiscountAmount, $openSubtotal - $discountTotal);

            if ($ruleDiscountAmount > 0) {
                $discounts[] = [
                    'name' => $rule->name,
                    'description' => sprintf(
                        '%s (%s)',
                        $rule->type === DiscountType::PERCENT ? "{$rule->value}%" : 'Rp '.number_format((float) $rule->value, 0, ',', '.'),
                        $rule->applies_to->label()
                    ),
                    'amount' => $ruleDiscountAmount,
                ];

                $discountTotal += $ruleDiscountAmount;

                if (! $rule->stackable) {
                    break;
                }
            }
        }

        $subtotal = $openSubtotal + $invitedRegistrationSubtotal + $depositTotal;
        $finalTotal = max(0, $subtotal - $discountTotal);

        return [
            'items' => $items,
            'deposit_items' => $depositItems,
            'deposit_total' => $depositTotal,
            'subtotal' => $subtotal,
            'total_teams' => $openTeamsCount + $invitedTeamsCount,
            'discounts' => $discounts,
            'discount_total' => $discountTotal,
            'final_total' => $finalTotal,
        ];
    }
}
