<?php
namespace App\Filament\Pages;

use App\Models\Tv;
use App\Models\Rental;
use App\Models\Customer;
use App\Models\Product;
use App\Models\RentalItem;
use Filament\Pages\Page;
use Filament\Notifications\Notification;

class Dashboard extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-home';
    protected static ?string $navigationLabel = 'Dashboard';
    protected static ?string $title = 'ZAYN PS - Monitoring';
    protected static ?string $slug = 'dashboard';
    protected static string $view = 'filament.pages.dashboard';

    public ?array $data = [];
    public $tvs;
    public $rentals;

    public ?int $selectedRentalId = null;

    // Add time fields
    public int $extraHours = 1;

    // Payment fields
    public int $paymentAmount = 0;
    public string $paymentMethod = 'cash';

    // Snack fields
    public string $snackCategory = 'makanan';
    public ?int $snackProductId = null;
    public int $snackQuantity = 1;

    public function mount(): void
    {
        $this->loadData();
        $this->form->fill();
    }

    public function loadData()
    {
        $this->tvs = Tv::with('activeRental.customer', 'activeRental.items.product')->orderBy('name')->get();
        $this->rentals = Rental::with(['tv', 'customer', 'items.product'])
            ->whereIn('status', ['active', 'extended'])
            ->orderBy('end_time')
            ->get();
    }

    public function getFormSchema(): array
    {
        return [
            \Filament\Forms\Components\Select::make('tv_id')
                ->label('TV')
                ->options(Tv::where('status', 'available')->pluck('name', 'id'))
                ->required()
                ->reactive(),
            \Filament\Forms\Components\TextInput::make('customer_name')
                ->label('Nama Pelanggan')
                ->required()
                ->maxLength(100),
            \Filament\Forms\Components\TextInput::make('customer_phone')
                ->label('No. Telepon')
                ->tel()
                ->maxLength(20),
            \Filament\Forms\Components\Select::make('duration_hours')
                ->label('Durasi')
                ->options([
                    1 => '1 Jam - Rp 8.000',
                    2 => '2 Jam - Rp 15.000',
                    3 => '3 Jam - Rp 23.000',
                    4 => '4 Jam - Rp 30.000',
                    5 => '5 Jam - Rp 37.000 (Bonus 1 Jam)',
                    6 => '6 Jam - Rp 45.000 (Bonus 1 Jam)',
                ])
                ->required()
                ->reactive()
                ->afterStateUpdated(function ($state, callable $set) {
                    $set('total_price', $state ? Rental::calculatePrice($state) : 0);
                }),
            \Filament\Forms\Components\TextInput::make('total_price')
                ->label('Total Harga')
                ->prefix('Rp')
                ->disabled()
                ->dehydrated(false),
        ];
    }

    public function startRental()
    {
        $this->validate([
            'data.tv_id' => 'required|exists:tvs,id',
            'data.customer_name' => 'required|string|max:100',
            'data.duration_hours' => 'required|integer|min:1',
        ]);

        $tv = Tv::findOrFail($this->data['tv_id']);
        if ($tv->status !== 'available') {
            Notification::make()->danger()->title('TV tidak tersedia')->send();
            return;
        }

        $customer = Customer::firstOrCreate(
            ['name' => $this->data['customer_name']],
            ['phone' => $this->data['customer_phone'] ?? null]
        );

        $hours = (int) $this->data['duration_hours'];
        $price = Rental::calculatePrice($hours);
        $now = now();

        Rental::create([
            'tv_id' => $tv->id,
            'customer_id' => $customer->id,
            'start_time' => $now,
            'end_time' => $now->copy()->addHours($hours),
            'duration_hours' => $hours,
            'total_price' => $price,
            'paid_amount' => 0,
            'payment_status' => 'unpaid',
            'status' => 'active',
        ]);

        $tv->update(['status' => 'occupied']);

        Notification::make()->success()
            ->title('Sewa dimulai!')
            ->body("{$customer->name} - {$tv->name} selama {$hours} jam, Rp " . number_format($price, 0, ',', '.'))
            ->send();

        $this->data = [];
        $this->loadData();
    }

    public function addTime(int $rentalId)
    {
        $this->selectedRentalId = $rentalId;
        $this->extraHours = 1;
        $this->dispatch('open-modal', id: 'add-time-modal');
    }

    public function extendTime()
    {
        $rental = Rental::findOrFail($this->selectedRentalId);
        $extraPrice = $this->extraHours * 7500;

        $rental->end_time = $rental->end_time->addHours($this->extraHours);
        $rental->duration_hours += $this->extraHours;
        $rental->total_price += $extraPrice;
        $rental->status = 'extended';
        $rental->save();

        $this->dispatch('close-modal', id: 'add-time-modal');
        Notification::make()->success()
            ->title('Waktu ditambah!')
            ->body("+{$this->extraHours} jam, tambah Rp " . number_format($extraPrice, 0, ',', '.'))
            ->send();
        $this->loadData();
    }

    public function payNow(int $rentalId)
    {
        $this->selectedRentalId = $rentalId;
        $rental = Rental::find($rentalId);
        $this->paymentAmount = ($rental->total_price - $rental->paid_amount);
        $this->paymentMethod = 'cash';
        $this->dispatch('open-modal', id: 'payment-modal');
    }

    public function processPayment()
    {
        $this->validate([
            'paymentAmount' => 'required|integer|min:1',
            'paymentMethod' => 'required|in:cash,qris',
        ]);

        $rental = Rental::findOrFail($this->selectedRentalId);
        $rental->paid_amount += $this->paymentAmount;
        $rental->payment_method = $this->paymentMethod;
        $rental->payment_status = $rental->paid_amount >= $rental->total_price ? 'paid' : 'partial';
        $rental->save();

        $this->dispatch('close-modal', id: 'payment-modal');
        Notification::make()->success()->title('Pembayaran dicatat!')->body(
            'Rp ' . number_format($this->paymentAmount, 0, ',', '.') . ' via ' . ($this->paymentMethod === 'cash' ? 'Tunai' : 'QRIS')
        )->send();
        $this->loadData();
    }

    public function addSnack(int $rentalId)
    {
        $this->selectedRentalId = $rentalId;
        $this->snackCategory = 'makanan';
        $this->snackProductId = null;
        $this->snackQuantity = 1;
        $this->dispatch('open-modal', id: 'snack-modal');
    }

    public function addSnackItem()
    {
        $this->validate([
            'snackProductId' => 'required|exists:products,id',
            'snackQuantity' => 'required|integer|min:1',
        ]);

        $product = Product::findOrFail($this->snackProductId);
        $rental = Rental::findOrFail($this->selectedRentalId);

        RentalItem::create([
            'rental_id' => $rental->id,
            'product_id' => $product->id,
            'quantity' => $this->snackQuantity,
            'price' => $product->price,
        ]);

        $rental->total_price += ($product->price * $this->snackQuantity);
        $rental->save();

        $this->dispatch('close-modal', id: 'snack-modal');
        Notification::make()->success()
            ->title('Pesanan ditambahkan!')
            ->body("{$product->name} x{$this->snackQuantity}")
            ->send();
        $this->loadData();
    }

    public function completeRental(int $rentalId)
    {
        $rental = Rental::findOrFail($rentalId);
        $rental->update(['status' => 'completed']);
        $rental->tv->update(['status' => 'available']);

        Notification::make()->success()->title('Sewa selesai')->body("{$rental->customer->name} - selesai")->send();
        $this->loadData();
    }

    public function getRemainingTime($endTime): string
    {
        $end = \Carbon\Carbon::parse($endTime);
        $now = now();
        if ($now->greaterThanOrEqualTo($end)) return '00:00:00';
        $diff = $now->diffInSeconds($end);
        return sprintf('%02d:%02d:%02d', floor($diff / 3600), floor(($diff % 3600) / 60), $diff % 60);
    }

    public static function getNavigationSort(): ?int
    {
        return 0;
    }
}
