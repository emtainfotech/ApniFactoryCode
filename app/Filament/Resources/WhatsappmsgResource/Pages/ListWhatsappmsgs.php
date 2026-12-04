<?php

namespace App\Filament\Resources\WhatsappmsgResource\Pages;

use App\Filament\Resources\WhatsappmsgResource;
use App\Models\Whatsappmsg;
use App\Traits\WhatsappTraits;
use Filament\Notifications\Notification;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ListRecords;

class ListWhatsappmsgs extends ListRecords
{
    protected static string $resource = WhatsappmsgResource::class;

    protected function getActions(): array
    {
        return [
            Actions\Action::make('sync_defaults')
                ->label('Load Default Templates')
                ->icon('heroicon-o-refresh')
                ->action(function () {
                    $catalog = WhatsappTraits::getDefaultTemplateCatalog();
                    $created = 0;
                    foreach ($catalog as $actionon => $meta) {
                        $exists = Whatsappmsg::where('actionon', $actionon)->exists();
                        if (!$exists) {
                            Whatsappmsg::create([
                                'actionon'   => $actionon,
                                'template'   => $meta['template'],
                                'templateid' => $meta['language'],
                                'variables'  => $meta['variables'],
                            ]);
                            $created++;
                        }
                    }
                    Notification::make()
                        ->title($created > 0 ? "Added {$created} default WhatsApp template(s)" : 'All default templates already exist')
                        ->success()
                        ->send();
                }),
            Actions\CreateAction::make(),
        ];
    }
}
