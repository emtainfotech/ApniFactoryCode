<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReturnRequestResource\Pages;
use App\Models\ReturnRequest;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;
use Filament\Tables\Columns;
use Filament\Tables\Filters;

class ReturnRequestResource extends Resource
{
    protected static ?string $model = ReturnRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-reply';
    protected static ?string $navigationLabel = 'Return & Refund CRM';
    protected static ?string $navigationGroup = 'Financial Management';
    protected static ?string $pluralLabel = 'Return & Refund Requests (RMA)';
    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        try {
            $openCount = ReturnRequest::whereIn('status', [
                ReturnRequest::STATUS_REQUESTED,
                ReturnRequest::STATUS_UNDER_REVIEW,
                ReturnRequest::STATUS_SELLER_DISPUTED,
                ReturnRequest::STATUS_REFUND_PENDING,
            ])->count();
            return $openCount > 0 ? "Action: {$openCount}" : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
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
                Columns\TextColumn::make('rma_number')
                    ->label('RMA ID')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Columns\TextColumn::make('orderno')
                    ->label('Order #')
                    ->searchable()
                    ->sortable(),

                Columns\TextColumn::make('customer.name')
                    ->label('Buyer')
                    ->searchable()
                    ->limit(20),

                Columns\TextColumn::make('company.name')
                    ->label('Seller / Factory')
                    ->default(fn ($record) => $record->seller?->name ?? 'Seller #' . $record->seller_user_id)
                    ->limit(22),

                Columns\BadgeColumn::make('return_type')
                    ->label('Type')
                    ->colors([
                        'primary' => 'refund',
                        'info'    => 'replacement',
                    ])
                    ->formatStateUsing(fn ($state) => strtoupper((string) $state)),

                Columns\TextColumn::make('reason_label')
                    ->label('Reason')
                    ->limit(28),

                Columns\TextColumn::make('total_return_qty')
                    ->label('Return Qty'),

                Columns\TextColumn::make('total_return_amount')
                    ->label('Return Value')
                    ->formatStateUsing(fn ($state) => '₹' . number_format((float) $state, 2)),

                Columns\BadgeColumn::make('status')
                    ->label('RMA Status')
                    ->colors([
                        'warning'   => fn ($state) => in_array($state, ['REQUESTED', 'UNDER_REVIEW', 'SELLER_RESPONSE_PENDING']),
                        'danger'    => fn ($state) => in_array($state, ['SELLER_DISPUTED', 'REJECTED']),
                        'info'      => fn ($state) => in_array($state, ['APPROVED', 'SELLER_ACCEPTED', 'RETURN_INITIATED', 'IN_TRANSIT', 'RECEIVED', 'INSPECTION_PENDING', 'INSPECTION_COMPLETED', 'REFUND_PENDING', 'REPLACEMENT_PENDING']),
                        'success'   => fn ($state) => in_array($state, ['REFUND_PROCESSED', 'REPLACED']),
                        'secondary' => 'CLOSED',
                    ]),

                Columns\TextColumn::make('requested_at')
                    ->label('Requested')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->filters([
                Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(ReturnRequest::ALL_STATUSES)->mapWithKeys(fn ($s) => [$s => ReturnRequest::statusLabel($s)])->toArray()),
                Filters\SelectFilter::make('return_type')
                    ->options([
                        'refund'      => 'Refund',
                        'replacement' => 'Replacement',
                    ]),
            ])
            ->defaultSort('id', 'desc')
            ->actions([
                Tables\Actions\Action::make('manage_rma')
                    ->label('Inspect & Adjudicate')
                    ->icon('heroicon-o-shield-check')
                    ->color('primary')
                    ->url(fn ($record) => static::getUrl('view', ['record' => $record])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReturnRequests::route('/'),
            'view'  => Pages\ViewReturnRequest::route('/{record}'),
        ];
    }
}
