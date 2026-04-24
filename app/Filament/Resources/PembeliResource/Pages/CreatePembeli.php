<?php

namespace App\Filament\Resources\PembeliResource\Pages;

use App\Filament\Resources\PembeliResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

use App\Models\Pembeli;
use App\Models\PembelianBarang;

use Filament\Notifications\Notification;

class CreatePembeli extends CreateRecord
{
    protected static string $resource = PembeliResource::class;

    protected function beforeCreate(): void
    {
        $this->data['status'] = $this->data['status'] ?? 'hutang';
    }
}