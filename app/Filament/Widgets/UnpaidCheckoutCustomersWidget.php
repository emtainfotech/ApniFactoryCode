<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Traits\WhatsappTraits;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class UnpaidCheckoutCustomersWidget extends BaseWidget
{
    protected static ?int $sort = 3;
    protected int | string | array $columnSpan = 'full';

    protected function getTableHeading(): string
    {
        return 'Failed / Cancelled / Unpaid Payment Customers';
    }

    protected function getTableQuery(): Builder
    {
        return Order::query()
            ->unpaidAttempts()
            ->with(['customer', 'user', 'latestTransection'])
            ->orderByDesc('updated_at');
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\TextColumn::make('customer.name')
                ->label('Customer')
                ->searchable()
                ->default('Guest Buyer')
                ->weight('bold'),
            Tables\Columns\TextColumn::make('customer_phone')
                ->label('Mobile / WhatsApp')
                ->getStateUsing(fn (Order $record): string => (string)($record->customer?->whatsappno ?: ($record->customer?->mobile ?: 'N/A'))),
            Tables\Columns\TextColumn::make('customer.email')
                ->label('Email')
                ->limit(28),
            Tables\Columns\TextColumn::make('orderno')
                ->label('Checkout Ref #')
                ->searchable(),
            Tables\Columns\TextColumn::make('grandtotal')
                ->label('Amount')
                ->formatStateUsing(fn ($state): string => '₹' . number_format((float)$state, 2))
                ->color('warning'),
            Tables\Columns\BadgeColumn::make('payment_status')
                ->label('Payment State')
                ->getStateUsing(fn (Order $record): string => $record->payment_status ?: 'Pending')
                ->colors([
                    'danger'    => fn ($state): bool => strtolower((string)$state) === 'failed',
                    'warning'   => fn ($state): bool => in_array(strtolower((string)$state), ['pending', 'initiated'], true),
                    'secondary' => fn ($state): bool => in_array(strtolower((string)$state), ['cancelled', 'aborted'], true),
                ]),
            Tables\Columns\TextColumn::make('failure_reason')
                ->label('Reason')
                ->getStateUsing(function (Order $record): string {
                    $detail = json_decode((string)($record->latestTransection?->txndetail ?? ''), true);
                    if (is_array($detail) && !empty($detail['error_Message'])) {
                        return (string)$detail['error_Message'];
                    }
                    if (strtolower((string)$record->payment_status) === 'cancelled') {
                        return 'Payment cancelled by user';
                    }
                    return 'Payment not completed';
                })
                ->limit(36),
            Tables\Columns\TextColumn::make('updated_at')
                ->label('Attempted On')
                ->dateTime('d M Y, h:i A')
                ->sortable(),
        ];
    }

    protected function getTableActions(): array
    {
        return [
            Tables\Actions\Action::make('followup_whatsapp')
                ->label('WhatsApp Follow-up')
                ->icon('heroicon-o-chat-alt-2')
                ->color('success')
                ->form([
                    Textarea::make('message')
                        ->label('Follow-up Message')
                        ->default(fn (Order $record): string => "Hello " . ($record->customer?->name ?: 'Customer') . ", we noticed your payment of Rs." . number_format((float)$record->grandtotal, 2) . " for checkout #{$record->orderno} was not completed. Open your Cart in Apni Factory app to finish payment or reply here if you need help!")
                        ->required()
                        ->rows(3),
                ])
                ->action(function (Order $record, array $data): void {
                    $phone = $record->customer?->whatsappno ?: ($record->customer?->mobile ?? '');
                    if ($phone === '') {
                        Notification::make()->title('Customer mobile unavailable')->body('No mobile or WhatsApp number is recorded for this customer.')->danger()->send();
                        return;
                    }
                    $res = WhatsappTraits::sendWhatsappTextMessage((string)$phone, (string)$data['message'], 'unpaid_checkout_followup');
                    if (!empty($res['sent'])) {
                        Notification::make()->title('WhatsApp follow-up sent to ' . ($record->customer?->name ?: $phone))->success()->send();
                    } else {
                        Notification::make()->title('WhatsApp delivery failed')->body($res['error'] ?? 'Unable to send WhatsApp follow-up. Verify credentials in Integration Settings.')->danger()->send();
                    }
                }),
        ];
    }

    protected function getDefaultTableRecordsPerPageSelectOption(): int
    {
        return 10;
    }
}
