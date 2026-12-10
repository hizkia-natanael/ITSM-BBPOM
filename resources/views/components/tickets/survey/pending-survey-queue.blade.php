@props(['tickets', 'redirectTo' => 'dashboard'])

<div class="divide-y divide-slate-200/70 rounded-xl border border-slate-200/80 bg-white/95 overflow-hidden shadow-2xs">
    @foreach($tickets as $pendingTicket)
        @php
            $resolvedAt = ($pendingTicket->resolved_at ?? $pendingTicket->updated_at)
                ?->copy()
                ->timezone('Asia/Jakarta')
                ->translatedFormat('d M Y, H:i');
        @endphp

        <div class="p-3.5 sm:px-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 hover:bg-emerald-50/35 transition-colors">
            <div class="min-w-0 space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded-md bg-slate-900 text-white tracking-wide">
                        {{ $pendingTicket->ticket_number }}
                    </span>
                    <x-ticket-category-badge :ticket="$pendingTicket" :category="$pendingTicket->category" />
                    @if($resolvedAt)
                        <span class="text-[11px] font-medium text-slate-400 inline-flex items-center gap-1">
                            <i class="ri-checkbox-circle-line text-emerald-600"></i>
                            <span>Selesai {{ $resolvedAt }} WIB</span>
                        </span>
                    @endif
                </div>
                <p class="text-xs sm:text-sm font-bold text-slate-900 truncate">
                    {{ $pendingTicket->subject }}
                </p>
            </div>

            <div class="flex items-center gap-2 shrink-0 self-start sm:self-center">
                <a
                    href="{{ route('tickets.show', $pendingTicket) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 hover:text-slate-900 text-xs font-semibold transition-all"
                >
                    <i class="ri-eye-line text-sm"></i>
                    <span>Detail</span>
                </a>
                <button
                    type="button"
                    data-action-url="{{ route('tickets.rating.store', $pendingTicket) }}"
                    data-ticket-number="{{ $pendingTicket->ticket_number }}"
                    data-ticket-subject="{{ $pendingTicket->subject }}"
                    data-redirect-to="{{ $redirectTo }}"
                    onclick="window.openTicketSurveyModal(this)"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 active:bg-emerald-900 text-white text-xs font-bold shadow-xs hover:shadow transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 cursor-pointer"
                >
                    <i class="ri-star-fill text-amber-300 text-sm"></i>
                    <span>Isi Survei</span>
                </button>
            </div>
        </div>
    @endforeach
</div>
