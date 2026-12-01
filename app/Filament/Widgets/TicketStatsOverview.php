<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TicketStatsOverview extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '15s';

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int|array|null
    {
        return [
            'default' => 1,
            'sm' => 2,
            'md' => 3,
            'xl' => 6,
        ];
    }

    protected function getStats(): array
    {
        $trends = $this->buildMonthlyTrends();
        $countsByStatus = Ticket::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $totalCount = (int) $countsByStatus->sum();

        $cards = [
            'total' => ['label' => 'Total Pengaduan', 'desc' => 'Seluruh tiket masuk', 'icon' => 'heroicon-m-ticket', 'color' => 'primary', 'status' => null, 'count' => $totalCount],
            'pending' => ['label' => 'Tiket Pending', 'desc' => 'Menunggu verifikasi admin', 'icon' => 'heroicon-m-clock', 'color' => 'warning', 'status' => 'pending', 'count' => (int) ($countsByStatus['pending'] ?? 0)],
            'diterima' => ['label' => 'Tiket Diterima', 'desc' => 'Disetujui & masuk antrean', 'icon' => 'heroicon-m-inbox-arrow-down', 'color' => 'primary', 'status' => 'diterima', 'count' => (int) ($countsByStatus['diterima'] ?? 0)],
            'diproses' => ['label' => 'Tiket Diproses', 'desc' => 'Sedang ditangani teknisi', 'icon' => 'heroicon-m-arrow-path', 'color' => 'info', 'status' => 'diproses', 'count' => (int) ($countsByStatus['diproses'] ?? 0)],
            'selesai' => ['label' => 'Tiket Selesai', 'desc' => 'Kendala berhasil tuntas', 'icon' => 'heroicon-m-check-circle', 'color' => 'success', 'status' => 'selesai', 'count' => (int) ($countsByStatus['selesai'] ?? 0)],
            'ditolak' => ['label' => 'Tiket Ditolak', 'desc' => 'Permohonan dibatalkan', 'icon' => 'heroicon-m-x-circle', 'color' => 'danger', 'status' => 'ditolak', 'count' => (int) ($countsByStatus['ditolak'] ?? 0)],
        ];

        return array_map(function (string $key, array $card) use ($trends): Stat {
            return Stat::make($card['label'], $card['count'])
                ->description($card['desc'])
                ->descriptionIcon($card['icon'])
                ->chart($trends[$key])
                ->color($card['color'])
                ->url($this->buildFilterUrl($card['status']))
                ->extraAttributes([
                    'class' => "bbpom-clickable-stat bbpom-stat-{$key}",
                    'title' => "Klik untuk melihat {$card['label']}",
                    'aria-label' => "{$card['label']}: {$card['count']}. Klik untuk membuka daftar terfilter.",
                ]);
        }, array_keys($cards), $cards);
    }

    private function buildFilterUrl(?string $status): string
    {
        if ($status === null) {
            return TicketResource::getUrl('index');
        }

        return TicketResource::getUrl('index', [
            'filters' => [
                'status' => [
                    'value' => $status,
                ],
            ],
        ]);
    }

    /**
     * @return array<string, list<int>>
     */
    private function buildMonthlyTrends(): array
    {
        $trends = ['total' => [], 'pending' => [], 'diterima' => [], 'diproses' => [], 'selesai' => [], 'ditolak' => []];

        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $base = Ticket::whereYear('created_at', $month->year)->whereMonth('created_at', $month->month);

            $trends['total'][] = (clone $base)->count();
            foreach (['pending', 'diterima', 'diproses', 'selesai', 'ditolak'] as $status) {
                $trends[$status][] = (clone $base)->where('status', $status)->count();
            }
        }

        return $trends;
    }
}
