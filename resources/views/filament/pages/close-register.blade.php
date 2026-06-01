<x-filament-panels::page>
    @if($activeRegister)
        
        {{-- Expired Banner Warning --}}
        @if($isExpired)
            <div class="mb-6 p-5 bg-danger-50 dark:bg-danger-950/30 border border-danger-200 dark:border-danger-800 rounded-2xl flex items-start gap-4">
                <div class="p-2 bg-danger-100 dark:bg-danger-900/50 rounded-full text-danger-600 dark:text-danger-400">
                    <x-heroicon-o-clock class="w-8 h-8" />
                </div>
                <div>
                    <h3 class="text-lg font-bold text-danger-800 dark:text-danger-300 mb-1">
                        Register Kadaluarsa (Lewat Hari)
                    </h3>
                    <p class="text-sm text-danger-700 dark:text-danger-400 leading-relaxed">
                        Anda saat ini memiliki register kasir yang dibuka pada <strong>{{ $activeRegister->opened_at->translatedFormat('d M Y, H:i') }}</strong>. Transaksi POS Terminal Anda telah dikunci sementara. Silakan tutup shift ini agar Anda dapat membuka shift baru untuk hari ini.
                    </p>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            
            {{-- Left Side: Summary --}}
            <div class="flex flex-col gap-6">
                <x-filament::section>
                    <x-slot name="heading">
                        <span class="flex items-center gap-2">
                            <x-heroicon-o-chart-pie class="w-5 h-5 text-gray-500" />
                            Ringkasan Transaksi Shift Ini
                        </span>
                    </x-slot>

                    <div class="space-y-4">
                        {{-- Quick Stats --}}
                        <div class="grid grid-cols-2 gap-4">
                            <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-xl border border-gray-100 dark:border-gray-700">
                                <p class="text-xs text-gray-500 dark:text-gray-400 font-medium mb-1">Jumlah Transaksi Sukses</p>
                                <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($totalTransactions, 0, ',', '.') }}</p>
                            </div>
                            <div class="bg-primary-50 dark:bg-primary-900/20 p-4 rounded-xl border border-primary-100 dark:border-primary-800">
                                <p class="text-xs text-primary-600 dark:text-primary-400 font-medium mb-1">Total Penjualan</p>
                                <p class="text-xl font-bold text-primary-700 dark:text-primary-300">Rp {{ number_format($totalSales, 0, ',', '.') }}</p>
                            </div>
                        </div>

                        {{-- Payment Breakdown --}}
                        <div class="pt-4 border-t border-gray-100 dark:border-gray-800">
                            <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Rincian Penerimaan</h4>
                            <ul class="space-y-3">
                                <li class="flex justify-between items-center text-sm">
                                    <span class="text-gray-600 dark:text-gray-400 flex items-center gap-2">
                                        <x-heroicon-o-banknotes class="w-4 h-4" /> Tunai (Cash)
                                    </span>
                                    <span class="font-bold text-gray-900 dark:text-gray-100">Rp {{ number_format($totalCash, 0, ',', '.') }}</span>
                                </li>
                                <li class="flex justify-between items-center text-sm">
                                    <span class="text-gray-600 dark:text-gray-400 flex items-center gap-2">
                                        <x-heroicon-o-qr-code class="w-4 h-4" /> QRIS
                                    </span>
                                    <span class="font-bold text-gray-900 dark:text-gray-100">Rp {{ number_format($totalQris, 0, ',', '.') }}</span>
                                </li>
                                <li class="flex justify-between items-center text-sm">
                                    <span class="text-gray-600 dark:text-gray-400 flex items-center gap-2">
                                        <x-heroicon-o-credit-card class="w-4 h-4" /> Kartu (Debit/Kredit)
                                    </span>
                                    <span class="font-bold text-gray-900 dark:text-gray-100">Rp {{ number_format($totalCard, 0, ',', '.') }}</span>
                                </li>
                            </ul>
                        </div>

                        {{-- Cash Calculation --}}
                        <div class="pt-4 mt-2 border-t border-gray-100 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50 p-4 rounded-xl">
                            <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Perhitungan Uang Laci</h4>
                            <ul class="space-y-2">
                                <li class="flex justify-between items-center text-sm">
                                    <span class="text-gray-500 dark:text-gray-400">Modal Awal Kas:</span>
                                    <span class="font-medium">Rp {{ number_format($openingCash, 0, ',', '.') }}</span>
                                </li>
                                <li class="flex justify-between items-center text-sm">
                                    <span class="text-gray-500 dark:text-gray-400">Penerimaan Tunai:</span>
                                    <span class="font-medium">+ Rp {{ number_format($totalCash, 0, ',', '.') }}</span>
                                </li>
                                <li class="flex justify-between items-center text-base pt-2 mt-2 border-t border-gray-200 dark:border-gray-700">
                                    <span class="font-bold text-gray-800 dark:text-gray-200">Ekspektasi Uang Tunai:</span>
                                    <span class="font-black text-primary-600 dark:text-primary-400 text-lg">Rp {{ number_format($expectedCash, 0, ',', '.') }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </x-filament::section>
            </div>

            {{-- Right Side: Action Form --}}
            <div class="flex flex-col gap-6">
                <x-filament::section>
                    <x-slot name="heading">
                        <span class="flex items-center gap-2 text-danger-600 dark:text-danger-400">
                            <x-heroicon-o-lock-closed class="w-5 h-5" />
                            Form Penutupan Kas
                        </span>
                    </x-slot>

                    <form wire:submit.prevent="submit" class="space-y-6">
                        {{ $this->form }}

                        <div class="pt-4 border-t border-gray-100 dark:border-gray-800">
                            <x-filament::button
                                type="submit"
                                size="lg"
                                color="danger"
                                icon="heroicon-o-check-circle"
                                class="w-full"
                            >
                                Proses Tutup Shift
                            </x-filament::button>
                            <p class="text-xs text-center text-gray-400 mt-3">
                                Setelah ditutup, transaksi di register ini tidak dapat diubah kembali.
                            </p>
                        </div>
                    </form>
                </x-filament::section>
            </div>

        </div>
    @endif
</x-filament-panels::page>
