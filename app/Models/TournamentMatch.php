<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CompetitionDivision;
use App\Enums\MatchRound;
use App\Enums\MatchStatus;
use Database\Factories\TournamentMatchFactory;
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
 * @property int $category_id
 * @property CompetitionDivision $division
 * @property ?int $tournament_group_id
 * @property MatchRound $round
 * @property ?int $round_number
 * @property ?int $match_order
 * @property ?int $next_match_id
 * @property int $match_number
 * @property ?Carbon $scheduled_at
 * @property string $court
 * @property ?int $home_team_id
 * @property ?int $away_team_id
 * @property int $home_score
 * @property int $away_score
 * @property MatchStatus $status
 * @property ?string $notes
 * @property Category $category
 * @property ?TournamentGroup $tournamentGroup
 * @property ?Team $homeTeam
 * @property ?Team $awayTeam
 */
class TournamentMatch extends Model
{
    /** @use HasFactory<TournamentMatchFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'division',
        'tournament_group_id',
        'round',
        'round_number',
        'match_order',
        'next_match_id',
        'match_number',
        'scheduled_at',
        'court',
        'home_team_id',
        'away_team_id',
        'home_score',
        'away_score',
        'status',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'division' => CompetitionDivision::class,
            'round' => MatchRound::class,
            'round_number' => 'integer',
            'match_order' => 'integer',
            'next_match_id' => 'integer',
            'match_number' => 'integer',
            'scheduled_at' => 'datetime',
            'home_score' => 'integer',
            'away_score' => 'integer',
            'status' => MatchStatus::class,
        ];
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
     * @return BelongsTo<Team, $this>
     */
    public function homeTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'home_team_id');
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function awayTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'away_team_id');
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function nextMatch(): BelongsTo
    {
        return $this->belongsTo(self::class, 'next_match_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function previousMatches(): HasMany
    {
        return $this->hasMany(self::class, 'next_match_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
