<x-filament-widgets::widget>
    <div class="p-6 bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-primary-50 dark:bg-primary-950/30 text-primary-600 dark:text-primary-400 rounded-xl">
                <x-heroicon-o-building-storefront class="w-8 h-8" />
            </div>
            <div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('dashboard.branch_switcher.title') }}</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('dashboard.branch_switcher.description') }}</p>
            </div>
        </div>
        <div class="w-full md:w-72">
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="activeBranchId" class="font-bold text-gray-900 dark:text-white">
                    <option value="all">🌐 {{ __('dashboard.branch_switcher.all_branches') }}</option>
                    @foreach($this->getBranches() as $id => $name)
                        <option value="{{ $id }}">🏢 {{ $name }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>
    </div>
</x-filament-widgets::widget>
