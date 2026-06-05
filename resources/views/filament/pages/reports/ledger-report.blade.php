<x-filament-panels::page>
    <x-filament::section class="mb-6">
        <x-slot name="heading">
            <span class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <x-filament::icon icon="heroicon-m-funnel" class="h-5 w-5 text-gray-500" />
                Filter Buku Besar
            </span>
        </x-slot>
        <x-slot name="description">
            Pilih akun dan rentang tanggal untuk melihat mutasi transaksi.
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
        $data = $this->ledgerData;
    @endphp

    @if($data)
        <div class="mt-8 overflow-x-auto border rounded-lg bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700">
            <div class="p-4 bg-gray-50 dark:bg-gray-800 border-b dark:border-gray-700">
                <h3 class="text-lg font-bold">Buku Besar: {{ $data['account']->name }} ({{ $data['account']->code }})</h3>
                <p class="text-sm text-gray-500">Periode: {{ $start_date }} s/d {{ $end_date }}</p>
            </div>

            <table class="w-full text-left text-sm">
                <thead class="bg-gray-100 dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-2 border-b">Tanggal</th>
                        <th class="px-4 py-2 border-b">Referensi</th>
                        <th class="px-4 py-2 border-b">Keterangan</th>
                        <th class="px-4 py-2 border-b text-right">Debit</th>
                        <th class="px-4 py-2 border-b text-right">Kredit</th>
                        <th class="px-4 py-2 border-b text-right">Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="px-4 py-2 border-b font-semibold" colspan="3">Saldo Awal</td>
                        <td class="px-4 py-2 border-b"></td>
                        <td class="px-4 py-2 border-b"></td>
                        <td class="px-4 py-2 border-b text-right font-semibold">{{ number_format($data['opening_balance'], 2, ',', '.') }}</td>
                    </tr>
                    
                    @php
                        $runningBalance = $data['opening_balance'];
                        $isDebitNormal = in_array($data['account']->type->value, ['asset', 'expense']);
                    @endphp

                    @foreach($data['transactions'] as $tx)
                        @php
                            if ($isDebitNormal) {
                                $runningBalance += $tx->debit - $tx->credit;
                            } else {
                                $runningBalance += $tx->credit - $tx->debit;
                            }
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                            <td class="px-4 py-2 border-b">{{ \Carbon\Carbon::parse($tx->entry_date)->format('d M Y') }}</td>
                            <td class="px-4 py-2 border-b">{{ $tx->reference_number }}</td>
                            <td class="px-4 py-2 border-b">{{ $tx->description }}</td>
                            <td class="px-4 py-2 border-b text-right">{{ $tx->debit > 0 ? number_format($tx->debit, 2, ',', '.') : '-' }}</td>
                            <td class="px-4 py-2 border-b text-right">{{ $tx->credit > 0 ? number_format($tx->credit, 2, ',', '.') : '-' }}</td>
                            <td class="px-4 py-2 border-b text-right">{{ number_format($runningBalance, 2, ',', '.') }}</td>
                        </tr>
                    @endforeach

                    <tr class="bg-gray-50 dark:bg-gray-800">
                        <td class="px-4 py-2 border-t font-bold" colspan="5">Saldo Akhir</td>
                        <td class="px-4 py-2 border-t text-right font-bold">{{ number_format($runningBalance, 2, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</x-filament-panels::page>
