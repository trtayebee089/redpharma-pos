<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddStockDeductionTrackingToSalesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sales', function (Blueprint $table) {
            if (!Schema::hasColumn('sales', 'stock_deducted_at')) {
                $table->timestamp('stock_deducted_at')->nullable();
            }

            if (!Schema::hasColumn('sales', 'stock_deducted_by')) {
                $table->unsignedInteger('stock_deducted_by')->nullable()->after('stock_deducted_at');
            }
        });

        if (
            Schema::hasTable('order_trackings')
            && Schema::hasColumn('order_trackings', 'current_status')
            && Schema::hasColumn('sales', 'sale_type')
        ) {
            DB::table('sales')
                ->join('order_trackings', 'sales.id', '=', 'order_trackings.sale_id')
                ->where('sales.sale_type', 'website')
                ->where('order_trackings.current_status', 'in_transit')
                ->whereNull('sales.stock_deducted_at')
                ->update(['sales.stock_deducted_at' => now()]);
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('sales', function (Blueprint $table) {
            if (Schema::hasColumn('sales', 'stock_deducted_by')) {
                $table->dropColumn('stock_deducted_by');
            }

            if (Schema::hasColumn('sales', 'stock_deducted_at')) {
                $table->dropColumn('stock_deducted_at');
            }
        });
    }
}
