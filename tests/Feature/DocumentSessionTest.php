<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class DocumentSessionTest extends TestCase
{
    public function test_expired_session_requires_login(): void
    {
        $this->getJson('/document-session/7')->assertUnauthorized();
    }

    public function test_different_account_cannot_resume_the_form(): void
    {
        $this->actingAs(User::factory()->make(['id' => 8]))
            ->getJson('/document-session/7')->assertForbidden();
    }

    public function test_original_account_receives_current_token_without_caching(): void
    {
        $response = $this->actingAs(User::factory()->make(['id' => 7]))
            ->withSession(['_token' => 'new-session-token'])
            ->getJson('/document-session/7');

        $response->assertOk()->assertExactJson(['token' => 'new-session-token']);
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }
}
