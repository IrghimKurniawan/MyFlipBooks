<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cpp_book_stocks', function (Blueprint $table) {
            $table->id();

            $table->string('code', 100)->unique();
            $table->string('book_name');
            $table->unsignedInteger('minimum_stock')->default(0);
            $table->string('type')->nullable();

            $table->unsignedInteger('opening_stock')->default(0);
            $table->unsignedInteger('stock_in')->default(0);
            $table->unsignedInteger('stock_out')->default(0);

            $table->bigInteger('ending_stock')->storedAs(
                'CAST(opening_stock AS SIGNED) + stock_in - stock_out'
            );

            $table->decimal('selling_price', 15, 2)->default(0);

            $table->decimal('total_selling_price', 25, 2)
                ->storedAs('ending_stock * selling_price');

            $table->string('vendor')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cpp_book_stocks');
    }
};