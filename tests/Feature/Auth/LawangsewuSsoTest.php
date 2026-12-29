<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LawangsewuSsoTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://lawangsewu.bbpomsemarang.id';

    private const CALLBACK = 'https://elite.bbpomsemarang.id/auth/sso/callback';

    private const NIP = '198503152010121001';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.lawangsewu_sso' => [
            'base_url' => self::BASE.'/',
            'client_id' => 'elite-id',
            'client_secret' => 'elite-secret',
            'redirect_uri' => self::CALLBACK,
            'timeout' => 5,
        ]]);
    }

    private function fakeProfile(mixed $nip): void
    {
        Http::fake([
            self::BASE.'/oauth/token' => Http::response(['access_token' => 'tok-123']),
            self::BASE.'/api/me' => Http::response(['nip' => $nip]),
        ]);
    }

    private function openCallback(string $query = 'state=ok&code=kode'): TestResponse
    {
        return $this->withSession(['sso.state' => 'ok', 'sso.verifier' => 'rahasia'])->get('/auth/sso/callback?'.$query);
    }

    private function assertGagal(TestResponse $response): void
    {
        $response->assertRedirect(route('login'))->assertSessionHasErrors('sso');
        $this->assertGuest();
    }

    public function test_button_shows_on_both_login_pages_and_points_to_callback_host(): void
    {
        foreach (['/', '/login'] as $page) {
            $this->get($page)->assertOk()->assertSee('href="https://elite.bbpomsemarang.id/auth/sso/redirect"', false);
        }
    }

    public function test_button_is_hidden_and_redirect_fails_safely_when_not_configured(): void
    {
        config(['services.lawangsewu_sso.client_secret' => null]);

        $this->get('/login')->assertOk()->assertDontSee('Masuk dengan Lawangsewu');
        $this->assertGagal($this->get('/auth/sso/redirect'));
    }

    public function test_redirect_uses_pkce_s256(): void
    {
        $location = (string) $this->get('/auth/sso/redirect')->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith(self::BASE.'/oauth/authorize?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertSame([
            'client_id' => 'elite-id',
            'redirect_uri' => self::CALLBACK,
            'response_type' => 'code',
            'scope' => 'profile',
            'state' => session('sso.state'),
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', session('sso.verifier'), true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ], $query);
    }

    #[DataProvider('tujuanPerRole')]
    public function test_callback_logs_in_by_nip_and_redirects_by_role(string $role, string $tujuan): void
    {
        $user = User::factory()->create(['nip' => '19850315 201012 1 001', 'role' => $role]);
        $this->fakeProfile(self::NIP);
        $sesiLama = $this->app['session']->getId();

        $this->openCallback()->assertRedirect($tujuan)->assertSessionHas('welcome_toast', $user->name)
            ->assertSessionMissing('sso.state')->assertSessionMissing('sso.verifier');

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sesiLama, session()->getId());
        Http::assertSent(fn (Request $r) => $r->url() === self::BASE.'/oauth/token'
            && $r['code'] === 'kode' && $r['code_verifier'] === 'rahasia' && $r['client_secret'] === 'elite-secret');
        Http::assertSent(fn (Request $r) => $r->url() === self::BASE.'/api/me' && $r->hasHeader('Authorization', 'Bearer tok-123'));
    }

    public static function tujuanPerRole(): array
    {
        return ['user' => ['user', '/dashboard'], 'admin' => ['admin', '/admin'], 'ketua tim' => ['ketua_tim', '/admin']];
    }

    #[DataProvider('callbackTidakSah')]
    public function test_invalid_callback_is_rejected_without_calling_server(string $query): void
    {
        Http::fake();
        $this->assertGagal($this->openCallback($query));
        Http::assertNothingSent();
    }

    public static function callbackTidakSah(): array
    {
        return [
            'state salah' => ['state=salah&code=kode'], 'tanpa state' => ['code=kode'],
            'state array' => ['state[]=ok&code=kode'], 'tanpa kode' => ['state=ok'],
            'kode array' => ['state=ok&code[]=kode'], 'ditolak' => ['state=ok&error=access_denied'],
        ];
    }

    public function test_callback_without_session_and_replay_are_rejected(): void
    {
        $this->assertGagal($this->get('/auth/sso/callback?state=&code=kode'));

        Http::fake([self::BASE.'/oauth/token' => Http::response(['error' => 'invalid_grant'], 400)]);
        $this->assertGagal($this->openCallback());
        $this->assertGagal($this->get('/auth/sso/callback?state=ok&code=kode'));
        Http::assertSentCount(1);
    }

    public function test_server_failures_are_handled(): void
    {
        Http::fake([self::BASE.'/oauth/token' => fn () => throw new ConnectionException('timeout')]);
        $this->assertGagal($this->openCallback());
    }

    public function test_profile_failure_is_handled(): void
    {
        Http::fake([
            self::BASE.'/oauth/token' => Http::response(['access_token' => 'tok-123']),
            self::BASE.'/api/me' => Http::response([], 401),
        ]);
        $this->assertGagal($this->openCallback());
    }

    #[DataProvider('nipTidakSah')]
    public function test_shared_accounts_and_unusable_nips_are_rejected(mixed $nip): void
    {
        User::factory()->create(['nip' => 'admin', 'role' => 'admin']);
        User::factory()->create(['nip' => 'ketuatim', 'role' => 'ketua_tim']);
        User::factory()->create(['nip' => null]);
        User::factory()->create(['nip' => '']);
        $this->fakeProfile($nip);

        $this->assertGagal($this->openCallback());
        $this->assertSame(4, User::count());
    }

    public static function nipTidakSah(): array
    {
        return ['admin' => ['admin'], 'ketuatim' => ['ketuatim'], 'kosong' => [''], 'null' => [null], 'tidak terdaftar' => ['199999999999999999']];
    }

    public function test_duplicate_nip_is_rejected(): void
    {
        User::factory()->create(['nip' => self::NIP]);
        User::factory()->create(['nip' => '19850315 201012 1 001']);
        $this->fakeProfile(self::NIP);
        $this->assertGagal($this->openCallback());
    }

    public function test_portal_tile_always_asks_lawangsewu_even_when_logged_in(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $location = (string) $this->get('/auth/sso/redirect')->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith(self::BASE.'/oauth/authorize?', $location);
    }

    public function test_switching_account_replaces_previous_session(): void
    {
        $lama = User::factory()->create(['name' => 'Pegawai Lama', 'nip' => '199001012015011001', 'role' => 'admin']);
        $baru = User::factory()->create(['name' => 'Pegawai Baru', 'nip' => self::NIP, 'role' => 'user']);
        $this->fakeProfile(self::NIP);

        $this->actingAs($lama)->withSession(['data_lama' => 'x']);
        $this->openCallback()->assertRedirect('/dashboard')->assertSessionMissing('data_lama')
            ->assertSessionHas('welcome_toast', $baru->name);

        $this->assertAuthenticatedAs($baru);
        $this->get('/dashboard')->assertOk()->assertSee($baru->name)->assertDontSee($lama->name);
    }

    public function test_same_account_keeps_session(): void
    {
        $user = User::factory()->create(['nip' => self::NIP, 'role' => 'user']);
        $this->fakeProfile(self::NIP);

        $this->actingAs($user)->withSession(['_token' => 'token-form']);
        $this->openCallback()->assertRedirect('/dashboard')->assertSessionHas('_token', 'token-form');
        $this->assertAuthenticatedAs($user);
    }

    public function test_unregistered_account_does_not_fall_back_to_previous_user(): void
    {
        $this->actingAs(User::factory()->create(['nip' => '199001012015011001', 'role' => 'admin']));
        $this->fakeProfile(self::NIP);
        $this->assertGagal($this->openCallback());
        $this->get('/login')->assertOk()->assertSee('NIP Anda belum terdaftar di ELITE');
    }

    public function test_forged_callback_cannot_log_out_current_user(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user);
        $this->openCallback('state=salah&code=kode')->assertSessionHasErrors('sso');
        $this->assertAuthenticatedAs($user);
    }

    public function test_presence_polling_does_not_exhaust_sso_limit(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->get('/presence/online');
        }
        $this->get('/presence/online')->assertStatus(429);
        $this->get('/auth/sso/redirect')->assertHeader('X-RateLimit-Remaining', 119);
    }

    public function test_profile_cannot_take_nip_of_another_account(): void
    {
        User::factory()->create(['nip' => self::NIP]);
        $user = User::factory()->create(['nip' => '199001012015011001']);
        $data = ['name' => $user->name, 'email' => $user->email];

        $this->actingAs($user)->patch('/profile', $data + ['nip' => '19850315 201012 1 001'])->assertSessionHasErrors('nip');
        $this->actingAs($user)->patch('/profile', $data + ['nip' => '199001012015011001'])->assertSessionHasNoErrors();
        $this->assertSame('199001012015011001', $user->fresh()->nip);
    }
}
