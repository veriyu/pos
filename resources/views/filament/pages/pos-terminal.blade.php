<x-filament-panels::page>
    <div class="flex flex-col w-full overflow-hidden bg-gray-100 dark:bg-gray-900 absolute inset-0" style="height: 100vh; height: 100dvh;">
        
        {{-- Custom POS Header --}}
        <header class="bg-white dark:bg-gray-800 shadow-sm border-b border-gray-200 dark:border-gray-700 h-16 flex items-center justify-between px-4 shrink-0">
            <div class="flex items-center gap-4">
                <a href="{{ url('/admin') }}" class="flex items-center gap-2 text-gray-500 hover:text-primary-600 transition-colors">
                    <x-heroicon-o-arrow-left class="w-5 h-5" />
                    <span class="font-semibold text-sm hidden sm:inline">Kembali ke Dashboard</span>
                </a>
                <div class="h-6 w-px bg-gray-300 dark:bg-gray-700"></div>
                <div class="font-bold text-lg text-primary-600 dark:text-primary-400">
                    POS Terminal
                </div>
            </div>
            
            <div class="flex items-center gap-6">
                @if($hasActiveRegister && !$isRegisterExpired)
                    <div class="flex items-center gap-3">
                        <div class="hidden md:flex items-center gap-2 text-sm bg-primary-50 dark:bg-primary-900/30 text-primary-700 dark:text-primary-300 px-3 py-1.5 rounded-full border border-primary-100 dark:border-primary-800">
                            <x-heroicon-s-check-circle class="w-4 h-4" />
                            <span class="font-medium">Register: <strong>{{ $registerCode }}</strong></span>
                        </div>
                        
                        {{ $this->getAction('closeRegister') }}
                    </div>
                @endif
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-900 flex items-center justify-center text-primary-700 dark:text-primary-300 font-bold text-sm">
                        {{ auth()->user()->name }}
                    </div>
                    <span class="text-sm font-semibold text-gray-700 dark:text-gray-300 hidden sm:inline">{{ auth()->user()->name }}</span>
                     @if($hasActiveRegister)
                         <div class="text-sm text-gray-600 dark:text-gray-400 ml-2">
                             <span>Tanggal Buka: {{ $registerOpenedAt }}</span>
                         </div>
                     @endif
                </div>
            </div>
        </header>

        {{-- Main POS Content --}}
        <main class="flex-1 overflow-hidden p-2 sm:p-4">
            @if(!$hasBranch)
                <div class="flex flex-col items-center justify-center h-full bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-800 text-center max-w-2xl mx-auto">
                    <div class="p-5 bg-warning-50 dark:bg-warning-950/20 text-warning-600 dark:text-warning-400 rounded-full mb-6 ring-8 ring-warning-50 dark:ring-warning-950/10">
                        <x-heroicon-o-exclamation-triangle class="w-12 h-12" />
                    </div>
                    <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white mb-3">Cabang Belum Ditentukan</h2>
                    <p class="text-gray-500 dark:text-gray-400 text-sm sm:text-base leading-relaxed max-w-md">
                        Anda belum ditempatkan di cabang / unit usaha manapun. Silakan hubungi Administrator.
                    </p>
                </div>
            @elseif(!$hasActiveRegister)
                <div class="flex flex-col items-center justify-center h-full">
                    <div class="max-w-xl w-full bg-white dark:bg-gray-800 rounded-3xl shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden relative p-10 text-center flex flex-col items-center">
                        <div class="w-24 h-24 mb-6 bg-gradient-to-br from-primary-50 to-primary-100 dark:from-primary-900/40 dark:to-primary-800/20 rounded-full flex items-center justify-center">
                            <x-heroicon-o-banknotes class="w-12 h-12 text-primary-600 dark:text-primary-400" />
                        </div>
                        <h2 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-3">Mulai Shift Anda</h2>
                        <p class="text-gray-500 dark:text-gray-400 mb-8 max-w-sm mx-auto">
                            Buka register terlebih dahulu untuk mencatat saldo awal dan menerima transaksi.
                        </p>
                        {{ $this->getAction('openRegister') }}
                    </div>
                </div>
            @else
                <div class="flex flex-col md:flex-row gap-4 h-full">
                    
                    {{-- Left Side: Products Catalog (Takes 66% width) --}}
                    <div class="w-full md:w-[90%] flex flex-col gap-3 h-full overflow-hidden">
                        
                        {{-- Filters --}}
                        <div class="flex gap-3 shrink-0">
                            <x-filament::input.wrapper class="flex-1 shadow-sm">
                                <x-slot name="prefix">
                                    <x-heroicon-o-magnifying-glass class="w-5 h-5 text-gray-400" />
                                </x-slot>
                                <x-filament::input 
                                    type="search" 
                                    wire:model.live.debounce.300ms="search" 
                                    placeholder="Cari produk atau SKU..." 
                                />
                            </x-filament::input.wrapper>
                            
                            <x-filament::input.wrapper class="w-1/3 sm:w-1/4 shadow-sm">
                                <x-filament::input.select wire:model.live="categoryId">
                                    <option value="">Semua Kategori</option>
                                    @foreach($this->categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                        </div>

                        {{-- Product Grid (More compact) --}}
                        <div class="flex-1 overflow-y-auto pr-1 pb-2">
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 12px;">
                                @forelse($this->products as $product)
                                    <div 
                                        wire:click="addToCart({{ $product->id }})"
                                        class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden cursor-pointer hover:border-primary-500 hover:ring-1 hover:ring-primary-500 transition-all flex flex-col shadow-sm select-none"
                                    >
                                        <div class="aspect-square bg-gray-50 dark:bg-gray-900 flex items-center justify-center relative">
                                            @if($product->image)
                                                <img src="{{ Storage::url($product->image) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                            @else
                                                <x-heroicon-o-photo class="w-8 h-8 text-gray-300 dark:text-gray-600" />
                                            @endif
                                            
                                            @if(isset($cart[$product->id]))
                                                <div class="absolute -top-1 -right-1 bg-primary-600 text-white font-bold w-5 h-5 rounded-full flex items-center justify-center shadow-md" style="font-size: 10px;">
                                                    {{ $cart[$product->id]['qty'] }}
                                                </div>
                                            @endif
                                        </div>
                                        <div class="p-2 flex flex-col flex-1 text-center">
                                            <div class="font-bold leading-tight flex-1 text-gray-800 dark:text-gray-200" style="font-size: 12px; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;">{{ $product->name }}</div>
                                            <div class="text-primary-600 dark:text-primary-400 font-extrabold text-xs mt-1">Rp{{ number_format($product->sell_price, 0, ',', '.') }}</div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-span-full py-12 text-center text-gray-500 w-full" style="grid-column: 1 / -1;">
                                        Tidak ada produk yang sesuai.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- Right Side: Shopping Cart (Takes 33% width) --}}
                    <div class="w-full md:w-[10%] bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 flex flex-col h-full overflow-hidden">
                        
                        <div class="p-3 border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/80 flex justify-between items-center shrink-0">
                            <h3 class="font-bold text-gray-800 dark:text-gray-200">Keranjang</h3>
                            @if(!empty($cart))
                                <button wire:click="clearCart" class="text-xs text-danger-600 font-semibold hover:underline bg-danger-50 dark:bg-danger-900/30 px-2 py-1 rounded">Kosongkan</button>
                            @endif
                        </div>

                        <div class="flex-1 overflow-y-auto p-3 flex flex-col gap-2">
                            @forelse($cart as $id => $item)
                                <div class="bg-gray-50 dark:bg-gray-900/50 p-2 rounded-lg border border-gray-100 dark:border-gray-700">
                                    <div class="flex justify-between items-start mb-2">
                                        <div class="font-semibold text-xs leading-tight text-gray-800 dark:text-gray-200 pr-2 line-clamp-2">{{ $item['name'] }}</div>
                                        <div class="font-bold text-xs text-primary-600 dark:text-primary-400 shrink-0">Rp{{ number_format($item['price'] * $item['qty'], 0, ',', '.') }}</div>
                                    </div>
                                    <div class="flex items-center justify-between mt-1">
                                        <div class="text-[10px] text-gray-500 font-medium">@ Rp{{ number_format($item['price'], 0, ',', '.') }}</div>
                                        <div class="flex items-center gap-1 bg-white dark:bg-gray-800 rounded border border-gray-200 dark:border-gray-600 p-0.5 shadow-sm">
                                            <button wire:click="updateQty({{ $id }}, -1)" class="w-6 h-6 flex items-center justify-center rounded text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700 active:bg-gray-200">
                                                <x-heroicon-o-minus class="w-3 h-3" />
                                            </button>
                                            <span class="text-xs font-bold w-6 text-center select-none">{{ $item['qty'] }}</span>
                                            <button wire:click="updateQty({{ $id }}, 1)" class="w-6 h-6 flex items-center justify-center rounded text-primary-600 hover:bg-primary-50 dark:hover:bg-primary-900/30 active:bg-primary-100">
                                                <x-heroicon-o-plus class="w-3 h-3" />
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="flex flex-col items-center justify-center h-full text-gray-400 py-10 opacity-70">
                                    <x-heroicon-o-shopping-cart class="w-12 h-12 mb-3" />
                                    <p class="font-medium text-sm">Keranjang kosong</p>
                                    <p class="text-[10px] mt-1 text-gray-400">Pilih produk di kiri</p>
                                </div>
                            @endforelse
                        </div>

                        <div class="bg-gray-50 dark:bg-gray-800/80 border-t border-gray-200 dark:border-gray-700 p-3 shrink-0">
                            <div class="space-y-1.5 mb-3 text-xs">
                                <div class="flex justify-between text-gray-500 dark:text-gray-400 font-medium">
                                    <span>Subtotal</span>
                                    <span>Rp {{ number_format($this->subtotal, 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between items-center text-gray-500 dark:text-gray-400 font-medium">
                                    <span>Diskon</span>
                                    <div class="w-1/2 max-w-[100px]">
                                        <x-filament::input.wrapper>
                                            <x-filament::input type="number" wire:model.live.debounce="discount" class="text-right text-xs py-0.5 px-1" />
                                        </x-filament::input.wrapper>
                                    </div>
                                </div>
                                <div class="flex justify-between font-black text-lg pt-2 mt-1 border-t border-gray-200 dark:border-gray-700">
                                    <span class="text-gray-800 dark:text-gray-200">Total</span>
                                    <span class="text-primary-600 dark:text-primary-400">Rp {{ number_format($this->grandTotal, 0, ',', '.') }}</span>
                                </div>
                            </div>

                            <div class="w-full [&>button]:w-full">
                                {{ $this->getAction('checkout') }}
                            </div>
                        </div>
                        
                    </div>
                </div>
            @endif
        </main>
    </div>

    <script>
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('open-receipt', (event) => {
                const url = event.url || event[0].url; 
                if (url) {
                    window.open(url, '_blank', 'width=400,height=600,scrollbars=yes,resizable=yes');
                }
            });
        });
    </script>
</x-filament-panels::page>
