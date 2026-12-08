<?php

declare(strict_types=1);

use App\Enums\InvitationStatus;
use App\Enums\SeedingPot;
use App\Enums\UserRole;
use App\Filament\Resources\InvitationResource;
use App\Filament\Resources\MessageTemplateResource;
use App\Models\Invitation;
use App\Models\MessageTemplate;
use App\Models\School;
use App\Models\Tournament;
use App\Models\User;
use App\Services\WhatsAppLinkBuilder;
use Database\Seeders\DocumentTemplateSeeder;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(DocumentTemplateSeeder::class);
    $this->seed(MessageTemplateSeeder::class);
});

test('school can view invitation page via magic link and status transitions to opened', function () {
    $tournament = Tournament::factory()->create(['name' => 'Basketball Jamboree 2027']);
    $school = School::factory()->create(['name' => 'SMAN 9 Bandung', 'city' => 'Kota Bandung']);

    $invitation = Invitation::factory()->create([
        'tournament_id' => $tournament->id,
        'school_id' => $school->id,
        'status' => InvitationStatus::SENT,
        'suggested_pot' => SeedingPot::POT_1,
    ]);

    expect($invitation->status)->toBe(InvitationStatus::SENT);

    // Visiting the magic link
    $response = $this->get(route('invitations.show', ['token' => $invitation->token]));

    $response->assertSuccessful();
    $response->assertSee('SMAN 9 Bandung');
    $response->assertSee('Pot 1 (Top Seed)');

    // Refresh model to check auto status transition
    $invitation->refresh();
    expect($invitation->status)->toBe(InvitationStatus::OPENED)
        ->and($invitation->responded_at)->not->toBeNull();
});

test('school can download official invitation letter pdf', function () {
    $invitation = Invitation::factory()->create();

    $response = $this->get(route('invitations.pdf', ['token' => $invitation->token]));

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/pdf');
});

test('whatsapp link builder generates valid encoded wa.me url', function () {
    $school = School::factory()->create([
        'name' => 'SMAN 1 Cirebon',
        'contact_name' => 'Coach Bambang',
        'phone' => '081234567890',
    ]);

    $invitation = Invitation::factory()->create([
        'school_id' => $school->id,
    ]);

    $template = MessageTemplate::where('key', 'wa_coach_initial')->firstOrFail();
    $builder = app(WhatsAppLinkBuilder::class);

    $link = $builder->build($invitation, $template);

    expect($link)->not->toBeNull()
        ->and($link)->toStartWith('https://wa.me/6281234567890?text=')
        ->and($link)->toContain(rawurlencode('Coach Bambang'))
        ->and($link)->toContain(rawurlencode('SMAN 1 Cirebon'));
});

test('committee and super admin can access invitation and message template resources', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::SUPER_ADMIN->value);

    $this->actingAs($admin, 'admin');

    $this->get(InvitationResource::getUrl('index'))->assertSuccessful();
    $this->get(MessageTemplateResource::getUrl('index'))->assertSuccessful();
});
