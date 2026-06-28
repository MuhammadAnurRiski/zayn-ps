<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Form Sewa Baru --}}
        <x-filament::section icon="heroicon-o-plus-circle" icon-color="success" collapsible collapsed>
            <x-slot name="heading">
                Sewa Baru
            </x-slot>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">TV</label>
                    <select wire:model="data.tv_id" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                        <option value="">Pilih TV</option>
                        @foreach(\App\Models\Tv::where('status','available')->get() as $tv)
                            <option value="{{ $tv->id }}">{{ $tv->name }} (Available)</option>
                        @endforeach
                    </select>
                    @error('data.tv_id') <p class="text-sm text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Nama Pelanggan</label>
                    <input wire:model="data.customer_name" type="text" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700" placeholder="Nama...">
                    @error('data.customer_name') <p class="text-sm text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">No. Telepon</label>
                    <input wire:model="data.customer_phone" type="text" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700" placeholder="Opsional">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Durasi</label>
                    <select wire:model="data.duration_hours" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                        <option value="">Pilih Durasi</option>
                        <option value="1">1 Jam - Rp 8.000</option>
                        <option value="2">2 Jam - Rp 15.000</option>
                        <option value="3">3 Jam - Rp 23.000</option>
                        <option value="4">4 Jam - Rp 30.000</option>
                        <option value="5">5 Jam - Rp 37.000 (Bonus 1 Jam)</option>
                        <option value="6">6 Jam - Rp 45.000 (Bonus 1 Jam)</option>
                    </select>
                    @error('data.duration_hours') <p class="text-sm text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
            @if($data['total_price'] ?? false)
                <div class="mt-4 p-3 bg-success-50 dark:bg-success-900/20 rounded-lg flex items-center justify-between">
                    <span class="font-semibold text-lg">Total: Rp {{ number_format($data['total_price'], 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="mt-4">
                <x-filament::button wire:click="startRental" color="success" size="lg">
                    Mulai Sewa
                </x-filament::button>
            </div>
        </x-filament::section>

        {{-- Monitoring TV --}}
        <x-filament::section icon="heroicon-o-tv" icon-color="primary">
            <x-slot name="heading">
                Monitoring TV - {{ now()->format('H:i:s') }}
            </x-slot>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @foreach($tvs as $tv)
                    @php $activeRental = $tv->activeRental; @endphp
                    <div class="rounded-xl border-2 {{ $activeRental ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/10' : 'border-gray-200 dark:border-gray-700' }} p-4 relative overflow-hidden">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-lg font-bold">{{ $tv->name }}</h3>
                            @if($activeRental)
                                <span class="px-2 py-1 rounded-full text-xs font-semibold bg-danger-500 text-white animate-pulse">LIVE</span>
                            @else
                                <span class="px-2 py-1 rounded-full text-xs font-semibold bg-success-500 text-white">Available</span>
                            @endif
                        </div>

                        @if($activeRental)
                            @php $isTimeUp = now()->greaterThanOrEqualTo(\Carbon\Carbon::parse($activeRental->end_time)); @endphp
                            <div class="space-y-2">
                                <p class="font-medium text-sm">{{ $activeRental->customer->name }}</p>
                                <div class="flex justify-between text-xs text-gray-500">
                                    <span>{{ \Carbon\Carbon::parse($activeRental->start_time)->format('H:i') }}</span>
                                    <span>-</span>
                                    <span>{{ \Carbon\Carbon::parse($activeRental->end_time)->format('H:i') }}</span>
                                </div>
                                {{-- Countdown --}}
                                <div class="text-center py-2 {{ $isTimeUp ? 'bg-danger-100 dark:bg-danger-900/30' : 'bg-gray-100 dark:bg-gray-800' }} rounded-lg">
                                    @php $diff = max(0, now()->diffInSeconds(\Carbon\Carbon::parse($activeRental->end_time), false)); @endphp
                                     <div class="text-2xl font-mono font-bold {{ $isTimeUp ? 'text-danger-600 animate-pulse' : 'text-primary-600' }}"
                                          x-data="{
                                              end: '{{ $activeRental->end_time->toIso8601String() }}',
                                              display: '00:00:00',
                                              init() {
                                                  this.update();
                                                  setInterval(() => { this.update(); }, 1000);
                                              },
                                              update() {
                                                  let diff = Math.max(0, Math.floor((new Date(this.end).getTime() - new Date().getTime()) / 1000));
                                                  let h = Math.floor(diff / 3600);
                                                  let m = Math.floor((diff % 3600) / 60);
                                                  let s = diff % 60;
                                                  this.display = String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
                                              }
                                          }"
                                          x-text="display">
                                         {{ sprintf('%02d:%02d:%02d', floor($diff/3600), floor(($diff%3600)/60), $diff%60) }}
                                     </div>
                                </div>
                                {{-- Harga & Status Bayar --}}
                                <div class="flex justify-between text-sm">
                                    <span>Rp {{ number_format($activeRental->total_price, 0, ',', '.') }}</span>
                                    <span class="{{ $activeRental->payment_status === 'paid' ? 'text-success-600' : ($activeRental->payment_status === 'partial' ? 'text-warning-600' : 'text-danger-600') }}">
                                        {{ $activeRental->payment_status === 'paid' ? 'Lunas' : ($activeRental->payment_status === 'partial' ? 'Sebagian (Rp '.number_format($activeRental->paid_amount, 0, ',', '.').')' : 'Belum Bayar') }}
                                    </span>
                                </div>
                                {{-- Actions --}}
                                <div class="flex flex-wrap gap-2 mt-2">
                                    @if($isTimeUp)
                                        <x-filament::button wire:click="addTime({{ $activeRental->id }})" color="warning" size="xs">
                                            Tambah
                                        </x-filament::button>
                                        <x-filament::button wire:click="completeRental({{ $activeRental->id }})" color="success" size="xs">
                                            Selesai
                                        </x-filament::button>
                                    @else
                                        <x-filament::button wire:click="addTime({{ $activeRental->id }})" color="info" size="xs" outlined>
                                            + Waktu
                                        </x-filament::button>
                                    @endif
                                    @if($activeRental->payment_status !== 'paid')
                                        <x-filament::button wire:click="payNow({{ $activeRental->id }})" color="primary" size="xs" outlined>
                                            Bayar
                                        </x-filament::button>
                                    @endif
                                    <x-filament::button wire:click="addSnack({{ $activeRental->id }})" color="gray" size="xs" outlined>
                                        Snack
                                    </x-filament::button>
                                </div>
                                {{-- Snack Items --}}
                                @if($activeRental->items->count() > 0)
                                    <div class="mt-2 pt-2 border-t border-gray-200 dark:border-gray-700">
                                        <p class="text-xs font-medium text-gray-500 mb-1">Pesanan:</p>
                                        @foreach($activeRental->items as $item)
                                            <div class="flex justify-between text-xs">
                                                <span>{{ $item->product->name }} x{{ $item->quantity }}</span>
                                                <span>Rp {{ number_format($item->price * $item->quantity, 0, ',', '.') }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @else
                            <p class="text-center text-gray-400 py-4 text-sm">Kosong</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        {{-- Daftar Harga --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <x-filament::section>
                <x-slot name="heading">Harga Sewa PS</x-slot>
                <div class="space-y-1 text-sm">
                    <p>1 Jam = Rp 8.000</p>
                    <p>2 Jam = Rp 15.000</p>
                    <p>3 Jam = Rp 23.000</p>
                    <p>4 Jam = Rp 30.000</p>
                    <p>5 Jam = Rp 37.000 (Bonus 1 Jam)</p>
                    <p>6 Jam = Rp 45.000 (Bonus 1 Jam)</p>
                </div>
            </x-filament::section>
            <x-filament::section>
                <x-slot name="heading">Makanan/Snack</x-slot>
                <div class="space-y-1 text-sm max-h-64 overflow-y-auto">
                    @foreach(\App\Models\Product::where('category','makanan')->get() as $p)
                        <p>{{ $p->name }} = Rp {{ number_format($p->price, 0, ',', '.') }}</p>
                    @endforeach
                </div>
            </x-filament::section>
            <x-filament::section>
                <x-slot name="heading">Minuman</x-slot>
                <div class="space-y-1 text-sm max-h-64 overflow-y-auto">
                    @foreach(\App\Models\Product::where('category','minuman')->get() as $p)
                        <p>{{ $p->name }} = Rp {{ number_format($p->price, 0, ',', '.') }}</p>
                    @endforeach
                </div>
            </x-filament::section>
        </div>
    </div>

    {{-- Modal Tambah Waktu --}}
    <x-filament::modal id="add-time-modal" width="md">
        <x-slot name="heading">Tambah Waktu Sewa</x-slot>
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium mb-1">Tambah Berapa Jam?</label>
                <select wire:model="extraHours" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <option value="1">1 Jam - Rp 7.500</option>
                    <option value="2">2 Jam - Rp 15.000</option>
                    <option value="3">3 Jam - Rp 22.500</option>
                    <option value="4">4 Jam - Rp 30.000</option>
                </select>
            </div>
            <div class="flex justify-end gap-2">
                <x-filament::button x-on:click="isOpen = false" color="gray">
                    Batal
                </x-filament::button>
                <x-filament::button wire:click="extendTime" color="warning">
                    Tambah Waktu
                </x-filament::button>
            </div>
        </div>
    </x-filament::modal>

    {{-- Modal Pembayaran --}}
    <x-filament::modal id="payment-modal" width="md">
        <x-slot name="heading">Pembayaran</x-slot>
        <div class="space-y-4">
            @php $rental = \App\Models\Rental::find($selectedRentalId); @endphp
            @if($rental)
                <p class="text-sm text-gray-500">Sisa yang harus dibayar: <strong>Rp {{ number_format($rental->total_price - $rental->paid_amount, 0, ',', '.') }}</strong></p>
            @endif
            <div>
                <label class="block text-sm font-medium mb-1">Jumlah Dibayar (Rp)</label>
                <input wire:model="paymentAmount" type="number" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Metode</label>
                <select wire:model="paymentMethod" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                    <option value="cash">Tunai</option>
                    <option value="qris">QRIS</option>
                </select>
            </div>
            <div class="flex justify-end gap-2">
                <x-filament::button x-on:click="isOpen = false" color="gray">
                    Batal
                </x-filament::button>
                <x-filament::button wire:click="processPayment" color="success">
                    Bayar
                </x-filament::button>
            </div>
        </div>
    </x-filament::modal>

    {{-- Modal Snack --}}
    <x-filament::modal id="snack-modal" width="lg">
        <x-slot name="heading">Pesan Makanan / Minuman</x-slot>
        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Kategori</label>
                    <select wire:model="snackCategory" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                        <option value="makanan">Makanan / Snack</option>
                        <option value="minuman">Minuman</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Produk</label>
                    <select wire:model="snackProductId" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                        <option value="">Pilih Produk</option>
                        @foreach(\App\Models\Product::all() as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} - Rp {{ number_format($p->price, 0, ',', '.') }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Jumlah</label>
                <input wire:model="snackQuantity" type="number" min="1" class="w-32 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700">
            </div>
            <div class="flex justify-end gap-2">
                <x-filament::button x-on:click="isOpen = false" color="gray">
                    Batal
                </x-filament::button>
                <x-filament::button wire:click="addSnackItem" color="success">
                    Tambah Pesanan
                </x-filament::button>
            </div>
        </div>
    </x-filament::modal>

    <script>
        document.addEventListener('livewire:init', () => {
            setInterval(() => { Livewire.dispatch('$refresh'); }, 10000);
        });
    </script>
</x-filament-panels::page>