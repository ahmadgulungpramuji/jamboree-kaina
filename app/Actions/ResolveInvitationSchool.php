<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\School;
use App\Services\PublicSchoolRegionService;
use Throwable;

/**
 * Resolves the school chosen in the admin invitation form.
 *
 * Search mirrors the registrant LOI lookup: schools come from the
 * Kemendikbud directory API (sekolah.devapi.id) merged with the local
 * schools table. API-only results carry an `npsn:{npsn}` token as their
 * select value and are materialised into a local School record only
 * when the invitation is actually saved.
 */
class ResolveInvitationSchool
{
    public function __construct(
        protected PublicSchoolRegionService $schoolApi,
    ) {}

    /**
     * Search local schools and the Kemendikbud API for the invitation form.
     *
     * @return array<string, string> option value => label
     */
    public function search(string $query, ?string $jenis = null): array
    {
        $trimmed = trim($query);

        if (mb_strlen($trimmed) < 3) {
            return [];
        }

        $normalizedJenis = $this->normalizeJenis($jenis);
        $isNpsnQuery = preg_match('/^\d{8}$/', $trimmed) === 1;

        $results = [];
        $seenNpsn = [];
        $seenNames = [];

        $localSchools = School::query()
            ->when(
                $isNpsnQuery,
                fn ($builder) => $builder->where('npsn', $trimmed),
                fn ($builder) => $builder->where(function ($inner) use ($trimmed): void {
                    $inner->where('name', 'like', '%'.$trimmed.'%')
                        ->orWhere('npsn', 'like', '%'.$trimmed.'%');
                })
            )
            ->when(
                $normalizedJenis !== null,
                fn ($builder) => $builder->whereJsonContains('level_flags', mb_strtolower($normalizedJenis))
            )
            ->orderBy('name')
            ->limit(25)
            ->get();

        foreach ($localSchools as $school) {
            $results[(string) $school->id] = $this->formatLocalLabel($school);
            $seenNames[mb_strtolower($school->name)] = true;

            if (! blank($school->npsn)) {
                $seenNpsn[(string) $school->npsn] = true;
            }
        }

        try {
            $apiSchools = $this->schoolApi->searchSchools($trimmed, $normalizedJenis);
        } catch (Throwable) {
            $apiSchools = [];
        }

        foreach ($apiSchools as $apiSchool) {
            $npsn = $apiSchool['npsn'];

            if ($npsn === '' || isset($seenNpsn[$npsn])) {
                continue;
            }

            $name = $apiSchool['name'];

            if (isset($seenNames[mb_strtolower($name)])) {
                continue;
            }

            $existing = School::query()->where('npsn', $npsn)->first();

            if ($existing !== null) {
                $results[(string) $existing->id] = $this->formatLocalLabel($existing);
                $seenNpsn[$npsn] = true;
                $seenNames[mb_strtolower($existing->name)] = true;

                continue;
            }

            $results['npsn:'.$npsn] = $this->formatApiLabel($apiSchool);
            $seenNpsn[$npsn] = true;
            $seenNames[mb_strtolower($name)] = true;
        }

        return $results;
    }

    /**
     * Resolve a form value (local school id or `npsn:` token) to a School,
     * creating the local record from API detail when needed.
     */
    public function resolve(string|int|null $value): ?School
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $stringValue = trim((string) $value);

        if (ctype_digit($stringValue)) {
            return School::query()->find((int) $stringValue);
        }

        $npsn = str_starts_with($stringValue, 'npsn:')
            ? trim(substr($stringValue, strlen('npsn:')))
            : $stringValue;

        if (preg_match('/^\d{8}$/', $npsn) !== 1) {
            return null;
        }

        $existing = School::query()->where('npsn', $npsn)->first();

        if ($existing !== null) {
            return $existing;
        }

        $detail = $this->findApiDetail($npsn);

        if ($detail === null) {
            return null;
        }

