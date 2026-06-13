<?php

namespace App\Filament\Pages\Reports;

use App\Models\JournalEntryItem;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Concerns\InteractsWithTable;
use Illuminate\Database\Eloquent\Builder;

class JournalReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.laporan');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.journal_report');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.journal_report');
    }
    protected static ?int $navigationSort = 1;
    protected static string $view = 'filament.pages.reports.journal-report';

    public static function canAccess(): bool
    {
        return auth()->user()->hasAnyRole(['super_admin', 'owner', 'finance']);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                JournalEntryItem::query()
                    ->join('journal_entries', 'journal_entry_items.journal_entry_id', '=', 'journal_entries.id')
                    ->join('accounts', 'journal_entry_items.account_id', '=', 'accounts.id')
                    ->select('journal_entry_items.*', 'journal_entries.entry_date', 'journal_entries.reference_number', 'journal_entries.description as journal_description', 'accounts.code as account_code', 'accounts.name as account_name')
                    ->orderBy('journal_entries.entry_date', 'desc')
                    ->orderBy('journal_entries.id', 'desc')
            )
            ->columns([
                Tables\Columns\TextColumn::make('entry_date')
                    ->label('Tanggal')
                    ->date('d M Y'),
                Tables\Columns\TextColumn::make('reference_number')
                    ->label('Referensi')
                    ->searchable(),
                Tables\Columns\TextColumn::make('account_code')
                    ->label('Kode Akun')
                    ->searchable(),
                Tables\Columns\TextColumn::make('account_name')
                    ->label('Nama Akun')
                    ->searchable(),
                Tables\Columns\TextColumn::make('journal_description')
                    ->label('Keterangan')
                    ->limit(30),
                Tables\Columns\TextColumn::make('debit')
                    ->label('Debit')
                    ->money('idr')
                    ->alignment('right'),
                Tables\Columns\TextColumn::make('credit')
                    ->label('Kredit')
                    ->money('idr')
                    ->alignment('right'),
            ])
            ->filters([
                Tables\Filters\Filter::make('entry_date')
                    ->form([
                        DatePicker::make('from')->label('Dari Tanggal'),
                        DatePicker::make('until')->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('journal_entries.entry_date', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('journal_entries.entry_date', '<=', $date),
                            );
                    })
            ]);
    }
}

