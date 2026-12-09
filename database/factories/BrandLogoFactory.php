<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BrandLogo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BrandLogo>
 */
class BrandLogoFactory extends Factory
{
    protected $model = BrandLogo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->unique()->word();

        return [
            'slug' => 'logo-'.$name,
            'name' => ucfirst($name),
            'alt_text' => 'Logo '.$name,
            'image_path' => 'branding/'.$name.'.jpg',
            'is_primary' => false,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
