<?php

declare(strict_types=1);

namespace App\Livewire\Portal;

use App\Actions\ImportDocumentsFromZip;
use App\Actions\StorePlayerPhoto;
use App\Actions\SubmitLoi;
use App\Actions\SubmitRoster;
use App\Actions\UploadPrivateDocument;
use App\Enums\CompetitionDivision;
use App\Enums\DiscountStatus;
use App\Enums\DocumentType;
use App\Enums\EducationLevel;
use App\Enums\EntryPath;
use App\Enums\InvitationStatus;
use App\Enums\InvoiceStatus;
use App\Enums\OfficialRole;
use App\Enums\PaymentStatus;
use App\Enums\PlayerPosition;
use App\Enums\RegistrationStatus;
use App\Enums\TeamStatus;
use App\Enums\TournamentStatus;
use App\Enums\VerificationStatus;
use App\Models\Category;
use App\Models\DiscountRule;
use App\Models\Document;
use App\Models\Official;
use App\Models\Player;
use App\Models\Registration;
use App\Models\School;
use App\Models\ServicePackage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Services\DocumentRequirements;
use App\Services\DocumentZipService;
use App\Services\PricingService;
use App\Services\PublicSchoolRegionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
class Dashboard extends Component
{
    use WithFileUploads;

    public int $tournamentId;

    public int $registrationId;

    public string $activeTab = 'loi';

    public ?int $selectedTeamId = null;

    public string $docFilter = 'all';

    // LOI Form Fields (Formulir 6.1)
    public string $school_name = '';

    public ?string $school_npsn = null;

    public string $school_address = '';

    public string $school_city = '';

    public string $school_province = 'Jawa Barat';

    public ?string $school_province_code = null;

    public ?string $school_regency_code = null;

    public ?string $school_district_code = null;

    public string $school_district = '';

    public ?string $school_village_code = null;

    public string $school_village = '';

    public ?string $school_postal_code = null;

    public string $schoolSearchQuery = '';

    /** @var list<array{npsn: string, name: string, jenis: string, status: string, address: ?string, province_id: ?string, regency_id: ?string, district_id: ?string, province_name: ?string, regency_name: ?string, district_name: ?string, village_name: ?string}> */
    public array $schoolSearchResults = [];

    /** @var list<array{id: string, name: string}> */
    public array $provinceOptions = [];

    /** @var list<array{id: string, name: string}> */
    public array $regencyOptions = [];

    /** @var list<array{id: string, name: string}> */
    public array $districtOptions = [];

    /** @var list<array{id: string, name: string}> */
    public array $villageOptions = [];

    public bool $regionApiAvailable = true;

    public string $principal_name = '';

    public ?string $principal_nip = null;

    /** @var array<int> */
    public array $selectedCategories = [];

    /** @var array<int, int> */
    public array $categoryTeamCounts = [];

    /** @var array<int, array<int, int|null>> */
    public array $teamEstimatedPlayers = [];

    public ?int $estimated_players_sd = null;

    public ?int $estimated_players_smp = null;

    public ?int $estimated_players_sma = null;

    /** @var array<int, int|null> */
    public array $estimatedPlayersByCategory = [];

    public ?int $total_delegation = null;

    public string $manager_name = '';

    public string $manager_phone = '';

    public string $manager_email = '';

    public ?string $notes = null;

    /** @var array<int, int> [service_package_id => qty] */
    public array $selectedServices = [];

    // Player Form Fields
    public string $player_full_name = '';

    public string $player_nisn = '';

    public string $player_birth_place = '';

    public string $player_birth_date = '';

    public string $player_grade = '';

    public int $player_jersey_number = 0;

    public ?string $player_position = null;

    public bool $player_is_loan = false;

    #[Validate('nullable|file|image|mimes:jpg,jpeg,png|max:2048')]
    public mixed $player_photo = null;

    // Player Photo Sheet Fields
    public ?int $photoTargetPlayerId = null;

    #[Validate('nullable|file|image|mimes:jpg,jpeg,png|max:2048')]
    public mixed $playerPhotoFile = null;

    // Official Form Fields
    public string $official_role = OfficialRole::HEAD_COACH->value;

    public string $official_name = '';

    public string $official_phone = '';

    public ?string $official_license = null;

    // Document Upload Fields
    #[Validate('nullable|file|mimes:pdf,jpg,jpeg,png|max:5120')]
    public mixed $uploadFile = null;

    public string $uploadDocType = DocumentType::REPORT_CARD->value;

    public string $uploadTargetType = 'player';

    public ?int $uploadTargetId = null;

    // Document Step (Tahap Berkas) Redesign Fields
    public string $docMode = 'bulk';

    public ?string $zipCategoryFocus = null;

    public mixed $zipFile = null;

    /** @var array<int, array{index: int, name: string, size: int, mime: string, player_id: ?int, type: ?string, error: ?string}> */
    public array $zipEntries = [];

    /** @var array<int, array{player_id: string, type: string, replace: bool}> */
    public array $zipMappings = [];

    /** @var array<string, array<string, mixed>> */
    public array $slotFiles = [];

    // Payment Form Fields
    public int $payment_amount = 0;

    public string $payment_sender_bank = '';

    public string $payment_sender_name = '';

    public ?string $payment_reference = null;

    #[Validate('nullable|file|mimes:pdf,jpg,jpeg,png|max:5120')]
    public mixed $paymentProof = null;

    public function mount(): void
    {
        /** @var User $user */
        $user = auth()->user();

        if (! $user->isRegistrant()) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk pendaftar sekolah.');
        }

        $attributes = $user->getAttributes();
        $schoolId = $attributes['school_id'] ?? null;
        $userPhone = $attributes['phone'] ?? null;
        if (! $schoolId) {
            $school = School::query()->create([
                'name' => 'Sekolah Belum Diisi (#'.$user->id.')',
                'city' => '-',
                'province' => 'Jawa Barat',
                'region_group' => 'Umum',
                'contact_name' => $user->name,
                'phone' => $userPhone,
                'email' => $user->email,
            ]);
            $user->update(['school_id' => $school->id]);
            $user->refresh();
        }

        $tournament = Tournament::query()->where('status', TournamentStatus::PUBLISHED)->first();
        if (! $tournament) {
            $tournament = Tournament::query()->first() ?? Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
        }

        $this->tournamentId = $tournament->id;

        /** @var Registration $registration */
        $registration = Registration::query()->firstOrCreate(
            [
                'tournament_id' => $tournament->id,
                'school_id' => $user->school_id,
            ],
            [
                'status' => RegistrationStatus::DRAFT,
                'entry_path' => EntryPath::OPEN,
                'manager_name' => $user->name,
                'manager_phone' => $user->phone ?? '',
                'manager_email' => $user->email,
            ]
        );

        $school = $registration->school;
        $isPlaceholderSchool = str_starts_with((string) $school->name, 'Sekolah Belum Diisi');

        $this->registrationId = $registration->id;
        $this->school_name = $isPlaceholderSchool ? '' : (string) $school->name;
        $this->school_npsn = $school->npsn;
        $this->school_address = (string) ($school->address ?? '');
        $this->school_city = ($school->city === '-' || $isPlaceholderSchool) ? '' : (string) $school->city;
        $this->school_province = (string) ($school->province ?: 'Jawa Barat');
        $this->school_province_code = $school->province_code;
        $this->school_regency_code = $school->regency_code;
        $this->school_district_code = $school->district_code;
        $this->school_district = (string) ($school->district ?? '');
        $this->school_village_code = $school->village_code;
        $this->school_village = (string) ($school->village ?? '');
        $this->school_postal_code = $school->postal_code;
        $this->regionApiAvailable = true;
        $this->principal_name = (string) ($registration->principal_name ?? '');
        $this->principal_nip = $registration->principal_nip;
        $this->estimated_players_sd = $registration->estimated_players_sd;
        $this->estimated_players_smp = $registration->estimated_players_smp;
        $this->estimated_players_sma = $registration->estimated_players_sma;
        $this->total_delegation = $registration->total_delegation;
        $this->manager_name = (string) ($registration->manager_name ?? $user->name);
        $this->manager_phone = (string) ($registration->manager_phone ?? $user->phone ?? '');
        $this->manager_email = (string) ($registration->manager_email ?? $user->email);
        $this->notes = $registration->notes;

        $existingTeams = $registration->teams()->with('category')->orderBy('id')->get();
        $this->selectedCategories = $existingTeams->pluck('category_id')->unique()->values()->toArray();

