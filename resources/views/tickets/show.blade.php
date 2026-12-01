<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Dashboard', 'url' => route('dashboard')],
                    ['label' => 'Daftar Pengaduan', 'url' => route('tickets.index')],
                    ['label' => $ticket->ticket_number, 'mono' => true]
                ]" />

                <!-- Ticket Identifier & Subject Header -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <div x-data="{ copied: false }" class="inline-flex items-center gap-1.5">
                        <span class="font-mono text-xs font-bold bg-slate-900 text-white px-3 py-1 rounded-lg tracking-wider shadow-xs">
                            {{ $ticket->ticket_number }}
                        </span>
                        <button 
                            @click="navigator.clipboard.writeText('{{ $ticket->ticket_number }}'); copied = true; setTimeout(() => copied = false, 2000)" 
                            type="button" 
                            class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-semibold text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 hover:text-slate-900 transition-colors shadow-xs"
                            title="Salin Nomor Tiket"
                        >
                            <i x-show="!copied" class="ri-file-copy-line text-xs"></i>
                            <i x-show="copied" class="ri-check-line text-emerald-600 text-xs" x-cloak></i>
                            <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                        </button>
                    </div>

                    <x-ticket-status-badge :status="$ticket->status" :handler="$ticket->handledBy" />

                    <x-ticket-category-badge :ticket="$ticket" :category="$ticket->category" :full="true" class="text-xs px-3 py-1" />
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-2.5">
                    {{ $ticket->subject }}
                </h1>
            </div>

            <!-- Header Actions -->
            <div class="flex items-center gap-2.5 self-start md:self-center shrink-0 print:hidden">
                <a 
                    href="{{ route('tickets.index') }}" 
                    class="inline-flex items-center gap-2 px-4 py-2.5 border border-slate-300 rounded-xl text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 hover:text-slate-900 transition-all shadow-xs hover:shadow"
                >
                    <i class="ri-arrow-left-line text-sm"></i>
                    <span>Kembali ke Riwayat</span>
                </a>
            </div>
        </div>
    </x-slot>

    <!-- Print Slip Official Header (Visible ONLY during print) -->
    <x-tickets.print-header :ticket="$ticket" />

    <div class="space-y-6">
        <!-- Status Tracking Stepper / Progress Bar (Atomic Component) -->
        <x-ticket-status-stepper :ticket="$ticket" />

        <!-- Customer Satisfaction Survey (Atomic Components) -->
        @if($ticket->status === 'selesai')
            <x-tickets.survey.survey-prompt-banner :ticket="$ticket" />
            <x-tickets.survey.survey-completed-card :ticket="$ticket" />
        @endif

        <!-- Two-Column Enterprise Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <!-- Left Primary Column (8 cols): Detail Tiket, Form Spec, Attachment, Discussion -->
            <div class="lg:col-span-8 space-y-6">
                <!-- Unified Enterprise Specification Card (Seluruh 12 Katalog Layanan Terpadu) -->
                <x-ticket-specification-card :ticket="$ticket" />

                <!-- Percakapan WhatsApp Style / Frosted Resolution Gate -->
                <div class="print:hidden">
                    @if(!empty($isResolutionLocked))
                        <x-tickets.survey.resolution-locked-card
                            :ticket="$ticket"
                            :response-count="$lockedResponseSummary['responses'] ?? 0"
                            :attachment-count="$lockedResponseSummary['attachments'] ?? 0"
                        />
                    @else
                        <x-ticket-conversation-stream :ticket="$ticket" />
                    @endif
                </div>
            </div>

            <!-- Right Sidebar Column (4 cols): Metadata, Pemohon, Helpdesk Info -->
            <div class="lg:col-span-4 space-y-6">
                <!-- Ringkasan Status & ITSM Metadata -->
                <x-tickets.metadata-card :ticket="$ticket" />

                <!-- Profil Pemohon -->
                <x-tickets.requester-card :user="$ticket->user" />

                <!-- Profil Petugas IT Penanggung Jawab -->
                <x-ticket-handler-card :handler="$ticket->handledBy" :status="$ticket->status" />
            </div>
        </div>

        <!-- Official Print View Signature Section (Visible ONLY during print) -->
        <x-tickets.print-signature :ticket="$ticket" />
    </div>
</x-app-layout>
