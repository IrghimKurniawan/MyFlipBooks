<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('cpp_shipment_items')) {
            return;
        }

        Schema::create('cpp_shipment_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('cpp_shipment_id')
                ->constrained('cpp_shipments')
                ->cascadeOnDelete();

            // Nullable agar riwayat pengiriman tetap utuh jika baris stok buku dihapus kemudian.
            $table->foreignId('cpp_book_stock_id')
                ->nullable()
                ->constrained('cpp_book_stocks')
                ->nullOnDelete();

            $table->string('isbn', 50)->nullable();
            $table->string('book_name');
            $table->unsignedInteger('qty');
            $table->unsignedInteger('deducted_qty')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cpp_shipment_items');
    }
};