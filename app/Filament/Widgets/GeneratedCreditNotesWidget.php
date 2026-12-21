<?php

namespace App\Filament\Widgets;

use App\Console\Commands\ProcessSellerCreditNote;
use App\Filament\Resources\WalletResource;
use App\Models\Wallet;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class GeneratedCreditNotesWidget extends BaseWidget
{
    protected static ?int $sort = 3;
    protected int | string | array $columnSpan = 'full';

    protected function getTableHeading(): string
    {
        return 'Commission Tax Invoices & Seller Settlements (Admin Issued)';
    }

    protected function getTableQuery(): Builder
    {
        return Wallet::query()
            ->where('credit', '>', 0)
            ->with(['user'])
            ->latest('id')
            ->limit(10);
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\TextColumn::make('created_at')
                ->label('Date')
                ->dateTime('d M Y, h:i A')
                ->sortable(),

            Tables\Columns\TextColumn::make('orderno')
                ->label('Order No')
                ->searchable()
                ->weight('bold'),

            Tables\Columns\TextColumn::make('user.name')
                ->label('Seller')
                ->searchable()
                ->sortable(),

            Tables\Columns\TextColumn::make('value')
                ->label('Order Value')
                ->formatStateUsing(fn ($record) => '₹' . number_format((float)$record->value, 2)),

            Tables\Columns\TextColumn::make('commission')
                ->label('Commission')
                ->formatStateUsing(fn ($record) => '₹' . number_format((float)$record->commission, 2)),

            Tables\Columns\BadgeColumn::make('credit')
                ->label('Credited Amount')
                ->color('success')
                ->formatStateUsing(fn ($record) => '₹' . number_format((float)$record->credit, 2)),

            Tables\Columns\TextColumn::make('balance')
                ->label('Wallet Balance')
                ->formatStateUsing(fn ($record) => '₹' . number_format((float)$record->balance, 2)),

            Tables\Columns\TextColumn::make('msg')
                ->label('Transaction Note')
                ->limit(35)
                ->tooltip(fn ($record) => $record->msg)
                ->searchable(),

            Tables\Columns\BadgeColumn::make('addby')
                ->label('Source')
                ->colors([
                    'primary' => 'system',
                    'warning' => 'admin',
                ])
                ->formatStateUsing(fn ($state) => strtoupper($state ?? 'SYSTEM')),
        ];
    }

    protected function getTableHeaderActions(): array
    {
        return [
            Tables\Actions\Action::make('generate_credit_notes')
                ->label('⚡ Issue Commission Invoices & Settlements Now')
                ->button()
                ->color('success')
                ->icon('heroicon-s-sparkles')
                ->requiresConfirmation()
                ->modalHeading('Issue Commission Tax Invoices & Settlements')
                ->modalSubheading('Admin-only: calculates seller commissions, GST & TCS and issues Commission Tax Invoices & Settlement Statements for delivered orders.')
                ->modalButton('Issue & Settle')
                ->action(function () {
                    $result = ProcessSellerCreditNote::processEligibleCreditNotes();
                    if (($result['count'] ?? 0) > 0) {
                        Notification::make()
                            ->title('Settlement Complete')
                            ->body($result['message'] ?? 'Commission invoices & settlements generated.')
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('All Orders Settled')
                            ->body($result['message'] ?? 'No delivered orders found awaiting commission invoices.')
                            ->icon('heroicon-o-information-circle')
                            ->iconColor('primary')
                            ->send();
                    }
                }),

            Tables\Actions\Action::make('view_all')
                ->label('View All Commission Invoices')
                ->button()
                ->color('secondary')
                ->icon('heroicon-s-arrow-right')
                ->url(fn (): string => WalletResource::getUrl('index')),
        ];
    }

    protected function getTableActions(): array
    {
        return [
            Tables\Actions\Action::make('edit_note')
                ->label('Edit Note')
                ->icon('heroicon-o-pencil-alt')
                ->button()
                ->color('warning')
                ->modalHeading(fn (Wallet $record) => "Edit Transaction Note (#{$record->orderno})")
                ->modalSubheading('Update the settlement or transaction note for this credit note.')
                ->modalButton('Save Note')
                ->form([
                    \Filament\Forms\Components\Textarea::make('msg')
                        ->label('Transaction Note')
                        ->required()
                        ->rows(5)
                        ->columnSpanFull(),
                ])
                ->mountUsing(fn (\Filament\Forms\ComponentContainer $form, Wallet $record) => $form->fill([
                    'msg' => $record->msg,
                ]))
                ->action(function (Wallet $record, array $data) {
                    $record->update(['msg' => $data['msg']]);
                    Notification::make()
                        ->title('Note Updated')
                        ->body("Transaction note for #{$record->orderno} updated successfully.")
                        ->success()
                        ->send();
                }),

            Tables\Actions\Action::make('download_pdf')
                ->label('PDF')
                ->icon('heroicon-o-download')
                ->button()
                ->color('success')
                ->url(fn (Wallet $record): string => route('invoice.pdf', ['id' => $record->id]))
                ->openUrlInNewTab()
                ->visible(fn (Wallet $record) => $record->addby === 'system' || !empty($record->orderno)),
        ];
    }
}
