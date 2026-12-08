<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EducationLevel;
use App\Enums\EligibilityStrictness;
use App\Enums\Gender;
use App\Enums\WaitlistPromotion;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int $tournament_id
 * @property EducationLevel $level
 * @property Gender $gender
 * @property int $fee
 * @property int $quota
 * @property bool $waitlist_enabled
 * @property WaitlistPromotion $waitlist_promotion
 * @property int $min_players
 * @property int $max_players
 * @property int $max_officials
 * @property ?Carbon $min_birth_date
 * @property ?Carbon $max_birth_date
 * @property int $max_teams_per_school
 * @property bool $allow_loan_players
 * @property EligibilityStrictness $eligibility_strictness
 */
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tournament_id',
        'level',
        'gender',
        'fee',
        'quota',
        'waitlist_enabled',
        'waitlist_promotion',
        'min_players',
        'max_players',
        'max_officials',
        'min_birth_date',
        'max_birth_date',
        'max_teams_per_school',
        'allow_loan_players',
        'eligibility_strictness',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => EducationLevel::class,
            'gender' => Gender::class,
            'fee' => 'integer',
            'quota' => 'integer',
            'waitlist_enabled' => 'boolean',
            'waitlist_promotion' => WaitlistPromotion::class,
            'min_players' => 'integer',
            'max_players' => 'integer',
            'max_officials' => 'integer',
            'min_birth_date' => 'date',
            'max_birth_date' => 'date',
            'max_teams_per_school' => 'integer',
            'allow_loan_players' => 'boolean',
            'eligibility_strictness' => EligibilityStrictness::class,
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
     * @return HasMany<Team, $this>
     */
    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    /**
     * @return HasMany<TournamentGroup, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(TournamentGroup::class);
    }

    /**
     * @return HasMany<TournamentMatch, $this>
     */
    public function matches(): HasMany
    {
        return $this->hasMany(TournamentMatch::class);
    }

    public function getDisplayNameAttribute(): string
    {
        return sprintf('%s %s', $this->level->label(), $this->gender->label());
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