        return $this->firstOrCreateFromApi($detail);
    }

    public function optionLabel(string|int|null $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $stringValue = trim((string) $value);

        if (ctype_digit($stringValue)) {
            $school = School::query()->find((int) $stringValue);

            return $school === null ? null : $this->formatLocalLabel($school);
        }

        $npsn = str_starts_with($stringValue, 'npsn:')
            ? trim(substr($stringValue, strlen('npsn:')))
            : $stringValue;

        $existing = School::query()->where('npsn', $npsn)->first();

        if ($existing !== null) {
            return $this->formatLocalLabel($existing);
        }

        $detail = $this->findApiDetail($npsn);

        return $detail === null ? null : $this->formatApiLabel($detail);
    }

    /**
     * @param  array<int, string|int>  $values
     * @return array<string, string>
     */
    public function optionLabels(array $values): array
    {
        $labels = [];

        foreach ($values as $value) {
            $labels[(string) $value] = $this->optionLabel($value) ?? (string) $value;
        }

        return $labels;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findApiDetail(string $npsn): ?array
    {
        try {
            $results = $this->schoolApi->searchSchools($npsn);
        } catch (Throwable) {
            return null;
        }

        foreach ($results as $result) {
            if ($result['npsn'] === $npsn) {
                return $result;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $detail
     */
    private function firstOrCreateFromApi(array $detail): School
    {
        $npsn = (string) ($detail['npsn'] ?? '');
        $name = (string) ($detail['name'] ?? '');
        $city = $this->detailCity($detail);

        if ($npsn !== '') {
            $existing = School::query()->where('npsn', $npsn)->first();

            if ($existing !== null) {
                return $existing;
            }
        }

        $existingByName = School::query()
            ->where('name', $name)
            ->where('city', $city)
            ->first();

        if ($existingByName !== null) {
            return $existingByName;
        }

        $provinceName = filled($detail['province_name'] ?? null)
            ? (string) $detail['province_name']
            : 'Jawa Barat';

        return School::query()->create([
            'name' => $name,
            'npsn' => $npsn !== '' ? $npsn : null,
            'address' => filled($detail['address'] ?? null) ? (string) $detail['address'] : null,
            'level_flags' => $this->detailLevelFlags((string) ($detail['jenis'] ?? '')),
            'city' => $city,
            'regency' => filled($detail['regency_name'] ?? null) ? (string) $detail['regency_name'] : null,
            'regency_code' => $detail['regency_id'] ?? null,
            'district_code' => $detail['district_id'] ?? null,
            'district' => filled($detail['district_name'] ?? null) ? (string) $detail['district_name'] : null,
            'province' => $provinceName,
            'province_code' => $detail['province_id'] ?? null,
            'region_group' => $this->detailRegionGroup($detail),
        ]);
    }

    private function formatLocalLabel(School $school): string
    {
        $place = filled($school->regency) ? $school->regency : $school->city;
        $npsnPart = filled($school->npsn) ? ' (NPSN '.$school->npsn.')' : '';

        return $school->name.' — '.$place.$npsnPart;
    }

    /**
     * @param  array<string, mixed>  $detail
     */
    private function formatApiLabel(array $detail): string
    {
        $place = filled($detail['regency_name'] ?? null)
            ? (string) $detail['regency_name']
            : (filled($detail['district_name'] ?? null) ? (string) $detail['district_name'] : '');

        return trim((string) ($detail['name'] ?? '').
            ($place !== '' ? ' — '.$place : '').
            ' (NPSN '.((string) ($detail['npsn'] ?? '')).', Kemendikbud)');
    }

    /**
     * @param  array<string, mixed>  $detail
     */
    private function detailCity(array $detail): string
    {
        if (filled($detail['regency_name'] ?? null)) {
            return (string) $detail['regency_name'];
        }

        if (filled($detail['province_name'] ?? null)) {
            return (string) $detail['province_name'];
        }

        return '-';
    }

    /**
     * @return list<string>|null
     */
    private function detailLevelFlags(string $jenis): ?array
    {
        $normalized = mb_strtolower(trim($jenis));

        return in_array($normalized, ['sd', 'smp', 'sma', 'smk', 'mi', 'mts', 'ma', 'slb'], true)
            ? [$normalized]
            : null;
    }

    /**
     * @param  array<string, mixed>  $detail
     */
    private function detailRegionGroup(array $detail): string
    {
        $province = mb_strtolower((string) ($detail['province_name'] ?? ''));
        $regency = mb_strtolower((string) ($detail['regency_name'] ?? ''));

        if (str_contains($province, 'yogyakarta')) {
            return 'DI Yogyakarta';
        }

        if (str_contains($regency, 'purwakarta')) {
            return 'Purwakarta';
        }

        if (str_contains($regency, 'malang')) {
            return 'Malang Raya';
        }

        if (
            str_contains($province, 'jawa barat')
            && (str_contains($regency, 'cirebon')
                || str_contains($regency, 'indramayu')
                || str_contains($regency, 'majalengka')
                || str_contains($regency, 'kuningan'))
        ) {
            return 'Wilayah III Cirebon';
        }

        if (filled($detail['province_name'] ?? null)) {
            return (string) $detail['province_name'];
        }

        return 'Umum';
    }

    private function normalizeJenis(?string $jenis): ?string
    {
        if ($jenis === null || trim($jenis) === '') {
            return null;
        }

        $upper = mb_strtoupper(trim($jenis));

        return in_array($upper, ['SD', 'SMP', 'SMA', 'SMK', 'SLB', 'MI', 'MTS', 'MA'], true) ? $upper : null;
    }
}
