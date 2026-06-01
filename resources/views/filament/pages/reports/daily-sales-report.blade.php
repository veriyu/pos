<x-filament-panels::page>
    {{-- Filter Form --}}
    <x-filament::section class="mb-6">
        <x-slot name="heading">
            <span class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <x-filament::icon icon="heroicon-m-funnel" class="h-5 w-5 text-gray-500" />
                Filter & Ekspor Penjualan
            </span>
        </x-slot>
        <x-slot name="description">
            Saring data laporan penjualan berdasarkan rentang tanggal dan cabang aktif, serta unduh data dalam format CSV.
        </x-slot>

        <form wire:submit.prevent="filter" class="space-y-6">
            <div class="bg-gray-50/50 dark:bg-gray-900/30 p-4 rounded-xl border border-gray-100 dark:border-gray-800/50">
                {{ $this->form }}
            </div>
            
            <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row justify-between items-center gap-4">
                <div class="text-xs text-gray-500 dark:text-gray-400 order-2 sm:order-1">
                    Menampilkan data transaksi untuk periode yang telah disaring.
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

    {{-- Summary Stats --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <x-filament::section>
            <div class="text-sm text-gray-500 dark:text-gray-400">Total Revenue</div>
            <div class="text-2xl font-bold text-primary-600">
                Rp {{ number_format($summary['total_revenue'] ?? 0, 0, ',', '.') }}
            </div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-sm text-gray-500 dark:text-gray-400">Jumlah Transaksi</div>
            <div class="text-2xl font-bold text-info-600">{{ $summary['transaction_count'] ?? 0 }}</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-sm text-gray-500 dark:text-gray-400">Rata-rata Transaksi</div>
            <div class="text-2xl font-bold text-success-600">
                Rp {{ number_format($summary['avg_value'] ?? 0, 0, ',', '.') }}
            </div>
        </x-filament::section>
    </div>

    {{-- Payment Breakdown --}}
    @if(!empty($summary['breakdown']))
    <x-filament::section heading="Breakdown Pembayaran" class="mb-6">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @foreach($summary['breakdown'] as $method => $total)
            <div class="text-center">
                <div class="text-xs uppercase tracking-widest text-gray-500">{{ strtoupper($method) }}</div>
                <div class="text-lg font-semibold">Rp {{ number_format($total, 0, ',', '.') }}</div>
            </div>
            @endforeach
        </div>
    </x-filament::section>
    @endif

    {{-- Register Sales Breakdown --}}
    @if(!empty($summary['registers']))
    <x-filament::section heading="Breakdown Penjualan per Kasir / Register" class="mb-6">
        <div class="max-w-md">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700 text-gray-500 font-semibold">
                        <th class="text-left py-2 px-3">Kasir / Kode Register</th>
                        <th class="text-right py-2 px-3">Total Penjualan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($summary['registers'] as $reg)
                        <tr class="border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="py-2 px-3 font-semibold text-gray-800 dark:text-gray-200">
                                {{ $reg->cashier_name }} <span class="text-xs font-mono text-gray-400 font-normal">({{ $reg->register_code }})</span>
                            </td>
                            <td class="py-2 px-3 text-right font-mono font-bold text-gray-900 dark:text-white">
                                Rp {{ number_format($reg->total, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                    <tr class="font-extrabold text-gray-900 dark:text-white bg-gray-50 dark:bg-gray-800/30">
                        <td class="py-2 px-3">TOTAL PENDAPATAN</td>
                        <td class="py-2 px-3 text-right font-mono text-success-600">
                            Rp {{ number_format($summary['total_revenue'] ?? 0, 0, ',', '.') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </x-filament::section>
    @endif

    {{-- Transaction Table --}}
    <x-filament::section heading="Daftar Transaksi">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <th class="text-left py-2 px-3">Invoice</th>
                        <th class="text-left py-2 px-3">Waktu</th>
                        <th class="text-left py-2 px-3">Kasir</th>
                        <th class="text-right py-2 px-3">Grand Total</th>
                        <th class="text-center py-2 px-3">Pembayaran</th>
                        <th class="text-center py-2 px-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $txn)
                    <tr class="border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50 {{ $txn['status'] === 'voided' ? 'opacity-50 line-through' : '' }}">
                        <td class="py-2 px-3 font-mono text-xs">{{ $txn['invoice_number'] }}</td>
                        <td class="py-2 px-3">{{ \Carbon\Carbon::parse($txn['created_at'])->format('H:i') }}</td>
                        <td class="py-2 px-3">{{ $txn['user']['name'] ?? '-' }}</td>
                        <td class="py-2 px-3 text-right font-semibold">Rp {{ number_format($txn['grand_total'], 0, ',', '.') }}</td>
                        <td class="py-2 px-3 text-center">
                            <x-filament::badge color="info">{{ strtoupper($txn['payment_method']) }}</x-filament::badge>
                        </td>
                        <td class="py-2 px-3 text-center">
                            <x-filament::badge color="{{ $txn['status'] === 'completed' ? 'success' : 'danger' }}">
                                {{ ucfirst($txn['status']) }}
                            </x-filament::badge>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="py-8 text-center text-gray-400">Tidak ada data transaksi</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
