<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PurchaseReturnResource\Pages;
use App\Filament\Resources\PurchaseReturnResource\RelationManagers;
use App\Models\PurchaseReturn;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PurchaseReturnResource extends Resource
{
    protected static ?string $model = PurchaseReturn::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-uturn-left';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.pembelian');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.resources.purchase_return');
    }

    public static function getModelLabel(): string
    {
        return __('navigation.resources.purchase_return');
    }

    public static function getPluralModelLabel(): string
    {
        return __('navigation.resources.purchase_returns');
    }
    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()->hasAnyRole(['super_admin', 'owner', 'purchasing']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('branch_id')
                    ->label('Cabang')
                    ->options(\App\Models\Branch::pluck('name', 'id'))
                    ->default(\App\Helpers\BranchSessionHelper::getActiveBranchId())
                    ->required(),

                Forms\Components\Select::make('supplier_id')
                    ->label('Supplier')
                    ->options(\App\Models\Supplier::pluck('name', 'id'))
                    ->searchable()
                    ->required(),

                Forms\Components\Repeater::make('items')
                    ->label('Item Retur')
                    ->schema([
                        Forms\Components\Select::make('raw_material_id')
                            ->label('Bahan Baku')
                            ->options(\App\Models\RawMaterial::where('is_active', true)->pluck('name', 'id'))
                            ->required(),

                        Forms\Components\TextInput::make('qty')
                            ->label('Kuantitas')
                            ->numeric()
                            ->required()
                            ->minValue(0.01),

                        Forms\Components\TextInput::make('cost_per_unit')
                            ->label('Harga per Unit')
                            ->numeric()
                            ->required()
                            ->minValue(0),
                    ])
                    ->columns(2),

                Forms\Components\Textarea::make('notes')
                    ->label('Catatan Retur')
                    ->rows(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('supplier.name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('branch.name')->searchable(),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                // Disabled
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
            'index' => Pages\ListPurchaseReturns::route('/'),
            'create' => Pages\CreatePurchaseReturn::route('/create'),
        ];
    }
}

