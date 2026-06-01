<x-filament-panels::page>
    {{-- Filter Form --}}
    <x-filament::section class="mb-6">
        <x-slot name="heading">
            <span class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <x-filament::icon icon="heroicon-m-calendar" class="h-5 w-5 text-gray-500" />
                Filter & Ekspor Rekap Bulanan
            </span>
        </x-slot>
        <x-slot name="description">
            Saring rekap bulanan penjualan berdasarkan bulan/tahun dan cabang aktif, serta unduh data dalam format CSV.
        </x-slot>

        <form wire:submit.prevent="filter" class="space-y-6">
            <div class="bg-gray-50/50 dark:bg-gray-900/30 p-4 rounded-xl border border-gray-100 dark:border-gray-800/50">
                {{ $this->form }}
            </div>
            
            <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row justify-between items-center gap-4">
                <div class="text-xs text-gray-500 dark:text-gray-400 order-2 sm:order-1">
                    Menampilkan rincian rekap harian untuk bulan yang telah disaring.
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

    {{-- Monthly Summary Stats --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <x-filament::section>
            <div class="text-xs text-gray-500 uppercase tracking-wider dark:text-gray-400">Sebelum Diskon (Bruto)</div>
            <div class="text-xl font-extrabold text-gray-700 dark:text-gray-300 mt-1">
                Rp {{ number_format($totals['bruto'] ?? 0, 0, ',', '.') }}
            </div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs text-gray-500 uppercase tracking-wider dark:text-gray-400">Total Potongan Diskon</div>
            <div class="text-xl font-extrabold text-red-600 mt-1">
                -Rp {{ number_format($totals['diskon'] ?? 0, 0, ',', '.') }}
            </div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs text-gray-500 uppercase tracking-wider dark:text-gray-400">Setelah Diskon (Netto)</div>
            <div class="text-2xl font-black text-success-600 mt-1">
                Rp {{ number_format($totals['netto'] ?? 0, 0, ',', '.') }}
            </div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs text-gray-500 uppercase tracking-wider dark:text-gray-400">Total Transaksi Sukses</div>
            <div class="text-xl font-extrabold text-primary-600 mt-1">
                {{ number_format($totals['tx_count'] ?? 0, 0, ',', '.') }}
            </div>
        </x-filament::section>
    </div>

    {{-- Day-by-Day Breakdown Table --}}
    <x-filament::section heading="Rincian Rekap Harian Penjualan Bulanan">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700 text-gray-500 font-bold">
                        <th class="text-left py-3 px-4">Tanggal</th>
                        <th class="text-center py-3 px-4">Jumlah Transaksi</th>
                        <th class="text-right py-3 px-4">Sebelum Diskon (Bruto)</th>
                        <th class="text-right py-3 px-4">Potongan Diskon</th>
                        <th class="text-right py-3 px-4 bg-success-50/20 dark:bg-success-950/10">Setelah Diskon (Netto)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recap as $row)
                        <tr class="border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="py-3 px-4 font-semibold text-gray-800 dark:text-gray-200">{{ $row->date }}</td>
                            <td class="py-3 px-4 text-center font-mono font-bold text-primary-600">{{ $row->tx_count }}</td>
                            <td class="py-3 px-4 text-right font-mono text-gray-600 dark:text-gray-400">
                                Rp {{ number_format($row->bruto, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-red-500">
                                {{ $row->diskon > 0 ? '-Rp ' . number_format($row->diskon, 0, ',', '.') : '-' }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-black text-success-600 dark:text-success-400 bg-success-50/10 dark:bg-success-950/5">
                                Rp {{ number_format($row->netto, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12 text-center text-gray-400">Tidak ada data rekap</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="font-extrabold text-gray-900 dark:text-white bg-gray-50 dark:bg-gray-800/50">
                        <td class="py-3 px-4">TOTAL REKAP</td>
                        <td class="py-3 px-4 text-center font-mono">{{ $totals['tx_count'] ?? 0 }}</td>
                        <td class="py-3 px-4 text-right font-mono">Rp {{ number_format($totals['bruto'] ?? 0, 0, ',', '.') }}</td>
                        <td class="py-3 px-4 text-right font-mono text-red-500">-Rp {{ number_format($totals['diskon'] ?? 0, 0, ',', '.') }}</td>
                        <td class="py-3 px-4 text-right font-mono text-success-600 dark:text-success-400 bg-success-50/20 dark:bg-success-950/10">
                            Rp {{ number_format($totals['netto'] ?? 0, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
