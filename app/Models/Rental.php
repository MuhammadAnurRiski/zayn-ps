<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rental extends Model
{
    protected $fillable = [
        'tv_id', 'customer_id', 'start_time', 'end_time',
        'duration_hours', 'total_price', 'paid_amount',
        'payment_status', 'payment_method', 'status', 'notes'
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];

    public function tv(): BelongsTo
    {
        return $this->belongsTo(Tv::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(RentalItem::class);
    }

    public function getRemainingSecondsAttribute()
    {
        return max(0, now()->diffInSeconds($this->end_time, false));
    }

    public function getIsTimeUpAttribute()
    {
        return now()->greaterThanOrEqualTo($this->end_time);
    }

    public static function calculatePrice(int $hours): int
    {
        $prices = [
            1 => 8000,
            2 => 15000,
            3 => 23000,
            4 => 30000,
            5 => 37000,
            6 => 45000,
        ];

        if (isset($prices[$hours])) {
            $bonus = $hours >= 5 ? 1 : 0;
            return $prices[$hours];
        }

        // For more than 6 hours: 7500 per additional hour after 6
        $basePrice = 45000; // 6 jam
        $extraHours = $hours - 6;
        $bonus = 1;

        return $basePrice + ($extraHours * 7500);
    }
}
