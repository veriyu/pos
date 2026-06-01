<x-filament-panels::page>
    {{-- Filter Form --}}
    <x-filament::section class="mb-6">
        <x-slot name="heading">
            <span class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <x-filament::icon icon="heroicon-m-funnel" class="h-5 w-5 text-gray-500" />
                Filter & Ekspor Register Kasir
            </span>
        </x-slot>
        <x-slot name="description">
            Saring data laporan register kasir berdasarkan rentang tanggal dan cabang aktif, serta unduh data dalam format CSV.
        </x-slot>

        <form wire:submit.prevent="filter" class="space-y-6">
            <div class="bg-gray-50/50 dark:bg-gray-900/30 p-4 rounded-xl border border-gray-100 dark:border-gray-800/50">
                {{ $this->form }}
            </div>
            
            <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row justify-between items-center gap-4">
                <div class="text-xs text-gray-500 dark:text-gray-400 order-2 sm:order-1">
                    Menampilkan data register kasir untuk periode yang telah disaring.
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

    <x-filament::section heading="Daftar Register">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <th class="text-left py-2 px-3">Kode Register</th>
                        <th class="text-left py-2 px-3">Kasir</th>
                        <th class="text-center py-2 px-3">Status</th>
                        <th class="text-left py-2 px-3">Dibuka</th>
                        <th class="text-left py-2 px-3">Ditutup</th>
                        <th class="text-right py-2 px-3">Kas Awal</th>
                        <th class="text-right py-2 px-3">Kas Akhir</th>
                        <th class="text-right py-2 px-3">Ekspektasi</th>
                        <th class="text-right py-2 px-3">Selisih</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($registers as $reg)
                    @php
                        $hasDiff = isset($reg['cash_difference']) && (float) $reg['cash_difference'] !== 0.0;
                    @endphp
                    <tr class="border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50 {{ $hasDiff ? 'bg-warning-50 dark:bg-warning-900/20' : '' }}">
                        <td class="py-2 px-3 font-mono text-xs">{{ $reg['register_code'] }}</td>
                        <td class="py-2 px-3">{{ $reg['user']['name'] ?? '-' }}</td>
                        <td class="py-2 px-3 text-center">
                            <x-filament::badge color="{{ $reg['status'] === 'open' ? 'success' : 'gray' }}">
                                {{ ucfirst($reg['status']) }}
                            </x-filament::badge>
                        </td>
                        <td class="py-2 px-3">{{ \Carbon\Carbon::parse($reg['opened_at'])->format('H:i') }}</td>
                        <td class="py-2 px-3">{{ $reg['closed_at'] ? \Carbon\Carbon::parse($reg['closed_at'])->format('H:i') : '-' }}</td>
                        <td class="py-2 px-3 text-right">Rp {{ number_format($reg['opening_cash'], 0, ',', '.') }}</td>
                        <td class="py-2 px-3 text-right">{{ $reg['closing_cash'] ? 'Rp '.number_format($reg['closing_cash'], 0, ',', '.') : '-' }}</td>
                        <td class="py-2 px-3 text-right">{{ $reg['expected_cash'] ? 'Rp '.number_format($reg['expected_cash'], 0, ',', '.') : '-' }}</td>
                        <td class="py-2 px-3 text-right {{ $hasDiff ? 'font-bold text-warning-600' : '' }}">
                            {{ $reg['cash_difference'] !== null ? 'Rp '.number_format($reg['cash_difference'], 0, ',', '.') : '-' }}
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="py-8 text-center text-gray-400">Tidak ada data register</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
