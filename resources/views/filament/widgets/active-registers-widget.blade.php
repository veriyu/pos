<x-filament-widgets::widget>
    <x-filament::section heading="🖥️ {{ __('dashboard.active_registers.heading') }}">
        @php
            $activeRegisters = $this->getActiveRegisters();
        @endphp

        @if(!empty($activeRegisters))
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mt-2">
                @foreach($activeRegisters as $reg)
                    <div class="p-4 bg-gradient-to-br from-primary-50 to-white dark:from-gray-900 dark:to-gray-800 border border-primary-100 dark:border-gray-700 rounded-xl shadow-sm space-y-3 relative overflow-hidden group">
                        <div class="absolute top-0 right-0 w-24 h-24 bg-primary-500/5 rounded-full -mr-8 -mt-8 group-hover:scale-125 transition-transform duration-500"></div>
                        
                        <div class="flex justify-between items-start">
                            <div>
                                <h4 class="font-extrabold text-sm text-gray-800 dark:text-gray-200">{{ $reg['cashier_name'] }}</h4>
                                <div class="text-[10px] text-gray-500 font-medium mb-1">{{ $reg['branch_name'] }}</div>
                                <span class="text-xs font-mono text-primary-600 dark:text-primary-400 font-semibold">{{ $reg['register_code'] }}</span>
                            </div>
                            <x-filament::badge color="success" class="animate-pulse">{{ __('dashboard.active_registers.active') }}</x-filament::badge>
                        </div>

                        <div class="border-t border-gray-100 dark:border-gray-700 pt-2 grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <span class="text-gray-500 block">{{ __('dashboard.active_registers.opening_cash') }}</span>
                                <span class="font-bold text-gray-800 dark:text-gray-200">Rp {{ number_format($reg['opening_cash'], 0, ',', '.') }}</span>
                            </div>
                            <div>
                                <span class="text-gray-500 block">{{ __('dashboard.active_registers.registered_cash') }}</span>
                                <span class="font-bold text-success-600">Rp {{ number_format($reg['total_cash_sales'], 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <div class="text-[10px] text-gray-400 flex items-center gap-1 font-mono pt-1">
                            <x-heroicon-o-clock class="w-3.5 h-3.5" />
                            <span>{{ __('dashboard.active_registers.opened_since') }} {{ $reg['opened_at'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="py-8 text-center text-gray-400 flex flex-col items-center justify-center gap-2">
                <x-heroicon-o-computer-desktop class="w-6 h-6 opacity-40 text-gray-400" />
                <span class="text-sm">{{ __('dashboard.active_registers.no_active_shift') }}</span>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
