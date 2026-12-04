<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UnpaidOrderCustomerResource\Pages;
use App\Models\Order;
use App\Traits\WhatsappTraits;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;
use Filament\Tables\Columns;
use Filament\Tables\Filters;
use Illuminate\Database\Eloquent\Builder;

class UnpaidOrderCustomerResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-exclamation-circle';
    protected static ?string $navigationLabel = 'Failed / Cancelled Payments';
    protected static ?string $pluralModelLabel = 'Failed / Cancelled Payments';
    protected static ?string $modelLabel = 'Unpaid Payment Attempt';
    protected static ?int $navigationSort = 5;

    public static function getSlug(): string
    {
        return 'unpaid-payments';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->unpaidAttempts()
            ->with(['customer', 'user', 'latestTransection']);
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $count = Order::unpaidAttempts()->count();
            return $count > 0 ? (string)$count : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Columns\TextColumn::make('customer.name')
                    ->label('Customer')
                    ->searchable()
                    ->sortable()
                    ->default('Guest Buyer'),
                Columns\TextColumn::make('customer_phone')
                    ->label('Mobile / WhatsApp')
                    ->getStateUsing(fn (Order $record): string => (string)($record->customer?->whatsappno ?: ($record->customer?->mobile ?: 'N/A'))),
                Columns\TextColumn::make('customer.email')
                    ->label('Email')
                    ->searchable(),
                Columns\TextColumn::make('user.name')
                    ->label('Intended Seller'),
                Columns\TextColumn::make('orderno')
                    ->label('Checkout Ref #')
                    ->searchable()
                    ->sortable(),
                Columns\TextColumn::make('grandtotal')
                    ->label('Amount')
                    ->formatStateUsing(fn ($state): string => '₹' . number_format((float)$state, 2))
                    ->color('warning'),
                Columns\BadgeColumn::make('payment_status')
                    ->label('Payment State')
                    ->getStateUsing(fn (Order $record): string => $record->payment_status ?: 'Pending')
                    ->colors([
                        'danger'    => fn ($state): bool => strtolower((string)$state) === 'failed',
                        'warning'   => fn ($state): bool => in_array(strtolower((string)$state), ['pending', 'initiated'], true),
                        'secondary' => fn ($state): bool => in_array(strtolower((string)$state), ['cancelled', 'aborted'], true),
                    ]),
                Columns\TextColumn::make('failure_reason')
                    ->label('Failure / Cancel Reason')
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
                    ->limit(40),
                Columns\TextColumn::make('updated_at')
                    ->label('Attempted At')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
            ])
            ->filters([
                Filters\SelectFilter::make('payment_status')
                    ->label('Payment State')
                    ->options([
                        'Cancelled' => 'Cancelled by Buyer',
                        'Failed'    => 'Payment Failed',
                        'Pending'   => 'Abandoned / Pending',
                    ]),
            ])
            ->defaultSort('updated_at', 'desc')
            ->actions([
                Tables\Actions\Action::make('followup_whatsapp')
                    ->label('WhatsApp')
                    ->icon('heroicon-o-chat-alt-2')
                    ->color('success')
                    ->form([
                        Textarea::make('message')
                            ->label('Follow-up Message')
                            ->default(fn (Order $record): string => "Hello " . ($record->customer?->name ?: 'Customer') . ", we noticed your payment of Rs." . number_format((float)$record->grandtotal, 2) . " for checkout #{$record->orderno} was not completed. Open your Cart in Apni Factory app to complete payment!")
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
                            Notification::make()->title('WhatsApp sent to ' . ($record->customer?->name ?: $phone))->success()->send();
                        } else {
                            Notification::make()->title('WhatsApp delivery failed')->body($res['error'] ?? 'Unable to send WhatsApp follow-up. Verify credentials in Integration Settings.')->danger()->send();
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUnpaidOrderCustomers::route('/'),
        ];
    }
}
