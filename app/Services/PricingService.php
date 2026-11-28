<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DiscountAppliesTo;
use App\Enums\DiscountStatus;
use App\Enums\DiscountType;
use App\Models\Category;
use App\Models\DiscountRule;

class PricingService
{
    /**
     * Calculate registration invoice projection.
     *
     * @param  array<int, int>  $categoryCounts  [category_id => team_count]
     * @return array{
     *     items: list<array{category_id: int, category_name: string, unit_price: int, count: int, subtotal: int}>,
     *     subtotal: int,
     *     total_teams: int,
     *     discounts: list<array{name: string, description: string, amount: int}>,
     *     discount_total: int,
     *     final_total: int
     * }
     */
    public function calculate(int $tournamentId, array $categoryCounts): array
    {
        $categories = Category::query()
            ->where('tournament_id', $tournamentId)
            ->whereIn('id', array_keys($categoryCounts))
            ->get()
            ->keyBy('id');

        $items = [];
        $subtotal = 0;
        $totalTeams = 0;
        /** @var list<int> $individualFees */
        $individualFees = [];

        foreach ($categoryCounts as $categoryId => $count) {
            $count = (int) $count;
            if ($count <= 0 || ! isset($categories[$categoryId])) {
                continue;
            }

            /** @var Category $category */
            $category = $categories[$categoryId];
            $itemSubtotal = $category->fee * $count;
            $subtotal += $itemSubtotal;
            $totalTeams += $count;

            for ($i = 0; $i < $count; $i++) {
                $individualFees[] = $category->fee;
            }

            $items[] = [
                'category_id' => $category->id,
                'category_name' => $category->getDisplayNameAttribute(),
                'unit_price' => $category->fee,
                'count' => $count,
                'subtotal' => $itemSubtotal,
            ];
        }

        // Fetch active discount rules ordered by priority descending
        $discountRules = DiscountRule::query()
            ->where('tournament_id', $tournamentId)
            ->where('status', DiscountStatus::ACTIVE)
            ->orderByDesc('priority')
            ->get();

        $discounts = [];
        $discountTotal = 0;

        foreach ($discountRules as $rule) {
            if ($totalTeams < $rule->min_teams) {
                continue;
            }

            $ruleDiscountAmount = 0;

            if ($rule->applies_to === DiscountAppliesTo::SECOND_TEAM_ONWARD) {
                // Apply discount to the 2nd team onward (teams from index 1..totalTeams-1)
                $applicableFees = array_slice($individualFees, 1);
                $applicableSum = array_sum($applicableFees);

                if ($rule->type === DiscountType::PERCENT) {
                    $ruleDiscountAmount = (int) round(($applicableSum * $rule->value) / 100);
                } else {
                    $ruleDiscountAmount = (int) ($rule->value * count($applicableFees));
                }
            } else {
                // Applies to all teams
                if ($rule->type === DiscountType::PERCENT) {
                    $ruleDiscountAmount = (int) round(($subtotal * $rule->value) / 100);
                } else {
                    $ruleDiscountAmount = (int) ($rule->value * $totalTeams);
                }
            }

            $ruleDiscountAmount = min($ruleDiscountAmount, $subtotal - $discountTotal);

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

        $finalTotal = max(0, $subtotal - $discountTotal);

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'total_teams' => $totalTeams,
            'discounts' => $discounts,
            'discount_total' => $discountTotal,
            'final_total' => $finalTotal,
        ];
    }
}
