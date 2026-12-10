<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Backfill resolved_at on legacy selesai/ditolak tickets that were closed before resolved_at existed.
     */
    public function up(): void
    {
        $legacyTickets = DB::table('tickets')
            ->whereIn('status', ['selesai', 'ditolak'])
            ->whereNull('resolved_at')
            ->get(['id', 'status', 'updated_at', 'created_at']);

        foreach ($legacyTickets as $ticket) {
            $eventTime = DB::table('ticket_events')
                ->where('ticket_id', $ticket->id)
                ->where('type', 'status')
                ->where('status', $ticket->status)
                ->orderByDesc('created_at')
                ->value('created_at');

            DB::table('tickets')
                ->where('id', $ticket->id)
                ->update([
                    'resolved_at' => $eventTime ?? $ticket->updated_at ?? $ticket->created_at,
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data backfill only; leave existing resolved_at values intact on rollback.
    }
};
