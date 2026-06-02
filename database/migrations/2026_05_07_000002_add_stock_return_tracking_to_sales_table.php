<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStockReturnTrackingToSalesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sales', function (Blueprint $table) {
            if (!Schema::hasColumn('sales', 'stock_returned_at')) {
                $table->timestamp('stock_returned_at')->nullable()->after('stock_deducted_by');
            }

            if (!Schema::hasColumn('sales', 'stock_returned_by')) {
                $table->unsignedInteger('stock_returned_by')->nullable()->after('stock_returned_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('sales', function (Blueprint $table) {
            if (Schema::hasColumn('sales', 'stock_returned_by')) {
                $table->dropColumn('stock_returned_by');
            }

            if (Schema::hasColumn('sales', 'stock_returned_at')) {
                $table->dropColumn('stock_returned_at');
            }
        });
    }
}
