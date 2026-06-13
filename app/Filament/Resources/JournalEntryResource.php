<?php

namespace App\Filament\Resources;

use App\Filament\Resources\JournalEntryResource\Pages;
use App\Filament\Resources\JournalEntryResource\Pages\CreateJournalEntry;
use App\Filament\Resources\JournalEntryResource\RelationManagers;
use App\Models\JournalEntry;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class JournalEntryResource extends Resource
{
    protected static ?string $model = JournalEntry::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.keuangan');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.resources.journal_entry');
    }

    public static function getModelLabel(): string
    {
        return __('navigation.resources.journal_entry');
    }

    public static function getPluralModelLabel(): string
    {
        return __('navigation.resources.journal_entries');
    }
    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return auth()->user()->hasAnyRole(['super_admin', 'owner', 'finance']);
    }




    public static function canCreate(): bool
    {
        return true; // Enable manual journal entry creation
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('reference_number')
                    ->label('Nomor Referensi')
                    ->disabled(),
                Forms\Components\DateTimePicker::make('entry_date')
                    ->label('Tanggal Jurnal')
                    ->disabled(),
                Forms\Components\TextInput::make('branch.name')
                    ->label('Cabang')
                    ->disabled(),
                Forms\Components\TextInput::make('user.name')
                    ->label('Dibuat Oleh')
                    ->disabled(),
                Forms\Components\Textarea::make('description')
                    ->label('Deskripsi')
                    ->columnSpanFull()
                    ->disabled(),
                
                Forms\Components\Repeater::make('items')
                    ->relationship('items')
                    ->label('Rincian Jurnal (Debit/Kredit)')
                    ->columnSpanFull()
                    ->schema([
                        Forms\Components\Select::make('account_id')
                            ->relationship('account', 'name')
                            ->label('Nama Akun')
                            ->disabled()
                            ->columnSpan(2),
                        Forms\Components\TextInput::make('debit')
                            ->label('Debit')
                            ->numeric()
                            ->disabled(),
                        Forms\Components\TextInput::make('credit')
                            ->label('Kredit')
                            ->numeric()
                            ->disabled(),
                    ])
                    ->columns(4)
                    ->disableItemCreation()
                    ->disableItemDeletion()
                    ->disableItemMovement(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('reference_number')
                    ->label('No. Ref')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('entry_date')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('description')
                    ->label('Deskripsi')
                    ->searchable()
                    ->limit(50),
                Tables\Columns\TextColumn::make('branch.name')
                    ->label('Cabang')
                    ->sortable(),
            ])
            ->defaultSort('entry_date', 'desc')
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
            'index' => Pages\ListJournalEntries::route('/'),
            'create' => Pages\CreateJournalEntry::route('/create'),
            'view' => Pages\ViewJournalEntry::route('/{record}'),
        ];
    }
}

