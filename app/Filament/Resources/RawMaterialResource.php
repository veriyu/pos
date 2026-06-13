<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RawMaterialResource\Pages;
use App\Models\RawMaterial;
use App\Models\Unit;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;

class RawMaterialResource extends Resource
{
    protected static ?string $model = RawMaterial::class;
    protected static ?string $navigationIcon  = 'heroicon-o-beaker';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.bahan_baku');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.resources.raw_material');
    }

    public static function getModelLabel(): string
    {
        return __('navigation.resources.raw_material');
    }

    public static function getPluralModelLabel(): string
    {
        return __('navigation.resources.raw_materials');
    }
    protected static ?int    $navigationSort  = 1;

    public static function getNavigationBadge(): ?string
    {
        $branchId = \App\Helpers\BranchSessionHelper::getActiveBranchId();
        if (!$branchId) return null;

        $count = \Illuminate\Support\Facades\DB::table('branch_raw_material')
            ->where('branch_id', $branchId)
            ->whereColumn('stock_qty', '<', 'min_stock_qty')
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Informasi Bahan Baku')->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nama Bahan')
                    ->required()
                    ->maxLength(100)
                    ->unique(ignoreRecord: true),

                Forms\Components\Select::make('unit_id')
                    ->label('Satuan')
                    ->relationship('unit', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),

                Forms\Components\TextInput::make('min_stock_qty')
                    ->label('Stok Minimum (Alert)')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->step(0.0001),

                Forms\Components\Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ])->columns(2),

            Forms\Components\Section::make('Persediaan & Kalkulator HPP (Moving Average)')
                ->schema([
                    Forms\Components\Placeholder::make('info_moving_average')
                        ->hiddenLabel()
                        ->content(new HtmlString("
                            <div style='padding: 12px; background-color: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; font-size: 12px; color: #166534; line-height: 1.4;'>
                                <div style='font-weight: bold; display: flex; align-items: center; gap: 4px; margin-bottom: 2px;'>
                                    💡 Metode A: Moving Average (Rata-rata Bergerak)
                                </div>
                                <div>Sistem otomatis menghitung penyesuaian HPP bahan baku setiap kali terjadi transaksi pembelian baru menggunakan rumus:</div>
                                <div style='font-family: monospace; background-color: #ffffff; padding: 6px; border-radius: 4px; margin-top: 4px; border: 1px solid #dcfce7;'>HPP Baru = ((Stok Sisa * HPP Lama) + (Qty Beli Baru * Harga Beli per Satuan)) / (Stok Sisa + Qty Beli Baru)</div>
                            </div>
                        ")),

                    Forms\Components\Grid::make(3)->schema([
                        Forms\Components\TextInput::make('stock_qty')
                            ->label('Stok Saat Ini')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->step(0.0001)
                            ->disabled(fn ($record) => $record !== null), // Disabled on edit, updated via purchase

                        Forms\Components\TextInput::make('cost_per_unit')
                            ->label('Harga Pokok (HPP) per Satuan (Rp)')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->prefix('Rp')
                            ->disabled(fn ($record) => $record !== null), // Disabled on edit, calculated automatically
                    ]),

                    Forms\Components\Fieldset::make('Kalkulator Pembelian Baru & Penyesuaian HPP')
                        ->visible(fn ($record) => $record !== null) // Only visible on Edit form
                        ->schema([
                            Forms\Components\TextInput::make('purchase_price')
                                ->label('Harga Beli Baru Total (Rp)')
                                ->numeric()
                                ->prefix('Rp')
                                ->reactive()
                                ->afterStateUpdated(fn ($state, Forms\Set $set, Forms\Get $get) => self::calculateMovingAverage($set, $get)),

                            Forms\Components\TextInput::make('purchase_qty')
                                ->label('Jumlah Beli Baru (Satuan Stok)')
                                ->numeric()
                                ->placeholder('e.g. 1000')
                                ->reactive()
                                ->afterStateUpdated(fn ($state, Forms\Set $set, Forms\Get $get) => self::calculateMovingAverage($set, $get)),

                            Forms\Components\TextInput::make('calculated_new_cost')
                                ->label('Estimasi HPP Baru per Satuan')
                                ->numeric()
                                ->prefix('Rp')
                                ->disabled()
                                ->placeholder('Otomatis dihitung...'),
                        ])->columns(3),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Bahan')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('unit.name')
                    ->label('Satuan')
                    ->sortable(),

                Tables\Columns\TextColumn::make('stock_qty')
                    ->label('Stok (Cabang)')
                    ->getStateUsing(fn (RawMaterial $record) => $record->stockForBranch(\App\Helpers\BranchSessionHelper::getActiveBranchId()))
                    ->numeric(4)
                    ->color(fn (RawMaterial $r) => $r->isLowStockForBranch(\App\Helpers\BranchSessionHelper::getActiveBranchId()) ? 'danger' : 'success'),

                Tables\Columns\TextColumn::make('min_stock_qty')
                    ->label('Min. Stok (Cabang)')
                    ->getStateUsing(fn (RawMaterial $record) => $record->minStockForBranch(\App\Helpers\BranchSessionHelper::getActiveBranchId()))
                    ->numeric(4),

                Tables\Columns\TextColumn::make('cost_per_unit')
                    ->label('HPP (Cabang)')
                    ->getStateUsing(fn (RawMaterial $record) => $record->costForBranch(\App\Helpers\BranchSessionHelper::getActiveBranchId()))
                    ->money('IDR')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Update')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('name')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('Aktif'),
                Tables\Filters\Filter::make('low_stock')
                    ->label('Stok Rendah (Cabang)')
                    ->query(function ($query) {
                        $branchId = \App\Helpers\BranchSessionHelper::getActiveBranchId();
                        if ($branchId) {
                            $query->whereHas('branches', function ($q) use ($branchId) {
                                $q->where('branch_id', $branchId)
                                  ->whereColumn('branch_raw_material.stock_qty', '<', 'branch_raw_material.min_stock_qty');
                            });
                        }
                    }),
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

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListRawMaterials::route('/'),
            'create' => Pages\CreateRawMaterial::route('/create'),
            'edit'   => Pages\EditRawMaterial::route('/{record}/edit'),
        ];
    }

    /**
     * Perform reactive Moving Average calculation.
     */
    public static function calculateMovingAverage(Forms\Set $set, Forms\Get $get): void
    {
        $purchasePrice = (float) $get('purchase_price');
        $purchaseQty = (float) $get('purchase_qty');
        $currentStock = (float) $get('stock_qty');
        $currentCost = (float) $get('cost_per_unit');

        if ($purchaseQty > 0 && $purchasePrice > 0) {
            $newPricePerUnit = $purchasePrice / $purchaseQty;
            $newStock = $currentStock + $purchaseQty;
            
            // Formula A: Moving Average
            $newCost = (($currentStock * $currentCost) + ($purchaseQty * $newPricePerUnit)) / $newStock;
            
            $set('calculated_new_cost', round($newCost, 2));
        } else {
            $set('calculated_new_cost', null);
        }
    }
}
