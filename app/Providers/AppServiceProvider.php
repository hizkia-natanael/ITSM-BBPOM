<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public const LAWANGSEWU_HOST = 'lawangsewu.bbpomsemarang.id';

    public const SUBDOMAIN_HOST = 'elite.bbpomsemarang.id';

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            \Filament\Auth\Http\Responses\Contracts\LogoutResponse::class,
            fn () => new class implements \Filament\Auth\Http\Responses\Contracts\LogoutResponse {
                public function toResponse($request): \Illuminate\Http\RedirectResponse
                {
                    return redirect('/login');
                }
            }
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            self::configureUrlForRequest(request());
        }

        config(['app.timezone' => 'Asia/Jakarta']);
        date_default_timezone_set('Asia/Jakarta');
        \Carbon\Carbon::setLocale('id');
        \Filament\Support\Facades\FilamentTimezone::set('Asia/Jakarta');

        if (PHP_OS_FAMILY === 'Windows' && ! getenv('OPENSSL_CONF')) {
            $candidate = dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf';
            if (file_exists($candidate)) {
                putenv("OPENSSL_CONF={$candidate}");
            }
        }
    }

    /**
     * Konfigurasikan origin URL dan asset secara dual-mode per host:
     * - Subdomain dedicated: https://elite.bbpomsemarang.id (tanpa prefix subpath, bebas CORS)
     * - Subpath portal lama: https://lawangsewu.bbpomsemarang.id/elite (atau /helpdesk)
     * - Akses langsung port / LAN: mengikuti origin request
     */
    public static function configureUrlForRequest(Request $request): void
    {
        $extractHost = static function (?string $value): string {
            if ($value === null || $value === '') {
                return '';
            }

            $first = trim(explode(',', $value)[0]);

            return strtolower(trim(explode(':', $first)[0]));
        };

        $host = strtolower($request->getHost());
        $headerHost = $extractHost($request->header('host'));
        $forwardedHost = $extractHost($request->header('x-forwarded-host'));
        $effectiveHost = $forwardedHost !== '' ? $forwardedHost : ($headerHost !== '' ? $headerHost : $host);

        $requestUri = (string) $request->server('REQUEST_URI', '');
        $lowerUri = strtolower($requestUri);
        $hasHelpdeskSubpath = $lowerUri === '/helpdesk' || str_starts_with($lowerUri, '/helpdesk/');
        $hasEliteSubpath = $lowerUri === '/elite' || str_starts_with($lowerUri, '/elite/');
        $hasUriSubpath = $hasEliteSubpath || $hasHelpdeskSubpath;

        $isSubdomain = $effectiveHost === self::SUBDOMAIN_HOST;
        $isLawangsewu = ! $isSubdomain && $effectiveHost === self::LAWANGSEWU_HOST;
        $isDirectPort = in_array($request->getPort(), [8000, 8085], true) || PHP_SAPI === 'cli-server';

        if ($isSubdomain) {
            $origin = 'https://' . self::SUBDOMAIN_HOST;

            config([
                'app.url' => $origin,
                'app.asset_url' => $origin,
                'filesystems.disks.public.url' => $origin . '/storage',
            ]);

            URL::forceScheme('https');
            URL::useOrigin($origin);
            URL::useAssetOrigin($origin);

            return;
        }

        if ($isLawangsewu) {
            $matchedPrefix = $hasHelpdeskSubpath ? '/helpdesk' : '/elite';
            $origin = 'https://' . self::LAWANGSEWU_HOST . $matchedPrefix;

            config([
                'app.url' => $origin,
                'app.asset_url' => $origin,
                'filesystems.disks.public.url' => $origin . '/storage',
            ]);

            URL::forceScheme('https');
            URL::useOrigin($origin);
            URL::useAssetOrigin($origin);
            URL::formatPathUsing(
                fn (string $path) => ($path === $matchedPrefix || str_starts_with($path, $matchedPrefix . '/'))
                    ? (substr($path, strlen($matchedPrefix)) ?: '/')
                    : $path
            );

            return;
        }

        if ($isDirectPort || ! $hasUriSubpath) {
            $scheme = ($request->isSecure() || $request->header('x-forwarded-proto') === 'https') ? 'https' : 'http';
            $origin = $scheme . '://' . $request->getHttpHost();

            config([
                'app.asset_url' => null,
                'filesystems.disks.public.url' => $origin . '/storage',
            ]);

            URL::useOrigin(null);
            URL::useAssetOrigin(null);

            if ($scheme === 'https') {
                URL::forceScheme('https');
            }

            return;
        }

        // Akses LAN lewat reverse proxy subpath (mis. http://192.168.1.254/elite)
        $matchedPrefix = $hasHelpdeskSubpath ? '/helpdesk' : '/elite';
        $scheme = ($request->isSecure() || $request->header('x-forwarded-proto') === 'https') ? 'https' : 'http';
        $origin = $scheme . '://' . $request->getHttpHost() . $matchedPrefix;

        config([
            'app.url' => $origin,
            'app.asset_url' => $origin,
            'filesystems.disks.public.url' => $origin . '/storage',
        ]);

        URL::useOrigin($origin);
        URL::useAssetOrigin($origin);

        if ($scheme === 'https') {
            URL::forceScheme('https');
        }

        URL::formatPathUsing(
            fn (string $path) => ($path === $matchedPrefix || str_starts_with($path, $matchedPrefix . '/'))
                ? (substr($path, strlen($matchedPrefix)) ?: '/')
                : $path
        );
    }
}