        // Prefill invited categories for a freshly claimed invitation (no teams yet).
        if ($existingTeams->isEmpty() && $registration->invitation_id !== null) {
            $invitation = $registration->invitation;
            $invitedCategoryIds = $invitation?->invited_category_ids;

            if (is_array($invitedCategoryIds) && $invitedCategoryIds !== []) {
                $prefilledIds = array_values(array_map('intval', $invitedCategoryIds));
                $this->selectedCategories = $prefilledIds;

                foreach ($prefilledIds as $prefilledId) {
                    if ($prefilledId <= 0) {
                        continue;
                    }

                    if (! isset($this->categoryTeamCounts[$prefilledId]) || $this->categoryTeamCounts[$prefilledId] < 1) {
                        $this->categoryTeamCounts[$prefilledId] = 1;
                    }

                    if (! isset($this->teamEstimatedPlayers[$prefilledId]) || ! array_key_exists(0, $this->teamEstimatedPlayers[$prefilledId])) {
                        $this->teamEstimatedPlayers[$prefilledId][0] = null;
                    }
                }
            }
        }

        $teamsByCat = $existingTeams->groupBy('category_id');
        foreach ($teamsByCat as $catId => $catTeams) {
            $this->categoryTeamCounts[(int) $catId] = $catTeams->count();
            foreach ($catTeams->values() as $slotIdx => $team) {
                $this->teamEstimatedPlayers[(int) $catId][$slotIdx] = $team->estimated_players;
            }
        }

        $teamsByLevel = $existingTeams->groupBy(fn (Team $team): string => $team->category->level->value);
        foreach ($existingTeams as $team) {
            $estimate = $team->estimated_players;
            if ($estimate === null) {
                $lvl = $team->category->level->value;
                $sameLevelCount = $teamsByLevel->get($lvl)?->count() ?? 0;
                if ($sameLevelCount === 1) {
                    $estimate = match ($team->category->level) {
                        EducationLevel::SD => $registration->estimated_players_sd,
                        EducationLevel::SMP => $registration->estimated_players_smp,
                        EducationLevel::SMA => $registration->estimated_players_sma,
                    };
                }
            }
            $this->estimatedPlayersByCategory[(int) $team->category_id] = $estimate;
        }

        foreach ($registration->services as $service) {
            $this->selectedServices[$service->service_package_id] = $service->quantity;
        }

        $firstTeam = $registration->teams()->first();
        if ($firstTeam) {
            $this->selectedTeamId = $firstTeam->id;
        }

        // Auto choose initial tab based on sequential progress
        $steps = $this->computeStepStates($registration->load(['teams.documents', 'teams.players.documents', 'documents', 'latestInvoice']));
        if (! $steps['loi_done']) {
            $this->activeTab = 'loi';
        } elseif (! $steps['roster_done']) {
            $this->activeTab = 'roster';
        } elseif (! $steps['docs_done']) {
            $this->activeTab = 'documents';
        } else {
            $this->activeTab = 'summary';
        }

