<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductVariant;
use App\Models\Product_Sale;
use App\Models\Product_Warehouse;
use App\Models\Sale;
use App\Models\Unit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OnlineOrderFlow
{
    public static function allowedStatuses(string $current): array
    {
        return array_merge([$current], match ($current) {
            'pending' => ['assigned', 'processing', 'in_transit', 'returned', 'cancelled'],
            'assigned' => ['processing', 'in_transit', 'returned', 'cancelled'],
            'processing' => ['assigned', 'in_transit', 'returned', 'cancelled'],
            'in_transit' => ['delivered', 'returned'],
            'delivered' => ['returned'],
            default => [],
        });
    }

    public function transition(int $saleId, string $target, ?float $confirmedCod, int $actor, ?string $stockHandling = null): void
    {
        DB::transaction(function () use ($saleId, $target, $confirmedCod, $actor, $stockHandling) {
            $sale = Sale::websiteOrders()->lockForUpdate()->findOrFail($saleId);
            $tracking = $sale->tracking()->lockForUpdate()->firstOrFail();
            $previous = $tracking->current_status ?? 'pending';
            $note = 'Order status changed to ' . str_replace('_', ' ', $target);

            if ($target !== $previous) {
                if (!in_array($target, self::allowedStatuses($previous), true)) {
                    throw ValidationException::withMessages(['status' => 'This order cannot move to the selected status.']);
                }

                if ($target === 'in_transit' && !$sale->stock_deducted_at) {
                    if ($sale->needsDispatchStockReview() && !in_array($stockHandling, ['deduct', 'already_deducted'], true)) {
                        throw ValidationException::withMessages(['stock_handling' => 'Verify whether stock was deducted for this older order before dispatch.']);
                    }
                    if (!$sale->needsDispatchStockReview() || $stockHandling === 'deduct') {
                        $this->commitStock($sale, true);
                    } else {
                        $note .= '. Operator confirmed stock was already deducted.';
                    }
                    $sale->stock_dispatch_pending = false;
                    $sale->stock_deducted_at = now();
                    if (array_key_exists('stock_deducted_by', $sale->getAttributes())) {
                        $sale->stock_deducted_by = $actor;
                    }
                }
                if ($target === 'cancelled' && $sale->stock_deducted_at) {
                    throw ValidationException::withMessages(['status' => 'Stock was already deducted for this order. Use the return workflow.']);
                }
                if (in_array($target, ['returned', 'cancelled'], true)) {
                    if ($sale->stock_reserved_at && !$sale->stock_deducted_at && !$sale->stock_released_at) {
                        $this->commitStock($sale, false);
                    }
                    if ($target === 'returned') {
                        $sale->sale_status = 4;
                    } else {
                        $sale->stock_dispatch_pending = false;
                    }
                }
                if ($target === 'delivered') {
                    $sale->sale_status = 1;
                    $this->syncPaymentFields($sale);
                }

                if ($sale->isDirty('stock_released_at') && array_key_exists('stock_released_by', $sale->getAttributes())) {
                    $sale->stock_released_by = $actor;
                }
                if ($sale->isDirty()) {
                    $sale->save();
                }
                $tracking->update(['current_status' => $target]);
                $tracking->histories()->create([
                    'status' => $target,
                    'note' => $note,
                    'created_at' => now(),
                ]);
            }

            if ($confirmedCod !== null) {
                if ($target !== 'delivered') {
                    throw ValidationException::withMessages(['cod_amount' => 'Confirm COD only for a delivered order.']);
                }
                $this->recordCollection($sale, $confirmedCod, $actor);
            }
        }, 3);
    }

    /** The caller must hold the sale row lock. */
    public function recordCollection(Sale $sale, float $amount, int $actor): void
    {
        $amount = round($amount, 2);
        $receipt = $sale->courierReceipt()->first();
        if ($receipt) {
            if ((float) $receipt->amount !== $amount) {
                throw ValidationException::withMessages(['cod_amount' => 'This order already has a different confirmed COD amount.']);
            }
            return;
        }

        $remaining = round((float) $sale->grand_total - (float) $sale->payments()->sum('amount'), 2);
        if ($amount <= 0 || $amount > $remaining) {
            throw ValidationException::withMessages(['cod_amount' => 'The COD amount must be positive and cannot exceed the unpaid order balance.']);
        }

        $sale->courierReceipt()->create([
            'amount' => $amount,
            'recorded_by' => $actor,
            'collected_at' => now(),
        ]);
        $this->syncPaymentFields($sale);
        $sale->save();
    }

    private function syncPaymentFields(Sale $sale): void
    {
        $sale->unsetRelation('courierReceipt');
        $sale->paid_amount = $sale->onlineCollectedAmount();
        $sale->payment_status = match ($sale->onlinePaymentLabel()) {
            'Paid' => 4,
            'Partial' => 3,
            default => 2,
        };
    }

    private function commitStock(Sale $sale, bool $deduct): void
    {
        $items = Product_Sale::where('sale_id', $sale->id)->orderBy('product_id')->orderBy('id')->get();
        $movements = [];
        foreach ($items as $item) {
            $product = Product::lockForUpdate()->findOrFail($item->product_id);
            foreach ($this->stockMovements($sale, $item, $product) as [$stock, $quantity]) {
                if (!$stock || $quantity <= 0) {
                    throw ValidationException::withMessages(['status' => 'An order item has missing or invalid stock data.']);
                }
                $key = $stock->getTable().':'.$stock->getKey();
                $movements[$key] ??= [$stock, 0];
                $movements[$key][1] += $quantity;
            }
        }
        if (!$movements) {
            throw ValidationException::withMessages(['status' => 'The online order has no stock lines to process.']);
        }

        $release = $sale->stock_reserved_at && !$sale->stock_released_at;
        foreach ($movements as [$stock, $quantity]) {
            if ($deduct && (float) $stock->qty < $quantity) {
                throw ValidationException::withMessages(['status' => 'Insufficient stock to dispatch this online order.']);
            }
            if ($deduct) {
                $stock->qty -= $quantity;
            }
            if ($release && array_key_exists('reserved_qty', $stock->getAttributes())) {
                $stock->reserved_qty = max(0, (float) $stock->reserved_qty - $quantity);
            }
            $stock->save();
        }

        if ($release) {
            $sale->stock_released_at = now();
        }
    }

    private function stockMovements(Sale $sale, Product_Sale $item, Product $product): array
    {
        if ($product->type === 'combo' && !in_array('manufacturing', explode(',', (string) config('addons')), true)) {
            $movements = [];
            $children = array_filter(explode(',', (string) $product->product_list));
            $variants = explode(',', (string) $product->variant_list);
            $quantities = explode(',', (string) $product->qty_list);
            foreach ($children as $index => $childId) {
                $child = Product::lockForUpdate()->findOrFail($childId);
                $quantity = (float) $item->qty * (float) ($quantities[$index] ?? 1);
                $movements = array_merge($movements, $this->stockRows($sale, $child, $quantity, $variants[$index] ?? null, null));
            }
            return $movements;
        }

        $quantity = (float) $item->qty;
        if ($item->sale_unit_id && ($unit = Unit::find($item->sale_unit_id))) {
            $factor = (float) $unit->operation_value;
            if ($factor <= 0) {
                throw ValidationException::withMessages(['status' => 'An order item has an invalid sale unit.']);
            }
            $quantity = $unit->operator === '*' ? $quantity * $factor : $quantity / $factor;
        }

        return $this->stockRows($sale, $product, $quantity, $item->variant_id, $item->product_batch_id);
    }

    private function stockRows(Sale $sale, Product $product, float $quantity, $variantId, $batchId): array
    {
        $warehouse = Product_Warehouse::where('product_id', $product->id)
            ->where('warehouse_id', $sale->warehouse_id);
        if ($sale->stock_reserved_at) {
            // Use the same precedence as the storefront when it reserved this order.
            if ($variantId) {
                $warehouse->where('variant_id', $variantId);
            } elseif ($batchId) {
                $warehouse->where('product_batch_id', $batchId);
            }
        } else {
            $warehouse->where('variant_id', $variantId ?: null)
                ->where('product_batch_id', $batchId ?: null)->orderBy('id');
        }

        $warehouse = $warehouse->lockForUpdate()->first();
        $rows = [[$product, $quantity], [$warehouse, $quantity]];
        if ($variantId) {
            $rows[] = [ProductVariant::findExactProduct($product->id, $variantId)->lockForUpdate()->first(), $quantity];
        }
        if ($batchId) {
            $rows[] = [ProductBatch::where('product_id', $product->id)->lockForUpdate()->find($batchId), $quantity];
        }

        return $rows;
    }
}
