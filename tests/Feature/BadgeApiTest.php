<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BadgeApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_badges(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $create = $this->postJson('/api/badges', ['name' => 'First Badge']);
        $create->assertStatus(201);
        $id = $create->json('data.id');

        $this->getJson('/api/badges')->assertStatus(200);
        $this->getJson("/api/badges/{$id}")->assertStatus(200);
        $this->putJson("/api/badges/{$id}", ['name' => 'Updated Badge'])->assertStatus(200);
        $this->deleteJson("/api/badges/{$id}")->assertStatus(200);
    }

    public function test_non_admin_cannot_access_badges(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->getJson('/api/badges')->assertStatus(403);
    }
}
