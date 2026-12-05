<?php

namespace App\Filament\Resources\ReturnRequestResource\Pages;

use App\Filament\Resources\ReturnRequestResource;
use App\Services\ReturnManagementService;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;

class ListReturnRequests extends ListRecords
{
    protected static string $resource = ReturnRequestResource::class;

    protected function getHeader(): View
    {
        $metrics = [];
        try {
            $metrics = app(ReturnManagementService::class)->getAdminMetrics();
        } catch (\Throwable $e) {
            $metrics = [];
        }

        return view('filament.widgets.return-crm-header', [
            'metrics' => $metrics,
        ]);
    }

    protected function getActions(): array
    {
        return [
            Actions\Action::make('open_crm')
                ->label('Full CRM View')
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
