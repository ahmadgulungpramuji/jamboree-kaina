<?php

declare(strict_types=1);

namespace App\Models;

use App\Actions\GenerateBrandFavicons;
use App\Support\BrandingTheme;
use Database\Factories\BrandLogoFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class BrandLogo extends Model
{
    /** @use HasFactory<BrandLogoFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'name',
        'alt_text',
        'image_path',
        'is_primary',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(static function (BrandLogo $logo): void {
            if ($logo->is_primary && $logo->is_active) {
                static::query()
                    ->whereKeyNot($logo->getKey())
                    ->where('is_primary', true)
                    ->update(['is_primary' => false]);
            }

            $promoted = static::ensureActivePrimary();

            BrandingTheme::forgetCache();

            if (($logo->is_primary && $logo->is_active) || $promoted !== null) {
                GenerateBrandFavicons::run();
            }
        });

        static::deleted(static function (BrandLogo $logo): void {
            if ($logo->isForceDeleting()) {
                Storage::disk('public')->delete($logo->image_path);
            }

            static::ensureActivePrimary();
            BrandingTheme::forgetCache();
            GenerateBrandFavicons::run();
        });

        static::restoring(static function (BrandLogo $logo): void {
            // A restored logo must not steal the primary spot from another
            // active primary logo.
            if ($logo->is_primary && $logo->is_active) {
                $hasOtherPrimary = static::query()
                    ->active()
                    ->where('is_primary', true)
                    ->whereKeyNot($logo->getKey())
                    ->exists();

                if ($hasOtherPrimary) {
                    $logo->is_primary = false;
                }
            }
        });

        static::restored(static function (BrandLogo $logo): void {
            static::ensureActivePrimary();
            BrandingTheme::forgetCache();
            GenerateBrandFavicons::run();
        });
    }

    /**
     * Ensure exactly one active primary logo exists when active logos are available.
     */
    protected static function ensureActivePrimary(): ?BrandLogo
    {
        $hasPrimary = static::query()
            ->active()
            ->where('is_primary', true)
            ->exists();

        if ($hasPrimary) {
            return null;
        }

        /** @var BrandLogo|null $candidate */
        $candidate = static::query()->active()->ordered()->first();

        if ($candidate === null) {
            return null;
        }

        static::query()->whereKey($candidate->getKey())->update(['is_primary' => true]);

        return $candidate;
    }

    /**
     * @param  Builder<BrandLogo>  $query
     * @return Builder<BrandLogo>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<BrandLogo>  $query
     * @return Builder<BrandLogo>
     */
    #[Scope]
    protected function ordered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return Attribute<?string, never>
     */
    protected function url(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->image_path !== ''
            ? Storage::disk('public')->url($this->image_path)
            : null);
    }

    /**
     * @return Attribute<?string, never>
     */
    protected function absolutePath(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->image_path !== ''
            ? Storage::disk('public')->path($this->image_path)
            : null);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
