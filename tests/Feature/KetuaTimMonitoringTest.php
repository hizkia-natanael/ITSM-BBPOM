<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Tickets\Pages\EditTicket;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\UnhandledTicketsAlertWidget;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KetuaTimMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_ketua_tim_role_has_read_only_access_and_can_remind_it_team(): void
    {
        $ketua = User::factory()->create(['name' => 'Bapak Ketua Tim', 'role' => 'ketua_tim']);
        $user = User::factory()->create(['role' => 'user']);
        $category = Category::firstOrCreate(['slug' => 'aplikasi'], ['name' => 'Aplikasi']);

        $ticket = Ticket::create([
            'ticket_number' => 'TIK-ELITE-002',
            'user_id' => $user->id,
            'category_id' => $category->id,
            'subject' => 'Kendala Server Database',
            'description' => 'Server tidak merespons',
            'status' => 'pending',
        ]);

        $this->assertTrue($ketua->isKetuaTim());
        $this->assertFalse($ketua->isAdmin());

        // Policy checks: Ketua Tim cannot create or edit categories/users
        $this->assertFalse(CategoryResource::canCreate());
        $this->assertFalse(CategoryResource::canEdit($category));
        $this->assertFalse(CategoryResource::canDelete($category));
        $this->assertFalse(UserResource::canCreate());
        $this->assertFalse(UserResource::canEdit($user));
        $this->assertFalse(UserResource::canDelete($user));

        // Ketua Tim can access Filament Admin Panel with "Ketua Tim" brand label and without Mode Pemantauan badge
        $this->actingAs($ketua)->get('/admin')
            ->assertOk()
            ->assertSee('Ketua Tim')
            ->assertDontSee('Mode Pemantauan Ketua Tim')
            ->assertSee('Aduan Belum Ditangani');

        // Ketua Tim does not see any create buttons on category or user list routes
        $this->actingAs($ketua)->get('/admin/categories')
            ->assertOk()
            ->assertDontSee('Tambah Kategori Layanan');

        $this->actingAs($ketua)->get('/admin/users')
            ->assertOk()
            ->assertDontSee('Tambah Pegawai');

        // Ketua Tim is blocked from creating tickets and does not see create buttons on user routes
        $this->actingAs($ketua)->get('/tickets/create')
            ->assertForbidden();

        $this->actingAs($ketua)->get('/tickets')
            ->assertOk()
            ->assertDontSee('Buat Pengaduan Baru');

        // Ketua Tim cannot mutate or save ticket (blocked with 403)
        Livewire::actingAs($ketua)
            ->test(EditTicket::class, ['record' => $ticket->getKey()])
            ->fillForm(['status' => 'diproses'])
            ->call('save')
            ->assertForbidden();

        // Ketua Tim can trigger remindItTeam action on unhandled tickets widget
        Livewire::actingAs($ketua)
            ->test(UnhandledTicketsAlertWidget::class)
            ->assertSee('Ingatkan Tim TI')
            ->call('remindItTeam', $ticket->id)
            ->assertNotified('Pengingat Terkirim ke Tim TI');

        // Ketua Tim is blocked from claiming tickets
        Livewire::actingAs($ketua)
            ->test(UnhandledTicketsAlertWidget::class)
            ->call('claimTicket', $ticket->id)
            ->assertNotified('Akses Monitoring');

        $ticket->refresh();
        $this->assertNull($ticket->handled_by_id);
    }

    public function test_ketua_tim_can_preview_ticket_attachments_while_unrelated_user_cannot(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');

        $ketua = User::factory()->create(['role' => 'ketua_tim']);
        $owner = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $category = Category::firstOrCreate(['slug' => 'aplikasi'], ['name' => 'Aplikasi']);

        $file = \Illuminate\Http\UploadedFile::fake()->image('bukti.png');
        $path = $file->store('attachments', 'local');

        $ticket = Ticket::create([
            'ticket_number' => 'TIK-ATT-KETUA-01',
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'subject' => 'Lampiran Uji',
            'description' => 'Lampiran uji coba',
            'status' => 'pending',
            'attachment' => $path,
        ]);

        $attachment = $ticket->attachments()->create([
            'file_path' => $path,
            'file_name' => 'bukti.png',
            'file_size' => 1024,
            'mime_type' => 'image/png',
        ]);

        $this->actingAs($ketua)
            ->get(route('tickets.attachments.item', ['ticket' => $ticket, 'attachment' => $attachment, 'inline' => 1]))
            ->assertOk();

        $this->actingAs($otherUser)
            ->get(route('tickets.attachments.item', ['ticket' => $ticket, 'attachment' => $attachment, 'inline' => 1]))
            ->assertForbidden();
    }

    public function test_dashboard_stats_cards_link_to_filtered_tickets_list(): void
    {
        $ketua = User::factory()->create(['role' => 'ketua_tim']);
        $user = User::factory()->create(['role' => 'user']);
        $category = Category::firstOrCreate(['slug' => 'aplikasi'], ['name' => 'Aplikasi']);

        $diterimaTicket = Ticket::create([
            'ticket_number' => 'TIK-STAT-DITERIMA',
            'user_id' => $user->id,
            'category_id' => $category->id,
            'subject' => 'Tiket Masih Diterima',
            'description' => 'Menunggu diproses',
            'status' => 'diterima',
        ]);

        $selesaiTicket = Ticket::create([
            'ticket_number' => 'TIK-STAT-SELESAI',
            'user_id' => $user->id,
            'category_id' => $category->id,
            'subject' => 'Tiket Sudah Selesai',
            'description' => 'Sudah tuntas',
            'status' => 'selesai',
        ]);

        $dashboard = $this->actingAs($ketua)->get('/admin')->assertOk();
        $dashboard->assertSee('bbpom-clickable-stat');
        $dashboard->assertSee(\App\Filament\Resources\Tickets\TicketResource::getUrl('index'), false);
        foreach (['pending', 'diterima', 'diproses', 'selesai', 'ditolak'] as $status) {
            $expectedUrl = \App\Filament\Resources\Tickets\TicketResource::getUrl('index', [
                'filters' => ['status' => ['value' => $status]],
            ]);
            $dashboard->assertSee($expectedUrl);
        }

        // Navigating to the Diterima stat card URL filters the tickets table accurately
        $diterimaUrl = \App\Filament\Resources\Tickets\TicketResource::getUrl('index', [
            'filters' => ['status' => ['value' => 'diterima']],
        ]);

        $this->actingAs($ketua)
            ->get($diterimaUrl)
            ->assertOk()
            ->assertSee($diterimaTicket->ticket_number)
            ->assertDontSee($selesaiTicket->ticket_number);
    }
}
