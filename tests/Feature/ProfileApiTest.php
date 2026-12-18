<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_crud_profile(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $create = $this->postJson('/api/profiles', ['bio' => 'Hello']);
        $create->assertStatus(201);
        $id = $create->json('data.id');

        $this->getJson('/api/profiles')->assertStatus(200);
        $this->getJson("/api/profiles/{$id}")->assertStatus(200);
        $this->patchJson("/api/profiles/{$id}", ['bio' => 'Updated'])->assertStatus(200);
        $this->deleteJson("/api/profiles/{$id}")->assertStatus(200);
    }

    public function test_user_cannot_access_other_profile(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $profile = Profile::factory()->create(['user_id' => $owner->id]);

        Sanctum::actingAs($other);

        $this->getJson("/api/profiles/{$profile->id}")->assertStatus(404);
    }
}
