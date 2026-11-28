<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CommunicationChannel;
use App\Models\MessageTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessageTemplate>
 */
class MessageTemplateFactory extends Factory
{
    protected $model = MessageTemplate::class;

    public function definition(): array
    {
        return [
            'key' => $this->faker->unique()->slug(2),
            'channel' => CommunicationChannel::WA,
            'title' => 'Draf Pesan WhatsApp',
            'body' => 'Halo {{nama_pelatih}}, kami mengundang {{nama_sekolah}} di {{tautan_undangan}}',
        ];
    }
}
