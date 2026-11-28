<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DocumentType;
use App\Enums\VerificationStatus;
use App\Models\Document;
use App\Models\Player;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        return [
            'documentable_type' => Player::class,
            'documentable_id' => Player::factory(),
            'type' => DocumentType::REPORT_CARD,
            'path' => 'documents/test-document.pdf',
            'disk' => 'private',
            'original_name' => 'rapor-siswa.pdf',
            'mime' => 'application/pdf',
            'size' => 102400,
            'status' => VerificationStatus::PENDING,
        ];
    }
}
