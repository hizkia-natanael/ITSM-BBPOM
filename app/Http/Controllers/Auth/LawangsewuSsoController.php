<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\RedirectAfterLogin;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Sso\LawangsewuSsoClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LawangsewuSsoController extends Controller
{
    public function __construct(private readonly LawangsewuSsoClient $sso) {}

    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->sso->isConfigured()) {
            return $this->fail('SSO Lawangsewu belum dikonfigurasi. Silakan masuk menggunakan akun ELITE.');
        }

        $state = Str::random(40);
        $verifier = Str::random(64);
        $request->session()->put(['sso.state' => $state, 'sso.verifier' => $verifier]);

        return redirect()->away($this->sso->authorizeUrl($state, $verifier));
    }

    public function callback(Request $request, RedirectAfterLogin $redirectAfterLogin): RedirectResponse
    {
        // Sekali pakai: diambil lebih dulu supaya callback yang gagal tidak bisa diulang.
        $state = $request->session()->pull('sso.state');
        $verifier = $request->session()->pull('sso.verifier');

        if (! $this->sso->isConfigured()) {
            return $this->fail('SSO Lawangsewu belum dikonfigurasi. Silakan masuk menggunakan akun ELITE.');
        }

        $returnedState = $request->query('state');
        if (! $this->isFilled($state) || ! $this->isFilled($verifier)
            || ! $this->isFilled($returnedState) || ! hash_equals($state, $returnedState)) {
            return $this->fail('Sesi SSO tidak valid atau sudah kedaluwarsa. Silakan ulangi proses masuk.');
        }

        $code = $request->query('code');
        if ($request->has('error') || ! $this->isFilled($code)) {
            return $this->failAndLogout($request, 'Proses masuk melalui Lawangsewu dibatalkan atau ditolak.');
        }

        $token = $this->sso->exchangeCode($code, $verifier);
        $nip = $token === null ? null : $this->sso->fetchNip($token);
        if ($nip === null) {
            return $this->failAndLogout($request, 'Gagal memverifikasi akun dengan server Lawangsewu. Silakan coba lagi.');
        }

        // Cocokkan hanya lewat NIP, tanpa membuat akun otomatis, dan tolak NIP ganda.
        $users = User::whereRaw("REPLACE(nip, ' ', '') = ?", [$nip])->limit(2)->get();
        if ($users->isEmpty()) {
            return $this->failAndLogout($request, 'NIP Anda belum terdaftar di ELITE. Silakan hubungi admin ELITE.');
        }
        if ($users->count() > 1) {
            Log::warning('SSO Lawangsewu: NIP ganda di tabel users.', ['user_ids' => $users->modelKeys()]);

            return $this->failAndLogout($request, 'NIP Anda terdaftar pada lebih dari satu akun. Silakan hubungi admin ELITE.');
        }

        $user = $users->first();
        // Orang yang sama: sesi dibiarkan supaya formulir di tab lain tidak kedaluwarsa.
        if (Auth::id() !== $user->id) {
            $this->endSession($request);
            Auth::login($user);
            $request->session()->regenerate();
        }

        return $redirectAfterLogin($request, $user);
    }

    private function isFilled(mixed $value): bool
    {
        return is_string($value) && $value !== '';
    }

    /** Identitas dari Lawangsewu tidak bisa dipastikan, jadi sesi pegawai sebelumnya tidak boleh diteruskan. */
    private function failAndLogout(Request $request, string $message): RedirectResponse
    {
        $this->endSession($request);

        return $this->fail($message);
    }

    private function endSession(Request $request): void
    {
        if (Auth::check()) {
            Auth::logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['sso' => $message]);
    }
}
