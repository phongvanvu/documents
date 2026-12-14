<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityDefaultsTest extends TestCase
{
    public function test_guest_redirect_has_security_headers(): void
    {
        $this->get('/')
            ->assertRedirect('/login')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_existing_frame_policy_is_preserved(): void
    {
        Route::get('/frame-policy', fn () => response('')->header('X-Frame-Options', 'DENY'));

        $this->get('/frame-policy')->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_production_disables_debug_and_defaults_to_secure_cookies(): void
    {
        $originalEnvironment = $_ENV;
        $server = $_SERVER;

        try {
            $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'production';
            $_SERVER['APP_DEBUG'] = $_ENV['APP_DEBUG'] = 'true';
            unset($_SERVER['SESSION_SECURE_COOKIE'], $_ENV['SESSION_SECURE_COOKIE']);

            $this->assertFalse((require config_path('app.php'))['debug']);
            $this->assertTrue((require config_path('session.php'))['secure']);

            $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'local';
            $this->assertTrue((require config_path('app.php'))['debug']);
            $this->assertNull((require config_path('session.php'))['secure']);
        } finally {
            $_ENV = $originalEnvironment;
            $_SERVER = $server;
        }
    }
}
