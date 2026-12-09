<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\BrandLogo;
use App\Support\BrandingTheme;
use Illuminate\Database\Seeder;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

class BrandLogoSeeder extends Seeder
{
    /**
     * Seed the organizer (Kaina) and federation (PERBASI) logos.
     *
     * Re-running this seeder never overwrites logos already managed by the admin.
     */
    public function run(): void
    {
        $filesystem = new Filesystem;

        $definitions = [
            [
                'slug' => 'kaina',
                'name' => 'Kaina Indonesia',
                'alt_text' => 'Logo Kaina Indonesia',
                'source' => 'logo-kaina.jpg',
                'image_path' => 'branding/logo-kaina.jpg',
                'is_primary' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'perbasi',
                'name' => 'PERBASI',
                'alt_text' => 'Logo PERBASI',
                'source' => 'logo-perbasi.jpg',
                'image_path' => 'branding/logo-perbasi.jpg',
                'is_primary' => false,
                'sort_order' => 2,
            ],
        ];

        foreach ($definitions as $definition) {
            if (BrandLogo::query()->where('slug', $definition['slug'])->exists()) {
                continue;
            }

            $sourcePath = database_path('seeders/assets/branding/'.$definition['source']);

            if ($filesystem->exists($sourcePath)) {
                Storage::disk('public')->put(
                    $definition['image_path'],
                    $filesystem->get($sourcePath),
                );
            }

            BrandLogo::query()->create([
                'slug' => $definition['slug'],
                'name' => $definition['name'],
                'alt_text' => $definition['alt_text'],
                'image_path' => $definition['image_path'],
                'is_primary' => $definition['is_primary'],
                'is_active' => true,
                'sort_order' => $definition['sort_order'],
            ]);
        }

        BrandingTheme::forgetCache();
    }
}
