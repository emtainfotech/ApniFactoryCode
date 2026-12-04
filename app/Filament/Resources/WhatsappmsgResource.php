<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WhatsappmsgResource\Pages;
use App\Models\Whatsappmsg;
use App\Traits\WhatsappTraits;
use Filament\Forms;
use Filament\Forms\Components\Card;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;

class WhatsappmsgResource extends Resource
{
    protected static ?string $model = Whatsappmsg::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-alt-2';
    protected static ?string $navigationLabel = 'WhatsApp Templates';
    protected static ?string $pluralModelLabel = 'WhatsApp Templates';
    protected static ?string $modelLabel = 'WhatsApp Template';
    protected static ?string $navigationGroup = 'Settings';
    protected static ?int $navigationSort = 12;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Card::make()->schema([
                    Select::make('actionon')
                        ->label('Trigger Action Key')
                        ->options([
                            'otp_whatsapp'            => 'otp_whatsapp (Mobile / Login / Profile OTP)',
                            'order_placed'            => 'order_placed (Buyer Order Confirmation)',
                            'order_status'            => 'order_status (Buyer Order Status Update)',
                            'order_received'          => 'order_received (Seller New Order Alert)',
                            'invoice_uploaded_seller' => 'invoice_uploaded_seller (Seller Invoice Alert)',
                            'welcome_registration'    => 'welcome_registration (New Buyer Welcome)',
                            'custom_promo'            => 'custom_promo (Custom Campaign Template)',
                        ])
                        ->searchable()
                        ->required()
                        ->helperText('Matches action keys called by app, seller panel & checkout.'),
                    TextInput::make('template')
                        ->label('Meta Approved Template Name')
                        ->placeholder('e.g. app_otp_verification, order_status')
                        ->required(),
                    TextInput::make('templateid')
                        ->label('Template Language / Meta ID')
                        ->placeholder('en or en_US or Meta Template ID')
                        ->default('en'),
                    TextInput::make('variables')
                        ->label('Body Variable Names (comma-separated)')
                        ->placeholder('e.g. orderno,status,date,note')
                        ->helperText('Order matches Meta template body placeholders.'),
                ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('actionon')
                    ->label('Action Key')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('template')
                    ->label('Meta Template Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('templateid')
                    ->label('Language / ID')
                    ->searchable(),
                TextColumn::make('variables')
                    ->label('Variables')
                    ->limit(40),
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\Action::make('test_template')
                    ->label('Test Send')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->form([
                        TextInput::make('mobile')
                            ->label('Recipient WhatsApp Mobile (10-digit or +91)')
                            ->required(),
                        TextInput::make('params')
                            ->label('Comma-separated Body Variables')
                            ->placeholder('e.g. ORD-2026-0001,Dispatched,Today,Test note')
                            ->default(fn (Whatsappmsg $record) => $record->actionon === 'otp_whatsapp' ? '1234' : ($record->variables ?: 'TestValue')),
                    ])
                    ->action(function (Whatsappmsg $record, array $data) {
                        $params = array_values(array_filter(array_map('trim', explode(',', (string)($data['params'] ?? ''))), fn ($v) => $v !== ''));
                        $headerParams = [];
                        $buttonParams = [];
                        if ($record->actionon === 'otp_whatsapp' && !empty($params[0])) {
                            $buttonParams = [$params[0]];
                        } elseif (in_array($record->actionon, ['order_status', 'order_placed', 'order_received'], true) && !empty($params[0])) {
                            $headerParams = ['orderno' => $params[0]];
                        }

                        $res = WhatsappTraits::sendTemplateByAction(
                            (string)$data['mobile'],
                            (string)$record->actionon,
                            $params,
                            $headerParams,
                            $buttonParams,
                            (string)$record->template
                        );

                        if (!empty($res['sent'])) {
                            Notification::make()
                                ->title('Template sent via Meta WhatsApp API')
                                ->body("Template '{$record->template}' delivered to {$data['mobile']}.")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Template send failed')
                                ->body($res['error'] ?? 'Check WHATSAPP_ACCESS_TOKEN and Meta template approval.')
                                ->danger()
                                ->send();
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

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListWhatsappmsgs::route('/'),
            'create' => Pages\CreateWhatsappmsg::route('/create'),
            'edit'   => Pages\EditWhatsappmsg::route('/{record}/edit'),
        ];
    }
}
