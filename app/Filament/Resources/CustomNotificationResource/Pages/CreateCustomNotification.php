<?php

namespace App\Filament\Resources\CustomNotificationResource\Pages;

use App\Filament\Resources\CustomNotificationResource;
use App\Services\NotificationService;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification as FilamentNotify;

class CreateCustomNotification extends CreateRecord
{
    protected static string $resource = CustomNotificationResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function afterCreate(): void
    {
        $record = $this->record;

        try {
            $notificationService = app()->make(NotificationService::class);
            $targetAudience = ($record->type === 'promo') ? 'specific_customer' : 'all_customers';

            $result = $notificationService->broadcastCustomPush(
                $record->title ?? 'New Notification',
                $record->msg ?? '',
                $record->image,
                $record->screen,
                $record->screenid,
                $targetAudience,
                $record->customer_id,
                true
            );

            $sentCount = (int) ($result['sent_count'] ?? 0);
            $tokensFound = (int) ($result['tokens_found'] ?? 0);
            $waNotice = '';

            if (!empty($this->data['send_whatsapp']) && $record->type === 'promo' && $record->customer_id) {
                $customer = \App\Models\Customer::find($record->customer_id);
                $phone = $customer ? ($customer->whatsappno ?: $customer->mobile) : null;
                if ($phone) {
                    $waOk = $notificationService->sendWhatsAppMessage(
                        (string)$phone,
                        $customer->name,
                        (string)($record->title ?? 'ApniFactory Update'),
                        (string)($record->msg ?? '')
                    );
                    $waNotice = $waOk ? ' WhatsApp message also dispatched!' : ' (WhatsApp delivery could not be completed)';
                }
            }

            FilamentNotify::make()
                ->title($sentCount > 0 ? 'Notification Dispatched Successfully!' : 'Notification Saved (0 Devices Delivered)')
                ->body("Delivered push to {$sentCount} of {$tokensFound} registered device(s). Saved to user notification feed.{$waNotice}")
                ->status($sentCount > 0 ? 'success' : 'warning')
                ->send();
        } catch (\Exception $e) {
            FilamentNotify::make()
                ->title('Push Delivery Warning')
                ->body(\App\Helper\Helper::friendlyError($e, 'Notification saved to the user feed, but push delivery encountered an issue.'))
                ->warning()
                ->send();
        }
    }
}

