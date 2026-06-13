<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BranchResource\Pages;
use App\Models\Branch;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BranchResource extends Resource
{
    protected static ?string $model = Branch::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.kasir');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.resources.branch');
    }

    public static function getModelLabel(): string
    {
        return __('navigation.resources.branch');
    }

    public static function getPluralModelLabel(): string
    {
        return __('navigation.resources.branches');
    }
    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return auth()->user()->hasAnyRole(['super_admin', 'owner']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Cabang')
                    ->description('Kelola detail profil cabang atau unit usaha koperasi.')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Cabang / Unit')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Contoh: BRANCH 1'),
                        
                        Forms\Components\TextInput::make('code')
                            ->label('Kode Unik Cabang')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true)
                            ->placeholder('Contoh: KKS')
                            ->helperText('Digunakan sebagai kode unik di nomor invoice transaksi.'),

                        Forms\Components\TextInput::make('phone')
                            ->label('Nomor Telepon')
                            ->tel()
                            ->maxLength(255)
                            ->placeholder('Contoh: 021-1234567'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Cabang Aktif')
                            ->default(true)
                            ->inline(false),
                    ])->columns(2),

                Forms\Components\Section::make('Metode Pembayaran & Lokasi')
                    ->schema([
                        Forms\Components\CheckboxList::make('payment_methods')
                            ->label('Metode Pembayaran yang Diizinkan')
                            ->options([
                                'cash' => 'Tunai (Cash)',
                                'qris' => 'QRIS',
                                'card' => 'Kartu Debit/Kredit',
                            ])
                            ->required()
                            ->columns(3)
                            ->helperText('Pilih metode pembayaran yang aktif untuk cabang ini.'),

                        Forms\Components\Textarea::make('address')
                            ->label('Alamat Lengkap')
                            ->maxLength(65535)
                            ->rows(3)
                            ->columnSpanFull()
                            ->placeholder('Contoh: Kantor Pusat Koperasi, Lantai 1'),
                    ])->columns(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Cabang')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('phone')
                    ->label('Telepon')
                    ->searchable(),

                Tables\Columns\TextColumn::make('payment_methods')
                    ->label('Metode Bayar')
                    ->badge()
                    ->separator(','),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Status')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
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
            'index' => Pages\ListBranches::route('/'),
            'create' => Pages\CreateBranch::route('/create'),
            'edit' => Pages\EditBranch::route('/{record}/edit'),
        ];
    }
}
