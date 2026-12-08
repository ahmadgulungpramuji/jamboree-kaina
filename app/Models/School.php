<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Scopes\SchoolScope;
use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property string $name
 * @property ?string $npsn
 * @property ?string $address
 * @property ?array<int, string> $level_flags
 * @property string $city
 * @property ?string $regency
 * @property ?string $regency_code
 * @property ?string $district_code
 * @property ?string $district
 * @property ?string $village_code
 * @property ?string $village
 * @property ?string $postal_code
 * @property string $province
 * @property ?string $province_code
 * @property string $region_group
 * @property ?string $achievement_notes
 * @property ?string $contact_name
 * @property ?string $phone
 * @property ?string $email
 */
#[ScopedBy([SchoolScope::class])]
class School extends Model
{
    /** @use HasFactory<SchoolFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'npsn',
        'address',
        'level_flags',
        'city',
        'regency',
        'regency_code',
        'district_code',
        'district',
        'village_code',
        'village',
        'postal_code',
        'province',
        'province_code',
        'region_group',
        'achievement_notes',
        'contact_name',
        'phone',
        'email',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level_flags' => 'array',
        ];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
