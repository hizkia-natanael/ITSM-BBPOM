<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Http\Request;
use Tests\TestCase;

class DualModeRoutingTest extends TestCase
{
    public function test_subdomain_elite_overrides_app_and_asset_origin_without_subpath(): void
    {
        config([
            'app.url' => 'https://lawangsewu.bbpomsemarang.id/elite',
            'app.asset_url' => 'https://lawangsewu.bbpomsemarang.id/elite',
        ]);

        $request = Request::create('/login', 'GET', [], [], [], [
            'HTTP_HOST' => 'elite.bbpomsemarang.id',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'REQUEST_URI' => '/login',
        ]);

        AppServiceProvider::configureUrlForRequest($request);

        $this->assertSame('https://elite.bbpomsemarang.id', config('app.url'));
        $this->assertSame('https://elite.bbpomsemarang.id', config('app.asset_url'));
        $this->assertSame('https://elite.bbpomsemarang.id/admin', url('/admin'));
        $this->assertSame('https://elite.bbpomsemarang.id/build/assets/app.js', asset('build/assets/app.js'));
        $this->assertSame(
            'https://elite.bbpomsemarang.id/admin/backup/google/callback',
            route('admin.backup.google.callback')
        );
    }

    public function test_subdomain_via_x_forwarded_host_uses_elite_origin(): void
    {
        config([
            'app.url' => 'https://lawangsewu.bbpomsemarang.id/elite',
            'app.asset_url' => 'https://lawangsewu.bbpomsemarang.id/elite',
        ]);

        $request = Request::create('/admin', 'GET', [], [], [], [
            'HTTP_HOST' => '127.0.0.1:8085',
            'HTTP_X_FORWARDED_HOST' => 'elite.bbpomsemarang.id',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'REQUEST_URI' => '/admin',
        ]);

        AppServiceProvider::configureUrlForRequest($request);

        $this->assertSame('https://elite.bbpomsemarang.id/admin', url('/admin'));
        $this->assertSame('https://elite.bbpomsemarang.id/images/logo-bpom.png', asset('images/logo-bpom.png'));
    }

    public function test_lawangsewu_subpath_preserves_elite_prefix_without_duplication(): void
    {
        $request = Request::create('/elite/login', 'GET', [], [], [], [
            'HTTP_HOST' => 'lawangsewu.bbpomsemarang.id',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'REQUEST_URI' => '/elite/login',
        ]);

        AppServiceProvider::configureUrlForRequest($request);

        $this->assertSame('https://lawangsewu.bbpomsemarang.id/elite', config('app.url'));
        $this->assertSame('https://lawangsewu.bbpomsemarang.id/elite/admin', url('/admin'));
        $this->assertSame('https://lawangsewu.bbpomsemarang.id/elite/admin', url('/elite/admin'));
        $this->assertSame(
            'https://lawangsewu.bbpomsemarang.id/elite/build/assets/app.js',
            asset('build/assets/app.js')
        );
    }

    public function test_lawangsewu_helpdesk_subpath_uses_helpdesk_prefix(): void
    {
        $request = Request::create('/helpdesk/login', 'GET', [], [], [], [
            'HTTP_HOST' => 'lawangsewu.bbpomsemarang.id',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'REQUEST_URI' => '/helpdesk/login',
        ]);

        AppServiceProvider::configureUrlForRequest($request);

        $this->assertSame('https://lawangsewu.bbpomsemarang.id/helpdesk/admin', url('/admin'));
        $this->assertSame(
            'https://lawangsewu.bbpomsemarang.id/helpdesk/build/assets/app.js',
            asset('build/assets/app.js')
        );
    }

    public function test_direct_lan_port_clears_subpath_asset_origin(): void
    {
        config([
            'app.url' => 'https://lawangsewu.bbpomsemarang.id/elite',
            'app.asset_url' => 'https://lawangsewu.bbpomsemarang.id/elite',
        ]);

        $request = Request::create('http://192.168.1.254:8085/login', 'GET', [], [], [], [
            'HTTP_HOST' => '192.168.1.254:8085',
            'SERVER_PORT' => 8085,
            'REQUEST_URI' => '/login',
        ]);

        AppServiceProvider::configureUrlForRequest($request);

        $this->assertNull(config('app.asset_url'));
        $this->assertSame('http://192.168.1.254:8085/storage', config('filesystems.disks.public.url'));
    }
}
