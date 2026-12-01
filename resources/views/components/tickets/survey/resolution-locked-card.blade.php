@props([
    'ticket',
    'responseCount' => 0,
    'attachmentCount' => 0,
])

<div class="rounded-2xl border border-emerald-500/25 bg-white shadow-sm overflow-hidden">
    <!-- Header Bar -->
    <div class="px-5 py-3.5 bg-gradient-to-r from-slate-900 via-emerald-950 to-slate-900 text-white flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 flex items-center justify-center shrink-0">
                <i class="ri-lock-2-line text-base"></i>
            </div>
            <div>
                <h3 class="text-xs sm:text-sm font-bold tracking-tight text-white">
                    Tanggapan &amp; Hasil Penanganan Tim TI
                </h3>
                <p class="text-[11px] text-slate-300">
                    Akses jawaban &amp; berkas penyelesaian
                </p>
            </div>
        </div>

        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-400/20 border border-amber-300/30 text-amber-200 text-[11px] font-bold shrink-0">
            <i class="ri-shield-keyhole-line text-xs"></i>
            <span>Terkunci &bull; Wajib Survei</span>
        </span>
    </div>

    <!-- Blurred Preview Background + Frosted Glass Unlock Gate -->
    <div class="relative p-6 sm:p-8 bg-slate-50/80">
        <!-- Non-sensitive Visual Placeholder Skeleton (Blurred) -->
        <div aria-hidden="true" class="space-y-4 blur-[5px] select-none pointer-events-none opacity-45">
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-full bg-emerald-200 shrink-0"></div>
                <div class="flex-1 max-w-md rounded-2xl bg-emerald-50 border border-emerald-200 p-4 space-y-2">
                    <div class="h-3 w-36 rounded bg-emerald-300/70"></div>
                    <div class="h-2.5 w-full rounded bg-slate-300/80"></div>
                    <div class="h-2.5 w-4/5 rounded bg-slate-300/80"></div>
                </div>
            </div>
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-full bg-slate-200 shrink-0"></div>
                <div class="flex-1 max-w-sm rounded-2xl bg-white border border-slate-200 p-4 space-y-2">
                    <div class="h-3 w-28 rounded bg-slate-300/80"></div>
                    <div class="h-8 w-44 rounded-lg bg-emerald-200/70"></div>
                </div>
            </div>
        </div>

        <!-- Centered Frosted Glass Gate Card -->
        <div class="relative z-10 -mt-28 sm:-mt-32 mx-auto max-w-lg rounded-2xl backdrop-blur-md bg-white/90 border border-slate-200/90 shadow-xl p-6 text-center space-y-4">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-emerald-50 border border-emerald-200/80 text-emerald-700 flex items-center justify-center shadow-xs">
                <i class="ri-lock-unlock-line text-2xl"></i>
            </div>

            <div class="space-y-1.5">
                <h4 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">
                    Isi Survei untuk Membuka Jawaban
                </h4>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Aduan <span class="font-mono font-bold text-slate-900">{{ $ticket->ticket_number }}</span> telah diselesaikan oleh tim TIK. Lengkapi survei kepuasan layanan terlebih dahulu untuk membaca tanggapan dan mengunduh berkas hasilnya.
                </p>
            </div>

            @if($responseCount > 0 || $attachmentCount > 0)
                <div class="inline-flex flex-wrap items-center justify-center gap-2 px-3 py-1.5 rounded-full bg-emerald-50 border border-emerald-200/80 text-[11px] font-bold text-emerald-800">
                    <i class="ri-chat-check-line text-sm text-emerald-600"></i>
                    <span>
                        {{ $responseCount }} Tanggapan
                        @if($attachmentCount > 0)
                            &amp; {{ $attachmentCount }} Berkas Hasil
                        @endif
                        siap dibuka
                    </span>
                </div>
            @endif

            <div class="pt-1">
                <button
                    type="button"
                    data-action-url="{{ route('tickets.rating.store', $ticket) }}"
                    data-ticket-number="{{ $ticket->ticket_number }}"
                    data-ticket-subject="{{ $ticket->subject }}"
                    data-redirect-to="tickets.show"
                    onclick="window.openTicketSurveyModal(this)"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 active:bg-emerald-900 border border-emerald-600/30 text-white text-xs sm:text-sm font-bold shadow-md hover:shadow-lg transition-all active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 cursor-pointer"
                >
                    <i class="ri-star-fill text-amber-300 text-base"></i>
                    <span>Isi Survei untuk Buka Jawaban</span>
                </button>
            </div>
        </div>
    </div>
</div>
