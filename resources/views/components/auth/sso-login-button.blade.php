@inject('sso', 'App\Services\Sso\LawangsewuSsoClient')

@if ($sso->isConfigured())
    <div {{ $attributes->merge(['class' => 'space-y-4']) }}>
        <div class="flex items-center gap-3 text-[11px] font-medium text-slate-500" aria-hidden="true">
            <span class="h-px flex-1 bg-slate-200"></span>
            <span>atau</span>
            <span class="h-px flex-1 bg-slate-200"></span>
        </div>
        <a
            href="{{ $sso->startUrl() }}"
            class="w-full inline-flex items-center justify-center gap-2 px-4 py-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-500/20 text-emerald-800 text-xs sm:text-sm font-bold tracking-wide shadow-sm transition-all duration-200 active:scale-[0.99] focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2"
        >
            <i class="ri-shield-keyhole-line text-base text-emerald-700" aria-hidden="true"></i>
            <span>Masuk dengan Lawangsewu</span>
        </a>
    </div>
@endif
