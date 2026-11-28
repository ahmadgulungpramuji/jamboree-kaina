<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DocumentTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentTemplate>
 */
class DocumentTemplateFactory extends Factory
{
    protected $model = DocumentTemplate::class;

    public function definition(): array
    {
        return [
            'key' => $this->faker->unique()->slug(2),
            'title' => $this->faker->sentence(3),
            'body' => 'Template konten {{nama_sekolah}}',
            'signer_name' => $this->faker->name(),
            'signer_title' => 'Ketua Panitia',
            'is_active' => true,
        ];
    }
}
