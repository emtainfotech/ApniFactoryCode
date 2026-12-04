<?php

namespace App\Services;

use App\Traits\WhatsappTraits;

class WhatsappService
{
    use WhatsappTraits;

    public function getConfig(): array
    {
        return static::resolveWhatsappConfig();
    }

    public function sendOtp(string $mobile, int|string $otp): array
    {
        return $this->sendotponwhatsapp($mobile, $otp);
    }

    public function sendText(string $mobile, string $message, string $actionTag = 'whatsapp_text'): array
    {
        return static::sendWhatsappTextMessage($mobile, $message, $actionTag);
    }

    public function sendOrderStatusUpdate(string $mobile, string $status, string $orderNo, string $note = ''): bool
    {
        return static::sendtobuyerthatorderstatuschangedororderplaced($mobile, $status, $orderNo, $note);
    }

    public function sendSellerNewOrder(string $mobile, string $orderNo, string $sellerName): bool
    {
        return static::sendtosellerthatorderreceived($mobile, $orderNo, $sellerName);
    }

    public function sendSellerInvoiceUploaded(string $mobile, string $sellerName, string $orderNo, string $invoiceNo): bool
    {
        return static::orderinvoiceuploadmsgtoseller($mobile, $sellerName, $orderNo, $invoiceNo);
    }

    public function sendTemplate(
        string $mobile,
        string $actionon,
        array $bodyParams = [],
        array $headerParams = [],
        array $buttonParams = [],
        ?string $explicitTemplate = null,
        ?string $explicitLanguage = null
    ): array {
        return static::sendTemplateByAction(
            $mobile,
            $actionon,
            $bodyParams,
            $headerParams,
            $buttonParams,
            $explicitTemplate,
            $explicitLanguage
        );
    }

    public function getDefaultTemplates(): array
    {
        return static::getDefaultTemplateCatalog();
    }
}
