<?php

namespace App\Filament\Resources\WalletResource\Pages;

use App\Console\Commands\ProcessSellerCreditNote;
use App\Filament\Resources\WalletResource;
use Filament\Notifications\Notification;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ListRecords;

class ListWallets extends ListRecords
{
    protected static string $resource = WalletResource::class;

    protected function getActions(): array
    {
        return [
            Actions\Action::make('generate_credit_notes')
                ->label('⚡ Generate Credit Notes')
                ->icon('heroicon-s-sparkles')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Generate Seller Credit Notes')
                ->modalSubheading('This action evaluates all delivered orders and automatically generates credit notes and settlements.')
                ->modalButton('Run Settlement')
                ->action(function () {
                    $result = ProcessSellerCreditNote::processEligibleCreditNotes();
                    if (($result['count'] ?? 0) > 0) {
                        Notification::make()
                            ->title('Settlement Complete')
                            ->body($result['message'] ?? 'Credit notes successfully generated.')
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('All Orders Settled')
                            ->body($result['message'] ?? 'No pending delivered orders found awaiting credit notes.')
                            ->icon('heroicon-o-information-circle')
                            ->iconColor('primary')
                            ->send();
                    }
                }),
            Actions\CreateAction::make(),
        ];
    }
}
