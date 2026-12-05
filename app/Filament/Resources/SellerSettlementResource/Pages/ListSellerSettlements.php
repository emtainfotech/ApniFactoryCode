<?php

namespace App\Filament\Resources\SellerSettlementResource\Pages;

use App\Filament\Resources\SellerSettlementResource;
use App\Services\SellerPayoutService;
use Filament\Notifications\Notification;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSellerSettlements extends ListRecords
{
    protected static string $resource = SellerSettlementResource::class;

    public function mount(): void
    {
        parent::mount();
        try {
            app(SellerPayoutService::class)->syncOverdueSettlements();
        } catch (\Throwable $e) {
            // Ignore during boot if schema pending
        }
    }

    protected function getActions(): array
    {
        return [
            Actions\Action::make('sync_21day')
                ->label('Sync 21-Day Eligibility')
                ->icon('heroicon-o-refresh')
                ->color('primary')
                ->action(function () {
                    $promoted = app(SellerPayoutService::class)->syncOverdueSettlements();
                    Notification::make()
                        ->title('21-Day Window Synced')
                        ->body("Evaluated active settlements and promoted {$promoted} matured order(s) to Ready for Payout.")
                        ->success()
                        ->send();
                }),

            Actions\Action::make('open_web_portal')
                ->label('Open Detailed Payout Console')
                ->icon('heroicon-o-chart-bar')
                ->color('success')
                ->url(fn () => route('admin.finance.settlements.index')),

            Actions\Action::make('export_csv')
                ->label('Export Schedule (CSV)')
                ->icon('heroicon-o-download')
                ->url(fn () => route('admin.finance.settlements.export')),
        ];
    }
}
