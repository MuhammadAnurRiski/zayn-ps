<?php
namespace App\Filament\Resources;
use App\Filament\Resources\RentalResource\Pages;
use App\Models\Rental;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;

class RentalResource extends Resource
{
    protected static ?string $model = Rental::class;
    protected static ?string $navigationIcon = 'heroicon-o-clock';
    protected static ?string $navigationLabel = 'Sewa';
    protected static ?string $pluralLabel = 'Sewa';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('tv_id')
                    ->relationship('tv', 'name')
                    ->required()
                    ->label('TV'),
                Forms\Components\Select::make('customer_id')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->required()
                    ->label('Pelanggan')
                    ->createOptionForm([
                        Forms\Components\TextInput::make('name')->required(),
                        Forms\Components\TextInput::make('phone')->tel(),
                    ]),
                Forms\Components\DateTimePicker::make('start_time')->required()->label('Waktu Mulai'),
                Forms\Components\DateTimePicker::make('end_time')->required()->label('Waktu Selesai'),
                Forms\Components\TextInput::make('duration_hours')->numeric()->required()->label('Durasi (Jam)'),
                Forms\Components\TextInput::make('total_price')->numeric()->prefix('Rp')->label('Total Harga'),
                Forms\Components\TextInput::make('paid_amount')->numeric()->prefix('Rp')->default(0)->label('Jumlah Dibayar'),
                Forms\Components\Select::make('payment_status')
                    ->options(['unpaid' => 'Belum Bayar', 'partial' => 'Sebagian', 'paid' => 'Lunas'])
                    ->required(),
                Forms\Components\Select::make('payment_method')
                    ->options(['cash' => 'Tunai', 'qris' => 'QRIS'])->nullable(),
                Forms\Components\Select::make('status')
                    ->options(['active' => 'Aktif', 'extended' => 'Diperpanjang', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'])
                    ->required(),
                Forms\Components\Textarea::make('notes')->nullable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tv.name')->searchable()->label('TV'),
                Tables\Columns\TextColumn::make('customer.name')->searchable()->label('Pelanggan'),
                Tables\Columns\TextColumn::make('start_time')->dateTime('H:i')->label('Mulai'),
                Tables\Columns\TextColumn::make('end_time')->dateTime('H:i')->label('Selesai'),
                Tables\Columns\TextColumn::make('duration_hours')->suffix(' jam')->label('Durasi'),
                Tables\Columns\TextColumn::make('total_price')->money('IDR')->label('Total'),
                Tables\Columns\BadgeColumn::make('payment_status')
                    ->colors(['danger' => 'unpaid', 'warning' => 'partial', 'success' => 'paid'])
                    ->formatStateUsing(fn ($state) => match($state) { 'unpaid' => 'Belum Bayar', 'partial' => 'Sebagian', 'paid' => 'Lunas' })
                    ->label('Status Bayar'),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors(['success' => 'active', 'info' => 'extended', 'secondary' => 'completed', 'danger' => 'cancelled'])
                    ->formatStateUsing(fn ($state) => match($state) { 'active' => 'Aktif', 'extended' => 'Diperpanjang', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan' }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options(['active' => 'Aktif', 'extended' => 'Diperpanjang', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan']),
                SelectFilter::make('payment_status')->options(['unpaid' => 'Belum Bayar', 'partial' => 'Sebagian', 'paid' => 'Lunas']),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                \Filament\Tables\Actions\Action::make('bayar')
                    ->label('Bayar')
                    ->icon('heroicon-o-credit-card')
                    ->color('success')
                    ->visible(fn (Rental $record) => $record->payment_status !== 'paid')
                    ->form([
                        Forms\Components\TextInput::make('amount')->numeric()->required()->label('Jumlah Dibayar'),
                        Forms\Components\Select::make('method')->options(['cash' => 'Tunai', 'qris' => 'QRIS'])->required()->label('Metode'),
                    ])
                    ->action(function (Rental $record, array $data) {
                        $record->paid_amount += $data['amount'];
                        $record->payment_method = $data['method'];
                        $record->payment_status = $record->paid_amount >= $record->total_price ? 'paid' : 'partial';
                        $record->save();
                    }),
            ])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRentals::route('/'),
            'create' => Pages\CreateRental::route('/create'),
            'edit' => Pages\EditRental::route('/{record}/edit'),
        ];
    }
}
