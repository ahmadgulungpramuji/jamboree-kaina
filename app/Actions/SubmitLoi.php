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
     * @param  array{manager_name: string, manager_phone: string, manager_email: string, notes?: string|null}  $managerData
     * @param  array<int, int>  $services  [service_package_id => quantity]
     */
    public function execute(
        Registration $registration,
        array $categoryIds,
        array $managerData,
        array $services = []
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

        // Update manager contact information
        $registration->update([
            'manager_name' => $managerData['manager_name'],
            'manager_phone' => $managerData['manager_phone'],
            'manager_email' => $managerData['manager_email'],
            'notes' => $managerData['notes'] ?? null,
            'status' => RegistrationStatus::LOI_SUBMITTED,
            'loi_submitted_at' => now(),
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
