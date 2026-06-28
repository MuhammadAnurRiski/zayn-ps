<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tv extends Model
{
    protected $fillable = ['name', 'status'];

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function activeRental()
    {
        return $this->hasOne(Rental::class)->whereIn('status', ['active', 'extended']);
    }
}
