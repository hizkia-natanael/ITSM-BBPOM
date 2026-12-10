<?php

namespace Tests\Feature;

use App\Filament\Resources\Tickets\Pages\ListTickets;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Export\TicketExcelExportService;
use App\Services\Export\TicketQueryBuilder;
use App\Services\Tickets\TicketCompletionPresenter;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TicketCompletionTimestampTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_table_and_exports_display_waktu_selesai_and_duration(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $category = Category::firstOrCreate(['slug' => 'sipt'], ['name' => 'SIPT']);

        $createdAt = Carbon::create(2026, 12, 9, 8, 30, 0, 'Asia/Jakarta');
        $resolvedAt = Carbon::create(2026, 12, 9, 10, 45, 0, 'Asia/Jakarta');

        $completedTicket = Ticket::create([
            'ticket_number' => 'TIK-SELESAI-01',
            'user_id' => $user->id,
            'category_id' => $category->id,
            'service_key' => 'sipt',
            'subject' => 'Perbaikan Sampel SIPT',
            'description' => 'Sampel sudah diperbaiki.',
            'status' => 'selesai',
            'resolved_at' => $resolvedAt,
        ]);
        $completedTicket->created_at = $createdAt;
        $completedTicket->save();

        $pendingTicket = Ticket::create([
            'ticket_number' => 'TIK-PROSES-02',
            'user_id' => $user->id,
            'category_id' => $category->id,
            'service_key' => 'sipt',
            'subject' => 'Kendala SIPT Berjalan',
            'description' => 'Sedang ditangani.',
            'status' => 'diproses',
        ]);

        // 1. Admin Filament table shows Waktu Selesai + duration and Belum Selesai placeholder
        Livewire::actingAs($admin)
            ->test(ListTickets::class)
            ->assertTableColumnExists('resolved_at')
            ->assertSee('Waktu Selesai')
            ->assertSee($resolvedAt->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'))
            ->assertSee('Selesai dalam 2 jam 15 mnt')
            ->assertSee('Belum Selesai');

        // 2. PDF export HTML contains Waktu Selesai column and formatted timestamp/duration
        $result = app(TicketQueryBuilder::class)->build(['category' => 'all', 'period_type' => 'all']);
        $pdfHtml = view('exports.tickets-pdf', [
            'tickets' => $result['tickets'],
            'summary' => $result['summary'],
            'logoBase64' => '',
            'kopFooterBase64' => '',
        ])->render();

        $this->assertStringContainsString('Waktu Selesai', $pdfHtml);
        $this->assertStringContainsString('09/12/2026 10:45', $pdfHtml);
        $this->assertStringContainsString('2 jam 15 mnt', $pdfHtml);
        $this->assertStringContainsString('Belum Selesai', $pdfHtml);

        // 3. Excel export includes Waktu Selesai column (D) with exact values
        $spreadsheet = app(TicketExcelExportService::class)->generate($result['tickets'], $result['summary']);
        $sheet = $spreadsheet->getActiveSheet();

        $this->assertSame('Waktu Selesai', $sheet->getCell('D10')->getValue());

        $rowValues = [
            $sheet->getCell('B11')->getValue() => $sheet->getCell('D11')->getValue(),
            $sheet->getCell('B12')->getValue() => $sheet->getCell('D12')->getValue(),
        ];

        $this->assertSame('09/12/2026 10:45', $rowValues['TIK-SELESAI-01']);
        $this->assertSame('Belum Selesai', $rowValues['TIK-PROSES-02']);
    }

    public function test_completion_presenter_falls_back_to_updated_at_for_legacy_completed_ticket(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $category = Category::firstOrCreate(['slug' => 'zoom'], ['name' => 'Fasilitas Zoom']);

        $ticket = new Ticket([
            'ticket_number' => 'TIK-LEGACY-01',
            'user_id' => $user->id,
            'category_id' => $category->id,
            'status' => 'selesai',
            'resolved_at' => null,
        ]);
        $ticket->created_at = Carbon::create(2026, 10, 5, 13, 30, 0, 'Asia/Jakarta');
        $ticket->updated_at = Carbon::create(2026, 10, 5, 14, 0, 0, 'Asia/Jakarta');

        $this->assertSame('05/10/2026 14:00', TicketCompletionPresenter::formatDateTime($ticket));
        $this->assertSame('Selesai dalam 30 mnt', TicketCompletionPresenter::formatDuration($ticket));

        $ticket->status = 'diproses';
        $this->assertNull(TicketCompletionPresenter::effectiveResolvedAt($ticket));
        $this->assertSame('-', TicketCompletionPresenter::formatDateTime($ticket));
    }
}
