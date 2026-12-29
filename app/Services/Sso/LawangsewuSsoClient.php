<?php

namespace App\Services\Sso;

use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/** Klien OAuth2 (authorization code + PKCE S256) untuk portal Lawangsewu. */
class LawangsewuSsoClient
{
    public function isConfigured(): bool
    {
        return collect(['base_url', 'client_id', 'client_secret', 'redirect_uri'])
            ->every(fn (string $key): bool => filled($this->config($key)));
    }

    /**
     * Alamat awal SSO, selalu di host yang sama dengan callback: ELITE juga dibuka lewat
     * lawangsewu/elite dan IP lokal, sedangkan state PKCE tersimpan di sesi per host.
     */
    public function startUrl(): string
    {
        return Str::beforeLast($this->config('redirect_uri'), '/callback').'/redirect';
    }

    public function authorizeUrl(string $state, string $verifier): string
    {
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        return $this->url('/oauth/authorize').'?'.http_build_query([
            'client_id' => $this->config('client_id'),
            'redirect_uri' => $this->config('redirect_uri'),
            'response_type' => 'code',
            'scope' => 'profile',
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ]);
    }

    public function exchangeCode(string $code, string $verifier): ?string
    {
        $token = $this->send('token', fn (PendingRequest $http) => $http->asForm()->post($this->url('/oauth/token'), [
            'grant_type' => 'authorization_code',
            'client_id' => $this->config('client_id'),
            'client_secret' => $this->config('client_secret'),
            'redirect_uri' => $this->config('redirect_uri'),
            'code' => $code,
            'code_verifier' => $verifier,
        ]))?->json('access_token');

        return is_string($token) && $token !== '' ? $token : null;
    }

    /** NIP tanpa spasi, atau null bila profil gagal diambil atau NIP bukan angka. */
    public function fetchNip(string $accessToken): ?string
    {
        $nip = $this->send('profile', fn (PendingRequest $http) => $http->withToken($accessToken)->get($this->url('/api/me')))
            ?->json('nip');
        $nip = is_string($nip) ? (string) preg_replace('/\s+/', '', $nip) : '';

        // Hanya angka: akun bersama (NIP "admin" dan "ketuatim") tidak boleh dimasuki lewat SSO.
        return ctype_digit($nip) ? $nip : null;
    }

    /** @param Closure(PendingRequest): Response $request */
    private function send(string $step, Closure $request): ?Response
    {
        try {
            $response = $request(Http::acceptJson()->timeout(max(1, (int) $this->config('timeout'))));
        } catch (Throwable $e) {
            Log::warning("SSO Lawangsewu: {$step} tidak dapat dihubungi.", ['message' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning("SSO Lawangsewu: {$step} ditolak.", ['status' => $response->status()]);

            return null;
        }

        return $response;
    }

    private function url(string $path): string
    {
        return rtrim($this->config('base_url'), '/').$path;
    }

    private function config(string $key): string
    {
        return (string) config("services.lawangsewu_sso.{$key}");
    }
}
