<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CompetitionDivision;
use App\Enums\SeedingPot;
use App\Enums\TeamStatus;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int $registration_id
 * @property int $category_id
 * @property ?string $team_label
 * @property CompetitionDivision $competition_division
 * @property ?int $estimated_players
 * @property TeamStatus $status
 * @property ?SeedingPot $pot
 * @property ?int $seed_rank
 * @property ?int $tournament_group_id
 * @property ?string $home_color
 * @property ?string $away_color
 * @property bool $needs_review
 * @property ?string $review_reason
 * @property ?int $verified_by
 * @property ?Carbon $verified_at
 * @property-read string $display_name
 * @property-read string $school_display_name
 * @property ?Registration $registration
 * @property ?Category $category
 */
class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'registration_id',
        'category_id',
        'team_label',
        'competition_division',
        'estimated_players',
        'tournament_group_id',
        'status',
        'pot',
        'seed_rank',
        'home_color',
        'away_color',
        'needs_review',
        'review_reason',
        'verified_by',
        'verified_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estimated_players' => 'integer',
            'competition_division' => CompetitionDivision::class,
            'status' => TeamStatus::class,
            'pot' => SeedingPot::class,
            'needs_review' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<TournamentGroup, $this>
     */
    public function tournamentGroup(): BelongsTo
    {
        return $this->belongsTo(TournamentGroup::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return HasMany<Player, $this>
     */
    public function players(): HasMany
    {
        return $this->hasMany(Player::class);
    }

    /**
     * @return HasMany<Official, $this>
     */
    public function officials(): HasMany
    {
        return $this->hasMany(Official::class);
    }

    /**
     * @return MorphMany<Document, $this>
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function getDisplayNameAttribute(): string
    {
        $category = $this->getRelationValue('category');
        $categoryName = $category instanceof Category ? $category->display_name : 'Kategori tidak ditemukan';

        return $this->team_label
            ? $categoryName.' · '.$this->team_label
            : $categoryName;
    }

    public function getSchoolDisplayNameAttribute(): string
    {
        $registration = $this->getRelationValue('registration');
        $school = $registration instanceof Registration ? $registration->getRelationValue('school') : null;
        $schoolName = $school instanceof School ? $school->name : 'Pendaftaran tidak ditemukan';

        return $this->team_label
            ? $schoolName.' ('.$this->team_label.')'
            : $schoolName;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
