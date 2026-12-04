<?php

namespace Tests\Feature;

use App\Http\Middleware\SecretAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['finance.access_key' => 'kunci-rahasia-panjang']);
    }

    public function test_dashboard_hidden_without_cookie(): void
    {
        $this->get('/')->assertNotFound();
        $this->get('/transaksi')->assertNotFound();
    }

    public function test_wrong_key_is_404(): void
    {
        $this->get('/masuk/salah')->assertNotFound();
    }

    public function test_correct_key_sets_cookie_and_opens_dashboard(): void
    {
        $res = $this->get('/masuk/kunci-rahasia-panjang');
        $res->assertRedirect(route('dashboard'));
        $res->assertCookie(SecretAccess::COOKIE, SecretAccess::token());

        $this->withCookie(SecretAccess::COOKIE, SecretAccess::token())->get('/')->assertOk();
    }

    public function test_production_without_key_refuses(): void
    {
        config(['finance.access_key' => null]);
        $this->app['env'] = 'production';
        $this->get('/')->assertStatus(503);
    }
}
