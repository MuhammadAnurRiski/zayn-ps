<?php
namespace Database\Seeders;
use App\Models\Tv;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create TVs 1-12
        for ($i = 1; $i <= 12; $i++) {
            Tv::create(['name' => "TV $i", 'status' => 'available']);
        }

        // Makanan/Snack
        $foods = [
            ['name' => 'Qtela Tempe', 'price' => 10000],
            ['name' => 'Pop Mie', 'price' => 7000],
            ['name' => 'Chitato', 'price' => 7000],
            ['name' => 'Twisko', 'price' => 5000],
            ['name' => 'Spix', 'price' => 5000],
            ['name' => 'Qtela', 'price' => 3000],
            ['name' => 'Happy Tos', 'price' => 3000],
            ['name' => 'Taro', 'price' => 2500],
            ['name' => 'Jetz', 'price' => 2500],
            ['name' => 'Ring', 'price' => 2500],
            ['name' => 'Potabee', 'price' => 2000],
            ['name' => 'Good Time', 'price' => 2000],
            ['name' => 'Sosis', 'price' => 1000],
            ['name' => 'Tictac', 'price' => 1000],
            ['name' => 'Garuda Rosta', 'price' => 1000],
            ['name' => 'Siip', 'price' => 500],
            ['name' => 'Permen', 'price' => 250],
        ];
        foreach ($foods as $f) {
            Product::create(['name' => $f['name'], 'category' => 'makanan', 'price' => $f['price'], 'stock' => 100]);
        }

        // Minuman
        $drinks = [
            ['name' => 'Floridina', 'price' => 5000],
            ['name' => 'Golda Kopi', 'price' => 5000],
            ['name' => 'Niu Teh Tarik', 'price' => 10000],
            ['name' => 'Mountea', 'price' => 2000],
            ['name' => 'Teh Gelas', 'price' => 2000],
            ['name' => 'Teh Rio', 'price' => 2000],
            ['name' => 'Pocary Sweat', 'price' => 8000],
            ['name' => 'Aura Botol', 'price' => 3000],
            ['name' => 'Aura Gelas', 'price' => 1000],
        ];
        foreach ($drinks as $d) {
            Product::create(['name' => $d['name'], 'category' => 'minuman', 'price' => $d['price'], 'stock' => 100]);
        }
    }
}
