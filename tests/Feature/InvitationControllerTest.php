<?php

namespace Tests\Feature;

use App\Mail\InvitationMail;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InvitationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_inviter_sends_an_email_with_the_token_url(): void
    {
        Mail::fake();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/invite', [
                'name' => 'Invitee',
                'email' => 'invitee@example.com',
            ])
            ->assertCreated()
            ->assertJson([
                'message' => 'Invitation sent',
            ]);

        $invitation = Invitation::query()->firstOrFail();

        Mail::assertSent(InvitationMail::class, function (InvitationMail $mail) use ($invitation) {
            return $mail->hasTo($invitation->email)
                && $mail->acceptUrl === 'http://localhost:5173/invite/accept/'.$invitation->token;
        });
    }

    public function test_invitation_can_be_accepted_using_its_url_token(): void
    {
        $invitation = Invitation::create([
            'name' => 'Invitee',
            'email' => 'invitee@example.com',
            'token' => 'invitation-token',
        ]);
        $url = '/api/invite/accept/'.$invitation->token;

        $this->getJson($url)
            ->assertOk()
            ->assertJson([
                'name' => 'Invitee',
                'email' => 'invitee@example.com',
            ]);

        $this->postJson($url, [
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ])
            ->assertOk()
            ->assertJsonPath('email', 'invitee@example.com');

        $this->assertDatabaseHas('users', [
            'email' => 'invitee@example.com',
        ]);
        $user = User::query()->where('email', 'invitee@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('secure-password', $user->password));
        $this->assertNotSame('secure-password', $user->password);
        $this->assertDatabaseHas('invitations', [
            'id' => $invitation->id,
            'accepted' => true,
        ]);
    }

    public function test_unauthenticated_user_cannot_send_an_invitation(): void
    {
        $this->postJson('/api/invite', [
            'name' => 'Invitee',
            'email' => 'invitee@example.com',
        ])->assertUnauthorized();
    }

    public function test_authenticated_user_can_resend_a_pending_invitation(): void
    {
        Mail::fake();

        $invitation = Invitation::create([
            'name' => 'Invitee',
            'email' => 'invitee@example.com',
            'token' => 'old-invitation-token',
        ]);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/invite/resend', [
                'email' => $invitation->email,
            ])
            ->assertOk()
            ->assertJson([
                'message' => 'Invitation resent',
            ]);

        $invitation->refresh();
        $this->assertNotSame('old-invitation-token', $invitation->token);

        Mail::assertSent(InvitationMail::class, function (InvitationMail $mail) use ($invitation) {
            return $mail->hasTo($invitation->email)
                && $mail->acceptUrl === 'http://localhost:5173/invite/accept/'.$invitation->token;
        });
    }

    public function test_accepted_invitation_cannot_be_resent(): void
    {
        Invitation::create([
            'name' => 'Invitee',
            'email' => 'invitee@example.com',
            'token' => 'accepted-invitation-token',
            'accepted' => true,
        ]);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/invite/resend', [
                'email' => 'invitee@example.com',
            ])
            ->assertNotFound();
    }

    public function test_authenticated_user_can_fetch_invitations_without_tokens(): void
    {
        Invitation::create([
            'name' => 'Invitee',
            'email' => 'invitee@example.com',
            'token' => 'private-invitation-token',
        ]);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/invitations')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment([
                'name' => 'Invitee',
                'email' => 'invitee@example.com',
                'accepted' => false,
            ])
            ->assertJsonMissing(['token' => 'private-invitation-token']);
    }

    public function test_unauthenticated_user_cannot_fetch_invitations(): void
    {
        $this->getJson('/api/invitations')->assertUnauthorized();
    }
}
