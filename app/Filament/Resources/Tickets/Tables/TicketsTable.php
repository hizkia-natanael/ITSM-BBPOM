<?php

namespace App\Filament\Resources\Tickets\Tables;

use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TicketsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (Ticket $record): string => TicketResource::getUrl('edit', ['record' => $record]))
            ->columns(TicketsTableColumns::make())
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Kendala')
                    ->options([
                        'pending' => 'Pending',
                        'diterima' => 'Diterima',
                        'diproses' => 'Diproses',
                        'selesai' => 'Selesai',
                        'ditolak' => 'Ditolak',
                    ]),

                SelectFilter::make('handled_by_id')
                    ->relationship('handledBy', 'name', fn ($query) => $query->whereIn('role', ['admin', 'ketua_tim']))
                    ->label('Petugas IT (Admin)'),

                SelectFilter::make('category_id')
                    ->relationship('category', 'name')
                    ->label('Kategori Layanan'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label(fn () => (auth()->user()?->isKetuaTim() ?? false) ? 'Pantau Rincian' : 'Tindak Lanjut & Balas')
                    ->icon(fn () => (auth()->user()?->isKetuaTim() ?? false) ? 'heroicon-m-eye' : 'heroicon-m-pencil-square'),
                DeleteAction::make()->visible(fn () => auth()->user()?->isAdmin() ?? false),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->visible(fn () => auth()->user()?->isAdmin() ?? false),
                ]),
            ]);
    }
}
