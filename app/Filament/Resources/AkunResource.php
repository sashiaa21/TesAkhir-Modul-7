<?php

namespace App\Filament\Resources;


use App\Filament\Resources\AkunResource\Pages;
use App\Filament\Resources\AkunResource\RelationManagers;
use App\Models\Akun;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Components\Select;
// tambahan untuk komponen input form

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
// tambahan untuk komponen kolom
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Grid;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\IconColumn;


class AkunResource extends Resource
{
    protected static ?string $model = Akun::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema ([
                TextInput::make('kode_akun')
                    ->label('Kode Akun')
                    ->required(),

                TextInput::make('nama_akun')
                    ->label('Nama Akun')
                    ->required(),

                Textarea::make('deskripsi')
                    ->label('Deskripsi')
                    ->maxLength(500)
                    ->nullable(),

                Select::make('kategori')
                    ->label('Kategori')
                    ->options([
                        'Aset' => 'Aset',
                        'Pendapatan' => 'Pendapatan',
                        'Beban' => 'Beban',
                    ])
                    ->required(),

                DatePicker::make('tanggal')
                    ->label('Tanggal')
                    ->nullable(),

                FileUpload::make('dokumen')
                    ->label('Dokumen')
                    ->directory('dokumen')
                    ->nullable(),

                FileUpload::make('gambar')
                    ->label('Gambar')
                    ->image()
                    ->directory('gambar')
                    ->nullable(),

                Toggle::make('is_admin')
                    ->label('Admin?'),

                RichEditor::make('content')
                    ->label('Content')
                    ->nullable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode_akun')
                    ->label('Kode Akun')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('nama_akun')
                    ->label('Nama Akun')
                    ->searchable()
                    ->sortable(),

                BadgeColumn::make('kategori')
                    ->label('Kategori')
                    ->colors([
                        'success' => 'Aset',
                        'warning' => 'Pendapatan',
                        'danger' => 'Beban',
                    ]),

                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date()
                    ->sortable(),

                TextColumn::make('deskripsi')
                    ->label('Deskripsi')
                    ->limit(50),

                ImageColumn::make('gambar')
                    ->label('Gambar')
                    ->size(50),

                TextColumn::make('dokumen')
                    ->label('Dokumen')
                    ->formatStateUsing(fn ($state) =>
                        $state
                            ? '<a href="' . asset('storage/' . $state) . '" target="_blank">📄 Lihat</a>'
                            : 'Tidak Ada'
                    )
                    ->html(),

                IconColumn::make('is_admin')
                    ->label('Admin?')
                    ->boolean(),

                TextColumn::make('content')
                    ->label('Content')
                    ->limit(50),
                        ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make(),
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
            'index' => Pages\ListAkuns::route('/'),
            'create' => Pages\CreateAkun::route('/create'),
            'edit' => Pages\EditAkun::route('/{record}/edit'),
        ];
    }
}
