<?php

namespace App\Filament\Resources\AkunCOAResource\Pages;

use App\Filament\Resources\AkunCOAResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAkunCOAS extends ListRecords
{
    protected static string $resource = AkunCOAResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
