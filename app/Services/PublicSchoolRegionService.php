<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PublicSchoolRegionService
{
    private const SEKOLAH_BASE_URL = 'https://sekolah.devapi.id';

    private const WILAYAH_BASE_URL = 'https://wilayah.id/api';

    private const REGION_CACHE_TTL_SECONDS = 604800; // 7 days

    private const SCHOOL_CACHE_TTL_SECONDS = 86400; // 24 hours

    private const HTTP_TIMEOUT_SECONDS = 10;

    /**
     * Search schools from sekolah.devapi.id by name or 8-digit NPSN, with optional jenjang filter (SD/SMP/SMA).
     *
     * @return list<array{
     *     npsn: string,
     *     name: string,
     *     jenis: string,
     *     status: string,
     *     address: ?string,
     *     province_id: ?string,
     *     regency_id: ?string,
     *     district_id: ?string,
     *     province_name: ?string,
     *     regency_name: ?string,
     *     district_name: ?string,
     *     village_name: ?string,
     * }>
     */
    public function searchSchools(string $query, ?string $jenis = null): array
    {
        $trimmed = trim($query);
        $normalizedJenis = $this->normalizeJenis($jenis);

        if (mb_strlen($trimmed) < 3) {
            return [];
        }

        $cacheKey = 'public:sekolah:search:'.md5(mb_strtolower($trimmed).'|'.($normalizedJenis ?? 'ALL'));

        /** @var list<array{npsn: string, name: string, jenis: string, status: string, address: ?string, province_id: ?string, regency_id: ?string, district_id: ?string, province_name: ?string, regency_name: ?string, district_name: ?string, village_name: ?string}> */
        return Cache::remember($cacheKey, self::SCHOOL_CACHE_TTL_SECONDS, function () use ($trimmed, $normalizedJenis): array {
            $params = ['limit' => 25];

            if (preg_match('/^\d{8}$/', $trimmed) === 1) {
                $params['npsn'] = $trimmed;
            } else {
                $params['nama'] = $trimmed;
            }

            if ($normalizedJenis !== null) {
                $params['bentuk_pendidikan'] = $normalizedJenis;
            }

            $payload = $this->fetchJson(self::SEKOLAH_BASE_URL.'/sekolah', $params);
            $items = $payload['data'] ?? [];
            if (! is_array($items)) {
                return [];
            }

            $results = [];
            foreach ($items as $item) {
                if (! is_array($item) || empty($item['npsn']) || empty($item['nama'])) {
                    continue;
                }

                $alamat = is_array($item['alamat'] ?? null) ? $item['alamat'] : [];
                $rawKodeWilayah = isset($alamat['kode_wilayah']) ? preg_replace('/\D/', '', (string) $alamat['kode_wilayah']) : '';
                $rawKodeWilayah = is_string($rawKodeWilayah) ? $rawKodeWilayah : '';

                $provinceId = strlen($rawKodeWilayah) >= 2
                    ? substr($rawKodeWilayah, 0, 2)
                    : (isset($alamat['kode_provinsi']) ? str_pad((string) $alamat['kode_provinsi'], 2, '0', STR_PAD_LEFT) : null);

                $regencyId = strlen($rawKodeWilayah) >= 4
                    ? substr($rawKodeWilayah, 0, 2).'.'.substr($rawKodeWilayah, 2, 2)
                    : null;

                $districtId = strlen($rawKodeWilayah) >= 6
                    ? substr($rawKodeWilayah, 0, 2).'.'.substr($rawKodeWilayah, 2, 2).'.'.substr($rawKodeWilayah, 4, 2)
                    : null;

                $results[] = [
                    'npsn' => (string) $item['npsn'],
                    'name' => (string) $item['nama'],
                    'jenis' => (string) ($item['bentukPendidikan'] ?? ''),
                    'status' => $this->formatTitle($item['statusSatuanPendidikan'] ?? null) ?? '',
                    'address' => isset($alamat['jalan']) && trim((string) $alamat['jalan']) !== ''
                        ? trim((string) $alamat['jalan'])
                        : null,
                    'province_id' => $provinceId,
                    'regency_id' => $regencyId,
                    'district_id' => $districtId,
                    'province_name' => $this->formatTitle($alamat['nama_provinsi'] ?? null),
                    'regency_name' => $this->formatRegencyTitle($alamat['nama_kabupaten'] ?? null),
                    'district_name' => $this->formatTitle($alamat['nama_kecamatan'] ?? null),
                    'village_name' => $this->formatTitle($alamat['nama_desa'] ?? null),
                ];
            }

            return $results;
        });
    }

    /**
     * Get all provinces in Indonesia from wilayah.id.
     *
     * @return list<array{id: string, name: string}>
     */
    public function getProvinces(): array
    {
        /** @var list<array{id: string, name: string}> */
        return Cache::remember('public:wilayah:provinces', self::REGION_CACHE_TTL_SECONDS, function (): array {
            $payload = $this->fetchJson(self::WILAYAH_BASE_URL.'/provinces.json');

            return $this->normalizeRegionList($payload['data'] ?? []);
        });
    }

    /**
     * Get regencies/cities for a province code from wilayah.id.
     *
     * @return list<array{id: string, name: string}>
     */
    public function getRegencies(string $provinceCode): array
    {
        $clean = $this->sanitizeRegionCode($provinceCode);
        if ($clean === null) {
            return [];
        }

        /** @var list<array{id: string, name: string}> */
        return Cache::remember("public:wilayah:regencies:{$clean}", self::REGION_CACHE_TTL_SECONDS, function () use ($clean): array {
            $payload = $this->fetchJson(self::WILAYAH_BASE_URL."/regencies/{$clean}.json");

            return $this->normalizeRegionList($payload['data'] ?? []);
        });
    }

    /**
     * Get districts (kecamatan) for a regency code from wilayah.id.
     *
     * @return list<array{id: string, name: string}>
     */
    public function getDistricts(string $regencyCode): array
    {
        $clean = $this->sanitizeRegionCode($regencyCode);
        if ($clean === null) {
            return [];
        }

        /** @var list<array{id: string, name: string}> */
        return Cache::remember("public:wilayah:districts:{$clean}", self::REGION_CACHE_TTL_SECONDS, function () use ($clean): array {
            $payload = $this->fetchJson(self::WILAYAH_BASE_URL."/districts/{$clean}.json");

            return $this->normalizeRegionList($payload['data'] ?? []);
        });
    }

    /**
     * Get villages (kelurahan/desa) for a district code from wilayah.id.
     *
     * @return list<array{id: string, name: string}>
     */
    public function getVillages(string $districtCode): array
    {
        $clean = $this->sanitizeRegionCode($districtCode);
        if ($clean === null) {
            return [];
        }

        /** @var list<array{id: string, name: string}> */
        return Cache::remember("public:wilayah:villages:{$clean}", self::REGION_CACHE_TTL_SECONDS, function () use ($clean): array {
            $payload = $this->fetchJson(self::WILAYAH_BASE_URL."/villages/{$clean}.json");

            return $this->normalizeRegionList($payload['data'] ?? []);
        });
    }

    /**
     * @param  array<string, scalar>  $query
     * @return array<string, mixed>
     */
    private function fetchJson(string $url, array $query = []): array
    {
        try {
            $response = Http::timeout(self::HTTP_TIMEOUT_SECONDS)
                ->acceptJson()
                ->get($url, $query);

            if (! $response->successful()) {
                Log::warning('Public school/region API request failed', [
                    'url' => $url,
                    'status' => $response->status(),
                ]);

                return [];
            }

            $json = $response->json();

            return is_array($json) ? $json : [];
        } catch (Throwable $e) {
            Log::warning('Public school/region API exception', [
                'url' => $url,
                'message' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    private function normalizeRegionList(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $results = [];
        foreach ($items as $item) {
            if (! is_array($item) || empty($item['code']) || empty($item['name'])) {
                continue;
            }

            $results[] = [
                'id' => (string) $item['code'],
                'name' => trim((string) $item['name']),
            ];
        }

        return $results;
    }

    private function normalizeJenis(?string $jenis): ?string
    {
        if ($jenis === null) {
            return null;
        }

        $upper = strtoupper(trim($jenis));

        return in_array($upper, ['SD', 'SMP', 'SMA', 'SMK', 'SLB', 'MI', 'MTS', 'MA'], true) ? $upper : null;
    }

    private function sanitizeRegionCode(string $code): ?string
    {
        $trimmed = trim($code);
        if ($trimmed === '' || preg_match('/^[0-9]+(\.[0-9]+)*$/', $trimmed) !== 1) {
            return null;
        }

        return $trimmed;
    }

    private function formatTitle(mixed $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        if (mb_strtoupper($trimmed) === $trimmed) {
            return Str::title(mb_strtolower($trimmed));
        }

        return $trimmed;
    }

    private function formatRegencyTitle(mixed $raw): ?string
    {
        $title = $this->formatTitle($raw);
        if ($title === null) {
            return null;
        }

        if (str_starts_with($title, 'Kab. ')) {
            return 'Kabupaten '.substr($title, 5);
        }

        return $title;
    }
}
