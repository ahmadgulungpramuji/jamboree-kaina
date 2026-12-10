<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InvitationStatus;
use App\Enums\SeedingPot;
use App\Models\Scopes\SchoolScope;
use Database\Factories\InvitationFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int $tournament_id
 * @property int $school_id
 * @property ?string $letter_number
 * @property InvitationStatus $status
 * @property bool $is_seeded
 * @property ?SeedingPot $suggested_pot
 * @property ?array<int, int> $invited_category_ids
 * @property bool $second_team_invited
 * @property ?Carbon $sent_at
 * @property ?Carbon $responded_at
 * @property string $token
 * @property Tournament $tournament
 * @property School $school
 * @property ?Registration $registration
 */
#[ScopedBy([SchoolScope::class])]
class Invitation extends Model
{
    /** @use HasFactory<InvitationFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tournament_id',
        'school_id',
        'letter_number',
        'status',
        'is_seeded',
        'suggested_pot',
        'invited_category_ids',
        'second_team_invited',
        'sent_at',
        'responded_at',
        'token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => InvitationStatus::class,
            'is_seeded' => 'boolean',
            'suggested_pot' => SeedingPot::class,
            'invited_category_ids' => 'array',
            'second_team_invited' => 'boolean',
            'sent_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Invitation $invitation): void {
            if (empty($invitation->token)) {
                $invitation->token = Str::random(64);
            }
        });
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
     * @return HasMany<InvitationLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(InvitationLog::class);
    }

    /**
     * @return HasOne<Registration, $this>
     */
    public function registration(): HasOne
    {
        return $this->hasOne(Registration::class);
    }

    public function getMagicLinkUrlAttribute(): string
    {
        return route('invitations.show', ['token' => $this->token]);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
