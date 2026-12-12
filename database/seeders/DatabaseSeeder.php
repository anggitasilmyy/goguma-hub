<?php

namespace Database\Seeders;

use App\Models\DeliveryArea;
use App\Models\Ingredient;
use App\Models\PoBatch;
use App\Models\Product;
use App\Models\ProductRecipe;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Foto produk disimpan di database/seeders/images karena folder storage/app/public
        // tidak ikut ke GitHub (.gitignore). Seeder menyalinnya ke disk public.
        foreach (glob(database_path('seeders/images/*')) as $image) {
            $target = 'products/' . basename($image);
            if (!Storage::disk('public')->exists($target)) {
                Storage::disk('public')->put($target, file_get_contents($image));
            }
        }

        User::updateOrCreate(
            ['email' => 'staf@gogumahub.id'],
            [
                'name' => 'Staf Goguma Hub',
                'password' => Hash::make('password123'),
                'role' => 'staf',
            ]
        );

        User::updateOrCreate(
            ['email' => 'pemilik@gogumahub.id'],
            [
                'name' => 'Pemilik Goguma Hub',
                'password' => Hash::make('password123'),
                'role' => 'pemilik',
            ]
        );

        $ubiUngu = Ingredient::updateOrCreate(
            ['name' => 'Ubi Ungu & Madu'],
            ['unit' => 'gram', 'stock_quantity' => 50000]
        );

        $gulaKaramel = Ingredient::updateOrCreate(
            ['name' => 'Gula & Karamel'],
            ['unit' => 'gram', 'stock_quantity' => 10000]
        );

        $keju = Ingredient::updateOrCreate(
            ['name' => 'Keju Lumer'],
            ['unit' => 'gram', 'stock_quantity' => 5000]
        );

        $cokelat = Ingredient::updateOrCreate(
            ['name' => 'Cokelat Lumer'],
            ['unit' => 'gram', 'stock_quantity' => 5000]
        );

        $boxKemasan = Ingredient::updateOrCreate(
            ['name' => 'Box Kemasan'],
            ['unit' => 'pcs', 'stock_quantity' => 500]
        );

        // 4 Produk Menu Utama Goguma Hub
        $original = Product::updateOrCreate(
            ['slug' => 'goguma-ppang-original'],
            [
                'name' => 'Goguma Ppang Original',
                'description' => 'Roti ubi ungu panggang lembut dengan isian ubi manis alami.',
                'price' => 15000,
                'image_path' => 'products/goguma-original.jpeg',
                'is_active' => true,
            ]
        );

        $cheese = Product::updateOrCreate(
            ['slug' => 'goguma-ppang-cheese'],
            [
                'name' => 'Goguma Ppang Cheese',
                'description' => 'Goguma Ppang hangat dengan isian keju gurih meleleh di bagian dalam.',
                'price' => 17000,
                'image_path' => 'products/goguma-cheese.jpeg',
                'is_active' => true,
            ]
        );

        $chocolate = Product::updateOrCreate(
            ['slug' => 'goguma-ppang-chocolate'],
            [
                'name' => 'Goguma Ppang Chocolate',
                'description' => 'Goguma Ppang lembut dengan lelehan cokelat manis yang pas.',
                'price' => 16000,
                'image_path' => 'products/goguma-choco.jpeg',
                'is_active' => true,
            ]
        );

        $mattang = Product::updateOrCreate(
            ['slug' => 'goguma-mattang'],
            [
                'name' => 'Goguma Mattang',
                'description' => 'Potongan ubi panggang berbalut lapisan gula karamel renyah dan mengkilap.',
                'price' => 12000,
                'image_path' => 'products/goguma-matang.jpeg',
                'is_active' => true,
            ]
        );

        // Resep per 1 Unit Produk
        foreach ([$original, $cheese, $chocolate, $mattang] as $product) {
            ProductRecipe::updateOrCreate(
                ['product_id' => $product->id, 'ingredient_id' => $ubiUngu->id],
                ['quantity_needed' => 200]
            );
            ProductRecipe::updateOrCreate(
                ['product_id' => $product->id, 'ingredient_id' => $boxKemasan->id],
                ['quantity_needed' => 1]
            );
        }

        ProductRecipe::updateOrCreate(
            ['product_id' => $cheese->id, 'ingredient_id' => $keju->id],
            ['quantity_needed' => 40]
        );

        ProductRecipe::updateOrCreate(
            ['product_id' => $chocolate->id, 'ingredient_id' => $cokelat->id],
            ['quantity_needed' => 40]
        );

        ProductRecipe::updateOrCreate(
            ['product_id' => $mattang->id, 'ingredient_id' => $gulaKaramel->id],
            ['quantity_needed' => 35]
        );

        DeliveryArea::updateOrCreate(
            ['area_name' => 'Bintaro Sektor 2'],
            ['distance_km' => 2.5, 'shipping_cost' => 5000, 'is_active' => true]
        );

        PoBatch::updateOrCreate(
            ['batch_name' => 'Batch #01 - Desember'],
            [
                'production_date' => now()->addDays(4)->toDateString(),
                'order_deadline' => now()->addDays(2)->setTime(20, 0, 0),
                'quota' => 50,
                'remaining_quota' => 50,
                'status' => 'open',
            ]
        );
    }
}