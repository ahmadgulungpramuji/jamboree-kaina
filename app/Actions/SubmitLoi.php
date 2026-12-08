<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\RegistrationStatus;
use App\Enums\TeamStatus;
use App\Models\Category;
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
     * @param  array{name?: string, address?: string|null, city?: string, province?: string, level_flags?: array<int, string>}  $schoolData
     */
    public function execute(
        Registration $registration,
        array $categoryIds,
        array $managerData,
        array $services = [],
        array $schoolData = []
    ): Registration {
        $tournament = $registration->tournament;

        // Check LOI deadline
        if ($tournament->loi_deadline && now()->isAfter($tournament->loi_deadline)) {
            throw ValidationException::withMessages([
                'deadline' => 'Batas akhir pengajuan Letter of Intent (LOI) telah berakhir pada '.$tournament->loi_deadline->translatedFormat('d F Y H:i'),
            ]);
        }

        if (empty($categoryIds)) {
            throw ValidationException::withMessages([
                'categories' => 'Pilih minimal satu kategori jenjang tim yang akan diikuti.',
            ]);
        }

        if (! empty($schoolData)) {
            $schoolUpdate = array_filter([
                'name' => $schoolData['name'] ?? null,
                'address' => $schoolData['address'] ?? null,
                'city' => $schoolData['city'] ?? null,
                'province' => $schoolData['province'] ?? null,
                'level_flags' => $schoolData['level_flags'] ?? null,
                'contact_name' => $managerData['manager_name'],
                'phone' => $managerData['manager_phone'],
                'email' => $managerData['manager_email'],
            ], static fn (mixed $v): bool => $v !== null);

            $registration->school->update($schoolUpdate);
        }

        // Update registration & LOI data
        $registration->update([
            'manager_name' => $managerData['manager_name'],
            'manager_phone' => $managerData['manager_phone'],
            'manager_email' => $managerData['manager_email'],
            'principal_name' => $managerData['principal_name'] ?? $registration->principal_name,
            'principal_nip' => $managerData['principal_nip'] ?? $registration->principal_nip,
            'estimated_players_sd' => $managerData['estimated_players_sd'] ?? $registration->estimated_players_sd,
            'estimated_players_smp' => $managerData['estimated_players_smp'] ?? $registration->estimated_players_smp,
            'estimated_players_sma' => $managerData['estimated_players_sma'] ?? $registration->estimated_players_sma,
            'total_delegation' => $managerData['total_delegation'] ?? $registration->total_delegation,
            'notes' => $managerData['notes'] ?? null,
            'status' => RegistrationStatus::LOI_SUBMITTED,
            'loi_submitted_at' => $registration->loi_submitted_at ?? now(),
        ]);

        // Sync teams
        $existingTeamCategoryIds = $registration->teams()->pluck('category_id')->toArray();

        foreach ($categoryIds as $catId) {
            $catId = (int) $catId;
            if (! in_array($catId, $existingTeamCategoryIds, true)) {
                $category = Category::query()->find($catId);
                if ($category) {
                    $registration->teams()->create([
                        'category_id' => $category->id,
                        'status' => TeamStatus::DRAFT,
                    ]);
                }
            }
        }

        // Remove unselected teams if still in draft
        $registration->teams()
            ->where('status', TeamStatus::DRAFT)
            ->whereNotIn('category_id', $categoryIds)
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
}
