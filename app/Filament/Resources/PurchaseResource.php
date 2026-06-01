<?php

namespace App\Filament\Resources;

use App\Enums\MovementType;
use App\Filament\Resources\PurchaseResource\Pages;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Branch;
use App\Models\RawMaterial;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use App\Enums\PurchaseStatus;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use App\Helpers\BranchSessionHelper;

class PurchaseResource extends Resource
{
    protected static ?string $model = Purchase::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('branch_id')
                    ->label('Cabang')
                    ->options(Branch::pluck('name', 'id'))
                    ->default(BranchSessionHelper::getActiveBranchId())
                    ->required(),

                Select::make('supplier_id')
                    ->label('Supplier')
                    ->options(Supplier::pluck('name', 'id'))
                    ->searchable()
                    ->required(),

                Repeater::make('items')
                    ->relationship('items')
                    ->label('Item Pembelian')
                    ->schema([
                        Select::make('raw_material_id')
                            ->label('Bahan Baku')
                            ->options(RawMaterial::where('is_active', true)->pluck('name', 'id'))
                            ->required(),

                        TextInput::make('qty')
                            ->label('Kuantitas')
                            ->numeric()
                            ->required()
                            ->minValue(0),

                        TextInput::make('cost_per_unit')
                            ->label('Harga per Unit')
                            ->numeric()
                            ->required()
                            ->minValue(0),
                    ])
                    ->columns(2),

                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->sortable(),
                TextColumn::make('supplier.name')->searchable()->sortable(),
                TextColumn::make('branch.name')->searchable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->filters([])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPurchases::route('/'),
            'create' => Pages\CreatePurchase::route('/create'),
            'edit' => Pages\EditPurchase::route('/{record}/edit'),
        ];
    }
}

?>
