<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PembelianResource\Pages;
use App\Filament\Resources\PembelianResource\RelationManagers;
use App\Models\Pembelian;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

// tambahan
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Repeater;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Forms\Components\Hidden;
use Filament\Tables\Filters\SelectFilter;

// model
use App\Models\Penjual;
use App\Models\Barang;
use App\Models\PembelianBarang;

// DB
use Illuminate\Support\Facades\DB;

class PembelianResource extends Resource
{
    protected static ?string $model = Pembelian::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationLabel = 'Pembelian';

    protected static ?string $navigationGroup = 'Transaksi';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Wizard::make([

                    // =====================
                    // Step 1: Data Faktur
                    // =====================
                    Wizard\Step::make('Pesanan')
                        ->schema([
                            Forms\Components\Section::make('Faktur')
                                ->icon('heroicon-m-document-duplicate')
                                ->schema([
                                    TextInput::make('no_faktur')
                                        ->default(fn () => Pembelian::getKodeFaktur())
                                        ->label('Nomor Faktur')
                                        ->required()
                                        ->readonly(),
                                    DateTimePicker::make('tgl')
                                        ->default(now()),
                                    Select::make('penjual_id')
                                        ->label('Penjual')
                                        ->options(Penjual::pluck('nama_penjual', 'id')->toArray())
                                        ->required()
                                        ->placeholder('Pilih Penjual'),
                                    TextInput::make('tagihan')
                                        ->default(0)
                                        ->hidden(),
                                ])
                                ->collapsible()
                                ->columns(2),
                        ]),

                    // =====================
                    // Step 2: Pilih Barang
                    // =====================
                    Wizard\Step::make('Pilih Barang')
                        ->schema([
                            // ✅ nama repeater 'items_barang' supaya tidak bentrok dengan relationship 'pembelianBarang' di model
                            Repeater::make('items_barang')
                                ->schema([

                                    // Toggle barang lama / barang baru
                                    Select::make('is_barang_baru')
                                        ->label('Tipe Barang')
                                        ->options([
                                            '0' => 'Barang Lama',
                                            '1' => 'Barang Baru',
                                        ])
                                        ->default('0')
                                        ->reactive()
                                        ->live()
                                        ->columnSpan(['md' => 2]),

                                    // === BARANG LAMA ===
                                    Select::make('barang_id')
                                        ->label('Pilih Barang')
                                        ->options(Barang::pluck('nama_barang', 'id')->toArray())
                                        ->required(fn ($get) => $get('is_barang_baru') === '0')
                                        ->hidden(fn ($get) => $get('is_barang_baru') === '1')
                                        ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                        ->reactive()
                                        ->placeholder('Pilih Barang')
                                        ->afterStateUpdated(function ($state, $set) {
                                            $barang = Barang::find($state);
                                            $set('harga_beli', $barang ? $barang->harga_barang : 0);
                                            $set('harga_jual', $barang ? $barang->harga_barang * 1.2 : 0);
                                        })
                                        ->searchable()
                                        ->columnSpan(['md' => 2]),

                                    // === BARANG BARU ===
                                    TextInput::make('nama_barang_baru')
                                        ->label('Nama Barang Baru')
                                        ->placeholder('Masukkan nama barang baru')
                                        ->hidden(fn ($get) => $get('is_barang_baru') === '0')
                                        ->required(fn ($get) => $get('is_barang_baru') === '1')
                                        ->dehydrated(true)
                                        ->columnSpan(['md' => 2]),

                                    TextInput::make('rating_baru')
                                        ->label('Rating (0-5)')
                                        ->numeric()
                                        ->default(0)
                                        ->minValue(0)
                                        ->maxValue(5)
                                        ->hidden(fn ($get) => $get('is_barang_baru') === '0')
                                        ->dehydrated(true)
                                        ->columnSpan(['md' => 1]),

                                    // === HARGA & JUMLAH ===
                                    TextInput::make('harga_beli')
                                        ->label('Harga Beli')
                                        ->numeric()
                                        ->live()
                                        ->afterStateUpdated(function ($state, $set) {
                                            $set('harga_jual', $state ? $state * 1.2 : 0);
                                        })
                                        ->dehydrated()
                                        ->columnSpan(['md' => 1]),

                                    TextInput::make('harga_jual')
                                        ->label('Harga Jual (+20%)')
                                        ->numeric()
                                        ->readonly()
                                        ->dehydrated()
                                        ->columnSpan(['md' => 1]),

                                    TextInput::make('jml')
                                        ->label('Jumlah')
                                        ->default(1)
                                        ->numeric()
                                        ->live()
                                        ->required()
                                        ->columnSpan(['md' => 1]),

                                    DatePicker::make('tgl')
                                        ->default(today())
                                        ->required()
                                        ->columnSpan(['md' => 1]),
                                ])
                                ->columns(['md' => 6])
                                ->addable()
                                ->deletable()
                                ->reorderable()
                                ->createItemButtonLabel('Tambah Item')
                                ->minItems(1)
                                ->required(),

                            Forms\Components\Actions::make([
                                Forms\Components\Actions\Action::make('Proses')
                                    ->action(function ($get) {
                                        // Cegah duplikat: cari dulu by no_faktur
                                        $pembelian = Pembelian::where('no_faktur', $get('no_faktur'))->first();

                                        if ($pembelian) {
                                            $pembelian->update([
                                                'tgl'        => $get('tgl'),
                                                'penjual_id' => $get('penjual_id'),
                                                'tagihan'    => 0,
                                            ]);
                                        } else {
                                            $pembelian = Pembelian::create([
                                                'no_faktur'  => $get('no_faktur'),
                                                'tgl'        => $get('tgl'),
                                                'penjual_id' => $get('penjual_id'),
                                                'status'     => 'hutang',
                                                'tagihan'    => 0,
                                            ]);
                                        }

                                        // ✅ pakai 'items_barang'
                                        foreach ($get('items_barang') as $item) {
                                            $barangId = null;

                                            if (($item['is_barang_baru'] ?? '0') === '1') {
                                                // Cek dulu supaya tidak duplikat kalau Proses diklik 2x
                                                $barangBaru = Barang::where('nama_barang', $item['nama_barang_baru'])->first();

                                                if (!$barangBaru) {
                                                    $barangBaru = Barang::create([
                                                        'kode_barang'  => Barang::getKodeBarang(),
                                                        'nama_barang'  => $item['nama_barang_baru'],
                                                        'harga_barang' => $item['harga_beli'] ?? 0,
                                                        'stok'         => 0,
                                                        'rating'       => $item['rating_baru'] ?? 0,
                                                        'foto'         => 'default.png',
                                                    ]);
                                                }

                                                $barangId = $barangBaru->id;
                                                $barangBaru->increment('stok', $item['jml'] ?? 0);

                                            } else {
                                                // Barang lama, tambah stok
                                                $barangId = $item['barang_id'] ?? null;
                                                if (!$barangId) continue;

                                                $barang = Barang::find($barangId);
                                                if ($barang) {
                                                    $barang->increment('stok', $item['jml'] ?? 0);
                                                }
                                            }

                                            PembelianBarang::updateOrCreate(
                                                [
                                                    'pembelian_id' => $pembelian->id,
                                                    'barang_id'    => $barangId,
                                                ],
                                                [
                                                    'harga_beli' => $item['harga_beli'] ?? 0,
                                                    'harga_jual' => $item['harga_jual'] ?? 0,
                                                    'jml'        => $item['jml'] ?? 1,
                                                    'tgl'        => $item['tgl'] ?? today(),
                                                ]
                                            );
                                        }

                                        // Hitung total tagihan
                                        $totalTagihan = PembelianBarang::where('pembelian_id', $pembelian->id)
                                            ->sum(DB::raw('harga_beli * jml'));

                                        $pembelian->update(['tagihan' => $totalTagihan]);
                                    })
                                    ->label('Proses')
                                    ->color('primary'),
                            ]),
                        ]),

                    // ============================
                    // Step 3: Status Pembayaran
                    // ============================
                    Wizard\Step::make('Status Pembayaran')
                        ->schema([
                            Forms\Components\Section::make('Status Pembayaran')
                                ->icon('heroicon-m-banknotes')
                                ->schema([
                                    Select::make('status')
                                        ->label('Status Pembayaran')
                                        ->options([
                                            'lunas'  => 'Lunas',
                                            'hutang' => 'Hutang',
                                        ])
                                        ->default('lunas')
                                        ->required()
                                        ->live()
                                        ->afterStateUpdated(function ($state, $get) {
                                            $pembelian = Pembelian::where('no_faktur', $get('no_faktur'))->first();
                                            if ($pembelian) {
                                                $pembelian->update(['status' => $state]);
                                            }
                                        }),
                                    Placeholder::make('total_tagihan')
                                        ->label('Total Tagihan')
                                        ->content(function ($get) {
                                            // ✅ pakai 'items_barang'
                                            $items = $get('items_barang') ?? [];
                                            $total = collect($items)->sum(fn ($item) =>
                                                (float)($item['harga_beli'] ?? 0) * (int)($item['jml'] ?? 0)
                                            );
                                            return rupiah($total);
                                        }),
                                ])
                                ->columns(2),
                        ]),

                ])->columnSpan(3)
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('no_faktur')->label('No Faktur')->searchable(),
                TextColumn::make('penjual.nama_penjual')
                    ->label('Nama Penjual')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'lunas' => 'success',
                        'hutang' => 'danger',
                    }),
                TextColumn::make('tagihan')
                    ->formatStateUsing(fn (string|int|null $state): string => rupiah($state))
                    ->sortable()
                    ->alignment('end'),
                TextColumn::make('created_at')->label('Tanggal')->dateTime(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Filter Status')
                    ->options([
                        'lunas' => 'Lunas',
                        'hutang' => 'Hutang',
                    ])
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPembelians::route('/'),
            'create' => Pages\CreatePembelian::route('/create'),
            'edit'   => Pages\EditPembelian::route('/{record}/edit'),
        ];
    }
}