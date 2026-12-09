<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CompetitionDivision;
use App\Enums\EntryPath;
use App\Enums\InvitationStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TeamStatus;
use App\Models\Category;
use App\Models\Invitation;
use App\Models\Registration;
use Illuminate\Validation\ValidationException;

class SubmitLoi
{
    /**
     * Submit Letter of Intent (LOI) and lock category selection.
     *
     * @param  array<int>  $categoryIds
     * @param  array{
     *     manager_name: string,
     *     manager_phone: string,
     *     manager_email: string,
     *     notes?: string|null,
     *     principal_name?: string|null,
     *     principal_nip?: string|null,
     *     estimated_players_sd?: int|null,
     *     estimated_players_smp?: int|null,
     *     estimated_players_sma?: int|null,
     *     total_delegation?: int|null,
     * }  $managerData
     * @param  array<int, int>  $services  [service_package_id => quantity]
     * @param  array{
     *     name?: string,
     *     npsn?: string|null,
     *     address?: string|null,
     *     city?: string,
     *     regency?: string|null,
     *     regency_code?: string|null,
     *     district_code?: string|null,
     *     district?: string|null,
     *     village_code?: string|null,
     *     village?: string|null,
     *     postal_code?: string|null,
     *     province?: string,
     *     province_code?: string|null,
     *     level_flags?: array<int, string>
     * }  $schoolData
     * @param  array<int, int|null>  $categoryEstimates  [category_id => estimated_players]
     * @param  array<int, int>  $categoryTeamCounts  [category_id => team_count]
     * @param  array<int, array<int, int|null>>  $slotEstimates  [category_id => [slot_index => estimated_players]]
     */
    public function execute(
        Registration $registration,
        array $categoryIds,
        array $managerData,
        array $services = [],
        array $schoolData = [],
        array $categoryEstimates = [],
        array $categoryTeamCounts = [],
        array $slotEstimates = []
    ): Registration {
        $tournament = $registration->tournament;

        // Check LOI deadline
        if ($tournament->loi_deadline && now()->isAfter($tournament->loi_deadline)) {
            throw ValidationException::withMessages([
                'deadline' => 'Batas akhir pengajuan Letter of Intent (LOI) telah berakhir pada '.$tournament->loi_deadline->translatedFormat('d F Y H:i'),
            ]);
        }

        // Build target counts per category
        $targetCounts = [];
        if (! empty($categoryTeamCounts)) {
            foreach ($categoryTeamCounts as $rawCatId => $rawCount) {
                $catId = (int) $rawCatId;
                $count = (int) $rawCount;
                if ($catId > 0 && $count > 0) {
                    $targetCounts[$catId] = $count;
                }
            }
        } else {
            foreach ($categoryIds as $rawCatId) {
                $catId = (int) $rawCatId;
                if ($catId > 0) {
                    $targetCounts[$catId] = ($targetCounts[$catId] ?? 0) + 1;
                }
            }
        }

        if (empty($targetCounts)) {
            throw ValidationException::withMessages([
                'categories' => 'Pilih minimal satu kategori jenjang tim yang akan diikuti.',
            ]);
        }

        $categoriesById = Category::query()
            ->whereIn('id', array_keys($targetCounts))
            ->get()
            ->keyBy('id');

        foreach ($targetCounts as $catId => $count) {
            $category = $categoriesById->get($catId);
            if ($category && $category->max_teams_per_school > 0 && $count > $category->max_teams_per_school) {
                throw ValidationException::withMessages([
                    'categories' => sprintf(
                        'Maksimal %d tim per sekolah untuk kategori %s.',
                        $category->max_teams_per_school,
                        $category->display_name
                    ),
                ]);
            }
        }

        foreach ($targetCounts as $catId => $count) {
            $category = $categoriesById->get($catId);
            if (! $category || $category->max_players <= 0) {
                continue;
            }

            for ($slotIdx = 0; $slotIdx < $count; $slotIdx++) {
                $value = $slotEstimates[$catId][$slotIdx] ?? null;
                if ($value === null || $value === '') {
                    continue;
                }
                if ((int) $value > $category->max_players) {
                    throw ValidationException::withMessages([
                        'teamEstimatedPlayers' => sprintf(
                            'Perkiraan jumlah pemain untuk %s melebihi batas maksimal %d orang.',
                            $category->display_name,
                            $category->max_players
                        ),
                    ]);
                }
            }

            if ($count === 1 && ! array_key_exists(0, $slotEstimates[$catId] ?? [])) {
                $legacy = $categoryEstimates[$catId] ?? null;
                if ($legacy !== null && $legacy !== '' && (int) $legacy > $category->max_players) {
                    throw ValidationException::withMessages([
                        'teamEstimatedPlayers' => sprintf(
                            'Perkiraan jumlah pemain untuk %s melebihi batas maksimal %d orang.',
                            $category->display_name,
                            $category->max_players
                        ),
                    ]);
                }
            }
        }

        if (! empty($schoolData)) {
            $schoolUpdate = array_filter([
                'name' => $schoolData['name'] ?? null,
                'address' => $schoolData['address'] ?? null,
                'city' => $schoolData['city'] ?? null,
                'regency' => $schoolData['regency'] ?? null,
                'regency_code' => $schoolData['regency_code'] ?? null,
                'district_code' => $schoolData['district_code'] ?? null,
                'district' => $schoolData['district'] ?? null,
                'village_code' => $schoolData['village_code'] ?? null,
                'village' => $schoolData['village'] ?? null,
                'postal_code' => $schoolData['postal_code'] ?? null,
                'province' => $schoolData['province'] ?? null,
                'province_code' => $schoolData['province_code'] ?? null,
                'level_flags' => $schoolData['level_flags'] ?? null,
                'contact_name' => $managerData['manager_name'],
                'phone' => $managerData['manager_phone'],
                'email' => $managerData['manager_email'],
            ], static fn (mixed $v): bool => $v !== null);

            if (array_key_exists('npsn', $schoolData)) {
                $rawNpsn = $schoolData['npsn'];
                $schoolUpdate['npsn'] = ($rawNpsn !== null && trim((string) $rawNpsn) !== '')
                    ? trim((string) $rawNpsn)
                    : null;
            }

            $registration->school->update($schoolUpdate);
        }

        // Normalize per-slot and per-category estimates and compute level totals
        $normalizedSlotEstimates = [];
        $levelTotals = ['sd' => 0, 'smp' => 0, 'sma' => 0];
        $levelHasValue = ['sd' => false, 'smp' => false, 'sma' => false];

        foreach ($targetCounts as $catId => $count) {
            $category = $categoriesById->get($catId);
            for ($slotIdx = 0; $slotIdx < $count; $slotIdx++) {
                $hasKey = false;
                $rawVal = null;

                if (isset($slotEstimates[$catId]) && array_key_exists($slotIdx, $slotEstimates[$catId])) {
                    $hasKey = true;
                    $rawVal = $slotEstimates[$catId][$slotIdx];
                } elseif ($count === 1 && array_key_exists($catId, $categoryEstimates)) {
                    $hasKey = true;
                    $rawVal = $categoryEstimates[$catId];
                }

                if ($hasKey) {
                    $est = ($rawVal !== null && (int) $rawVal > 0) ? (int) $rawVal : null;
                    $normalizedSlotEstimates[$catId][$slotIdx] = $est;

                    if ($est !== null && $category) {
                        $lvlKey = $category->level->value;
                        $levelTotals[$lvlKey] += $est;
                        $levelHasValue[$lvlKey] = true;
                    }
                }
            }
        }

        $estSd = $levelHasValue['sd'] ? $levelTotals['sd'] : ($managerData['estimated_players_sd'] ?? $registration->estimated_players_sd);
        $estSmp = $levelHasValue['smp'] ? $levelTotals['smp'] : ($managerData['estimated_players_smp'] ?? $registration->estimated_players_smp);
        $estSma = $levelHasValue['sma'] ? $levelTotals['sma'] : ($managerData['estimated_players_sma'] ?? $registration->estimated_players_sma);

        // Update registration & LOI data
        $registration->update([
            'manager_name' => $managerData['manager_name'],
            'manager_phone' => $managerData['manager_phone'],
            'manager_email' => $managerData['manager_email'],
            'principal_name' => $managerData['principal_name'] ?? $registration->principal_name,
            'principal_nip' => $managerData['principal_nip'] ?? $registration->principal_nip,
            'estimated_players_sd' => $estSd,
            'estimated_players_smp' => $estSmp,
            'estimated_players_sma' => $estSma,
            'total_delegation' => $managerData['total_delegation'] ?? $registration->total_delegation,
            'notes' => $managerData['notes'] ?? null,
            'status' => RegistrationStatus::LOI_SUBMITTED,
            'loi_submitted_at' => $registration->loi_submitted_at ?? now(),
        ]);

        // Sync teams per category (supporting multiple teams per category)
        $existingTeamsByCat = $registration->teams()->orderBy('id')->get()->groupBy('category_id');
        $invitation = $registration->invitation;

        foreach ($targetCounts as $catId => $targetCount) {
            $category = $categoriesById->get($catId);
            if (! $category) {
                continue;
            }

            $existing = $existingTeamsByCat->get($catId, collect())->values();

            for ($slotIdx = 0; $slotIdx < $targetCount; $slotIdx++) {
                $teamLabel = $targetCount > 1 ? 'Tim '.chr(65 + $slotIdx) : null;
                $hasEstimateKey = isset($normalizedSlotEstimates[$catId]) && array_key_exists($slotIdx, $normalizedSlotEstimates[$catId]);
                $estimateVal = $normalizedSlotEstimates[$catId][$slotIdx] ?? null;

                $existingTeam = $existing->get($slotIdx);
                if ($existingTeam) {
                    // Preserve existing competition_division so admin manual overrides are not overwritten
                    $updateData = ['team_label' => $teamLabel];
                    if ($hasEstimateKey) {
                        $updateData['estimated_players'] = $estimateVal;
                    }
                    $existingTeam->update($updateData);
                } else {
                    $division = $this->resolveInitialDivision($registration, $invitation, $category->id, $slotIdx);

                    $registration->teams()->create([
                        'category_id' => $category->id,
                        'team_label' => $teamLabel,
                        'competition_division' => $division,
                        'estimated_players' => $estimateVal,
                        'status' => TeamStatus::DRAFT,
                    ]);
                }
            }

            if ($existing->count() > $targetCount) {
                foreach ($existing->slice($targetCount) as $excessTeam) {
                    if ($excessTeam->status !== TeamStatus::DRAFT) {
                        throw ValidationException::withMessages([
                            'categories' => sprintf(
                                'Tim %s tidak dapat dikurangi karena sudah berstatus %s.',
                                $excessTeam->display_name,
                                $excessTeam->status->label()
                            ),
                        ]);
                    }
                    $excessTeam->delete();
                }
            }
        }

        // Remove unselected category teams if still in draft
        $registration->teams()
            ->where('status', TeamStatus::DRAFT)
            ->whereNotIn('category_id', array_keys($targetCounts))
            ->delete();

        // Sync services
        $registration->services()->delete();
        foreach ($services as $servicePackageId => $qty) {
            $qty = (int) $qty;
            if ($qty > 0) {
                $registration->services()->create([
                    'service_package_id' => $servicePackageId,
                    'quantity' => $qty,
                ]);
            }
        }

        return $registration->fresh(['teams.category', 'services.servicePackage']);
    }

    /**
     * Resolve initial competition division for a newly created team based on invitation eligibility.
     */
    private function resolveInitialDivision(
        Registration $registration,
        ?Invitation $invitation,
        int $categoryId,
        int $slotIdx
    ): CompetitionDivision {
        if ($registration->entry_path !== EntryPath::INVITED || $invitation === null) {
            return CompetitionDivision::OPEN;
        }

        if ($invitation->status === InvitationStatus::DECLINED) {
            return CompetitionDivision::OPEN;
        }

        $invitedCats = $invitation->invited_category_ids;
        $isCategoryInvited = ($invitedCats === null || $invitedCats === [])
            ? true
            : in_array($categoryId, array_map('intval', $invitedCats), true);

        $isSlotInvited = $slotIdx === 0 || (bool) $invitation->second_team_invited;

        return ($isCategoryInvited && $isSlotInvited)
            ? CompetitionDivision::INVITED
            : CompetitionDivision::OPEN;
    }
}
