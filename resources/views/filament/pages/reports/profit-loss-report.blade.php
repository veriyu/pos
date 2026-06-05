<x-filament-panels::page>
    <x-filament::section class="mb-6">
        <x-slot name="heading">
            <span class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <x-filament::icon icon="heroicon-m-funnel" class="h-5 w-5 text-gray-500" />
                Filter Laporan Laba Rugi
            </span>
        </x-slot>
        <x-slot name="description">
            Saring data Laba Rugi berdasarkan rentang tanggal.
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
        $data = $this->profitLossData;
    @endphp

    @if($data)
        <div class="mt-8 overflow-hidden border rounded-lg bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 max-w-4xl mx-auto shadow-sm">
            <div class="p-6 bg-gray-50 dark:bg-gray-800 border-b dark:border-gray-700 text-center">
                <h3 class="text-2xl font-bold uppercase tracking-wide">Laporan Laba Rugi</h3>
                <p class="text-sm text-gray-500 mt-1">Periode: {{ \Carbon\Carbon::parse($start_date)->format('d M Y') }} - {{ \Carbon\Carbon::parse($end_date)->format('d M Y') }}</p>
            </div>

            <div class="p-6">
                <!-- Pendapatan -->
                <h4 class="text-lg font-bold border-b pb-2 mb-4 text-blue-600 dark:text-blue-400">Pendapatan (Revenues)</h4>
                <div class="space-y-2 mb-6">
                    @forelse($data['revenues'] as $item)
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-700 dark:text-gray-300">{{ $item['account']->code }} - {{ $item['account']->name }}</span>
                            <span class="font-medium">Rp {{ number_format($item['balance'], 2, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 italic">Tidak ada transaksi pendapatan.</p>
                    @endforelse
                    <div class="flex justify-between items-center text-sm font-bold border-t pt-2 mt-2">
                        <span>Total Pendapatan</span>
                        <span>Rp {{ number_format($data['total_revenue'], 2, ',', '.') }}</span>
                    </div>
                </div>

                <!-- Beban -->
                <h4 class="text-lg font-bold border-b pb-2 mb-4 text-red-600 dark:text-red-400 mt-8">Beban (Expenses)</h4>
                <div class="space-y-2 mb-6">
                    @forelse($data['expenses'] as $item)
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-700 dark:text-gray-300">{{ $item['account']->code }} - {{ $item['account']->name }}</span>
                            <span class="font-medium">Rp {{ number_format($item['balance'], 2, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 italic">Tidak ada transaksi beban.</p>
                    @endforelse
                    <div class="flex justify-between items-center text-sm font-bold border-t pt-2 mt-2">
                        <span>Total Beban</span>
                        <span>Rp {{ number_format($data['total_expense'], 2, ',', '.') }}</span>
                    </div>
                </div>

                <!-- Laba Bersih -->
                <div class="mt-8 p-4 bg-gray-50 dark:bg-gray-800 rounded-lg border dark:border-gray-700">
                    <div class="flex justify-between items-center text-lg font-bold">
                        <span>Laba (Rugi) Bersih</span>
                        <span class="{{ $data['net_income'] < 0 ? 'text-red-600' : 'text-green-600' }}">
                            Rp {{ number_format($data['net_income'], 2, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
