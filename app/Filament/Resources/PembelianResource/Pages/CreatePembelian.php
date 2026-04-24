<?php

namespace App\Filament\Resources\PembelianResource\Pages;

use App\Filament\Resources\PembelianResource;
use App\Models\Pembelian;
use App\Models\PembelianBarang;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;

class CreatePembelian extends CreateRecord
{
    protected static string $resource = PembelianResource::class;

    // ✅ Buang 'items_barang' SEBELUM Filament insert ke tabel pembelian
    // supaya Filament tidak mencoba sync relationship apapun
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        unset($data['items_barang']);
        return $data;
    }

    // ✅ Override handleRecordCreation untuk cegah duplikat
    // (kalau user sudah klik tombol Proses, record sudah ada di DB)
    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        $existing = Pembelian::where('no_faktur', $data['no_faktur'])->first();

        if ($existing) {
            // Sudah ada (dibuat oleh tombol Proses) → update status saja
            $existing->update([
                'status' => $data['status'] ?? 'hutang',
            ]);
            return $existing;
        }

        // Belum ada (user tidak klik Proses) → buat baru
        return Pembelian::create($data);
    }

    // ✅ Setelah create, hitung ulang tagihan dari tabel pembelian_barang
    protected function afterCreate(): void
    {
        $record = $this->record;

        $totalTagihan = PembelianBarang::where('pembelian_id', $record->id)
            ->sum(DB::raw('harga_beli * jml'));

        $record->update([
            'tagihan' => $totalTagihan,
            'status'  => $record->status ?? 'hutang',
        ]);
    }

    // ✅ Setelah save, redirect ke halaman index
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}