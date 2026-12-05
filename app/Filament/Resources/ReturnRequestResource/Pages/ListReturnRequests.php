<?php

namespace App\Filament\Resources\ReturnRequestResource\Pages;

use App\Filament\Resources\ReturnRequestResource;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ListRecords;

class ListReturnRequests extends ListRecords
{
    protected static string $resource = ReturnRequestResource::class;

    protected function getActions(): array
    {
        return [
            Actions\Action::make('open_crm')
                ->label('Open Full Return CRM')
                ->icon('heroicon-o-view-boards')
                ->color('primary')
                ->url(fn () => route('admin.returns.index')),

            Actions\Action::make('export_returns')
                ->label('Export Returns (CSV)')
                ->icon('heroicon-o-download')
                ->color('success')
                ->url(fn () => route('admin.returns.export')),
        ];
    }
}
