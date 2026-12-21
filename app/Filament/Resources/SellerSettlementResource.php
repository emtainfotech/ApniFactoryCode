<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SellerSettlementResource\Pages;
use App\Models\SellerSettlement;
use App\Services\SellerPayoutService;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;
use Filament\Tables\Columns;
use Filament\Tables\Filters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class SellerSettlementResource extends Resource
{
    protected static ?string $model = SellerSettlement::class;

    protected static ?string $navigationIcon = 'heroicon-o-cash';
    protected static ?string $navigationLabel = 'Seller Payouts (21-Day)';
    protected static ?string $navigationGroup = 'Financial Management';
    protected static ?string $pluralLabel = 'Seller Payouts (21-Day Window)';
    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        try {
            $readyCount = SellerSettlement::where('settlement_status', SellerSettlement::STATUS_ELIGIBLE)->count();
            return $readyCount > 0 ? "Ready: {$readyCount}" : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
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
                Columns\TextColumn::make('settlement_ref')
                    ->label('Settlement Ref')
                    ->searchable()
                    ->sortable(),

                Columns\TextColumn::make('order.orderno')
                    ->label('Order #')
                    ->searchable()
                    ->sortable(),

                Columns\TextColumn::make('seller_invoice_no')
                    ->label('Seller Invoice #')
                    ->default('Pending')
                    ->searchable(),

                Columns\TextColumn::make('commission_invoice_no')
                    ->label('Comm. Invoice #')
                    ->default('On Payout')
                    ->searchable(),

                Columns\TextColumn::make('company.name')
                    ->label('Seller / Factory')
                    ->getStateUsing(fn ($record) => $record->company?->name ?: ($record->seller?->name ?? ('Seller #' . $record->seller_user_id)))
                    ->searchable()
                    ->limit(24),

                Columns\TextColumn::make('dispatched_at')
                    ->label('Dispatch Date')
                    ->formatStateUsing(fn ($state) => $state ? \Carbon\Carbon::parse($state)->format('d M Y') : 'Awaiting Dispatch')
                    ->sortable(),

                Columns\BadgeColumn::make('window_countdown')
                    ->label('21-Day Window')
                    ->getStateUsing(fn ($record) => $record->payout_window_metrics['status_label'])
                    ->colors([
                        'secondary' => fn ($state) => str_contains((string) $state, 'Awaiting Dispatch'),
                        'warning'   => fn ($state) => str_contains((string) $state, 'Return Hold') || (str_contains((string) $state, 'Day ') && str_contains((string) $state, 'days left')),
                        'primary'   => fn ($state) => str_contains((string) $state, 'Ready for Payout'),
                        'success'   => fn ($state) => str_contains((string) $state, 'Paid Out'),
                    ]),

                Columns\TextColumn::make('payout_due_at')
                    ->label('Expected Payout Date')
                    ->formatStateUsing(fn ($state) => $state ? \Carbon\Carbon::parse($state)->format('d M Y') : 'Starts on Dispatch')
                    ->sortable(),

                Columns\TextColumn::make('net_seller_payable')
                    ->label('Net Order Payable')
                    ->formatStateUsing(fn ($state) => '₹' . number_format((float) ($state ?? 0), 2)),

                Columns\TextColumn::make('disputed_hold_amount')
                    ->label('Return Hold / Debit')
                    ->getStateUsing(function ($record) {
                        $held = (float) ($record->disputed_hold_amount ?? 0);
                        $deducted = (float) ($record->approved_return_deduction ?? 0);
                        if ($held <= 0 && $deducted <= 0) {
                            return '—';
                        }
                        return 'Hold: ₹' . number_format($held, 2) . ' | Ded: ₹' . number_format($deducted, 2);
                    }),

                Columns\TextColumn::make('payable_after_returns')
                    ->label('Final Payable')
                    ->getStateUsing(fn ($record) => '₹' . number_format($record->effectivePayable(), 2)),

                Columns\BadgeColumn::make('settlement_status')
                    ->label('Status')
                    ->colors([
                        'warning'   => 'on_hold',
                        'info'      => 'eligible',
                        'primary'   => 'processing',
                        'success'   => 'completed',
                        'danger'    => 'cancelled',
                        'secondary' => 'pending',
                    ])
                    ->formatStateUsing(fn ($state) => ucwords(str_replace('_', ' ', (string) $state))),

                Columns\TextColumn::make('payout_reference')
                    ->label('UTR / Payout Ref')
                    ->default('Pending')
                    ->searchable(),
            ])
            ->filters([
                Filters\SelectFilter::make('settlement_status')
                    ->label('Payout Status')
                    ->options([
                        'on_hold'    => 'In 21-Day Window / On Hold',
                        'eligible'   => 'Eligible (Ready Day 21+)',
                        'processing' => 'Processing',
                        'completed'  => 'Completed (Disbursed)',
                        'cancelled'  => 'Cancelled',
                    ]),
                Filters\Filter::make('awaiting_dispatch')
                    ->label('Awaiting Dispatch')
                    ->query(fn (Builder $q) => $q->whereNull('dispatched_at')->where('settlement_status', '!=', 'completed')),
                Filters\Filter::make('ready_for_payout')
                    ->label('Matured 21+ Days (Unpaid)')
                    ->query(fn (Builder $q) => $q->where('settlement_status', 'eligible')),
                Filters\Filter::make('has_return_hold')
                    ->label('Has Active Return Hold')
                    ->query(fn (Builder $q) => $q->where('has_active_return', true)),
            ])
            ->defaultSort('id', 'desc')
            ->actions([
                Tables\Actions\Action::make('disburse_payout')
                    ->label('Pay Seller')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => !$record->isCompleted() && $record->settlement_status !== 'cancelled')
                    ->form([
                        Forms\Components\TextInput::make('payout_reference')
                            ->label('Bank UTR / Transaction Reference')
                            ->placeholder('e.g. UTR-HDFC-99887766')
                            ->required(),
                        Forms\Components\Select::make('payout_mode')
                            ->label('Payout Mode')
                            ->options([
                                'NEFT'  => 'NEFT Bank Transfer',
                                'IMPS'  => 'IMPS Instant Transfer',
                                'RTGS'  => 'RTGS High Value Transfer',
                                'UPI'   => 'Business UPI',
                            ])
                            ->default('NEFT')
                            ->required(),
                        Forms\Components\Textarea::make('notes')
                            ->label('Remittance Note (Optional)')
                            ->rows(2),
                    ])
                    ->action(function ($record, array $data) {
                        $adminId = Auth::id() ?? 1;
                        app(SellerPayoutService::class)->disbursePayout(
                            $record,
                            (string) $data['payout_reference'],
                            (string) $data['payout_mode'],
                            (int) $adminId,
                            $data['notes'] ?? null
                        );

                        Notification::make()
                            ->title('Seller Payout Disbursed & Statement Sent')
                            ->body("Settlement {$record->settlement_ref} marked Paid (UTR: {$data['payout_reference']}). Commission Tax Invoice & Settlement Statement PDF sent to seller.")
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('commission_settlement_pdf')
                    ->label('Comm. & Settlement PDF')
                    ->icon('heroicon-o-document-download')
                    ->color('primary')
                    ->url(fn ($record) => route('settlement.statement.pdf', ['id' => $record->id]))
                    ->openUrlInNewTab(),

                Tables\Actions\Action::make('issue_commission_invoice')
                    ->label('Issue & Send Invoice')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Issue & Email Commission Tax Invoice + Settlement Statement')
                    ->modalSubheading('Generate the linked Commission Tax Invoice & Settlement Statement PDF and send it to this seller.')
                    ->action(function ($record) {
                        $adminId = Auth::id() ?? 1;
                        $res = app(\App\Services\CommissionSettlementInvoiceService::class)
                            ->issueAndSendForSettlement($record, (int) $adminId, true);

                        Notification::make()
                            ->title('Commission Invoice & Settlement Sent')
                            ->body('Issued ' . ($res['data']['invoice_no'] ?? $record->settlement_ref) . ' and notified seller.')
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('open_portal')
                    ->label('Full Payout Portal')
                    ->icon('heroicon-o-external-link')
                    ->url(fn () => route('admin.finance.settlements.index'))
                    ->openUrlInNewTab(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSellerSettlements::route('/'),
        ];
    }
}
