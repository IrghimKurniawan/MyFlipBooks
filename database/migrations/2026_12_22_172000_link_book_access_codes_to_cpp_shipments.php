<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('book_access_codes') && ! Schema::hasColumn('book_access_codes', 'cpp_shipment_id')) {
            Schema::table('book_access_codes', function (Blueprint $table) {
                $table->foreignId('cpp_shipment_id')
                    ->nullable()
                    ->after('label')
                    ->constrained('cpp_shipments')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('cpp_shipments')) {
            Schema::table('cpp_shipments', function (Blueprint $table) {
                if (! Schema::hasColumn('cpp_shipments', 'skip_access_code')) {
                    $table->boolean('skip_access_code')
                        ->default(false)
                        ->after('stock_deducted');
                }

                if (! Schema::hasColumn('cpp_shipments', 'skip_access_code_reason')) {
                    $table->string('skip_access_code_reason', 255)
                        ->nullable()
                        ->after('skip_access_code');
                }

                if (! Schema::hasColumn('cpp_shipments', 'access_code_slip_printed_at')) {
                    $table->timestamp('access_code_slip_printed_at')
                        ->nullable()
                        ->after('skip_access_code_reason');
                }

                if (! Schema::hasColumn('cpp_shipments', 'access_code_packed_at')) {
                    $table->timestamp('access_code_packed_at')
                        ->nullable()
                        ->after('access_code_slip_printed_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('book_access_codes') && Schema::hasColumn('book_access_codes', 'cpp_shipment_id')) {
            Schema::table('book_access_codes', function (Blueprint $table) {
                $table->dropConstrainedForeignId('cpp_shipment_id');
            });
        }

        if (Schema::hasTable('cpp_shipments')) {
            $columns = array_values(array_filter([
                'skip_access_code',
                'skip_access_code_reason',
                'access_code_slip_printed_at',
                'access_code_packed_at',
            ], fn (string $col) => Schema::hasColumn('cpp_shipments', $col)));

            if ($columns !== []) {
                Schema::table('cpp_shipments', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};