<x-filament-panels::page>
    <x-filament::section class="mb-6">
        <x-slot name="heading">
            <span class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <x-filament::icon icon="heroicon-m-funnel" class="h-5 w-5 text-gray-500" />
                Filter Laporan Neraca
            </span>
        </x-slot>
        <x-slot name="description">
            Pilih tanggal (Per Tanggal) untuk melihat posisi Neraca.
        </x-slot>

        <form wire:submit.prevent="" class="space-y-6">
            <div class="bg-gray-50/50 dark:bg-gray-900/30 p-4 rounded-xl border border-gray-100 dark:border-gray-800/50">
                {{ $this->form }}
            </div>
            
            <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row justify-between items-center gap-4">
                <div class="text-xs text-gray-500 dark:text-gray-400">
                    Data akan otomatis diperbarui saat Anda mengubah filter di atas.
                </div>
            </div>
        </form>
    </x-filament::section>

    @php
        $data = $this->balanceSheetData;
    @endphp

    @if($data)
        <div class="mt-8 overflow-hidden border rounded-lg bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 max-w-5xl mx-auto shadow-sm">
            <div class="p-6 bg-gray-50 dark:bg-gray-800 border-b dark:border-gray-700 text-center">
                <h3 class="text-2xl font-bold uppercase tracking-wide">Laporan Neraca</h3>
                <p class="text-sm text-gray-500 mt-1">Per Tanggal: {{ \Carbon\Carbon::parse($as_of_date)->format('d M Y') }}</p>
            </div>

            <div class="flex flex-col md:flex-row">
                <!-- Aktiva (Assets) -->
                <div class="w-full md:w-1/2 p-6 md:border-r dark:border-gray-700">
                    <h4 class="text-lg font-bold border-b pb-2 mb-4 text-blue-600 dark:text-blue-400">Aktiva (Assets)</h4>
                    <div class="space-y-2 mb-6">
                        @forelse($data['assets'] as $item)
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-gray-700 dark:text-gray-300">{{ $item['account']->code }} - {{ $item['account']->name }}</span>
                                <span class="font-medium">Rp {{ number_format($item['balance'], 2, ',', '.') }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 italic">Tidak ada data aset.</p>
                        @endforelse
                    </div>
                    <div class="flex justify-between items-center text-md font-bold border-t-2 border-gray-800 dark:border-gray-200 pt-2 mt-auto">
                        <span>Total Aktiva</span>
                        <span>Rp {{ number_format($data['total_assets'], 2, ',', '.') }}</span>
                    </div>
                </div>

                <!-- Pasiva (Liabilities & Equity) -->
                <div class="w-full md:w-1/2 p-6 flex flex-col">
                    <h4 class="text-lg font-bold border-b pb-2 mb-4 text-red-600 dark:text-red-400">Kewajiban (Liabilities)</h4>
                    <div class="space-y-2 mb-6">
                        @forelse($data['liabilities'] as $item)
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-gray-700 dark:text-gray-300">{{ $item['account']->code }} - {{ $item['account']->name }}</span>
                                <span class="font-medium">Rp {{ number_format($item['balance'], 2, ',', '.') }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 italic">Tidak ada data kewajiban.</p>
                        @endforelse
                        <div class="flex justify-between items-center text-sm font-bold border-t pt-2 mt-2">
                            <span>Total Kewajiban</span>
                            <span>Rp {{ number_format($data['total_liabilities'], 2, ',', '.') }}</span>
                        </div>
                    </div>

                    <h4 class="text-lg font-bold border-b pb-2 mb-4 mt-6 text-green-600 dark:text-green-400">Modal (Equity)</h4>
                    <div class="space-y-2 mb-6">
                        @forelse($data['equities'] as $item)
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-gray-700 dark:text-gray-300">{{ $item['account']->code }} - {{ $item['account']->name }}</span>
                                <span class="font-medium">Rp {{ number_format($item['balance'], 2, ',', '.') }}</span>
                            </div>
                        @empty
                        @endforelse
                        
                        <!-- Retained Earnings / Net Income -->
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-700 dark:text-gray-300">Laba (Rugi) Berjalan</span>
                            <span class="font-medium">Rp {{ number_format($data['net_income'], 2, ',', '.') }}</span>
                        </div>

                        <div class="flex justify-between items-center text-sm font-bold border-t pt-2 mt-2">
                            <span>Total Modal</span>
                            <span>Rp {{ number_format($data['total_equity'], 2, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="flex justify-between items-center text-md font-bold border-t-2 border-gray-800 dark:border-gray-200 pt-2 mt-auto">
                        <span>Total Pasiva</span>
                        <span>Rp {{ number_format($data['total_liabilities_equity'], 2, ',', '.') }}</span>
                    </div>
                </div>
            </div>
            
            @if(round($data['total_assets'], 2) !== round($data['total_liabilities_equity'], 2))
                <div class="bg-red-100 text-red-800 p-3 text-center text-sm font-bold border-t border-red-200">
                    Peringatan: Neraca Tidak Seimbang (Unbalanced)
                </div>
            @endif
        </div>
    @endif
</x-filament-panels::page>
