<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_fetch_all_users_without_passwords(): void
    {
        $requester = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($requester, 'sanctum')
            ->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment([
                'id' => $otherUser->id,
                'name' => $otherUser->name,
                'email' => $otherUser->email,
            ])
            ->assertJsonMissingPath('0.password');
    }

    public function test_unauthenticated_user_cannot_fetch_users(): void
    {
        $this->getJson('/api/users')->assertUnauthorized();
    }
}
