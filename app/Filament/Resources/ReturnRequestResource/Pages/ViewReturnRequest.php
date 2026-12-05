<?php

namespace App\Filament\Resources\ReturnRequestResource\Pages;

use App\Filament\Resources\ReturnRequestResource;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewReturnRequest extends ViewRecord
{
    protected static string $resource = ReturnRequestResource::class;

    protected static string $view = 'filament.pages.view-return-request';

    protected function getActions(): array
    {
        return [
            Actions\Action::make('back_to_list')
                ->label('Back to Return CRM')
                ->icon('heroicon-o-arrow-left')
                ->url(fn () => ReturnRequestResource::getUrl('index')),

            Actions\Action::make('open_classic_crm')
                ->label('Classic Detail View')
                ->icon('heroicon-o-external-link')
                ->url(fn () => route('admin.returns.show', $this->record->id)),
        ];
    }

    protected function getViewData(): array
    {
        $rma = $this->record->load([
            'items',
            'evidence',
            'sellerResponses',
            'statusHistory',
            'inspections',
            'shipments',
            'refund',
            'replacement',
            'ledgerEntries',
            'order.settlement',
            'customer',
            'seller',
            'company',
        ]);

        return ['rma' => $rma];
    }
}
