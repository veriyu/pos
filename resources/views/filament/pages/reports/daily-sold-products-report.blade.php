<x-filament-panels::page>
    {{-- Filter Form --}}
    <x-filament::section class="mb-6">
        <x-slot name="heading">
            <span class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <x-filament::icon icon="heroicon-m-funnel" class="h-5 w-5 text-gray-500" />
                Filter & Ekspor Produk Terjual
            </span>
        </x-slot>
        <x-slot name="description">
            Saring data produk terjual berdasarkan rentang tanggal dan cabang aktif, serta unduh data dalam format CSV.
        </x-slot>

        <form wire:submit.prevent="filter" class="space-y-6">
            <div class="bg-gray-50/50 dark:bg-gray-900/30 p-4 rounded-xl border border-gray-100 dark:border-gray-800/50">
                {{ $this->form }}
            </div>
            
            <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row justify-between items-center gap-4">
                <div class="text-xs text-gray-500 dark:text-gray-400 order-2 sm:order-1">
                    Menampilkan rincian produk terjual untuk periode yang telah disaring.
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

    {{-- Totals --}}
    <div class="grid grid-cols-2 gap-4 mb-6">
        <x-filament::section>
            <div class="text-sm text-gray-500">Total Qty Terjual</div>
            <div class="text-2xl font-bold">{{ number_format($totals['total_qty'], 2) }}</div>
        </x-filament::section>
        <x-filament::section>
            <div class="text-sm text-gray-500">Total Revenue</div>
            <div class="text-2xl font-bold text-primary-600">Rp {{ number_format($totals['total_revenue'], 0, ',', '.') }}</div>
        </x-filament::section>
    </div>

    <x-filament::section heading="Produk Terjual">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <th class="text-left py-2 px-3">SKU</th>
                        <th class="text-left py-2 px-3">Produk</th>
                        <th class="text-left py-2 px-3">Kategori</th>
                        <th class="text-right py-2 px-3">Qty Terjual</th>
                        <th class="text-right py-2 px-3">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                    <tr class="border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="py-2 px-3 font-mono text-xs">{{ $row->product_sku }}</td>
                        <td class="py-2 px-3 font-medium">{{ $row->product_name }}</td>
                        <td class="py-2 px-3">
                            <x-filament::badge color="gray">{{ $row->category_name }}</x-filament::badge>
                        </td>
                        <td class="py-2 px-3 text-right font-semibold">{{ number_format($row->total_qty, 2) }}</td>
                        <td class="py-2 px-3 text-right">Rp {{ number_format($row->total_revenue, 0, ',', '.') }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="py-8 text-center text-gray-400">Tidak ada data produk terjual</td></tr>
                    @endforelse
                </tbody>
                @if(!empty($rows))
                <tfoot>
                    <tr class="border-t-2 border-gray-300 font-bold">
                        <td colspan="3" class="py-2 px-3 text-right">Total</td>
                        <td class="py-2 px-3 text-right">{{ number_format($totals['total_qty'], 2) }}</td>
                        <td class="py-2 px-3 text-right">Rp {{ number_format($totals['total_revenue'], 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
