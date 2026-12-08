<?php

declare(strict_types=1);

namespace App\Livewire\Portal;

use App\Actions\SubmitLoi;
use App\Actions\SubmitRoster;
use App\Actions\UploadPrivateDocument;
use App\Enums\DocumentType;
use App\Enums\EntryPath;
use App\Enums\InvoiceStatus;
use App\Enums\OfficialRole;
use App\Enums\PaymentStatus;
use App\Enums\PlayerPosition;
use App\Enums\RegistrationStatus;
use App\Enums\TeamStatus;
use App\Enums\TournamentStatus;
use App\Enums\VerificationStatus;
use App\Models\Category;
use App\Models\Document;
use App\Models\Official;
use App\Models\Player;
use App\Models\Registration;
use App\Models\School;
use App\Models\ServicePackage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Services\PricingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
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

    // LOI Form Fields
    /** @var array<int> */
    public array $selectedCategories = [];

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
        if (! $schoolId) {
            $school = School::query()->first() ?? School::factory()->create();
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
                'entry_path' => EntryPath::INVITED,
                'manager_name' => $user->name,
                'manager_phone' => $user->phone ?? '',
                'manager_email' => $user->email,
            ]
        );

        $this->registrationId = $registration->id;
        $this->manager_name = (string) ($registration->manager_name ?? $user->name);
        $this->manager_phone = (string) ($registration->manager_phone ?? $user->phone ?? '');
        $this->manager_email = (string) ($registration->manager_email ?? $user->email);
        $this->notes = $registration->notes;

        $this->selectedCategories = $registration->teams()->pluck('category_id')->toArray();

        foreach ($registration->services as $service) {
            $this->selectedServices[$service->service_package_id] = $service->quantity;
        }

        $firstTeam = $registration->teams()->first();
        if ($firstTeam) {
            $this->selectedTeamId = $firstTeam->id;
        }

        // Auto choose tab if LOI already submitted
        if ($registration->status !== RegistrationStatus::DRAFT) {
            $this->activeTab = 'roster';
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

    public function submitLoiAction(SubmitLoi $submitLoi): void
    {
        $this->validate([
            'manager_name' => 'required|string|max:255',
            'manager_phone' => 'required|string|max:50',
            'manager_email' => 'required|email|max:255',
            'selectedCategories' => 'required|array|min:1',
            'notes' => 'nullable|string|max:1000',
        ], [
            'manager_name.required' => 'Nama manajer/penanggung jawab wajib diisi.',
            'manager_phone.required' => 'Nomor kontak telepon/WhatsApp manajer wajib diisi.',
            'manager_email.required' => 'Email resmi manajer wajib diisi.',
            'selectedCategories.required' => 'Pilih minimal satu kategori yang akan diikuti.',
            'selectedCategories.min' => 'Pilih minimal satu kategori yang akan diikuti.',
        ]);

        $registration = $this->getRegistration();

        try {
            $submitLoi->execute(
                $registration,
                $this->selectedCategories,
                [
                    'manager_name' => $this->manager_name,
                    'manager_phone' => $this->manager_phone,
                    'manager_email' => $this->manager_email,
                    'notes' => $this->notes,
                ],
                $this->selectedServices
            );

            $msg = 'Letter of Intent (LOI) dan pilihan tim berhasil disimpan!';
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

    public function addPlayer(): void
    {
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

        if ($team->status !== TeamStatus::DRAFT) {
            $msg = 'Susunan pemain tim ini sudah dikunci.';
            session()->flash('error', $msg);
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
        ], [
            'player_full_name.required' => 'Nama lengkap pemain wajib diisi.',
            'player_nisn.required' => 'NISN wajib diisi.',
            'player_birth_place.required' => 'Tempat lahir wajib diisi.',
            'player_birth_date.required' => 'Tanggal lahir wajib diisi.',
            'player_grade.required' => 'Kelas wajib diisi.',
            'player_jersey_number.required' => 'Nomor punggung wajib diisi.',
        ]);

        // Check if jersey number already taken in this team
        if ($team->players()->where('jersey_number', $this->player_jersey_number)->exists()) {
            $this->addError('player_jersey_number', 'Nomor punggung '.$this->player_jersey_number.' sudah dipakai oleh pemain lain di tim ini.');

            return;
        }

        $positionEnum = $this->player_position ? PlayerPosition::tryFrom($this->player_position) : null;

        $team->players()->create([
            'full_name' => $this->player_full_name,
            'nisn' => $this->player_nisn,
            'birth_place' => $this->player_birth_place,
            'birth_date' => $this->player_birth_date,
            'grade' => $this->player_grade,
            'jersey_number' => $this->player_jersey_number,
            'position' => $positionEnum,
            'is_loan_player' => $this->player_is_loan,
        ]);

        $this->reset([
            'player_full_name',
            'player_nisn',
            'player_birth_place',
            'player_birth_date',
            'player_grade',
            'player_jersey_number',
            'player_position',
            'player_is_loan',
        ]);

        $msg = 'Pemain berhasil ditambahkan.';
        session()->flash('success', $msg);
        $this->dispatch('toast', type: 'success', message: $msg);
        $this->dispatch('close-sheet', name: 'add-player');
    }

    public function deletePlayer(int $playerId): void
    {
        $player = Player::query()->find($playerId);
        if (! $player || $player->team->registration_id !== $this->registrationId) {
            return;
        }

        $player->delete();
        $msg = 'Pemain berhasil dihapus.';
        session()->flash('success', $msg);
        $this->dispatch('toast', type: 'success', message: $msg);
    }

    public function addOfficial(): void
    {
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
            $this->dispatch('toast', type: 'error', message: 'Roster belum memenuhi syarat minimum atau validasi kelayakan.');
        }
    }

    public function uploadDocumentAction(UploadPrivateDocument $uploader): void
    {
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
        if (! $docType) {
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

    public function uploadPaymentProofAction(): void
    {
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
        $servicePackages = ServicePackage::query()->where('is_active', true)->get();
        $packagePrices = $servicePackages->keyBy('id');

        // Saved pricing projection (from persisted teams)
        $categoryCounts = [];
        foreach ($registration->teams as $team) {
            $categoryCounts[$team->category_id] = ($categoryCounts[$team->category_id] ?? 0) + 1;
        }
        $pricing = $pricingService->calculate($this->tournamentId, $categoryCounts);

        // Live LOI pricing projection (from currently checked categories & selected services)
        $liveCategoryCounts = [];
        foreach ($this->selectedCategories as $catId) {
            $id = (int) $catId;
            if ($id > 0) {
                $liveCategoryCounts[$id] = ($liveCategoryCounts[$id] ?? 0) + 1;
            }
        }
        $livePricing = $pricingService->calculate($this->tournamentId, $liveCategoryCounts);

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
        $allDocs = collect();
        $allDocs = $allDocs->merge($registration->documents);
        foreach ($registration->teams as $tm) {
            $allDocs = $allDocs->merge($tm->documents);
            foreach ($tm->players as $pl) {
                $allDocs = $allDocs->merge($pl->documents);
            }
        }

        $filteredDocs = match ($this->docFilter) {
            'pending' => $allDocs->filter(fn (Document $d): bool => $d->status === VerificationStatus::PENDING),
            'approved' => $allDocs->filter(fn (Document $d): bool => $d->status === VerificationStatus::APPROVED),
            'rejected' => $allDocs->filter(fn (Document $d): bool => $d->status === VerificationStatus::REJECTED),
            default => $allDocs,
        };

        $selectedTeam = $this->selectedTeamId
            ? $registration->teams->firstWhere('id', $this->selectedTeamId)
            : $registration->teams->first();

        $loiDone = $registration->status !== RegistrationStatus::DRAFT && $registration->teams->isNotEmpty();
        $rosterDone = $registration->teams->isNotEmpty()
            && $registration->teams->every(fn (Team $t): bool => $t->status !== TeamStatus::DRAFT);
        $docsDone = $allDocs->isNotEmpty();
        $paymentDone = $registration->latestInvoice?->status === InvoiceStatus::PAID;

        $completedSteps = (int) $loiDone + (int) $rosterDone + (int) $docsDone + (int) $paymentDone;

        return view('portal.dashboard', [
            'registration' => $registration,
            'tournament' => $registration->tournament,
            'school' => $registration->school,
            'categories' => $categories,
            'servicePackages' => $servicePackages,
            'pricing' => $pricing,
            'livePricing' => $livePricing,
            'servicesTotal' => $servicesTotal,
            'savedServicesTotal' => $savedServicesTotal,
            'selectedTeam' => $selectedTeam,
            'allDocs' => $allDocs,
            'filteredDocs' => $filteredDocs->values(),
            'completionStats' => [
                'completed' => $completedSteps,
                'total' => 4,
                'percent' => (int) round(($completedSteps / 4) * 100),
                'loi_done' => $loiDone,
                'roster_done' => $rosterDone,
                'docs_done' => $docsDone,
                'payment_done' => $paymentDone,
            ],
        ]);
    }

    private function getRegistration(): Registration
    {
        /** @var Registration $registration */
        $registration = Registration::query()
            ->with([
                'tournament',
                'school',
                'teams.category',
                'teams.documents.documentable',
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
}
