<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\PublicSchoolRegionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiLookupController extends Controller
{
    public function schools(Request $request, PublicSchoolRegionService $api): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $jenis = trim((string) $request->query('jenis', ''));

        if (mb_strlen($q) < 3) {
            return response()->json(['data' => []]);
        }

        return response()->json([
            'data' => $api->searchSchools($q, $jenis !== '' ? $jenis : null),
        ]);
    }

    public function provinces(PublicSchoolRegionService $api): JsonResponse
    {
        return response()->json(['data' => $api->getProvinces()]);
    }

    public function regencies(Request $request, PublicSchoolRegionService $api): JsonResponse
    {
        $provinceId = trim((string) $request->query('province_id', ''));

        return response()->json(['data' => $api->getRegencies($provinceId)]);
    }

    public function districts(Request $request, PublicSchoolRegionService $api): JsonResponse
    {
        $regencyId = trim((string) $request->query('regency_id', ''));

        return response()->json(['data' => $api->getDistricts($regencyId)]);
    }

    public function villages(Request $request, PublicSchoolRegionService $api): JsonResponse
    {
        $districtId = trim((string) $request->query('district_id', ''));

        return response()->json(['data' => $api->getVillages($districtId)]);
    }
}
