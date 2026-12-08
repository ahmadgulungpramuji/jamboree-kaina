<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RegistrationMode;
use App\Enums\TournamentStatus;
use Database\Factories\TournamentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property int $edition_year
 * @property string $venue
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property RegistrationMode $registration_mode
 * @property bool $invited_registration_free
 * @property int $invited_deposit_amount
 * @property ?Carbon $registration_opens_at
 * @property ?Carbon $registration_closes_at
 * @property ?Carbon $loi_deadline
 * @property ?Carbon $roster_deadline
 * @property ?Carbon $technical_meeting_at
 * @property TournamentStatus $status
 */
class Tournament extends Model
{
    /** @use HasFactory<TournamentFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'edition_year',
        'venue',
        'starts_on',
        'ends_on',
        'registration_mode',
        'invited_registration_free',
        'invited_deposit_amount',
        'registration_opens_at',
        'registration_closes_at',
        'loi_deadline',
        'roster_deadline',
        'technical_meeting_at',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edition_year' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'registration_mode' => RegistrationMode::class,
            'invited_registration_free' => 'boolean',
            'invited_deposit_amount' => 'integer',
            'registration_opens_at' => 'datetime',
            'registration_closes_at' => 'datetime',
            'loi_deadline' => 'datetime',
            'roster_deadline' => 'datetime',
            'technical_meeting_at' => 'datetime',
            'status' => TournamentStatus::class,
        ];
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /**
     * @return HasMany<DiscountRule, $this>
     */
    public function discountRules(): HasMany
    {
        return $this->hasMany(DiscountRule::class);
    }

    /**
     * @return HasMany<PaymentAccount, $this>
     */
    public function paymentAccounts(): HasMany
    {
        return $this->hasMany(PaymentAccount::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