        $requestedTab = request()->query('tab');
        if (is_string($requestedTab) && in_array($requestedTab, ['loi', 'roster', 'documents', 'summary'], true)) {
            $this->activeTab = $requestedTab;
        }
    }

    public function setTab(string $tab): void
    {
        if (! in_array($tab, ['loi', 'roster', 'documents', 'summary'], true)) {
            return;
        }

        $this->activeTab = $tab;
    }

    public function selectTeam(int $teamId): void
    {
        $this->selectedTeamId = $teamId;
    }

    public function setDocFilter(string $filter): void
    {
        if (! in_array($filter, ['all', 'pending', 'approved', 'rejected'], true)) {
            return;
        }

        $this->docFilter = $filter;
    }

    public function toggleService(int $packageId): void
    {
        $current = (int) ($this->selectedServices[$packageId] ?? 0);
        $this->selectedServices[$packageId] = $current > 0 ? 0 : 1;
    }

    public function incrementService(int $packageId): void
    {
        $current = max(0, (int) ($this->selectedServices[$packageId] ?? 0));
        $this->selectedServices[$packageId] = min(99, $current + 1);
    }

    public function decrementService(int $packageId): void
    {
        $current = max(0, (int) ($this->selectedServices[$packageId] ?? 0));
        $this->selectedServices[$packageId] = max(0, $current - 1);
    }

    public function updatedSchoolSearchQuery(string $value): void
    {
        $trimmed = trim($value);
        if (mb_strlen($trimmed) < 3) {
            $this->schoolSearchResults = [];

            return;
        }

        $this->schoolSearchResults = app(PublicSchoolRegionService::class)->searchSchools($trimmed);
    }

    public function clearSchoolSearch(): void
    {
        $this->schoolSearchQuery = '';
        $this->schoolSearchResults = [];
    }

    public function selectSchoolFromApi(string $npsn): void
    {
        $results = app(PublicSchoolRegionService::class)->searchSchools($npsn);
        $detail = $results[0] ?? null;

        if ($detail === null) {
            $this->dispatch('toast', type: 'error', message: 'Detail sekolah tidak ditemukan di server Kemendikbud.');

            return;
        }

        $this->applySchoolDetail($detail);
    }

    /**
     * Apply school detail payload (from Alpine lookup or Livewire) into LOI form fields.
     *
     * @param  array<string, mixed>  $detail
     */
    public function applySchoolDetail(array $detail): void
    {
        $this->school_name = (string) ($detail['name'] ?? '');
        $this->school_npsn = isset($detail['npsn']) ? (string) $detail['npsn'] : null;
        if (! empty($detail['address'])) {
            $this->school_address = (string) $detail['address'];
        }
        $this->school_postal_code = isset($detail['postal_code']) ? (string) $detail['postal_code'] : null;

        if (! empty($detail['province_id'])) {
            $this->school_province_code = (string) $detail['province_id'];
        }
        if (! empty($detail['province_name'])) {
            $this->school_province = (string) $detail['province_name'];
        }
        if (! empty($detail['regency_id'])) {
            $this->school_regency_code = (string) $detail['regency_id'];
        }
        if (! empty($detail['regency_name'])) {
            $this->school_city = (string) $detail['regency_name'];
        }
        if (! empty($detail['district_id'])) {
            $this->school_district_code = (string) $detail['district_id'];
        }
        if (! empty($detail['district_name'])) {
            $this->school_district = (string) $detail['district_name'];
        }
        if (! empty($detail['village_id'])) {
            $this->school_village_code = (string) $detail['village_id'];
        }
        if (! empty($detail['village_name'])) {
            $this->school_village = (string) $detail['village_name'];
        }

        $this->hydrateRegionOptions();

        // Match district/village codes by name when search result omits their IDs
        $api = app(PublicSchoolRegionService::class);
        if ($this->school_district_code === null && $this->school_district !== '' && ! empty($this->districtOptions)) {
            $matchedDistrict = $this->findOptionByName($this->districtOptions, $this->school_district);
            if ($matchedDistrict !== null) {
                $this->school_district_code = $matchedDistrict['id'];
                $this->villageOptions = $api->getVillages($matchedDistrict['id']);
            }
        }

        if ($this->school_village_code === null && $this->school_village !== '' && ! empty($this->villageOptions)) {
            $matchedVillage = $this->findOptionByName($this->villageOptions, $this->school_village);
            if ($matchedVillage !== null) {
                $this->school_village_code = $matchedVillage['id'];
            }
        }

        $this->clearSchoolSearch();
        $this->dispatch('toast', type: 'success', message: 'Data sekolah diisi otomatis. Kosongkan NPSN jika mendaftarkan beberapa jenjang dalam satu yayasan.');
    }

    public function updatedSchoolProvinceCode(?string $code): void
    {
        $this->school_regency_code = null;
        $this->school_city = '';
        $this->school_district_code = null;
        $this->school_district = '';
        $this->school_village_code = null;
        $this->school_village = '';
        $this->school_postal_code = null;
        $this->regencyOptions = [];
        $this->districtOptions = [];
        $this->villageOptions = [];

        if (! $code) {
            return;
        }

        $matched = $this->findOptionById($this->provinceOptions, $code);
        if ($matched !== null) {
            $this->school_province = $matched['name'];
        }

        $this->regencyOptions = app(PublicSchoolRegionService::class)->getRegencies($code);
    }

    public function updatedSchoolRegencyCode(?string $code): void
    {
        $this->school_district_code = null;
        $this->school_district = '';
        $this->school_village_code = null;
        $this->school_village = '';
        $this->school_postal_code = null;
        $this->districtOptions = [];
        $this->villageOptions = [];

        if (! $code) {
            return;
        }

        $matched = $this->findOptionById($this->regencyOptions, $code);
        if ($matched !== null) {
            $this->school_city = $matched['name'];
        }

        $this->districtOptions = app(PublicSchoolRegionService::class)->getDistricts($code);
    }

    public function updatedSchoolDistrictCode(?string $code): void
    {
        $this->school_village_code = null;
        $this->school_village = '';
        $this->school_postal_code = null;
        $this->villageOptions = [];

        if (! $code) {
            return;
        }

        $matched = $this->findOptionById($this->districtOptions, $code);
        if ($matched !== null) {
            $this->school_district = $matched['name'];
        }

        $this->villageOptions = app(PublicSchoolRegionService::class)->getVillages($code);
    }

    public function updatedSchoolVillageCode(?string $code): void
    {
        if (! $code) {
            return;
        }

        foreach ($this->villageOptions as $option) {
            if ($option['id'] === $code) {
                $this->school_village = $option['name'];

                return;
            }
        }
    }

    public function submitLoiAction(SubmitLoi $submitLoi): void
    {
        $this->validate([
            'school_name' => 'required|string|max:255',
            'school_npsn' => 'nullable|string|max:20',
            'school_address' => 'required|string|max:500',
            'school_city' => 'required|string|max:120',
            'school_province' => 'required|string|max:120',
            'school_district' => 'nullable|string|max:120',
            'school_village' => 'nullable|string|max:120',
            'school_postal_code' => 'nullable|string|max:10',
            'principal_name' => 'required|string|max:255',
            'principal_nip' => 'nullable|string|max:60',
            'manager_name' => 'required|string|max:255',
            'manager_phone' => 'required|string|max:50',
            'manager_email' => 'required|email|max:255',
            'selectedCategories' => 'nullable|array',
            'categoryTeamCounts' => 'array',
            'categoryTeamCounts.*' => 'integer|min:0|max:20',
            'teamEstimatedPlayers' => 'array',
            'teamEstimatedPlayers.*.*' => 'nullable|integer|min:0|max:99',
            'estimated_players_sd' => 'nullable|integer|min:0|max:99',
            'estimated_players_smp' => 'nullable|integer|min:0|max:99',
            'estimated_players_sma' => 'nullable|integer|min:0|max:99',
            'estimatedPlayersByCategory' => 'array',
            'estimatedPlayersByCategory.*' => 'nullable|integer|min:0|max:99',
            'total_delegation' => 'nullable|integer|min:0|max:500',
            'notes' => 'nullable|string|max:1000',
        ], [
            'school_name.required' => 'Nama Sekolah / Yayasan wajib diisi.',
            'school_address.required' => 'Alamat lengkap sekolah wajib diisi.',
            'school_city.required' => 'Kota / Kabupaten wajib diisi.',
            'school_province.required' => 'Provinsi wajib diisi.',
            'principal_name.required' => 'Nama Kepala Sekolah wajib diisi.',
            'manager_name.required' => 'Nama manajer/PIC tim wajib diisi.',
            'manager_phone.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'manager_email.required' => 'Email aktif wajib diisi.',
            'selectedCategories.required' => 'Pilih minimal satu kategori tim yang akan diikuti.',
            'selectedCategories.min' => 'Pilih minimal satu kategori tim yang akan diikuti.',
        ]);

        $registration = $this->getRegistration();

        $duplicateSchool = School::withoutGlobalScopes()
            ->where('id', '!=', $registration->school_id)
            ->where('name', trim($this->school_name))
            ->where('city', trim($this->school_city))
            ->exists();

        if ($duplicateSchool) {
            $this->addError('school_name', 'Sekolah dengan nama dan kota ini sudah terdaftar oleh akun lain.');
            $this->dispatch('toast', type: 'error', message: 'Sekolah dengan nama dan kota ini sudah terdaftar.');

            return;
        }

        // Determine target team counts per category (supporting both categoryTeamCounts & legacy selectedCategories)
        $counts = [];
        foreach ($this->categoryTeamCounts as $rawCatId => $rawCount) {
            $catId = (int) $rawCatId;
            $count = (int) $rawCount;
            if ($catId > 0 && $count > 0) {
                $counts[$catId] = $count;
            }
        }
        if (empty($counts)) {
            foreach ($this->selectedCategories as $rawCatId) {
                $catId = (int) $rawCatId;
                if ($catId > 0) {
                    $counts[$catId] = ($counts[$catId] ?? 0) + 1;
                }
            }
        }

        if (empty($counts)) {
            $this->addError('selectedCategories', 'Pilih minimal satu kategori tim yang akan diikuti.');
            $this->dispatch('toast', type: 'error', message: 'Pilih minimal satu kategori tim yang akan diikuti.');

            return;
        }

        $selectedCats = Category::query()
            ->whereIn('id', array_keys($counts))
            ->get();

        $levelFlags = $selectedCats
            ->map(fn (Category $c): string => $c->level->value)
            ->unique()
            ->values()
            ->all();

        $categoryEstimates = [];
        $slotEstimates = [];
        $hasCategoryEstimate = false;
        $levelTotals = ['sd' => 0, 'smp' => 0, 'sma' => 0];

        foreach ($selectedCats as $cat) {
            $count = $counts[$cat->id] ?? 0;
            for ($slotIdx = 0; $slotIdx < $count; $slotIdx++) {
                $rawVal = null;
                $hasKey = false;

                if (isset($this->teamEstimatedPlayers[$cat->id]) && array_key_exists($slotIdx, $this->teamEstimatedPlayers[$cat->id])) {
                    $hasKey = true;
                    $rawVal = $this->teamEstimatedPlayers[$cat->id][$slotIdx];
                } elseif ($count === 1 && array_key_exists($cat->id, $this->estimatedPlayersByCategory)) {
                    $hasKey = true;
                    $rawVal = $this->estimatedPlayersByCategory[$cat->id];
                }

                if ($hasKey) {
                    $val = ($rawVal !== null && (int) $rawVal > 0) ? (int) $rawVal : null;
                    $slotEstimates[$cat->id][$slotIdx] = $val;
                    if ($count === 1) {
                        $categoryEstimates[$cat->id] = $val;
                    }
                    if ($val !== null) {
                        $hasCategoryEstimate = true;
                        $levelTotals[$cat->level->value] += $val;
                    }
                }
            }
        }

        $estSd = $hasCategoryEstimate ? ($levelTotals['sd'] > 0 ? $levelTotals['sd'] : null) : $this->estimated_players_sd;
        $estSmp = $hasCategoryEstimate ? ($levelTotals['smp'] > 0 ? $levelTotals['smp'] : null) : $this->estimated_players_smp;
        $estSma = $hasCategoryEstimate ? ($levelTotals['sma'] > 0 ? $levelTotals['sma'] : null) : $this->estimated_players_sma;

        $computedPlayers = (int) ($estSd ?? 0) + (int) ($estSmp ?? 0) + (int) ($estSma ?? 0);

        $delegation = $this->total_delegation !== null && $this->total_delegation > 0
            ? $this->total_delegation
            : ($computedPlayers > 0 ? $computedPlayers : null);

        try {
            $updatedRegistration = $submitLoi->execute(
                $registration,
                array_keys($counts),
                [
                    'manager_name' => trim($this->manager_name),
                    'manager_phone' => trim($this->manager_phone),
                    'manager_email' => trim($this->manager_email),
                    'principal_name' => trim($this->principal_name),
                    'principal_nip' => $this->principal_nip ? trim($this->principal_nip) : null,
                    'estimated_players_sd' => $estSd,
                    'estimated_players_smp' => $estSmp,
                    'estimated_players_sma' => $estSma,
                    'total_delegation' => $delegation,
                    'notes' => $this->notes,
                ],
                $this->selectedServices,
                [
                    'name' => trim($this->school_name),
                    'npsn' => $this->school_npsn ? trim($this->school_npsn) : null,
                    'address' => trim($this->school_address),
                    'city' => trim($this->school_city),
                    'regency' => trim($this->school_city),
                    'regency_code' => $this->school_regency_code,
                    'district_code' => $this->school_district_code,
                    'district' => $this->school_district !== '' ? trim($this->school_district) : null,
                    'village_code' => $this->school_village_code,
                    'village' => $this->school_village !== '' ? trim($this->school_village) : null,
                    'postal_code' => $this->school_postal_code ? trim($this->school_postal_code) : null,
                    'province' => trim($this->school_province),
                    'province_code' => $this->school_province_code,
                    'level_flags' => $levelFlags,
                ],
                $categoryEstimates,
                $counts,
                $slotEstimates
            );

            $this->estimated_players_sd = $updatedRegistration->estimated_players_sd;
            $this->estimated_players_smp = $updatedRegistration->estimated_players_smp;
            $this->estimated_players_sma = $updatedRegistration->estimated_players_sma;
            $this->selectedCategories = $updatedRegistration->teams->pluck('category_id')->unique()->values()->toArray();

            $msg = 'Formulir Konfirmasi (LOI) berhasil disimpan!';
            session()->flash('success', $msg);
            $this->dispatch('toast', type: 'success', message: $msg);

            $firstTeam = $registration->teams()->first();
            if ($firstTeam) {
                $this->selectedTeamId = $firstTeam->id;
            }
            $this->activeTab = 'roster';
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->getMessageBag());
            $this->dispatch('toast', type: 'error', message: 'Periksa kembali data LOI yang belum sesuai.');
        }
    }

    public function addPlayer(StorePlayerPhoto $photoStore): void
    {
        if (! $this->ensureStepUnlocked('roster')) {
            return;
        }

        if (! $this->selectedTeamId) {
            $msg = 'Pilih tim terlebih dahulu.';
            session()->flash('error', $msg);
            $this->dispatch('toast', type: 'error', message: $msg);

            return;
        }

        $team = Team::query()->with('category')->find($this->selectedTeamId);
        if (! $team || $team->registration_id !== $this->registrationId) {
            $msg = 'Tim tidak valid.';
            session()->flash('error', $msg);
            $this->dispatch('toast', type: 'error', message: $msg);

            return;
        }

        if ($team->status !== TeamStatus::DRAFT) {
            $msg = 'Susunan pemain tim ini sudah dikunci.';
            session()->flash('error', $msg);
            $this->dispatch('toast', type: 'error', message: $msg);

            return;
        }

        $maxPlayers = $team->category->max_players;
        if ($team->players()->count() >= $maxPlayers) {
            $msg = "Jumlah pemain sudah mencapai batas maksimal ({$maxPlayers} pemain) untuk kategori ini.";
            $this->addError('players', $msg);
            $this->dispatch('toast', type: 'error', message: $msg);

            return;
        }

        $this->validate([
            'player_full_name' => 'required|string|max:255',
            'player_nisn' => 'required|string|max:20',
            'player_birth_place' => 'required|string|max:100',
            'player_birth_date' => 'required|date',
            'player_grade' => 'required|string|max:20',
            'player_jersey_number' => 'required|integer|min:0|max:99',
            'player_position' => 'nullable|string',
            'player_is_loan' => 'boolean',
            'player_photo' => 'nullable|file|image|mimes:jpg,jpeg,png|max:2048',
        ], [
            'player_full_name.required' => 'Nama lengkap pemain wajib diisi.',
            'player_nisn.required' => 'NISN wajib diisi.',
            'player_birth_place.required' => 'Tempat lahir wajib diisi.',
            'player_birth_date.required' => 'Tanggal lahir wajib diisi.',
            'player_grade.required' => 'Kelas wajib diisi.',
            'player_jersey_number.required' => 'Nomor punggung wajib diisi.',
            'player_photo.image' => 'Foto profil harus berupa gambar JPG atau PNG.',
            'player_photo.mimes' => 'Foto profil harus berupa JPG atau PNG.',
            'player_photo.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        // Check if jersey number already taken in this team
        if ($team->players()->where('jersey_number', $this->player_jersey_number)->exists()) {
            $this->addError('player_jersey_number', 'Nomor punggung '.$this->player_jersey_number.' sudah dipakai oleh pemain lain di tim ini.');

            return;
        }

        // Strict NISN uniqueness across all teams in the same tournament
        $normalizedNisn = trim($this->player_nisn);
        $duplicateOtherTeam = Player::query()
            ->where('nisn', $normalizedNisn)
            ->where('team_id', '!=', $team->id)
            ->whereHas('team.registration', fn ($q) => $q->where('tournament_id', $this->tournamentId))
            ->exists();

        if ($duplicateOtherTeam) {
            $this->addError('player_nisn', "NISN {$normalizedNisn} sudah terdaftar pada tim lain di turnamen ini.");

            return;
        }

        $positionEnum = $this->player_position ? PlayerPosition::tryFrom($this->player_position) : null;

        $player = $team->players()->create([
            'full_name' => $this->player_full_name,
            'nisn' => $this->player_nisn,
            'birth_place' => $this->player_birth_place,
            'birth_date' => $this->player_birth_date,
            'grade' => $this->player_grade,
            'jersey_number' => $this->player_jersey_number,
            'position' => $positionEnum,
            'is_loan_player' => $this->player_is_loan,
        ]);

        // Profile photo is optional on input; it only becomes mandatory
        // when the roster is locked (enforced in SubmitRoster).
        if ($this->player_photo instanceof UploadedFile) {
            $photoStore->execute($player, $this->player_photo);
        }

        $this->reset([
            'player_full_name',
            'player_nisn',
            'player_birth_place',
            'player_birth_date',
            'player_grade',
            'player_jersey_number',
            'player_position',
            'player_is_loan',
            'player_photo',
        ]);

        $msg = 'Pemain berhasil ditambahkan.';
        session()->flash('success', $msg);
        $this->dispatch('toast', type: 'success', message: $msg);
        $this->dispatch('close-sheet', name: 'add-player');
    }

    public function deletePlayer(int $playerId, StorePlayerPhoto $photoStore): void
    {
        if (! $this->ensureStepUnlocked('roster')) {
            return;
        }

        $player = Player::query()->find($playerId);
        if (! $player || $player->team->registration_id !== $this->registrationId) {
            return;
        }

        // Remove the stored photo file so it does not become orphaned.
        $photoStore->remove($player);

        $player->delete();
        $msg = 'Pemain berhasil dihapus.';
        session()->flash('success', $msg);
        $this->dispatch('toast', type: 'success', message: $msg);
    }

    public function openPhotoSheet(int $playerId): void
    {
        $this->photoTargetPlayerId = $playerId;
        $this->reset('playerPhotoFile');
        $this->dispatch('open-sheet', name: 'player-photo');
    }

    public function savePlayerPhoto(StorePlayerPhoto $photoStore): void
    {
        if (! $this->ensureStepUnlocked('roster')) {
            return;
        }

        $this->validate([
            'photoTargetPlayerId' => 'required|integer',
            'playerPhotoFile' => 'required|file|image|mimes:jpg,jpeg,png|max:2048',
        ], [
            'playerPhotoFile.required' => 'Pilih foto profil pemain terlebih dahulu.',
            'playerPhotoFile.image' => 'Foto profil harus berupa gambar JPG atau PNG.',
            'playerPhotoFile.mimes' => 'Foto profil harus berupa JPG atau PNG.',
            'playerPhotoFile.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $player = $this->findEditablePlayer($this->photoTargetPlayerId);
        if ($player === null) {
            return;
        }

        if ($this->playerPhotoFile instanceof UploadedFile) {
            $photoStore->execute($player, $this->playerPhotoFile);
        }

        $this->reset(['photoTargetPlayerId', 'playerPhotoFile']);
        $msg = 'Foto profil pemain berhasil disimpan.';
        session()->flash('success', $msg);
        $this->dispatch('toast', type: 'success', message: $msg);
        $this->dispatch('close-sheet', name: 'player-photo');
    }

    public function removePlayerPhoto(StorePlayerPhoto $photoStore, ?int $playerId = null): void
    {
        if (! $this->ensureStepUnlocked('roster')) {
            return;
        }

        $player = $this->findEditablePlayer($playerId ?? $this->photoTargetPlayerId);
        if ($player === null) {
            return;
        }

        $photoStore->remove($player);
        $this->reset(['photoTargetPlayerId', 'playerPhotoFile']);
        $msg = 'Foto profil pemain berhasil dihapus.';
        session()->flash('success', $msg);
        $this->dispatch('toast', type: 'success', message: $msg);
        $this->dispatch('close-sheet', name: 'player-photo');
    }

    private function findEditablePlayer(?int $playerId): ?Player
    {
        if ($playerId === null) {
            $this->addError('photoTargetPlayerId', 'Pilih pemain terlebih dahulu.');

            return null;
        }

        $player = Player::query()
            ->whereHas('team', fn ($q) => $q->where('registration_id', $this->registrationId))
            ->find($playerId);

        if ($player === null) {
            $msg = 'Pemain tidak ditemukan.';
            session()->flash('error', $msg);
            $this->dispatch('toast', type: 'error', message: $msg);

            return null;
        }

        if ($player->team->status !== TeamStatus::DRAFT) {
            $msg = 'Susunan pemain tim ini sudah dikunci.';
            session()->flash('error', $msg);
            $this->dispatch('toast', type: 'error', message: $msg);

            return null;
        }

        return $player;
    }

    public function addOfficial(): void
    {
        if (! $this->ensureStepUnlocked('roster')) {
            return;
        }

        if (! $this->selectedTeamId) {
            $msg = 'Pilih tim terlebih dahulu.';
            session()->flash('error', $msg);
            $this->dispatch('toast', type: 'error', message: $msg);

            return;
        }

        $team = Team::query()->find($this->selectedTeamId);
        if (! $team || $team->registration_id !== $this->registrationId) {
            $msg = 'Tim tidak valid.';
            session()->flash('error', $msg);
            $this->dispatch('toast', type: 'error', message: $msg);

            return;
        }

        $this->validate([
            'official_name' => 'required|string|max:255',
            'official_phone' => 'required|string|max:50',
            'official_role' => 'required|string',
            'official_license' => 'nullable|string|max:100',
        ], [
            'official_name.required' => 'Nama ofisial wajib diisi.',
            'official_phone.required' => 'Nomor HP ofisial wajib diisi.',
        ]);

        $roleEnum = OfficialRole::tryFrom($this->official_role) ?? OfficialRole::HEAD_COACH;

        $team->officials()->create([
            'role' => $roleEnum,
            'full_name' => $this->official_name,
            'phone' => $this->official_phone,
            'license' => $this->official_license,
        ]);

        $this->reset(['official_name', 'official_phone', 'official_license']);
        $msg = 'Ofisial tim berhasil ditambahkan.';
        session()->flash('success', $msg);
        $this->dispatch('toast', type: 'success', message: $msg);
        $this->dispatch('close-sheet', name: 'add-official');
    }

    public function deleteOfficial(int $officialId): void
    {
        if (! $this->ensureStepUnlocked('roster')) {
            return;
        }

        $official = Official::query()->find($officialId);
        if (! $official || $official->team->registration_id !== $this->registrationId) {
            return;
        }

        $official->delete();
        $msg = 'Ofisial berhasil dihapus.';
        session()->flash('success', $msg);
        $this->dispatch('toast', type: 'success', message: $msg);
    }

    public function submitRosterAction(SubmitRoster $submitRoster, int $teamId): void
    {
        if (! $this->ensureStepUnlocked('roster')) {
            return;
        }

        $team = Team::query()->find($teamId);
        if (! $team || $team->registration_id !== $this->registrationId) {
            $msg = 'Tim tidak valid.';
            session()->flash('error', $msg);
            $this->dispatch('toast', type: 'error', message: $msg);

            return;
        }

        try {
            $submitRoster->execute($team);
            $msg = 'Roster tim '.$team->category->getDisplayNameAttribute().' berhasil dikunci dan diserahkan ke panitia!';
            session()->flash('success', $msg);
            $this->dispatch('toast', type: 'success', message: $msg);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->getMessageBag());
            $firstError = $e->validator->errors()->first() ?: 'Roster dan berkas belum memenuhi syarat penyerahan.';
            session()->flash('error', $firstError);
            $this->dispatch('toast', type: 'error', message: $firstError);
        }
    }

    public function uploadDocumentAction(UploadPrivateDocument $uploader): void
    {
        if (! $this->ensureStepUnlocked('documents')) {
            return;
        }

        $this->validate([
            'uploadFile' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'uploadDocType' => 'required|string',
            'uploadTargetType' => 'required|in:registration,team,player,official',
            'uploadTargetId' => 'required|integer',
        ], [
            'uploadFile.required' => 'Pilih berkas yang akan diunggah.',
            'uploadFile.mimes' => 'Berkas harus berupa PDF, JPG, atau PNG.',
            'uploadFile.max' => 'Ukuran berkas maksimal 5MB.',
            'uploadTargetId.required' => 'Pilih pemilik atau target berkas terlebih dahulu.',
        ]);

        $docType = DocumentType::tryFrom($this->uploadDocType);
        if (! $docType || $docType === DocumentType::PHOTO) {
            // Profile photos are managed in the roster step (step 2), not here.
            $this->addError('uploadDocType', 'Tipe dokumen tidak valid.');

            return;
        }

        if ($this->uploadTargetType === 'registration') {
            $target = $this->getRegistration();
        } elseif ($this->uploadTargetType === 'team') {
            $target = Team::query()->where('registration_id', $this->registrationId)->find($this->uploadTargetId);
        } elseif ($this->uploadTargetType === 'player') {
            $target = Player::query()->whereHas('team', fn ($q) => $q->where('registration_id', $this->registrationId))->find($this->uploadTargetId);
        } else {
            $target = Official::query()->whereHas('team', fn ($q) => $q->where('registration_id', $this->registrationId))->find($this->uploadTargetId);
        }

        if (! $target) {
            $this->addError('uploadTargetId', 'Target entitas dokumen tidak ditemukan.');

            return;
        }

        $uploader->execute($target, $this->uploadFile, $docType);

        $this->reset(['uploadFile', 'uploadTargetId']);
        $msg = 'Berkas berhasil diunggah ke penyimpanan privat panitia.';
        session()->flash('success', $msg);
        $this->dispatch('toast', type: 'success', message: $msg);
    }

    public function deleteDocumentAction(int $documentId): void
    {
        if (! $this->ensureStepUnlocked('documents')) {
            return;
        }

        $document = Document::query()->find($documentId);
        if (! $document) {
            return;
        }

        Gate::authorize('delete', $document);

        if (Storage::disk($document->disk)->exists($document->path)) {
            Storage::disk($document->disk)->delete($document->path);
        }

        $document->delete();
        $msg = 'Berkas berhasil dihapus.';
        session()->flash('success', $msg);
        $this->dispatch('toast', type: 'success', message: $msg);
    }

    public function setDocMode(string $mode): void
    {
        if (! in_array($mode, ['bulk', 'per_player'], true)) {
            return;
        }

        $this->docMode = $mode;

        if ($mode === 'bulk') {
            $this->zipCategoryFocus = null;
        }
    }

    /**
     * Switch to bulk mode focused on one document category.
     */
    public function focusCategoryImport(string $type): void
    {
        $this->docMode = 'bulk';
        $this->zipCategoryFocus = in_array($type, array_map(
            fn (DocumentType $t): string => $t->value,
            DocumentType::portalCases(),
        ), true) ? $type : null;
    }

    public function updatedZipFile(mixed $value): void
    {
        $this->zipEntries = [];
        $this->zipMappings = [];

        if (! $value instanceof UploadedFile) {
            return;
        }

        $maxZipKb = (int) config('documents.max_zip_kb', 25_600);
        $validator = Validator::make(['zipFile' => $value], [
            'zipFile' => "required|file|mimes:zip|max:{$maxZipKb}",
        ], [
            'zipFile.mimes' => 'Berkas harus berupa arsip ZIP (.zip).',
            'zipFile.max' => 'Ukuran ZIP maksimal '.(int) ceil($maxZipKb / 1024).' MB.',
        ]);

        if ($validator->fails()) {
            $this->setErrorBag($validator->errors());
            $this->zipFile = null;

            return;
        }

        try {
            $entries = app(DocumentZipService::class)->inspect(
                $value->getRealPath(),
                $this->zipPlayerOptions($this->getRegistration()),
            );
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->getMessageBag());
            $this->zipFile = null;

            return;
        }

        $this->zipEntries = [];
        foreach ($entries as $entry) {
            $this->zipEntries[$entry['index']] = $entry;
            $this->zipMappings[$entry['index']] = [
                'player_id' => $entry['player_id'] !== null ? (string) $entry['player_id'] : '',
                'type' => $this->zipCategoryFocus ?? $entry['type'] ?? '',
                'replace' => false,
            ];
        }
    }

    public function cancelZipImport(): void
    {
        $this->reset(['zipFile', 'zipEntries', 'zipMappings']);
    }

    public function confirmZipImport(ImportDocumentsFromZip $importer): void
    {
        if (! $this->ensureStepUnlocked('documents')) {
            return;
        }

        if (! $this->zipFile instanceof UploadedFile) {
            $this->addError('zipFile', 'Unggah file ZIP terlebih dahulu.');

            return;
        }

        $registration = $this->getRegistration();
        $zipService = app(DocumentZipService::class);

        // Re-inspect the archive server-side: entry metadata kept in public
        // properties may have been tampered with by the client.
        try {
            $entries = $zipService->inspect($this->zipFile->getRealPath(), $this->zipPlayerOptions($registration));
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->getMessageBag());

            return;
        }

        $playersById = [];
        foreach ($registration->teams as $team) {
            foreach ($team->players as $player) {
                $playersById[$player->id] = $player;
            }
        }

        /** @var list<array{entry: array{index: int, name: string, mime: string}, documentable: Registration|Player, type: DocumentType, replace: bool}> $plan */
        $plan = [];
        $unmapped = 0;
        $seenSlots = [];

        foreach ($entries as $entry) {
            if ($entry['error'] !== null) {
                $unmapped++;

                continue;
            }

            $mapping = $this->zipMappings[$entry['index']] ?? null;
            $type = $mapping !== null ? DocumentType::tryFrom((string) $mapping['type']) : null;
            $targetKey = $mapping !== null ? (string) $mapping['player_id'] : '';

            if ($type === null || ! in_array($type, DocumentType::portalCases(), true) || $targetKey === '') {
                $unmapped++;

                continue;
            }

            if ($type->isPdfOnly() && $entry['mime'] !== 'application/pdf') {
                $unmapped++;

                continue;
            }

            if ($targetKey === 'school') {
                if (! $type->allowsSchoolLevel()) {
                    $unmapped++;

                    continue;
                }

                $documentable = $registration;
                $slotKey = 'school:'.$type->value;
            } else {
                $player = $playersById[(int) $targetKey] ?? null;

                if ($player === null) {
                    $unmapped++;

                    continue;
                }

                $documentable = $player;
                $slotKey = 'player:'.(int) $targetKey.':'.$type->value;
            }

            if (isset($seenSlots[$slotKey])) {
                $unmapped++;

                continue;
            }

            $seenSlots[$slotKey] = true;

            $plan[] = [
                'entry' => $entry,
                'documentable' => $documentable,
                'type' => $type,
                'replace' => $mapping['replace'],
            ];
        }

        if ($unmapped > 0) {
            $this->addError('zipFile', sprintf('%d berkas belum terpetakan dengan benar. Lengkapi pemain/jenis berkas, perbaiki berkas bermasalah, lalu coba lagi.', $unmapped));
            $this->dispatch('toast', type: 'error', message: 'Masih ada berkas yang belum terpetakan. Periksa kembali daftar impor.');

            return;
        }

        $tempPaths = [];
        $items = [];

        try {
            foreach ($plan as $row) {
                $tempPath = $zipService->extractToTempFile($this->zipFile->getRealPath(), $row['entry']['index']);
                $tempPaths[] = $tempPath;

                $items[] = [
                    'documentable' => $row['documentable'],
                    'type' => $row['type'],
                    'temp_path' => $tempPath,
                    'original_name' => $row['entry']['name'],
                    'mime' => $row['entry']['mime'],
                    'replace' => $row['replace'],
                ];
            }

            $counts = $importer->execute($registration, $items);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->getMessageBag());
            $this->dispatch('toast', type: 'error', message: 'Impor berkas gagal. Periksa kembali petunjuknya.');

            return;
        } finally {
            foreach ($tempPaths as $tempPath) {
                if (is_file($tempPath)) {
                    unlink($tempPath);
                }
            }
        }

        $this->reset(['zipFile', 'zipEntries', 'zipMappings']);

        $msg = sprintf('Impor selesai: %d berkas baru, %d diganti, %d dilewati.', $counts['created'], $counts['replaced'], $counts['skipped']);
        session()->flash('success', $msg);
        $this->dispatch('toast', type: 'success', message: $msg);
    }

    /**
     * Generic update hook: process per-slot file uploads immediately when
     * a file is chosen in a player/category slot
     * (property path: slotFiles.{playerId|school}.{documentType}).
     */
    public function updated(string $property, mixed $value): void
    {
        if (! str_starts_with($property, 'slotFiles.')) {
            return;
        }

        $parts = explode('.', $property);

        if (count($parts) !== 3) {
            return;
        }

        $targetKey = $parts[1];
        $typeValue = $parts[2];

        if ($value instanceof UploadedFile) {
            $this->storeSlotFile($targetKey, $typeValue, $value);
        }

        $this->slotFiles[$targetKey][$typeValue] = null;
    }

    private function storeSlotFile(string $targetKey, string $typeValue, UploadedFile $file): void
    {
        if (! $this->ensureStepUnlocked('documents')) {
            return;
        }

        $type = DocumentType::tryFrom($typeValue);

        if ($type === null || ! in_array($type, DocumentType::portalCases(), true)) {
            $this->dispatch('toast', type: 'error', message: 'Jenis berkas tidak valid.');

            return;
        }

        $registration = $this->getRegistration();

        if ($targetKey === 'school') {
            if (! $type->allowsSchoolLevel()) {
                $this->dispatch('toast', type: 'error', message: 'Jenis berkas ini hanya dapat diunggah per pemain.');

                return;
            }

            $target = $registration;
        } else {
            $target = Player::query()
                ->whereHas('team', fn ($q) => $q->where('registration_id', $this->registrationId))
                ->find((int) $targetKey);

            if ($target === null) {
                $this->dispatch('toast', type: 'error', message: 'Pemain tidak ditemukan.');

                return;
            }
        }

        $maxFileKb = (int) config('documents.max_file_kb', 5_120);
        $mimeRule = $type->isPdfOnly() ? 'mimes:pdf' : 'mimes:pdf,jpg,jpeg,png';
        $validator = Validator::make(['file' => $file], [
            'file' => "required|file|{$mimeRule}|max:{$maxFileKb}",
        ], [
            'file.mimes' => $type->isPdfOnly()
                ? 'Berkas ini wajib berformat PDF.'
                : 'Berkas harus berupa PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran berkas maksimal '.(int) ceil($maxFileKb / 1024).' MB.',
        ]);

        if ($validator->fails()) {
            $errorMessage = $validator->errors()->first();
            $this->addError('slotFiles', $errorMessage);
            $this->dispatch('toast', type: 'error', message: $errorMessage);

            return;
        }

        $uploader = app(UploadPrivateDocument::class);
        $existing = $uploader->findForSlot($target, $type);

        if ($existing !== null && $existing->status === VerificationStatus::APPROVED) {
            $this->dispatch('toast', type: 'error', message: 'Berkas sudah disetujui panitia dan tidak dapat diganti.');

            return;
        }

        if ($existing !== null) {
            $uploader->remove($existing);
        }

        $uploader->execute($target, $file, $type);

        $msg = 'Berkas '.$type->shortLabel().' berhasil diunggah.';
        session()->flash('success', $msg);
        $this->dispatch('toast', type: 'success', message: $msg);
    }

    /**
     * @return list<array{id: int, nisn: string}>
     */
    private function zipPlayerOptions(Registration $registration): array
    {
        $options = [];

        foreach ($registration->teams as $team) {
            foreach ($team->players as $player) {
                $options[] = ['id' => $player->id, 'nisn' => $player->nisn];
            }
        }

        return $options;
    }

    /**
     * @return array{categories: list<array<string, mixed>>, progress: array{required_complete: int, required_total: int, waiting: int, approved: int, rejected: int}, players: list<array{id: int, label: string}>}
     */
    private function buildDocumentCategories(Registration $registration): array
    {
        $requiredTypes = DocumentRequirements::requiredPlayerTypes();
        $categories = [];
        $requiredComplete = 0;
        $requiredTotal = 0;
        $waiting = 0;
        $approved = 0;
        $rejected = 0;
        $playerOptions = [];

        $allPlayers = [];
        foreach ($registration->teams as $team) {
            foreach ($team->players as $player) {
                $allPlayers[] = ['player' => $player, 'team' => $team];
                $playerOptions[] = [
                    'id' => $player->id,
                    'label' => '#'.$player->jersey_number.' '.$player->full_name.' ('.$player->nisn.') — '.$team->display_name,
                ];
            }
        }

        usort($playerOptions, fn (array $a, array $b): int => $a['id'] <=> $b['id']);

        foreach (DocumentType::portalCases() as $type) {
            $schoolDoc = DocumentRequirements::latestOfType($registration->documents, $type);
            $schoolSatisfied = $type->allowsSchoolLevel() && DocumentRequirements::isSatisfied($schoolDoc);
            $playersMap = [];
            $complete = 0;

            foreach ($allPlayers as $row) {
                $player = $row['player'];
                $doc = DocumentRequirements::latestOfType($player->documents, $type);

                if ($doc !== null) {
                    $status = $doc->status->value;
                } elseif ($schoolSatisfied && $type->schoolLevelCoversPlayers()) {
                    $status = 'school';
                } else {
                    $status = 'empty';
                }

                if (in_array($status, ['pending', 'approved', 'school'], true)) {
                    $complete++;
                }

                if ($status === 'pending') {
                    $waiting++;
                } elseif ($status === 'approved') {
                    $approved++;
                } elseif ($status === 'rejected') {
                    $rejected++;
                }

                $playersMap[$player->id] = [
                    'document' => $doc,
                    'status' => $status,
                    'team_name' => $row['team']->display_name,
                ];
            }

            $isRequired = in_array($type, $requiredTypes, true);

            if ($isRequired) {
                $requiredComplete += $complete;
                $requiredTotal += count($allPlayers);
            }

            $categories[] = [
                'type' => $type,
                'required' => $isRequired,
                'pdf_only' => $type->isPdfOnly(),
                'school_doc' => $type->allowsSchoolLevel() ? $schoolDoc : null,
                'players' => $playersMap,
                'total' => count($allPlayers),
                'complete' => $complete,
            ];
        }

        return [
            'categories' => $categories,
            'progress' => [
                'required_complete' => $requiredComplete,
                'required_total' => $requiredTotal,
                'waiting' => $waiting,
                'approved' => $approved,
                'rejected' => $rejected,
            ],
            'players' => $playerOptions,
        ];
    }

    private function requiredDocumentsComplete(Registration $registration): bool
    {
        $registration->loadMissing(['documents', 'teams.players.documents']);

        $required = DocumentRequirements::requiredPlayerTypes();

        if ($required === []) {
            return true;
        }

        foreach ($registration->teams as $team) {
            foreach ($team->players as $player) {
                foreach ($required as $type) {
                    $doc = DocumentRequirements::latestOfType($player->documents, $type);

                    if (DocumentRequirements::isSatisfied($doc)) {
                        continue;
                    }

                    if ($type->schoolLevelCoversPlayers()) {
                        $schoolDoc = DocumentRequirements::latestOfType($registration->documents, $type);

                        if (DocumentRequirements::isSatisfied($schoolDoc)) {
                            continue;
                        }
                    }

                    return false;
                }
            }
        }

        return true;
    }

    public function uploadPaymentProofAction(): void
    {
        if (! $this->ensureStepUnlocked('summary')) {
            return;
        }

        $registration = $this->getRegistration();
        $invoice = $registration->latestInvoice;

        if (! $invoice) {
            $msg = 'Invoice tagihan belum diterbitkan oleh panitia.';
            session()->flash('error', $msg);
            $this->dispatch('toast', type: 'error', message: $msg);

            return;
        }

        $this->validate([
            'payment_amount' => 'required|integer|min:10000',
            'payment_sender_bank' => 'required|string|max:100',
            'payment_sender_name' => 'required|string|max:255',
            'payment_reference' => 'nullable|string|max:100',
            'paymentProof' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'payment_amount.required' => 'Nominal transfer wajib diisi.',
            'payment_amount.min' => 'Nominal transfer minimal Rp 10.000.',
            'payment_sender_bank.required' => 'Bank pengirim wajib diisi.',
            'payment_sender_name.required' => 'Nama pemilik rekening pengirim wajib diisi.',
            'paymentProof.required' => 'Unggah foto atau scan bukti transfer pembayaran.',
        ]);

        $extension = $this->paymentProof->getClientOriginalExtension() ?: 'bin';
        $fileName = Str::random(40).'.'.$extension;
        $path = $this->paymentProof->storeAs('payments/'.now()->format('Y/m'), $fileName, 'private');

        $invoice->payments()->create([
            'payment_account_id' => $invoice->payment_account_id,
            'amount' => $this->payment_amount,
            'reference_number' => $this->payment_reference,
            'sender_bank' => $this->payment_sender_bank,
            'sender_name' => $this->payment_sender_name,
            'paid_at' => now(),
            'proof_path' => $path,
            'proof_disk' => 'private',
            'status' => PaymentStatus::PENDING,
        ]);

        $this->reset(['payment_amount', 'payment_sender_bank', 'payment_sender_name', 'payment_reference', 'paymentProof']);
        $msg = 'Bukti transfer berhasil diunggah. Menunggu verifikasi dari bendahara panitia.';
        session()->flash('success', $msg);
        $this->dispatch('toast', type: 'success', message: $msg);
        $this->dispatch('close-sheet', name: 'upload-payment');
    }

    public function render(PricingService $pricingService): View
    {
        $registration = $this->getRegistration();
        $categories = Category::query()->where('tournament_id', $this->tournamentId)->get();
        $discountRules = DiscountRule::query()
            ->where('tournament_id', $this->tournamentId)
            ->where('status', DiscountStatus::ACTIVE)
            ->orderByDesc('priority')
            ->get(['min_teams', 'applies_to', 'type', 'value', 'stackable'])
            ->map(fn (DiscountRule $rule): array => [
                'min_teams' => (int) $rule->min_teams,
                'applies_to' => $rule->applies_to->value,
                'type' => $rule->type->value,
                'value' => (int) $rule->value,
                'stackable' => (bool) $rule->stackable,
            ])
            ->values()
            ->all();
        $servicePackages = ServicePackage::query()->where('is_active', true)->get();
        $packagePrices = $servicePackages->keyBy('id');

        // Saved pricing projection (from persisted teams, split by division)
        $openCategoryCounts = [];
        $invitedCategoryCounts = [];
        foreach ($registration->teams as $team) {
            if ($team->competition_division === CompetitionDivision::INVITED) {
                $invitedCategoryCounts[$team->category_id] = ($invitedCategoryCounts[$team->category_id] ?? 0) + 1;
            } else {
                $openCategoryCounts[$team->category_id] = ($openCategoryCounts[$team->category_id] ?? 0) + 1;
            }
        }
        $pricing = $pricingService->calculate($this->tournamentId, $openCategoryCounts, $invitedCategoryCounts);

        // Live LOI pricing projection (from currently checked categories & selected services)
        $liveOpenCounts = [];
        $liveInvitedCounts = [];
        $invitation = $registration->invitation;
        $isInvitedEntry = $registration->entry_path === EntryPath::INVITED && $invitation !== null && $invitation->status !== InvitationStatus::DECLINED;
        $invitedCats = $invitation?->invited_category_ids;
        $existingTeamsByCat = $registration->teams->groupBy('category_id');
        $slotCounters = [];

        foreach ($this->selectedCategories as $catId) {
            $id = (int) $catId;
            if ($id <= 0) {
                continue;
            }
            $slotIdx = $slotCounters[$id] ?? 0;
            $slotCounters[$id] = $slotIdx + 1;

            $existingTeam = $existingTeamsByCat->get($id)?->values()->get($slotIdx);
            if ($existingTeam !== null) {
                $isInvited = $existingTeam->competition_division === CompetitionDivision::INVITED;
            } else {
                $isCatInvited = $isInvitedEntry && (($invitedCats === null || $invitedCats === []) ? true : in_array($id, array_map('intval', $invitedCats), true));
                $isSlotInvited = $slotIdx === 0 || ($invitation !== null && $invitation->second_team_invited);
                $isInvited = $isCatInvited && $isSlotInvited;
            }

            if ($isInvited) {
                $liveInvitedCounts[$id] = ($liveInvitedCounts[$id] ?? 0) + 1;
            } else {
                $liveOpenCounts[$id] = ($liveOpenCounts[$id] ?? 0) + 1;
            }
        }
        $livePricing = $pricingService->calculate($this->tournamentId, $liveOpenCounts, $liveInvitedCounts);

        $servicesTotal = 0;
        foreach ($this->selectedServices as $pkgId => $qty) {
            $qtyInt = max(0, (int) $qty);
            $pkg = $packagePrices->get((int) $pkgId);
            if ($pkg && $qtyInt > 0) {
                $servicesTotal += $pkg->unit_price * $qtyInt;
            }
        }

        $savedServicesTotal = 0;
        foreach ($registration->services as $regService) {
            $unitPrice = (int) ($regService->servicePackage->unit_price ?? 0);
            $savedServicesTotal += $regService->quantity * $unitPrice;
        }

        // Collect all documents once (relations already eager loaded)
        $allDocs = $this->collectAllDocuments($registration);

        $filteredDocs = match ($this->docFilter) {
            'pending' => $allDocs->filter(fn (Document $d): bool => $d->status === VerificationStatus::PENDING),
            'approved' => $allDocs->filter(fn (Document $d): bool => $d->status === VerificationStatus::APPROVED),
            'rejected' => $allDocs->filter(fn (Document $d): bool => $d->status === VerificationStatus::REJECTED),
            default => $allDocs,
        };

        $documentData = $this->buildDocumentCategories($registration);

        $selectedTeam = $this->selectedTeamId
            ? $registration->teams->firstWhere('id', $this->selectedTeamId)
            : $registration->teams->first();

        $steps = $this->computeStepStates($registration, $allDocs);

        return view('portal.dashboard', [
            'registration' => $registration,
            'tournament' => $registration->tournament,
            'school' => $registration->school,
            'invitation' => $registration->invitation,
            'categories' => $categories,
            'discountRules' => $discountRules,
            'servicePackages' => $servicePackages,
            'pricing' => $pricing,
            'livePricing' => $livePricing,
            'servicesTotal' => $servicesTotal,
            'savedServicesTotal' => $savedServicesTotal,
            'selectedTeam' => $selectedTeam,
            'allDocs' => $allDocs,
            'filteredDocs' => $filteredDocs->values(),
            'documentCategories' => $documentData['categories'],
            'documentProgress' => $documentData['progress'],
            'documentPlayers' => $documentData['players'],
            'zipMaxMb' => (int) ceil((int) config('documents.max_zip_kb', 25_600) / 1024),
            'slotMaxMb' => (int) ceil((int) config('documents.max_file_kb', 5_120) / 1024),
            'stepLocks' => [
                'loi' => false,
                'roster' => $steps['roster_locked'],
                'documents' => $steps['documents_locked'],
                'summary' => $steps['summary_locked'],
            ],
            'completionStats' => [
                'completed' => $steps['completed'],
                'total' => 4,
                'percent' => (int) round(($steps['completed'] / 4) * 100),
                'loi_done' => $steps['loi_done'],
                'roster_done' => $steps['roster_done'],
                'docs_done' => $steps['docs_done'],
                'payment_done' => $steps['payment_done'],
            ],
        ]);
    }

    /**
     * @return Collection<int, Document>
     */
    private function collectAllDocuments(Registration $registration): Collection
    {
        /** @var Collection<int, Document> $allDocs */
        $allDocs = collect();
        $allDocs = $allDocs->merge($registration->documents);
        foreach ($registration->teams as $tm) {
            $allDocs = $allDocs->merge($tm->documents);
            foreach ($tm->players as $pl) {
                $allDocs = $allDocs->merge($pl->documents);
            }
        }

        // Player profile photos belong to the roster step, not the
        // documents step: exclude them so they neither appear in the
        // documents list nor mark step 3 as completed.
        return $allDocs->reject(fn (Document $doc): bool => $doc->type === DocumentType::PHOTO)->values();
    }

    /**
     * @param  Collection<int, Document>|null  $allDocs
     * @return array{
     *     loi_done: bool,
     *     roster_done: bool,
     *     docs_done: bool,
     *     payment_done: bool,
     *     roster_locked: bool,
     *     documents_locked: bool,
     *     summary_locked: bool,
     *     completed: int,
     * }
     */
    private function computeStepStates(Registration $registration, ?Collection $allDocs = null): array
    {
        $registration->loadMissing(['teams.category', 'teams.players']);
        $allDocs ??= $this->collectAllDocuments($registration);

        $loiDone = $registration->status !== RegistrationStatus::DRAFT && $registration->teams->isNotEmpty();
        $rosterReadyForDocuments = $loiDone
            && $registration->teams->every(fn (Team $t): bool => $t->players->count() >= max(1, $t->category->min_players));
        $rosterDone = $loiDone
            && $registration->teams->every(fn (Team $t): bool => $t->status !== TeamStatus::DRAFT);
        $docsDone = $rosterDone && $this->requiredDocumentsComplete($registration);
        $paymentDone = $docsDone && $registration->latestInvoice?->status === InvoiceStatus::PAID;

        return [
            'loi_done' => $loiDone,
            'roster_done' => $rosterDone,
            'docs_done' => $docsDone,
            'payment_done' => $paymentDone,
            'roster_locked' => ! $loiDone,
            'documents_locked' => ! $rosterReadyForDocuments,
            'summary_locked' => ! $docsDone,
            'completed' => (int) $loiDone + (int) $rosterDone + (int) $docsDone + (int) $paymentDone,
        ];
    }

    private function ensureStepUnlocked(string $step): bool
    {
        $steps = $this->computeStepStates($this->getRegistration());

        $isLocked = match ($step) {
            'roster' => $steps['roster_locked'],
            'documents' => $steps['documents_locked'],
            'summary' => $steps['summary_locked'],
            default => false,
        };

        if (! $isLocked) {
            return true;
        }

        $msg = match ($step) {
            'roster' => 'Selesaikan dan simpan Tahap 1 (Konfirmasi LOI) terlebih dahulu sebelum mengisi roster.',
            'documents' => 'Lengkapi jumlah pemain minimal pada semua tim di Tahap 2 (Roster Tim) terlebih dahulu sebelum mengunggah berkas.',
            default => 'Unggah berkas keabsahan dan serahkan roster di Tahap 3 terlebih dahulu sebelum mengakses ringkasan & pembayaran.',
        };

        session()->flash('error', $msg);
        $this->dispatch('toast', type: 'error', message: $msg);

        return false;
    }

    private function getRegistration(): Registration
    {
        /** @var Registration $registration */
        $registration = Registration::query()
            ->with([
                'tournament',
                'school',
                'invitation',
                'teams.category',
                'teams.documents.documentable',
                'teams.players.team',
                'teams.players.documents.documentable',
                'teams.officials.documents',
                'services.servicePackage',
                'documents.documentable',
                'latestInvoice.items',
                'latestInvoice.paymentAccount',
                'latestInvoice.payments',
            ])
            ->findOrFail($this->registrationId);

        return $registration;
    }

    private function hydrateRegionOptions(): void
    {
        $api = app(PublicSchoolRegionService::class);
        if (empty($this->provinceOptions)) {
            $this->provinceOptions = $api->getProvinces();
        }

        $this->regionApiAvailable = ! empty($this->provinceOptions);
        if (! $this->regionApiAvailable) {
            return;
        }

        if ($this->school_province_code === null && $this->school_province !== '') {
            $matched = $this->findOptionByName($this->provinceOptions, $this->school_province);
            if ($matched !== null) {
                $this->school_province_code = $matched['id'];
            }
        }

        if ($this->school_province_code !== null) {
            $this->regencyOptions = $api->getRegencies($this->school_province_code);
            if ($this->school_regency_code === null && $this->school_city !== '') {
                $matched = $this->findOptionByName($this->regencyOptions, $this->school_city);
                if ($matched !== null) {
                    $this->school_regency_code = $matched['id'];
                }
            }
        }

        if ($this->school_regency_code !== null) {
            $this->districtOptions = $api->getDistricts($this->school_regency_code);
            if ($this->school_district_code === null && $this->school_district !== '') {
                $matched = $this->findOptionByName($this->districtOptions, $this->school_district);
                if ($matched !== null) {
                    $this->school_district_code = $matched['id'];
                }
            }
        }

        if ($this->school_district_code !== null) {
            $this->villageOptions = $api->getVillages($this->school_district_code);
            if ($this->school_village_code === null && $this->school_village !== '') {
                $matched = $this->findOptionByName($this->villageOptions, $this->school_village);
                if ($matched !== null) {
                    $this->school_village_code = $matched['id'];
                }
            }
        }
    }

    /**
     * @param  list<array{id: string, name: string}>  $options
     * @return array{id: string, name: string}|null
     */
    private function findOptionById(array $options, string $id): ?array
    {
        foreach ($options as $option) {
            if ($option['id'] === $id) {
                return $option;
            }
        }

        return null;
    }

    /**
     * @template T of array{id: string, name: string}
     *
     * @param  array<int, T>  $options
     * @return T|null
     */
    private function findOptionByName(array $options, string $name): ?array
    {
        $target = mb_strtolower(trim($name));
        if ($target === '') {
            return null;
        }

        foreach ($options as $option) {
            if (mb_strtolower(trim($option['name'])) === $target) {
                return $option;
            }
        }

        return null;
    }
}
