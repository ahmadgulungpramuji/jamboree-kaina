<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PlayerPosition;
use App\Enums\VerificationStatus;
use Database\Factories\PlayerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int $team_id
 * @property string $full_name
 * @property string $nisn
 * @property string $birth_place
 * @property Carbon $birth_date
 * @property string $grade
 * @property int $jersey_number
 * @property ?PlayerPosition $position
 * @property bool $is_loan_player
 * @property VerificationStatus $verification_status
 * @property ?string $verification_note
 * @property Team $team
 */
class Player extends Model
{
    /** @use HasFactory<PlayerFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'team_id',
        'full_name',
        'nisn',
        'birth_place',
        'birth_date',
        'grade',
        'jersey_number',
        'position',
        'is_loan_player',
        'verification_status',
        'verification_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'jersey_number' => 'integer',
            'position' => PlayerPosition::class,
            'is_loan_player' => 'boolean',
            'verification_status' => VerificationStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * @return MorphMany<Document, $this>
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
