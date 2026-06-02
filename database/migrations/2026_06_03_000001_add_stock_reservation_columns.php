<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStockReservationColumns extends Migration
{
    public function up()
    {
        $this->addReservedQty('products');
        $this->addReservedQty('product_warehouse');
        $this->addReservedQty('product_variants');
        $this->addReservedQty('product_batches');

        if (Schema::hasTable('sales')) {
            Schema::table('sales', function (Blueprint $table) {
                if (!Schema::hasColumn('sales', 'stock_reserved_at')) {
                    $table->timestamp('stock_reserved_at')->nullable();
                }

                if (!Schema::hasColumn('sales', 'stock_reserved_by')) {
                    $table->unsignedInteger('stock_reserved_by')->nullable();
                }

                if (!Schema::hasColumn('sales', 'stock_released_at')) {
                    $table->timestamp('stock_released_at')->nullable();
                }

                if (!Schema::hasColumn('sales', 'stock_released_by')) {
                    $table->unsignedInteger('stock_released_by')->nullable();
                }

                if (!Schema::hasColumn('sales', 'stock_deducted_at')) {
                    $table->timestamp('stock_deducted_at')->nullable();
                }

                if (!Schema::hasColumn('sales', 'stock_deducted_by')) {
                    $table->unsignedInteger('stock_deducted_by')->nullable();
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('sales')) {
            Schema::table('sales', function (Blueprint $table) {
                foreach ([
                    'stock_deducted_by',
                    'stock_deducted_at',
                    'stock_released_by',
                    'stock_released_at',
                    'stock_reserved_by',
                    'stock_reserved_at',
                ] as $column) {
                    if (Schema::hasColumn('sales', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        $this->dropReservedQty('product_batches');
        $this->dropReservedQty('product_variants');
        $this->dropReservedQty('product_warehouse');
        $this->dropReservedQty('products');
    }

    private function addReservedQty(string $tableName): void
    {
        if (!Schema::hasTable($tableName) || !Schema::hasColumn($tableName, 'qty') || Schema::hasColumn($tableName, 'reserved_qty')) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) {
            $table->decimal('reserved_qty', 15, 3)->default(0)->after('qty');
        });
    }

    private function dropReservedQty(string $tableName): void
    {
        if (!Schema::hasTable($tableName) || !Schema::hasColumn($tableName, 'reserved_qty')) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) {
            $table->dropColumn('reserved_qty');
        });
    }
}
