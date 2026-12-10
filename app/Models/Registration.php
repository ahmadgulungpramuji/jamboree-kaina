<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EntryPath;
use App\Enums\RegistrationStatus;
use App\Models\Scopes\SchoolScope;
use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int $tournament_id
 * @property int $school_id
 * @property ?int $invitation_id
 * @property EntryPath $entry_path
 * @property RegistrationStatus $status
 * @property ?Carbon $loi_submitted_at
 * @property ?string $loi_signed_by
 * @property ?string $loi_signature_path
 * @property ?string $manager_name
 * @property ?string $manager_phone
 * @property ?string $manager_email
 * @property ?string $principal_name
 * @property ?string $principal_nip
 * @property ?int $estimated_players_sd
 * @property ?int $estimated_players_smp
 * @property ?int $estimated_players_sma
 * @property ?int $total_delegation
 * @property ?string $notes
 * @property Tournament $tournament
 * @property School $school
 * @property ?Invitation $invitation
 */
#[ScopedBy([SchoolScope::class])]
class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tournament_id',
        'school_id',
        'invitation_id',
        'entry_path',
        'status',
        'loi_submitted_at',
        'loi_signed_by',
        'loi_signature_path',
        'manager_name',
        'manager_phone',
        'manager_email',
        'principal_name',
        'principal_nip',
        'estimated_players_sd',
        'estimated_players_smp',
        'estimated_players_sma',
        'total_delegation',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entry_path' => EntryPath::class,
            'status' => RegistrationStatus::class,
            'loi_submitted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Tournament, $this>
     */
    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<Invitation, $this>
     */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    /**
     * @return HasMany<Team, $this>
     */
    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    /**
     * @return HasMany<RegistrationService, $this>
     */
    public function services(): HasMany
    {
        return $this->hasMany(RegistrationService::class);
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * @return HasOne<Invoice, $this>
     */
    public function latestInvoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    /**
     * @return MorphMany<Document, $this>
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Keep teams consistent with their parent registration, including soft deletes.
     */
    protected static function booted(): void
    {
        static::deleting(function (Registration $registration): void {
            if ($registration->isForceDeleting()) {
                $registration->teams()->forceDelete();

                return;
            }

            $registration->teams()->delete();
        });

        static::restoring(function (Registration $registration): void {
            $registration->teams()->onlyTrashed()->restore();
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
