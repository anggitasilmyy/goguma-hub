<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. users (Staf & Pemilik)
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->enum('role', ['staf', 'pemilik'])->default('staf');
            $table->rememberToken();
            $table->timestamps();
        });

        // 2. products (Katalog Produk)
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2);
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 3. delivery_areas (Area & Ongkir Maks 10 KM)
        Schema::create('delivery_areas', function (Blueprint $table) {
            $table->id();
            $table->string('area_name');
            $table->decimal('distance_km', 4, 1); // Maksimal 10.0 km
            $table->decimal('shipping_cost', 12, 2); // 5000 + (max(0, ceil(km - 3)) * 2000)
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 4. po_batches (Batch Pre-Order)
        Schema::create('po_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_name');
            $table->date('production_date');
            $table->dateTime('order_deadline'); // Otomatis H-2 pukul 20:00 sebelum production_date
            $table->unsignedInteger('quota');
            $table->unsignedInteger('remaining_quota');
            $table->enum('status', ['open', 'closed', 'in_production', 'completed'])->default('open');
            $table->timestamps();
        });

        // 5. orders (Pesanan Pelanggan)
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique(); // Format: GH-YYMM-0001
            $table->foreignId('po_batch_id')->constrained('po_batches')->restrictOnDelete();
            $table->foreignId('delivery_area_id')->nullable()->constrained('delivery_areas')->nullOnDelete();
            $table->string('customer_name');
            $table->string('whatsapp_number', 20)->index();
            $table->enum('pickup_method', ['pickup', 'courier']);
            $table->text('shipping_address')->nullable();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->unsignedSmallInteger('unique_code'); // 3 digit kode unik (100-999)
            $table->decimal('total_amount', 12, 2); // subtotal + shipping_cost + unique_code
            $table->enum('status', [
                'menunggu_pembayaran',
                'menunggu_verifikasi',
                'lunas',
                'diproduksi',
                'siap',
                'selesai',
                'tidak_diambil',
                'dibatalkan'
            ])->default('menunggu_pembayaran');
            $table->dateTime('payment_deadline');
            $table->dateTime('pickup_deadline')->nullable(); // H+1 pukul 20:00 dari production_date
            $table->boolean('agreed_terms')->default(true);
            $table->timestamps();
        });

        // 6. order_items (Detail Item Pesanan)
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();
        });

        // 7. payments (Pembayaran & Bukti Transfer/QRIS)
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->string('proof_image_path')->nullable(); // Disimpan di storage/app/private/payments
            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();
        });

        // 8. reviews (Ulasan Pelanggan)
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1 - 5
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        // 9. ingredients (Bahan Baku & Stok)
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('unit', 30); // gram, ml, pcs, kg
            $table->decimal('stock_quantity', 12, 2)->default(0);
            $table->timestamps();
        });

        // 10. product_recipes (Resep per Unit Produk)
        Schema::create('product_recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
            $table->decimal('quantity_needed', 12, 2); // Kebutuhan per 1 unit produk
            $table->timestamps();

            $table->unique(['product_id', 'ingredient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_recipes');
        Schema::dropIfExists('ingredients');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('po_batches');
        Schema::dropIfExists('delivery_areas');
        Schema::dropIfExists('products');
        Schema::dropIfExists('users');
    }
};