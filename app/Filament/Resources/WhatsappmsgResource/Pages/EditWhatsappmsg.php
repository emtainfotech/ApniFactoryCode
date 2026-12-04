<?php

namespace App\Filament\Resources\WhatsappmsgResource\Pages;

use App\Filament\Resources\WhatsappmsgResource;
use Filament\Pages\Actions;
use Filament\Resources\Pages\EditRecord;

class EditWhatsappmsg extends EditRecord
{
    protected static string $resource = WhatsappmsgResource::class;

    protected function getActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
