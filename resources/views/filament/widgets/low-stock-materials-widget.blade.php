<x-filament-widgets::widget>
    <x-filament::section heading="⚠️ Bahan Baku Hampir Habis (Low Stock)">
        @php
            $lowStock = $this->getLowStockMaterials();
        @endphp

        @if(!empty($lowStock))
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 mt-2">
                @foreach($lowStock as $row)
                    <div class="p-3 bg-red-50/50 dark:bg-red-950/10 border border-red-200 dark:border-red-900/50 rounded-xl flex justify-between items-center text-sm relative overflow-hidden group">
                        <div class="absolute -right-4 -bottom-4 w-12 h-12 bg-red-500/5 rounded-full group-hover:scale-150 transition-transform duration-300"></div>
                        <div>
                            <div class="font-extrabold text-gray-800 dark:text-gray-200">{{ $row['name'] }}</div>
                            <div class="text-[10px] text-gray-500 mt-0.5">Batas Aman: {{ $row['min_stock_qty'] }} {{ $row['unit_name'] }}</div>
                        </div>
                        <div class="text-right">
                            <span class="text-lg font-black text-danger-600 dark:text-danger-400">{{ $row['stock_qty'] }}</span>
                            <span class="text-[10px] text-gray-400 block">{{ $row['unit_name'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="py-8 text-center text-gray-400 flex flex-col items-center justify-center gap-2">
                <x-heroicon-o-check-circle class="w-6 h-6 text-success-500 opacity-60" />
                <span class="text-sm">Semua persediaan bahan baku aman.</span>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
