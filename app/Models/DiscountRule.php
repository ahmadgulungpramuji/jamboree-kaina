<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DiscountAppliesTo;
use App\Enums\DiscountStatus;
use App\Enums\DiscountType;
use Database\Factories\DiscountRuleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int $tournament_id
 * @property string $name
 * @property int $min_teams
 * @property DiscountAppliesTo $applies_to
 * @property bool $allow_same_category
 * @property DiscountType $type
 * @property int $value
 * @property int $priority
 * @property bool $stackable
 * @property DiscountStatus $status
 * @property ?Carbon $valid_from
 * @property ?Carbon $valid_until
 */
class DiscountRule extends Model
{
    /** @use HasFactory<DiscountRuleFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tournament_id',
        'name',
        'min_teams',
        'applies_to',
        'allow_same_category',
        'type',
        'value',
        'priority',
        'stackable',
        'status',
        'valid_from',
        'valid_until',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_teams' => 'integer',
            'applies_to' => DiscountAppliesTo::class,
            'allow_same_category' => 'boolean',
            'type' => DiscountType::class,
            'value' => 'integer',
            'priority' => 'integer',
            'stackable' => 'boolean',
            'status' => DiscountStatus::class,
            'valid_from' => 'datetime',
            'valid_until' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Tournament, $this>
     */
    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
