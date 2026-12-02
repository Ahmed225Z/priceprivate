<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Merchants\FindOrCreateUser;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AuthAndPolicyTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function find_or_create_matches_provider_then_email_then_creates(): void
    {
        $a = app(FindOrCreateUser::class);

        $u1 = $a->handle('google', 'g1', 'a@x.com', 'A', null);
        $this->assertSame(User::ROLE_MERCHANT, $u1->role);

        $this->assertTrue($u1->is($a->handle('google', 'g1', 'other@x.com', 'A', null)));

        $linked = $a->handle('facebook', 'f1', 'a@x.com', 'A', null);
        $this->assertTrue($u1->is($linked));

        $noEmail = $a->handle('facebook', 'f2', null, 'B', null);
        $this->assertFalse($u1->is($noEmail));
        $this->assertNotNull($u1->fresh()->last_login_at);
    }

    #[Test]
    public function guests_are_sent_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    #[Test]
    public function user_without_merchant_goes_to_onboarding(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect('/onboarding');
    }

    #[Test]
    public function onboarding_creates_a_merchant_and_rejects_reserved_slugs(): void
    {
        $user = User::factory()->create();
        $payload = [
            'store_name' => 'محل الأمانة',
            'slug' => 'amana-store',
            'governorate' => config('egypt.governorates')[0],
            'business_type' => config('egypt.business_types')[0],
            'phone' => '01012345678',
        ];

        $this->actingAs($user)->post('/onboarding', array_merge($payload, ['slug' => 'dashboard']))->assertSessionHasErrors('slug');
        $this->actingAs($user)->post('/onboarding', array_merge($payload, ['phone' => '123']))->assertSessionHasErrors('phone');
        $this->actingAs($user)->post('/onboarding', $payload)->assertRedirect('/dashboard');

        $this->assertDatabaseHas('merchants', ['user_id' => $user->id, 'slug' => 'amana-store']);
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('محل الأمانة');
    }

    #[Test]
    public function merchant_cannot_touch_another_merchants_product(): void
    {
        $a = Merchant::factory()->create();
        $b = Merchant::factory()->create();
        $pb = Product::factory()->create(['merchant_id' => $b->id, 'category_id' => null]);

        $this->assertFalse($a->user->can('update', $pb));
        $this->assertFalse($a->user->can('delete', $pb));
        $this->assertTrue($b->user->can('update', $pb));
    }

    #[Test]
    public function facebook_login_is_hidden_until_enabled(): void
    {
        $this->get('/login')->assertOk()->assertSee('الدخول بجوجل')->assertDontSee('الدخول بفيسبوك');
        $this->get('/auth/facebook/redirect')->assertNotFound();
    }

    #[Test]
    public function google_redirect_without_credentials_shows_a_notice_instead_of_google_error(): void
    {
        config()->set('services.google.client_id', null);
        config()->set('services.google.client_secret', null);

        $this->get('/auth/google/redirect')
            ->assertRedirect(route('login'))
            ->assertSessionHas('notice');
    }

    #[Test]
    public function failed_google_exchange_shows_only_an_incident_id_and_keeps_raw_error_out(): void
    {
        $this->app['env'] = 'local';
        Socialite::shouldReceive('driver->user')->andThrow(new \RuntimeException('cURL error 60: SSL certificate problem'));

        $this->get('/auth/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHas('notice', function (string $n) {
                return str_contains($n, 'مقدرناش نكمل تسجيل الدخول')
                    && str_contains($n, 'رقم البلاغ')
                    && str_contains($n, 'RuntimeException')
                    && ! str_contains($n, 'cURL error 60');
            });

        $incident = Cache::get('oauth_incident:'.Str::after(session('notice'), ': '));
        $this->assertNotNull($incident);
        $this->assertSame('cURL error 60: SSL certificate problem', $incident['message']);
    }

    #[Test]
    public function production_incident_record_has_no_raw_message_or_provider_body(): void
    {
        $this->app['env'] = 'production';
        $body = json_encode(['error' => 'invalid_client', 'error_description' => 'secret-xyz']);
        $request = new \GuzzleHttp\Psr7\Request('POST', 'https://oauth2.googleapis.com/token');
        $ex = new ClientException('Client error: raw-msg-123', $request, new \GuzzleHttp\Psr7\Response(401, [], $body));
        Socialite::shouldReceive('driver->user')->andThrow($ex);

        $this->get('/auth/google/callback')->assertRedirect(route('login'));
        $this->assertStringNotContainsString('رقم البلاغ', (string) session('notice'));

        $found = false;
        $store = Cache::getStore();
        $reflect = $store instanceof \Illuminate\Cache\ArrayStore ? $store : null;
        $this->assertNotNull($reflect);
        $rows = (new \ReflectionProperty($reflect, 'storage'))->getValue($reflect);
        foreach ($rows as $key => $item) {
            if (str_contains($key, 'oauth_incident:')) {
                $found = true;
                $json = json_encode($item['value']);
                $this->assertStringNotContainsString('raw-msg-123', $json);
                $this->assertStringNotContainsString('secret-xyz', $json);
                $this->assertArrayNotHasKey('message', $item['value']);
                $this->assertArrayNotHasKey('response_body', $item['value']);
                $this->assertSame('invalid_client', $item['value']['error_code']);
            }
        }
        $this->assertTrue($found);
    }

    #[Test]
    public function oauth_http_failure_logs_status_and_code_but_not_the_response_body(): void
    {
        $body = json_encode(['error' => 'invalid_client', 'error_description' => 'The OAuth client was not found. secret-xyz']);
        $request = new \GuzzleHttp\Psr7\Request('POST', 'https://oauth2.googleapis.com/token');
        $ex = new ClientException('Client error: 401', $request, new \GuzzleHttp\Psr7\Response(401, [], $body));
        Socialite::shouldReceive('driver->user')->andThrow($ex);

        Log::spy();

        $this->get('/auth/google/callback')->assertRedirect(route('login'));

        Log::shouldHaveReceived('error')->withArgs(function (string $message, array $context) {
            $json = json_encode($context);

            return $context['http_status'] === 401
                && $context['error_code'] === 'invalid_client'
                && ! str_contains($json, 'secret-xyz')
                && ! str_contains($json, 'The OAuth client');
        });

        $notice = (string) session('notice');
        $this->assertStringContainsString('invalid_client', $notice);
        $this->assertStringContainsString('HTTP 401', $notice);
        $this->assertStringNotContainsString('secret-xyz', $notice);
        $this->assertStringNotContainsString('The OAuth client', $notice);
    }

    #[Test]
    public function dev_login_signs_in_seeded_users_and_rejects_unknown_names(): void
    {
        $merchantUser = User::factory()->create(['email' => 'demo@priceprivate.test', 'role' => User::ROLE_MERCHANT]);
        Merchant::factory()->create(['user_id' => $merchantUser->id]);

        $this->get('/dev/login/merchant')->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($merchantUser);

        Auth::logout();

        $admin = User::factory()->create(['email' => 'admin@priceprivate.test', 'role' => User::ROLE_ADMIN]);
        $this->get('/dev/login/admin')->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);

        $this->get('/dev/login/nobody')->assertNotFound();
    }

    #[Test]
    public function make_admin_command_creates_and_promotes_and_google_login_links_it(): void
    {
        $this->artisan('app:make-admin', ['email' => 'Boss@Example.com'])->assertSuccessful();
        $u = \App\Models\User::where('email', 'boss@example.com')->first();
        $this->assertTrue($u->isAdmin());
        $this->assertTrue($u->canAccessPanel(\Filament\Facades\Filament::getPanel('admin')));

        $m = \App\Models\User::factory()->create(['email' => 'm@example.com', 'role' => 'merchant']);
        $this->artisan('app:make-admin', ['email' => 'm@example.com'])->assertSuccessful();
        $this->assertTrue($m->fresh()->isAdmin());

        $this->artisan('app:make-admin', ['email' => 'nope'])->assertFailed();

        $linked = app(\App\Actions\Merchants\FindOrCreateUser::class)->handle('google', 'g-1', 'boss@example.com', 'Boss', null);
        $this->assertSame($u->id, $linked->id);
        $this->assertTrue($linked->isAdmin());
    }
}
