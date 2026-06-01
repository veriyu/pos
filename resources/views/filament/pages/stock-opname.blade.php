<x-filament-panels::page>

    {{-- Branch Selector for Owner/Admin --}}
    @if(auth()->user()->hasAnyRole(['super_admin', 'owner']))
    <x-filament::section class="mb-6">
        <x-slot name="heading">
            <span class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <x-filament::icon icon="heroicon-m-building-storefront" class="h-5 w-5 text-gray-500" />
                Pilih Cabang Opname
            </span>
        </x-slot>
        <x-slot name="description">
            Pilih cabang yang akan dilakukan Stock Opname. Data stok yang ditampilkan adalah stok cabang terpilih.
        </x-slot>
        <div class="flex flex-col sm:flex-row items-start sm:items-end gap-4">
            <div class="flex-1 max-w-xs">
                <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Cabang</label>
                <select
                    wire:model.live="branchId"
                    wire:change="loadItems"
                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-sm shadow-sm focus:ring-primary-500"
                >
                    @foreach(\App\Models\Branch::where('is_active', true)->orderBy('name')->get() as $branch)
                        <option value="{{ $branch->id }}" @selected($branchId == $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Tanggal Opname</label>
                <input type="date" wire:model="opnameDate"
                    class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-sm shadow-sm" />
            </div>
        </div>
    </x-filament::section>
    @endif

    {{-- Instructions Banner --}}
    <div class="mb-6 p-4 bg-info-50 dark:bg-info-950/20 border border-info-200 dark:border-info-800 rounded-xl flex items-start gap-3">
        <x-filament::icon icon="heroicon-m-information-circle" class="h-5 w-5 text-info-600 dark:text-info-400 mt-0.5 flex-shrink-0" />
        <div class="text-sm text-info-800 dark:text-info-300">
            <div class="font-bold mb-1">Petunjuk Stock Opname</div>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                <li>Sistem menampilkan <strong>Stok Sistem</strong> saat ini untuk setiap bahan baku.</li>
                <li>Isi kolom <strong>Stok Fisik</strong> dengan hasil hitungan fisik di lapangan.</li>
                <li>Jika ada selisih, kolom <strong>Kategori Alasan</strong> dan <strong>Catatan Penjelasan</strong> <span class="text-danger-600 font-semibold">wajib</span> diisi.</li>
                <li>Seluruh penyesuaian dicatat dalam audit trail dan tidak dapat dihapus.</li>
            </ul>
        </div>
    </div>

    {{-- Opname Table --}}
    <x-filament::section>
        <x-slot name="heading">
            <span class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <x-filament::icon icon="heroicon-m-clipboard-document-check" class="h-5 w-5 text-gray-500" />
                Form Stock Opname — {{ \App\Models\Branch::find($branchId)?->name ?? '-' }}
            </span>
        </x-slot>
        <x-slot name="description">
            Tanggal: <strong>{{ $opnameDate }}</strong>
        </x-slot>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b-2 border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400 font-bold text-xs uppercase tracking-wider">
                        <th class="text-left py-3 px-3">Bahan Baku</th>
                        <th class="text-center py-3 px-3">Satuan</th>
                        <th class="text-right py-3 px-3">Stok Sistem</th>
                        <th class="text-right py-3 px-3 bg-primary-50/30 dark:bg-primary-950/10">Stok Fisik</th>
                        <th class="text-right py-3 px-3">Selisih</th>
                        <th class="text-left py-3 px-3 min-w-[180px]">Kategori Alasan <span class="text-danger-500">*</span></th>
                        <th class="text-left py-3 px-3 min-w-[200px]">Catatan Penjelasan <span class="text-danger-500">*</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $index => $item)
                        @php
                            $variance    = (float) $item['variance'];
                            $hasVariance = $variance != 0;
                            $rowClass    = $hasVariance
                                ? ($variance < 0 ? 'bg-danger-50/30 dark:bg-danger-950/10' : 'bg-success-50/30 dark:bg-success-950/10')
                                : '';
                        @endphp
                        <tr class="border-b border-gray-100 dark:border-gray-800 {{ $rowClass }}">
                            {{-- Material Name --}}
                            <td class="py-2 px-3 font-semibold text-gray-800 dark:text-gray-200">
                                {{ $item['name'] }}
                                @if((float)$item['system_qty'] < (float)$item['min_stock_qty'])
                                    <x-filament::badge color="danger" class="ml-1 text-[10px]">Stok Rendah</x-filament::badge>
                                @endif
                            </td>

                            {{-- Unit --}}
                            <td class="py-2 px-3 text-center text-gray-500 dark:text-gray-400 font-mono text-xs">
                                {{ $item['unit_name'] }}
                            </td>

                            {{-- System Stock --}}
                            <td class="py-2 px-3 text-right font-mono font-bold text-gray-600 dark:text-gray-400">
                                {{ number_format((float) $item['system_qty'], 2, ',', '.') }}
                            </td>

                            {{-- Physical Stock Input --}}
                            <td class="py-2 px-3 bg-primary-50/20 dark:bg-primary-950/5">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    wire:model.live="items.{{ $index }}.physical_qty"
                                    class="w-28 text-right rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-sm font-mono font-bold shadow-sm focus:ring-primary-500"
                                />
                            </td>

                            {{-- Variance --}}
                            <td class="py-2 px-3 text-right font-mono font-black {{ $variance < 0 ? 'text-danger-600' : ($variance > 0 ? 'text-success-600' : 'text-gray-400') }}">
                                @if($variance != 0)
                                    {{ $variance > 0 ? '+' : '' }}{{ number_format($variance, 2, ',', '.') }}
                                @else
                                    <span class="text-gray-300 dark:text-gray-600">—</span>
                                @endif
                            </td>

                            {{-- Reason Category (required if variance != 0) --}}
                            <td class="py-2 px-3">
                                @if($hasVariance)
                                    <select
                                        wire:model.live="items.{{ $index }}.reason_category"
                                        class="w-full rounded-lg border-{{ empty($item['reason_category']) ? 'danger' : 'gray' }}-300 dark:border-gray-600 dark:bg-gray-800 text-xs shadow-sm focus:ring-primary-500"
                                    >
                                        <option value="">— Pilih Alasan —</option>
                                        @foreach(\App\Enums\MovementType::reasonCategories() as $key => $label)
                                            <option value="{{ $key }}" @selected($item['reason_category'] === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @if(empty($item['reason_category']))
                                        <p class="text-xs text-danger-600 mt-0.5">Wajib dipilih</p>
                                    @endif
                                @else
                                    <span class="text-gray-300 dark:text-gray-600 text-xs italic">Tidak ada selisih</span>
                                @endif
                            </td>

                            {{-- Notes (required if variance != 0) --}}
                            <td class="py-2 px-3">
                                @if($hasVariance)
                                    <textarea
                                        wire:model.lazy="items.{{ $index }}.notes"
                                        rows="2"
                                        placeholder="Jelaskan penyebab selisih..."
                                        class="w-full rounded-lg border-{{ empty($item['notes']) ? 'danger' : 'gray' }}-300 dark:border-gray-600 dark:bg-gray-800 text-xs shadow-sm focus:ring-primary-500 resize-none"
                                    >{{ $item['notes'] }}</textarea>
                                    @if(empty($item['notes']))
                                        <p class="text-xs text-danger-600 mt-0.5">Wajib diisi</p>
                                    @endif
                                @else
                                    <span class="text-gray-300 dark:text-gray-600 text-xs italic">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-gray-400">
                                <x-filament::icon icon="heroicon-o-archive-box" class="h-8 w-8 mx-auto mb-2 text-gray-300" />
                                Tidak ada bahan baku aktif untuk cabang ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- General Notes + Submit --}}
        @if(!empty($items))
        <div class="mt-6 pt-6 border-t border-gray-100 dark:border-gray-800 space-y-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">
                    Catatan Umum Opname (Opsional)
                </label>
                <textarea
                    wire:model.lazy="generalNotes"
                    rows="2"
                    placeholder="Misal: Opname rutin akhir bulan, dilakukan oleh Spv. Ahmad..."
                    class="w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-sm shadow-sm focus:ring-primary-500 resize-none"
                ></textarea>
            </div>

            <div class="flex flex-col sm:flex-row justify-between items-center gap-4 pt-2">
                <div class="text-xs text-gray-500 dark:text-gray-400 order-2 sm:order-1">
                    Semua penyesuaian akan dicatat dalam audit trail permanen dan tidak dapat dihapus.
                </div>
                <div class="order-1 sm:order-2">
                    <x-filament::button
                        wire:click="submit"
                        wire:loading.attr="disabled"
                        icon="heroicon-m-clipboard-document-check"
                        color="primary"
                        size="lg"
                        class="shadow-md"
                    >
                        <span wire:loading.remove wire:target="submit">Simpan Hasil Opname</span>
                        <span wire:loading wire:target="submit">Menyimpan...</span>
                    </x-filament::button>
                </div>
            </div>
        </div>
        @endif
    </x-filament::section>

</x-filament-panels::page>
