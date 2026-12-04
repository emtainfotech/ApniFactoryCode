<?php

namespace App\Filament\Resources\UnpaidOrderCustomerResource\Pages;

use App\Filament\Resources\UnpaidOrderCustomerResource;
use Filament\Resources\Pages\ListRecords;

class ListUnpaidOrderCustomers extends ListRecords
{
    protected static string $resource = UnpaidOrderCustomerResource::class;

    protected function getActions(): array
    {
        return [];
    }
}
