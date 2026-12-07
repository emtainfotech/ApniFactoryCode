<?php

namespace App\Filament\Resources\CustomNotificationResource\Pages;

use App\Filament\Resources\CustomNotificationResource;
use App\Models\Notification as PushNotificationModel;
use App\Services\NotificationService;
use Filament\Notifications\Notification as FilamentNotify;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCustomNotifications extends ListRecords
{
    protected static string $resource = CustomNotificationResource::class;

    protected function getActions(): array
    {
        return [
            Actions\Action::make('send_test_push')
                ->label('Push Test Notification')
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Send Test Notification to App Notification Center')
                ->modalSubheading('Sends a test broadcast notification immediately to the mobile app Notification Center (works both via FCM push and background WorkManager sync when closed).')
                ->action(function () {
                    $title = 'Apni Factory Test Alert • ' . now()->format('h:i A');
                    $body = 'Test notification delivered to your mobile Notification Center cleanly.';

                    PushNotificationModel::create([
                        'customer_id' => null,
                        'title' => $title,
                        'msg' => $body,
                        'type' => 'broadcast',
                        'screen' => 'none',
                        'screenid' => null,
                        'deep_link' => '',
                        'msgread' => 0,
                    ]);

                    $result = app(NotificationService::class)->broadcastCustomPush(
                        $title,
                        $body,
                        null,
                        'none',
                        null,
                        'all_customers',
                        null,
                        true
                    );

                    $sentCount = (int) ($result['sent_count'] ?? 0);
                    $tokensFound = (int) ($result['tokens_found'] ?? 0);

                    FilamentNotify::make()
                        ->title('Test Notification Queued & Dispatched!')
                        ->body("Saved to buyer feed for closed-app Notification Center sync (~30s) and pushed to {$sentCount} of {$tokensFound} FCM device(s).")
                        ->success()
                        ->send();
                }),
            Actions\CreateAction::make()->label('Send New Push Notification'),
        ];
    }

    protected function getTableRecordsPerPage(): int
    {
        return 10;
    }
}

