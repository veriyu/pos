<x-filament-panels::page>
    {{-- Filter Form --}}
    <x-filament::section class="mb-6">
        <x-slot name="heading">
            <span class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <x-filament::icon icon="heroicon-m-presentation-chart-line" class="h-5 w-5 text-gray-500" />
                Filter & Ekspor Stok Bahan Baku
            </span>
        </x-slot>
        <x-slot name="description">
            Saring data pemakaian dan saldo bahan baku berdasarkan periode laporan, serta unduh data dalam format CSV.
        </x-slot>

        <form wire:submit.prevent="filter" class="space-y-6">
            <div class="bg-gray-50/50 dark:bg-gray-900/30 p-4 rounded-xl border border-gray-100 dark:border-gray-800/50">
                {{ $this->form }}
            </div>
            
            <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row justify-between items-center gap-4">
                <div class="text-xs text-gray-500 dark:text-gray-400 order-2 sm:order-1">
                    Menampilkan data pemakaian bahan baku untuk periode yang telah ditentukan.
                </div>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full sm:w-auto order-1 sm:order-2">
                    <x-filament::button 
                        type="submit" 
                        icon="heroicon-m-funnel"
                        color="primary"
                        class="shadow-sm"
                    >
                        Saring Laporan
                    </x-filament::button>
                    
                    <x-filament::button 
                        type="button"
                        wire:click="exportCsv" 
                        color="success" 
                        outlined
                        icon="heroicon-m-arrow-down-tray"
                        class="shadow-sm"
                    >
                        Ekspor ke CSV
                    </x-filament::button>
                </div>
            </div>
        </form>
    </x-filament::section>

    {{-- Low Stock Alert Box --}}
    @if(!empty($lowStockMaterials))
        <div class="mb-6 p-4 bg-danger-50 dark:bg-danger-950/20 border border-danger-200 dark:border-danger-900 rounded-xl">
            <div class="flex items-center gap-2 text-danger-800 dark:text-danger-400 font-bold mb-3">
                <x-heroicon-o-exclamation-triangle class="w-6 h-6 animate-pulse text-danger-600" />
                <span>Pemberitahuan: Bahan Baku Hampir Habis! (Stok Rendah)</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($lowStockMaterials as $row)
                    <div class="p-3 bg-white dark:bg-gray-900 border border-danger-100 dark:border-danger-800 rounded-lg flex justify-between items-center text-sm">
                        <div>
                            <div class="font-bold text-gray-800 dark:text-gray-200">{{ $row['name'] }}</div>
                            <div class="text-xs text-gray-500 mt-0.5">Min. Stok: {{ (float) $row['min_stock_qty'] }} {{ $row['unit_name'] }}</div>
                        </div>
                        <div class="text-right">
                            <span class="text-lg font-black text-danger-600 dark:text-danger-400">{{ (float) $row['stock_qty'] }}</span>
                            <span class="text-xs text-gray-500">{{ $row['unit_name'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <div class="mb-6 p-4 bg-success-50 dark:bg-success-950/20 border border-success-200 dark:border-success-900 rounded-xl flex items-center gap-2 text-success-800 dark:text-success-400 text-sm">
            <x-heroicon-o-check-circle class="w-5 h-5 text-success-600" />
            <span class="font-semibold">Semua stok bahan baku aman (tidak ada bahan baku di bawah stok minimum).</span>
        </div>
    @endif

    {{-- Stock Usage Table --}}
    <x-filament::section heading="Rincian Pemakaian & Saldo Bahan Baku">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700 text-gray-500 font-semibold">
                        <th class="text-left py-3 px-4">Nama Bahan Baku</th>
                        <th class="text-left py-3 px-4">Satuan</th>
                        <th class="text-right py-3 px-4">Stok Saat Ini</th>
                        <th class="text-right py-3 px-4">Stok Minimum</th>
                        <th class="text-right py-3 px-4 bg-primary-50/30 dark:bg-primary-950/10">Total Pemakaian (Periode)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($usages as $row)
                        <tr class="border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="py-3 px-4 font-bold text-gray-800 dark:text-gray-200">{{ $row->name }}</td>
                            <td class="py-3 px-4 text-gray-500">{{ $row->unit_name }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold {{ (float) $row->stock_qty < (float) $row->min_stock_qty ? 'text-danger-600' : 'text-success-600' }}">
                                {{ number_format((float) $row->stock_qty, 2, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-gray-500">
                                {{ number_format((float) $row->min_stock_qty, 2, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-black text-primary-600 dark:text-primary-400 bg-primary-50/20 dark:bg-primary-950/5">
                                {{ number_format((float) $row->total_used, 2, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12 text-center text-gray-400">Tidak ada data bahan baku</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
