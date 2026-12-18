<?php

namespace Tests\Feature;

use App\Models\Reading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReadingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_crud_readings_and_board(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $create = $this->postJson('/api/readings', ['title' => 'My Reading']);
        $create->assertStatus(201);
        $id = $create->json('data.id');

        $this->getJson('/api/readings')->assertStatus(200);
        $this->getJson("/api/readings/{$id}")->assertStatus(200);
        $this->putJson("/api/readings/{$id}", ['title' => 'Updated Reading'])->assertStatus(200);
        $this->getJson('/api/readings/board')->assertStatus(200);
        $this->deleteJson("/api/readings/{$id}")->assertStatus(200);
    }

    public function test_user_cannot_access_other_reading(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $reading = Reading::factory()->create(['user_id' => $owner->id]);

        Sanctum::actingAs($other);

        $this->getJson("/api/readings/{$reading->id}")->assertStatus(404);
    }
}
