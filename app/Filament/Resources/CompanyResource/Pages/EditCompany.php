<?php

namespace App\Filament\Resources\CompanyResource\Pages;

use App\Filament\Resources\CompanyResource;
use App\Services\GstVerificationService;
use Filament\Notifications\Notification;
use Filament\Pages\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    protected function getActions(): array
    {
        return [
            Actions\Action::make('verify_gst_header')
                ->label('Verify GST & Auto-Fill')
                ->icon('heroicon-o-shield-check')
                ->color('success')
                ->action(function () {
                    $formState = $this->form->getRawState();
                    $gst = strtoupper(trim((string)($formState['gst'] ?? $this->record->gst ?? '')));
                    if ($gst === '') {
                        Notification::make()
                            ->title('Enter GSTIN first')
                            ->body('Please enter a valid 15-digit GSTIN before verifying.')
                            ->warning()
                            ->send();
                        return;
                    }

                    $res = app(GstVerificationService::class)->syncCompanyFromGst($this->record, $gst);
                    if (empty($res['status'])) {
                        Notification::make()
                            ->title('GST Verification Failed')
                            ->body($res['message'] ?? 'Unable to verify GSTIN.')
                            ->danger()
                            ->send();
                        return;
                    }

                    $this->record->refresh();
                    $this->fillForm();

                    Notification::make()
                        ->title('GST Verified & Address Updated (' . strtoupper((string)($res['provider'] ?? 'API')) . ')')
                        ->body(CompanyResource::formatGstVerificationSummary($res))
                        ->success()
                        ->send();
                }),
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $company = $this->record;
        \Illuminate\Support\Facades\Cache::forget('admin_active_products_badge');
        \Illuminate\Support\Facades\Cache::forget('admin_processing_brands_badge');
        if ($company && $company->user_id) {
            if (!empty($company->logo)) {
                \App\Models\User::where('id', $company->user_id)->update(['profilephoto' => $company->logo]);
            }
            app(\App\Services\PaintPricingService::class)->syncDisplayPricesForCommissionChange('company', $company->id, (float)($company->comission ?? 0));
        }
    }
}
