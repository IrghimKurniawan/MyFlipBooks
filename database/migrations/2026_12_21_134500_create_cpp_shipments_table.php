<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cpp_shipments')) {
            return;
        }

        Schema::create('cpp_shipments', function (Blueprint $table) {
            $table->id();

            $table->string('shipment_code', 40)->unique();
            $table->foreignId('student_id')
                ->constrained('users')
                ->restrictOnDelete();

            // pending | packing | shipping | delivered
            $table->string('status', 20)->default('pending')->index();
            $table->boolean('stock_deducted')->default(false);

            $table->string('courier', 100)->nullable();
            $table->string('tracking_number', 100)->nullable()->index();
            $table->string('recipient_phone', 40)->nullable();
            $table->text('shipping_address')->nullable();

            $table->date('shipped_at')->nullable();
            $table->date('delivered_at')->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cpp_shipments');
    }
};
