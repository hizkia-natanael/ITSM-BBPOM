<?php

namespace App\Services\Tickets;

use App\Models\Ticket;
use Carbon\Carbon;

class TicketCompletionPresenter
{
    public const TERMINAL_STATUSES = ['selesai', 'ditolak'];

    /**
     * Ambil waktu selesai efektif untuk tiket yang berstatus selesai/ditolak.
     */
    public static function effectiveResolvedAt(Ticket $ticket): ?Carbon
    {
        if (!in_array($ticket->status, self::TERMINAL_STATUSES, true)) {
            return null;
        }

        $timestamp = $ticket->resolved_at ?? $ticket->updated_at;

        return $timestamp ? Carbon::parse($timestamp)->timezone('Asia/Jakarta') : null;
    }

    /**
     * Format tanggal selesai ke timezone Asia/Jakarta.
     */
    public static function formatDateTime(Ticket $ticket, string $format = 'd/m/Y H:i', string $fallback = '-'): string
    {
        $resolvedAt = self::effectiveResolvedAt($ticket);

        return $resolvedAt ? $resolvedAt->format($format) : $fallback;
    }

    /**
     * Hitung durasi penanganan ringkas dari waktu masuk sampai selesai/ditolak.
     */
    public static function formatDuration(Ticket $ticket, bool $withPrefix = true): ?string
    {
        $resolvedAt = self::effectiveResolvedAt($ticket);
        if (!$resolvedAt || !$ticket->created_at) {
            return null;
        }

        $createdAt = Carbon::parse($ticket->created_at)->timezone('Asia/Jakarta');
        $totalMinutes = max(0, (int) $createdAt->diffInMinutes($resolvedAt));

        $human = self::humanizeMinutes($totalMinutes);
        if (!$withPrefix) {
            return $human;
        }

        $prefix = $ticket->status === 'ditolak' ? 'Ditolak dalam ' : 'Selesai dalam ';

        return $prefix . $human;
    }

    private static function humanizeMinutes(int $totalMinutes): string
    {
        if ($totalMinutes < 1) {
            return '< 1 mnt';
        }

        $days = intdiv($totalMinutes, 1440);
        $hours = intdiv($totalMinutes % 1440, 60);
        $minutes = $totalMinutes % 60;

        $parts = [];
        if ($days > 0) {
            $parts[] = "{$days} hr";
        }
        if ($hours > 0) {
            $parts[] = "{$hours} jam";
        }
        if ($minutes > 0 && $days === 0) {
            $parts[] = "{$minutes} mnt";
        }

        return implode(' ', $parts);
    }
}
