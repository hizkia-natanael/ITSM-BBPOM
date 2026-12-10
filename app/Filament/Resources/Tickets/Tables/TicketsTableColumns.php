<?php

namespace App\Filament\Resources\Tickets\Tables;

use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use App\Services\Tickets\TicketCompletionPresenter;
use Filament\Tables\Columns\TextColumn;

class TicketsTableColumns
{
    /**
     * Definisi kolom tabel daftar pengaduan admin & Ketua Tim.
     */
    public static function make(): array
    {
        return [
            TextColumn::make('ticket_number')
                ->label('No. Tiket')
                ->searchable()
                ->sortable()
                ->weight('bold')
                ->color('primary')
                ->url(fn (Ticket $record): string => TicketResource::getUrl('edit', ['record' => $record])),

            TextColumn::make('user.name')
                ->label('Pelapor')
                ->searchable()
                ->sortable()
                ->description(fn ($record) => $record->user?->email),

            TextColumn::make('category.name')
                ->label('Kategori')
                ->badge()
                ->color('gray')
                ->sortable(),

            TextColumn::make('subject')
                ->label('Subjek Kendala')
                ->searchable()
                ->limit(40)
                ->tooltip(fn ($record) => $record->subject),

            TextColumn::make('status')
                ->label('Status')
                ->badge()
                ->color(fn (string $state): string => match ($state) {
                    'pending' => 'warning',
                    'diterima' => 'primary',
                    'diproses' => 'info',
                    'selesai' => 'success',
                    'ditolak' => 'danger',
                    default => 'gray',
                })
                ->formatStateUsing(fn (string $state): string => match ($state) {
                    'pending' => 'Pending',
                    'diterima' => 'Diterima',
                    'diproses' => 'Diproses',
                    'selesai' => 'Selesai',
                    'ditolak' => 'Ditolak',
                    default => ucfirst($state),
                })
                ->sortable(),

            TextColumn::make('handledBy.name')
                ->label('Petugas IT')
                ->placeholder('Belum Ditugaskan')
                ->badge()
                ->color(fn ($state) => $state ? 'success' : 'gray')
                ->sortable()
                ->searchable(),

            TextColumn::make('responses_count')
                ->counts('responses')
                ->label('Tanggapan')
                ->badge()
                ->color('gray'),

            TextColumn::make('created_at')
                ->label('Waktu Masuk')
                ->dateTime('d M Y, H:i', timezone: 'Asia/Jakarta')
                ->sortable(),

            TextColumn::make('resolved_at')
                ->label('Waktu Selesai')
                ->getStateUsing(fn (Ticket $record) => TicketCompletionPresenter::effectiveResolvedAt($record))
                ->dateTime('d M Y, H:i', timezone: 'Asia/Jakarta')
                ->placeholder('Belum Selesai')
                ->description(fn (Ticket $record): ?string => TicketCompletionPresenter::formatDuration($record))
                ->color(fn (Ticket $record): string => match ($record->status) {
                    'selesai' => 'success',
                    'ditolak' => 'danger',
                    default => 'gray',
                })
                ->sortable(),
        ];
    }
}
