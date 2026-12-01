@props(['pendingSurveyTickets' => collect()])

@if($pendingSurveyTickets->isNotEmpty())
    <x-tickets.survey.survey-modal-script />

    <div
        x-data="ticketSurveyData({ redirectTo: 'dashboard' })"
        @open-survey-modal.window="openModal($event.detail)"
        @keydown.escape.window="closeModal()"
        class="rounded-2xl border border-amber-300/80 bg-gradient-to-br from-amber-50/90 via-white to-emerald-50/60 p-5 sm:p-6 shadow-sm space-y-4"
    >
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-start sm:items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-amber-500/15 border border-amber-400/40 text-amber-700 flex items-center justify-center shrink-0">
                    <i class="ri-survey-line text-2xl"></i>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">
                            Wajib Isi Survei Kepuasan Layanan
                        </h3>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300/80">
                            <i class="ri-error-warning-line text-xs"></i>
                            <span>{{ $pendingSurveyTickets->count() }} Tiket Belum Dinilai</span>
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                        Jawaban dan hasil penanganan untuk tiket selesai di bawah ini siap dibuka setelah Anda mengisi survei kepuasan layanan.
                    </p>
                </div>
            </div>
        </div>

        <x-tickets.survey.pending-survey-queue :tickets="$pendingSurveyTickets" redirect-to="dashboard" />

        <x-tickets.survey.survey-modal redirect-to="dashboard" />
    </div>
@endif
