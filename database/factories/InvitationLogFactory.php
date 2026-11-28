<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CommunicationChannel;
use App\Models\Invitation;
use App\Models\InvitationLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvitationLog>
 */
class InvitationLogFactory extends Factory
{
    protected $model = InvitationLog::class;

    public function definition(): array
    {
        return [
            'invitation_id' => Invitation::factory(),
            'user_id' => User::factory(),
            'channel' => CommunicationChannel::WA,
            'note' => 'Menghubungi pelatih kepala mengenai kesiapan kontingen.',
            'followed_up_at' => now(),
        ];
    }
}
