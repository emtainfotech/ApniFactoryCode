<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages;
use App\Filament\Resources\CustomerResource\RelationManagers;
use App\Models\Customer;
use App\Services\GstVerificationService;
use Filament\Forms;
use Filament\Forms\Components\Actions\Action as FormAction;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;
use Filament\Tables\Filters;
use Illuminate\Database\Eloquent\Builder;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static ?string $navigationIcon = 'heroicon-o-collection';

    public static function getNavigationBadge(): ?string
    {
        $count = \Illuminate\Support\Facades\Cache::remember('admin_total_customers_badge', 60, function () {
            return static::getModel()::count();
        });
        return 'Total : ' . $count;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    protected static function applyCustomerGstResult($record, array $res, $livewire = null): void
    {
        $gstService = app(GstVerificationService::class);
        $attrs = $gstService->extractCustomerAttributesFromGstResult($res, $record);

        if ($record && $record->exists) {
            $record->fill($attrs);
            $record->save();
            if ($livewire && method_exists($livewire, 'fillForm')) {
                $record->refresh();
                $livewire->fillForm();
            }
            return;
        }

        if ($livewire && isset($livewire->data) && is_array($livewire->data)) {
            foreach ($attrs as $key => $val) {
                $livewire->data[$key] = $val;
            }
        }
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Buyer Account Information')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->required(),
                        TextInput::make('email')->required(),
                        TextInput::make('mobile')
                            ->required()
                            ->numeric()
                            ->rule(fn ($record) => 'unique:customers,mobile,' . ($record->id ?? 'NULL')),
                        TextInput::make('whatsappno')->label('WhatsApp No'),
                        TextInput::make('location')->label('City / Location'),
                        Select::make('type')
                            ->placeholder('Select a type')
                            ->options([
                                'user' => 'user',
                                'vendor' => 'vendor',
                            ]),
                        Select::make('status')
                            ->placeholder('Select a status')
                            ->options([
                                'active' => 'Active',
                                'deactive' => 'Deactive',
                            ]),
                        TextInput::make('regby')->default('admin'),
                    ]),

                Section::make('Buyer GSTIN Verification & Tax Profile')
                    ->description('Verified 15-digit GSTIN is mandatory before buyers can place orders on Apni Factory.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('gstorpan')
                            ->label('Buyer GSTIN (15-digit)')
                            ->maxLength(30)
                            ->placeholder('e.g. 08AAACA3622K1ZV')
                            ->helperText(fn ($record) => $record && !empty($record->gst_verified_at)
                                ? ('Verified via ' . strtoupper((string) ($record->gst_provider ?: 'API')) . ' on ' . $record->gst_verified_at->format('d M Y, h:i A'))
                                : 'Click the green shield icon to verify GSTIN live and auto-fill legal & address details.')
                            ->suffixAction(
                                FormAction::make('verify_gst_inline')
                                    ->icon('heroicon-o-shield-check')
                                    ->color('success')
                                    ->tooltip('Verify GSTIN & Auto-Fill Details')
                                    ->action(function (Forms\Components\Component $component, $livewire) {
                                        $record = $component->getRecord();
                                        $gst = strtoupper(trim((string) ($component->getState() ?: ($record?->gstorpan ?? ''))));
                                        $gstService = app(GstVerificationService::class);
                                        if ($gst === '' || !$gstService->isValidGstFormat($gst)) {
                                            Notification::make()
                                                ->title('Valid 15-digit GSTIN Required')
                                                ->body('Please enter a valid 15-character Indian GSTIN before verifying.')
                                                ->warning()
                                                ->send();
                                            return;
                                        }

                                        $res = $gstService->verify($gst);
                                        if (empty($res['status'])) {
                                            Notification::make()
                                                ->title('GST Verification Failed')
                                                ->body($res['message'] ?? 'Unable to verify GST details.')
                                                ->danger()
                                                ->send();
                                            return;
                                        }

                                        static::applyCustomerGstResult($record, $res, $livewire);
                                        $d = $res['data'] ?? [];
                                        Notification::make()
                                            ->title('Buyer GSTIN Verified & Updated')
                                            ->body(($d['legal_name'] ?? $gst) . ' (' . ($d['status'] ?? 'Active') . ')')
                                            ->success()
                                            ->send();
                                    })
                            ),
                        Toggle::make('gst_verified')
                            ->label('GST Verified for Orders')
                            ->helperText('Enabled automatically on GSTIN verification.'),
                        TextInput::make('gst_legal_name')->label('Legal Business Name'),
                        TextInput::make('gst_trade_name')->label('Trade Name'),
                        TextInput::make('gst_status')->label('GST Status (Active/Cancelled)'),
                        TextInput::make('gst_taxpayer_type')->label('Taxpayer Type'),
                        TextInput::make('gst_registration_date')->label('Registration Date'),
                        TextInput::make('gst_constitution')->label('Constitution of Business'),
                        TextInput::make('gst_einvoice_status')->label('E-Invoice Status'),
                        TextInput::make('gst_state_jurisdiction')->label('State Jurisdiction'),
                        TextInput::make('gst_central_jurisdiction')->label('Central Jurisdiction'),
                        TextInput::make('gst_nature_of_business')->label('Nature of Business')->columnSpan(2),
                        Textarea::make('gst_address')->label('Registered GST Address')->rows(2)->columnSpan(2),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->sortable()->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('mobile')->searchable(),
                Tables\Columns\TextColumn::make('gstorpan')->label('GSTIN')->searchable(),
                Tables\Columns\BadgeColumn::make('gst_verified')
                    ->label('GST Verified')
                    ->getStateUsing(fn ($record) => $record->isGstVerified() ? 'Verified' : (!empty($record->gstorpan) ? 'Unverified' : 'Missing'))
                    ->colors([
                        'success' => 'Verified',
                        'warning' => 'Unverified',
                        'danger' => 'Missing',
                    ]),
                Tables\Columns\TextColumn::make('gst_legal_name')->label('Legal / Firm Name')->searchable()->limit(28),
                Tables\Columns\TextColumn::make('email')->searchable(),
                Tables\Columns\TextColumn::make('created_at')->label('Registered')->dateTime('d M Y'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Filters\SelectFilter::make('gst_verified')
                    ->label('GST Verification Status')
                    ->options([
                        '1' => 'GST Verified',
                        '0' => 'Not Verified / Missing GST',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (($data['value'] ?? '') === '1') {
                            return $query->where('gst_verified', true);
                        }
                        if (($data['value'] ?? '') === '0') {
                            return $query->where(fn ($q) => $q->whereNull('gst_verified')->orWhere('gst_verified', false));
                        }
                        return $query;
                    }),
                Filters\Filter::make('name')
                    ->form([
                        TextInput::make('name')
                            ->label('Search name')
                            ->placeholder('Enter name...'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query->when(
                            $data['name'],
                            fn ($query) => $query->where('name', 'like', '%' . $data['name'] . '%')
                        );
                    }),
                Filters\Filter::make('location')
                    ->form([
                        TextInput::make('location')
                            ->label('Search city')
                            ->placeholder('Enter city...'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query->when(
                            $data['location'],
                            fn ($query) => $query->where('location', 'like', '%' . $data['location'] . '%')
                        );
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('verify_gst')
                    ->label('Verify GST')
                    ->icon('heroicon-o-shield-check')
                    ->color('success')
                    ->form([
                        TextInput::make('gstin')
                            ->label('15-Digit Buyer GSTIN')
                            ->default(fn ($record) => strtoupper(trim((string) ($record->gstorpan ?? ''))))
                            ->required()
                            ->maxLength(15),
                    ])
                    ->action(function ($record, array $data) {
                        $res = app(GstVerificationService::class)->syncCustomerFromGst($record, (string) ($data['gstin'] ?? ''), true);
                        if (!empty($res['status'])) {
                            Notification::make()
                                ->title('Buyer GSTIN Verified')
                                ->body(($res['data']['legal_name'] ?? $record->gstorpan) . ' saved on buyer account.')
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('GST Verification Failed')
                                ->body($res['message'] ?? 'Could not verify GSTIN.')
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\Action::make('send_whatsapp')
                    ->label('WhatsApp')
                    ->icon('heroicon-o-chat-alt-2')
                    ->color('primary')
                    ->form([
                        Textarea::make('message')
                            ->label('WhatsApp Message to Buyer')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function ($record, array $data) {
                        $phone = $record->whatsappno ?: $record->mobile;
                        if (empty($phone)) {
                            Notification::make()->title('Customer phone unavailable')->body('No mobile or WhatsApp number is recorded for this customer.')->danger()->send();
                            return;
                        }
                        $res = \App\Traits\WhatsappTraits::sendWhatsappTextMessage((string)$phone, (string)$data['message'], 'admin_customer_message');
                        if (!empty($res['sent'])) {
                            Notification::make()->title('WhatsApp sent to ' . $record->name)->success()->send();
                        } else {
                            Notification::make()->title('WhatsApp delivery failed')->body($res['error'] ?? 'Unable to send WhatsApp message. Verify credentials in Integration Settings.')->danger()->send();
                        }
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomers::route('/'),
            'create' => Pages\CreateCustomer::route('/create'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }
}
