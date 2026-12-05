<?php

namespace App\Filament\Resources\SellerSettlementResource\Pages;

use App\Filament\Resources\SellerSettlementResource;
use App\Services\SellerPayoutService;
use Filament\Notifications\Notification;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;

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

    protected function getHeader(): View
    {
        $metrics = [];
        try {
            $metrics = app(SellerPayoutService::class)->getAdminSummary();
        } catch (\Throwable $e) {
            $metrics = [];
        }

        return view('filament.widgets.seller-payout-header', [
            'metrics' => $metrics,
        ]);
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

            Actions\Action::make('export_csv')
                ->label('Export Schedule (CSV)')
                ->icon('heroicon-o-download')
                ->color('success')
                ->url(fn () => route('admin.finance.settlements.export')),

            Actions\Action::make('open_web_portal')
                ->label('Full Payout Console')
                ->icon('heroicon-o-external-link')
                ->url(fn () => route('admin.finance.settlements.index')),
        ];
    }
}
