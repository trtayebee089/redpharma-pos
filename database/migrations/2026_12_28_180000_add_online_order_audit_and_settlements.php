<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $stockColumns = array_filter([
            'stock_reserved_at', 'stock_released_at', 'stock_deducted_at',
        ], fn (string $column) => !Schema::hasColumn('sales', $column));

        if ($stockColumns) {
            Schema::table('sales', function (Blueprint $table) use ($stockColumns) {
                foreach ($stockColumns as $column) {
                    $table->timestamp($column)->nullable();
                }
            });
        }

        Schema::table('sales', function (Blueprint $table) {
            $table->boolean('stock_dispatch_pending')->nullable();
        });

        Schema::create('online_order_cod_receipts', function (Blueprint $table) {
            $table->unsignedBigInteger('sale_id')->primary();
            $table->decimal('amount', 12, 2);
            $table->unsignedBigInteger('recorded_by');
            $table->timestamp('collected_at');
        });

        Schema::create('online_order_payouts', function (Blueprint $table) {
            $table->id();
            $table->string('payout_reference', 100)->unique();
            $table->string('bank_reference', 100)->unique();
            $table->date('paid_on')->index();
            $table->decimal('received_amount', 12, 2);
            $table->unsignedBigInteger('account_id')->nullable()->index();
            $table->unsignedBigInteger('recorded_by');
            $table->timestamp('created_at');
        });

        Schema::create('online_order_payout_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payout_id')->constrained('online_order_payouts');
            $table->unsignedBigInteger('sale_id')->unique();
            $table->string('consignment_id', 100)->unique();
            $table->decimal('gross_cod', 12, 2);
            $table->decimal('fees', 12, 2);
            $table->decimal('adjustments', 12, 2);
            $table->boolean('cod_already_recorded')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_order_payout_lines');
        Schema::dropIfExists('online_order_payouts');
        Schema::dropIfExists('online_order_cod_receipts');

        Schema::table('sales', fn (Blueprint $table) => $table->dropColumn('stock_dispatch_pending'));

        // Preserve stock markers, which are also used by the deployed order workflow.
    }
};
