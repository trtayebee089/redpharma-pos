<?php

namespace App\Http\Controllers;

use Form;
use Exception;
use Stripe\Stripe;
use App\Models\Tax;
use App\Models\Sale;
use App\Models\Unit;
use App\Models\User;
use App\Models\Brand;
use App\Models\Rider;
use App\Models\Table;
use App\Models\Biller;
use App\Models\Coupon;
use App\Models\Account;
use App\Models\Courier;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Returns;
use App\Models\Variant;
use App\Mail\LogMessage;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\GiftCard;
use App\Models\Purchase;
use App\Mail\SaleDetails;
use App\Models\Warehouse;
use App\Models\PosSetting;
use App\Models\CustomField;
use App\Models\MailSetting;
use App\Models\SmsTemplate;
use App\Mail\PaymentDetails;
use App\Models\CashRegister;
use App\Models\Product_Sale;
use App\Models\ProductBatch;
use App\Services\SmsService;
use GeniusTS\HijriDate\Date;
use Illuminate\Http\Request;
use Salla\ZATCA\Tags\Seller;
use App\Models\CustomerGroup;
use App\Models\OrderTracking;
use App\Models\OrderTrackingHistory;
use App\Models\RewardPointUsage;
use App\Models\ProductReturn;
use App\ViewModels\ISmsModel;
use App\Models\GeneralSetting;
use App\Models\ProductVariant;
use App\Models\ExternalService;
use App\Models\ProductPurchase;
use App\SMSProviders\TonkraSms;
use Salla\ZATCA\GenerateQrCode;
use Salla\ZATCA\Tags\TaxNumber;
use NumberToWords\NumberToWords;
use App\Models\PaymentWithCheque;
use App\Models\PaymentWithPaypal;
use App\Models\Product_Warehouse;
use Salla\ZATCA\Tags\InvoiceDate;
use App\Models\RewardPointSetting;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use App\Models\PaymentWithGiftCard;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Models\PaymentWithCreditCard;
use Illuminate\Support\Facades\Cache;
use Salla\ZATCA\Tags\InvoiceTaxAmount;
use Illuminate\Support\Facades\Redirect;
use Salla\ZATCA\Tags\InvoiceTotalAmount;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Srmklive\PayPal\Services\ExpressCheckout;
use Srmklive\PayPal\Services\AdaptivePayments;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\MockObject\Stub\ReturnSelf;

class OnlineOrderController extends Controller
{
    use \App\Traits\TenantInfo;
    use \App\Traits\MailInfo;

    private $_smsModel;

    public function __construct(ISmsModel $smsModel)
    {
        $this->_smsModel = $smsModel;
    }

    public function index(Request $request)
    {
        $role = Role::find(Auth::user()->role_id);

        if (!$role->hasPermissionTo('sales-index') && !$role->hasPermissionTo('online-orders')) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }

        $permissions     = Role::findByName($role->name)->permissions;
        $all_permission  = $permissions->pluck('name')->toArray();
        if (empty($all_permission)) {
            $all_permission[] = 'dummy text';
        }

        $warehouse_id    = $request->input('warehouse_id', 0);
        $tracking_status = $request->input('tracking_status', 0);
        $sale_status     = $request->input('sale_status', 0);
        $payment_status  = $request->input('payment_status', 0);
        $sale_type       = $request->input('sale_type', 0);
        $payment_method  = $request->input('payment_method', 0);

        if ($request->filled('starting_date')) {
            $starting_date = $request->input('starting_date');
            $ending_date   = $request->input('ending_date');
        } else {
            $starting_date = now()->subYear()->toDateString();
            $ending_date   = now()->toDateString();
        }

        $lims_gift_card_list           = GiftCard::where('is_active', true)->get();
        $lims_pos_setting_data         = PosSetting::latest()->first();
        $lims_reward_point_setting_data = RewardPointSetting::latest()->first();
        $lims_warehouse_list           = Warehouse::where('is_active', true)->get();
        $lims_account_list             = Account::where('is_active', true)->get();
        $lims_courier_list             = Courier::where('is_active', true)->get();

        $options = $lims_pos_setting_data
            ? explode(',', $lims_pos_setting_data->payment_options)
            : [];

        $numberOfInvoice = Sale::count();

        $custom_fields = CustomField::where([
            ['belongs_to', 'sale'],
            ['is_table', true]
        ])->pluck('name');

        $field_name = $custom_fields
            ->map(fn($fieldName) => str_replace(' ', '_', strtolower($fieldName)))
            ->toArray();

        $smsTemplates = SmsTemplate::all();

        return view('backend.online-sale.index', compact(
            'starting_date',
            'ending_date',
            'warehouse_id',
            'tracking_status',
            'sale_status',
            'payment_status',
            'sale_type',
            'payment_method',
            'lims_gift_card_list',
            'lims_pos_setting_data',
            'lims_reward_point_setting_data',
            'lims_account_list',
            'lims_warehouse_list',
            'all_permission',
            'options',
            'numberOfInvoice',
            'custom_fields',
            'field_name',
            'lims_courier_list',
            'smsTemplates'
        ));
    }

    public function saleData(Request $request)
    {
        $columns = [
            1 => 'sales.created_at',
            2 => 'sales.reference_no',
            3 => 'riders.full_name',
            6 => 'sales.grand_total',
            7 => 'sales.paid_amount',
        ];

        $startDate = $request->input('starting_date');
        $endDate = $request->input('ending_date');
        $search = $request->input('search.value');
        $start = $request->input('start');
        $limit = $request->input('length') != -1 ? $request->input('length') : null;
        $order = $columns[$request->input('order.0.column')] ?? 'sales.created_at';
        $dir = $request->input('order.0.dir');

        $customFields = CustomField::where([['belongs_to', 'sale'], ['is_table', true]])->pluck('name');
        $fieldNames = $customFields->map(fn($name) => str_replace(' ', '_', strtolower($name)))->toArray();

        $baseQuery = Sale::leftJoin('order_trackings', 'sales.id', '=', 'order_trackings.sale_id')
            ->leftJoin('riders', 'order_trackings.assigned_rider_id', '=', 'riders.id')
            ->with(['biller', 'customer', 'warehouse', 'user', 'payments', 'productSales'])
            ->select('sales.*', 'riders.full_name as rider_name')
            ->where('sales.sale_type', 'website')
            ->whereBetween('sales.created_at', [
                $startDate . ' 00:00:00',
                $endDate . ' 23:59:59'
            ]);

        $this->applySaleFilters($baseQuery, $request);

        $totalData = $baseQuery->count();
        $totalFiltered = $totalData;

        if (empty($search)) {
            $q = clone $baseQuery;
        } else {
            $q = Sale::join('customers', 'sales.customer_id', '=', 'customers.id')
                ->join('billers', 'sales.biller_id', '=', 'billers.id')
                ->join('product_sales', 'sales.id', '=', 'product_sales.sale_id')
                ->leftJoin('order_trackings', 'sales.id', '=', 'order_trackings.sale_id')
                ->leftJoin('riders', 'order_trackings.assigned_rider_id', '=', 'riders.id')
                ->select('sales.*', 'riders.full_name as rider_name')
                ->with(['biller', 'customer', 'warehouse', 'user', 'payments', 'productSales'])
                ->where(function ($sub) use ($search, $fieldNames) {
                    $parsedDate = date('Y-m-d', strtotime(str_replace('/', '-', $search)));
                    $sub->whereDate('sales.created_at', $parsedDate)
                        ->orWhere('sales.reference_no', 'LIKE', "%{$search}%")
                        ->orWhere('customers.name', 'LIKE', "%{$search}%")
                        ->orWhere('customers.phone_number', 'LIKE', "%{$search}%")
                        ->orWhere('billers.name', 'LIKE', "%{$search}%")
                        ->orWhere('riders.full_name', 'LIKE', "%{$search}%")
                        ->orWhere('product_sales.imei_number', 'LIKE', "%{$search}%");
                    foreach ($fieldNames as $field) {
                        $sub->orWhere("sales.$field", 'LIKE', "%{$search}%");
                    }
                });

            $this->applySaleFilters($q, $request);

            $q->groupBy('sales.id');
            $totalFiltered = $q->count();
        }

        $sales = $q->offset($start)->when($limit, fn($query) => $query->limit($limit))->orderBy($order, $dir)->get();

        $data = [];
        foreach ($sales as $key => $sale) {
            $nestedData = $this->formatSaleData($sale, $key, $fieldNames, $request);
            $data[] = $nestedData;
        }

        return response()->json([
            'draw' => intval($request->input('draw')),
            'recordsTotal' => intval($totalData),
            'recordsFiltered' => intval($totalFiltered),
            'data' => $data,
        ]);
    }

    public function assignRider(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_id' => 'required|exists:sales,id',
                'rider_id' => 'required|exists:riders,id',
            ]);

            if ($validator->fails()) {
                return redirect()->back()->with([
                    'success' => false,
                    'message' => 'Invalid input data. Rider not assigned.',
                ]);
            }

            $order = Sale::find($request->order_id);
            if (!$order) {
                return redirect()->back()->with([
                    'success' => false,
                    'message' => 'Order not found.',
                ]);
            }

            $tracking = OrderTracking::where('sale_id', $order->id)->first();
            if (!$tracking) {
                return redirect()->back()->with([
                    'success' => false,
                    'message' => 'Tracking record not found.',
                ]);
            }

            $rider = Rider::find($request->rider_id);
            if (!$rider) {
                return redirect()->back()->with([
                    'success' => false,
                    'message' => 'Rider not found.',
                ]);
            }

            DB::beginTransaction();

            // Assign the rider
            $tracking->update([
                'assigned_rider_id' => $rider->id,
                'current_status' => 'assigned',
            ]);

            // Add tracking history
            $tracking->histories()->create([
                'tracking_id' => $tracking->id,
                'status' => 'assigned',
                'note' => 'Rider has been assigned',
                'created_at' => now(),
            ]);

            // Update rider status
            $rider->update(['status' => 'assigned']);

            DB::commit();

            return redirect()->back()->with([
                'success' => true,
                'message' => 'Rider assigned successfully.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Rider assignment failed: ' . $e->getMessage());

            return redirect()->back()->with([
                'success' => false,
                'message' => 'An error occurred while assigning the rider.',
            ]);
        }
    }

    public function updateStatus(Request $request)
    {
        try {
            $request->validate([
                'order_id' => 'required|exists:sales,id',
                'status'   => 'required|string|in:pending,processing,assigned,in_transit,delivered,returned',
            ]);

            DB::beginTransaction();

            $tracking = OrderTracking::where('sale_id', $request->order_id)->lockForUpdate()->first();

            if (!$tracking) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Tracking record not found.',
                ]);
            }

            $sale = Sale::whereKey($request->order_id)->lockForUpdate()->first();
            if (!$sale) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found.',
                ]);
            }

            $oldStatus = $tracking->current_status;
            $targetStatus = $request->status;
            $shouldDeductStock = $targetStatus === 'in_transit'
                && $oldStatus !== 'in_transit'
                && empty($sale->stock_deducted_at);
            $shouldReleaseReservation = $targetStatus === 'returned'
                && !empty($sale->stock_reserved_at)
                && empty($sale->stock_deducted_at)
                && empty($sale->stock_released_at);

            if ($sale) {
                if ($shouldDeductStock) {
                    Log::info('Online order stock deduction started for in_transit status.', [
                        'sale_id' => $sale->id,
                        'old_status' => $oldStatus,
                        'target_status' => $targetStatus,
                        'stock_reserved_at' => $sale->stock_reserved_at,
                    ]);

                    if (empty($sale->stock_reserved_at)) {
                        Log::warning('Online order moved to in_transit without reservation marker; treating as legacy order.', [
                            'sale_id' => $sale->id,
                        ]);
                    }

                    $stockError = $this->validateOnlineOrderStock($sale);
                    if ($stockError) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => $stockError,
                        ]);
                    }

                    // Online order inventory is committed only when admin sends it in transit.
                    $this->deductOnlineOrderStock($sale);
                    $sale->stock_deducted_at = now();
                    $sale->stock_deducted_by = Auth::id();
                    if (!empty($sale->stock_reserved_at) && empty($sale->stock_released_at)) {
                        $sale->stock_released_at = now();
                        $sale->stock_released_by = Auth::id();
                    }
                    $sale->save();

                    Log::info('Online order stock deduction completed for in_transit status.', [
                        'sale_id' => $sale->id,
                        'stock_deducted_at' => $sale->stock_deducted_at,
                        'stock_released_at' => $sale->stock_released_at,
                    ]);
                } elseif ($targetStatus === 'in_transit' && !empty($sale->stock_deducted_at)) {
                    Log::info('Online order stock deduction skipped because it was already deducted.', [
                        'sale_id' => $sale->id,
                        'stock_deducted_at' => $sale->stock_deducted_at,
                    ]);
                } elseif (strtolower(trim($request->status)) === 'delivered') {
                    $totalAmountOrder = ceil($sale->total_price + $sale->shipping_cost + $sale->total_tax - $sale->order_discount);
                    $sale->sale_status = 1; // Completed
                    $sale->payment_status = 4; // Paid  
                    $sale->grand_total = $totalAmountOrder;
                    $sale->paid_amount = $totalAmountOrder;
                    $sale->save();
                } elseif (strtolower(trim($request->status)) === 'returned') {
                    if ($shouldReleaseReservation) {
                        $this->releaseOnlineOrderReservation($sale);
                        $sale->stock_released_at = now();
                        $sale->stock_released_by = Auth::id();
                        Log::info('Online order reservation released without physical stock deduction.', [
                            'sale_id' => $sale->id,
                            'target_status' => $targetStatus,
                        ]);
                    } elseif (!empty($sale->stock_deducted_at) && empty($sale->stock_returned_at)) {
                        Log::info('Online order returned after stock deduction; physical stock restore requires separate return flow review.', [
                            'sale_id' => $sale->id,
                            'stock_deducted_at' => $sale->stock_deducted_at,
                        ]);
                    }

                    $sale->sale_status = 4;
                    $sale->save();
                }
            }

            // Update tracking main status after stock validation/deduction succeeds.
            $tracking->current_status = $targetStatus;
            $tracking->save();

            // Create new history entry
            $tracking->histories()->create([
                'tracking_id' => $tracking->id,
                'status' => $targetStatus,
                'note' => 'Order status changed to ' . ucfirst($targetStatus),
                'created_at' => now(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Order status updated successfully.',
            ]);
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            Log::error('Order status update failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'An error occurred while updating the order status.',
            ]);
        }
    }

    private function validateOnlineOrderStock(Sale $sale): ?string
    {
        $productSales = Product_Sale::where('sale_id', $sale->id)->get();

        foreach ($productSales as $productSale) {
            $product = Product::whereKey($productSale->product_id)->lockForUpdate()->first();
            if (!$product) {
                return 'One of the ordered products no longer exists. Stock was not deducted.';
            }

            foreach ($this->onlineOrderStockMovements($sale, $productSale, $product) as $movement) {
                if (!$movement['model']) {
                    return $movement['label'] . ' stock record was not found. Stock was not deducted.';
                }

                if ((float) $movement['model']->qty < (float) $movement['qty']) {
                    return $movement['label'] . ' does not have enough stock. Available: ' . (float) $movement['model']->qty . ', required: ' . (float) $movement['qty'] . '.';
                }
            }
        }

        return null;
    }

    private function deductOnlineOrderStock(Sale $sale): void
    {
        $productSales = Product_Sale::where('sale_id', $sale->id)->get();
        $releaseReservation = !empty($sale->stock_reserved_at) && empty($sale->stock_released_at);

        foreach ($productSales as $productSale) {
            $product = Product::whereKey($productSale->product_id)->lockForUpdate()->first();
            if (!$product) {
                continue;
            }

            foreach ($this->onlineOrderStockMovements($sale, $productSale, $product) as $movement) {
                $movement['model']->qty -= $movement['qty'];
                if ($releaseReservation) {
                    $movement['model']->reserved_qty = max(0, (float) $movement['model']->reserved_qty - (float) $movement['qty']);
                }
                $movement['model']->save();
            }
        }
    }

    private function releaseOnlineOrderReservation(Sale $sale): void
    {
        $productSales = Product_Sale::where('sale_id', $sale->id)->get();

        foreach ($productSales as $productSale) {
            $product = Product::whereKey($productSale->product_id)->lockForUpdate()->first();
            if (!$product) {
                continue;
            }

            foreach ($this->onlineOrderStockMovements($sale, $productSale, $product) as $movement) {
                if (!$movement['model']) {
                    continue;
                }

                $reservedBefore = (float) $movement['model']->reserved_qty;
                $reservedAfter = max(0, $reservedBefore - (float) $movement['qty']);

                if ($reservedBefore < (float) $movement['qty']) {
                    Log::warning('Online order reservation release found lower reserved_qty than expected.', [
                        'sale_id' => $sale->id,
                        'label' => $movement['label'],
                        'reserved_before' => $reservedBefore,
                        'release_qty' => (float) $movement['qty'],
                    ]);
                }

                $movement['model']->reserved_qty = $reservedAfter;
                $movement['model']->save();
            }
        }
    }

    private function returnOnlineOrderStock(Sale $sale): void
    {
        $productSales = Product_Sale::where('sale_id', $sale->id)->get();

        foreach ($productSales as $productSale) {
            $product = Product::whereKey($productSale->product_id)->lockForUpdate()->first();
            if (!$product) {
                continue;
            }

            foreach ($this->onlineOrderStockMovements($sale, $productSale, $product) as $movement) {
                if ($movement['model']) {
                    $movement['model']->qty += $movement['qty'];
                    $movement['model']->save();
                }
            }
        }
    }

    private function onlineOrderStockMovements(Sale $sale, Product_Sale $productSale, Product $product): array
    {
        if ($product->type == 'combo' && !in_array('manufacturing', explode(',', config('addons')))) {
            return $this->onlineOrderComboStockMovements($sale, $productSale, $product);
        }

        $qty = $this->productSaleBaseQty($productSale);
        $warehouseStock = $this->productWarehouseForSaleItem($sale, $productSale)->lockForUpdate()->first();
        $movements = [
            ['model' => $product, 'qty' => $qty, 'label' => $product->name],
            ['model' => $warehouseStock, 'qty' => $qty, 'label' => $product->name . ' warehouse'],
        ];

        if ($productSale->variant_id) {
            $movements[] = [
                'model' => ProductVariant::FindExactProduct($product->id, $productSale->variant_id)->lockForUpdate()->first(),
                'qty' => $qty,
                'label' => $product->name . ' variant',
            ];
        }

        if ($productSale->product_batch_id) {
            $movements[] = [
                'model' => ProductBatch::whereKey($productSale->product_batch_id)->lockForUpdate()->first(),
                'qty' => $qty,
                'label' => $product->name . ' batch',
            ];
        }

        return $movements;
    }

    private function onlineOrderComboStockMovements(Sale $sale, Product_Sale $productSale, Product $combo): array
    {
        $movements = [];
        $productList = array_filter(explode(',', $combo->product_list));
        $variantList = $combo->variant_list ? explode(',', $combo->variant_list) : [];
        $qtyList = explode(',', $combo->qty_list);

        foreach ($productList as $index => $childId) {
            $child = Product::whereKey($childId)->lockForUpdate()->first();
            $requiredQty = (float) $productSale->qty * (float) ($qtyList[$index] ?? 1);
            $variantId = $variantList[$index] ?? null;

            $warehouseQuery = Product_Warehouse::where([
                ['product_id', $childId],
                ['warehouse_id', $sale->warehouse_id],
            ]);

            if ($variantId) {
                $warehouseQuery->where('variant_id', $variantId);
            }

            $movements[] = [
                'model' => $child,
                'qty' => $requiredQty,
                'label' => ($child->name ?? 'Combo child product'),
            ];
            $movements[] = [
                'model' => $warehouseQuery->lockForUpdate()->first(),
                'qty' => $requiredQty,
                'label' => ($child->name ?? 'Combo child product') . ' warehouse',
            ];

            if ($variantId) {
                $movements[] = [
                    'model' => ProductVariant::FindExactProduct($childId, $variantId)->lockForUpdate()->first(),
                    'qty' => $requiredQty,
                    'label' => ($child->name ?? 'Combo child product') . ' variant',
                ];
            }
        }

        return $movements;
    }

    private function productSaleBaseQty(Product_Sale $productSale): float
    {
        $qty = (float) $productSale->qty;
        if ($productSale->sale_unit_id) {
            $saleUnit = Unit::find($productSale->sale_unit_id);
            if ($saleUnit) {
                $qty = $saleUnit->operator == '*'
                    ? $qty * (float) $saleUnit->operation_value
                    : $qty / (float) $saleUnit->operation_value;
            }
        }

        return $qty;
    }

    private function productWarehouseForSaleItem(Sale $sale, Product_Sale $productSale)
    {
        if ($productSale->variant_id) {
            return Product_Warehouse::FindProductWithVariant($productSale->product_id, $productSale->variant_id, $sale->warehouse_id);
        }

        if ($productSale->product_batch_id) {
            return Product_Warehouse::where([
                ['product_id', $productSale->product_id],
                ['product_batch_id', $productSale->product_batch_id],
                ['warehouse_id', $sale->warehouse_id],
            ]);
        }

        return Product_Warehouse::FindProductWithoutVariant($productSale->product_id, $sale->warehouse_id);
    }


    private function applySaleFilters($query, Request $request)
    {
        $warehouse_id = $request->input('warehouse_id');
        $sale_status = $request->input('sale_status');
        $tracking_status = $request->input('tracking_status');
        $payment_status = $request->input('payment_status');
        $sale_type = $request->input('sale_type');
        $payment_method = $request->input('payment_method');

        if (Auth::user()->role_id > 2) {
            if (config('staff_access') === 'own') {
                $query->where('sales.user_id', Auth::id());
            } elseif (config('staff_access') === 'warehouse') {
                $query->where('sales.warehouse_id', Auth::user()->warehouse_id);
            }
        }

        if ($warehouse_id) {
            $query->where('sales.warehouse_id', $warehouse_id);
        }
        if ($sale_status) {
            $query->where('sales.sale_status', $sale_status);
        }
        if ($tracking_status) {
            $query->where('order_trackings.current_status', $tracking_status);
        }
        if ($payment_status) {
            $query->where('sales.payment_status', $payment_status);
        }
        if ($sale_type) {
            $query->where('sales.sale_type', $sale_type);
        }

        if ($payment_method) {
            $query->join('payments', 'sales.id', '=', 'payments.sale_id')->where('payments.paying_method', $payment_method)->select('sales.*');
        }
    }

    private function formatSaleData($sale, $key, $fieldNames, $request)
    {
        $display_total = $sale->grand_total > 0
            ? $sale->grand_total
            : ceil($sale->total_price + $sale->shipping_cost + $sale->total_tax - $sale->order_discount);

        $returnedQty = Product_Sale::where('sale_id', $sale->id)->sum('return_qty');
        $isPartiallyReturned = $returnedQty > 0 && (int) $sale->sale_status !== 4;
        $trackingStatus = (int) $sale->sale_status === 4 ? 'returned' : ($sale->tracking->current_status ?? null);
        $paid_amount = $sale->paid_amount;

        if (strtolower($trackingStatus) === 'delivered') {
            $paid_amount = $display_total;
        }

        $nestedData['key']            = $sale->id;
        $nestedData['date']          = date(config('date_format'), strtotime($sale->created_at));
        $nestedData['reference_no']  = strtoupper($sale->reference_no);
        $nestedData['rider']         = $sale->rider_name ?? '';
        $nestedData['biller']        = $sale->biller->name ?? '';
        $nestedData['customer']      = $sale->customer->name ?? '';
        $nestedData['warehouse']     = $sale->warehouse->name ?? '';
        $nestedData['user']          = $sale->user->name ?? '';
        $nestedData['total_qty']     = $sale->total_qty;
        $nestedData['grand_total']   = round($display_total, 2);
        $nestedData['paid_amount']   = round($paid_amount, 2);
        $nestedData['due']           = round($display_total - $paid_amount, 2);

        if ($trackingStatus) {
            $badgeColor = match ($trackingStatus) {
                'pending' => 'warning',
                'processing' => 'info',
                'in_transit' => 'primary',
                'delivered' => 'success',
                'returned' => 'danger',
                default => 'secondary'
            };
            $statusText = ucfirst(str_replace('_', ' ', $trackingStatus));
            if ($trackingStatus == 'delivered') {
                $statusText = 'Delivered - Paid';
            } elseif ($trackingStatus == 'returned') {
                $statusText = 'Returned';
            }
            $nestedData['status'] = '<span class="badge bg-' . $badgeColor . ' text-white">' . $statusText . '</span>';
            if ($isPartiallyReturned) {
                $nestedData['status'] .= '<br><span class="badge bg-warning text-white">Partial Return</span>';
            }
        } else {
            $nestedData['status'] = $sale->sale_status == 1 ? '<span class="badge bg-success text-white">Completed</span>' : '<span class="badge bg-warning text-white">Pending</span>';
        }
        $nestedData['payment_status'] = $sale->payment_status || $sale->sale_status == 1 ? '<span class="badge bg-success text-white">Paid</span>' : '<span class="badge bg-danger text-white">Due</span>';

        $nestedData['payment_method'] = $sale->payments->map(function ($payment) {
            return $payment->paying_method . '(' . $payment->amount . ')';
        })->implode(', ');

        $nestedData['products'] = $sale->productSales
            ->filter(function ($product) {
                return (float) ($product->pivot->qty ?? 0) > 0;
            })
            ->map(function ($product) {
                $qty = (int) $product->pivot->qty;
                $unit = $qty === 1 ? 'pc' : 'pcs';

                return '<div class="online-sale-product-line">' . e($product->name) . ' - ' . $qty . $unit . '</div>';
            })
            ->implode('');

        $nestedData['sale'] = [
            0 => date(config('date_format'), strtotime($sale->created_at)),
            1 => $sale->reference_no,
            2 => $sale->sale_status,
            3 => $sale->biller->name ?? '',
            4 => $sale->biller->company_name ?? '',
            5 => $sale->biller->email ?? '',
            6 => $sale->biller->phone_number ?? '',
            7 => $sale->biller->address ?? '',
            8 => $sale->biller->city ?? '',
            9 => $sale->customer->name ?? '',
            10 => $sale->customer->phone_number ?? '',
            11 => $sale->customer->address ?? '',
            12 => $sale->customer->city ?? '',
            13 => $sale->id,
            14 => $sale->total_tax,
            15 => $sale->total_discount,
            16 => $sale->total_price,
            17 => $sale->order_tax,
            18 => $sale->order_tax_rate,
            19 => $sale->order_discount,
            20 => $sale->shipping_cost,
            21 => $display_total,
            22 => $paid_amount,
            23 => $sale->sale_note,
            24 => $sale->staff_note,
            25 => $sale->user->name ?? '',
            26 => $sale->user->email ?? '',
            27 => $sale->warehouse->name ?? '',
            28 => $sale->coupon_discount,
            29 => $sale->payment_status,
        ];

        $nestedData['options'] =
            '<div class="btn-group">
                <button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="dripicons-gear"></i>
                <span class="caret"></span>
                <span class="sr-only">Toggle Dropdown</span>
                </button>
                <ul class="dropdown-menu edit-options dropdown-menu-right dropdown-default">
                    <li><a href="' . route('online-sales.show', strtoupper($sale->reference_no)) . '" class="btn btn-link"><i class="dripicons-preview"></i> View</a></li>
                    <li><form action="' . route('online-sales.destroy', $sale->id) . '" method="POST" style="display:inline;">' . csrf_field() . method_field("DELETE") . '<button type="submit" class="btn btn-link" onclick="return confirm(\'Are you sure?\')"><i class="dripicons-trash"></i> Delete</button></form></li>
                    <li><a href="' .
            route('sale.invoice', $sale->id) .
            '" class="btn btn-link"><i class="fa fa-copy"></i> ' .
            trans('file.Generate Invoice') .
            '</a></li>
                </ul>
            </div>';

        foreach ($fieldNames as $field) {
            $nestedData[$field] = $sale->$field ?? '';
        }

        return $nestedData;
    }

    public function show($reference_no)
    {
        $sale = Sale::with([
            'customer',
            'biller',
            'warehouse',
            'user',
            'products',
            'productSales',
            'tracking.histories',
        ])->where('reference_no', $reference_no)->first();

        if (!$sale) {
            return redirect()->back()->with('error', 'Sale not found');
        }

        $riders = Rider::all(); // get all riders

        return view('backend.online-sale.show', compact('sale', 'riders'));
    }

    public function exportSalesExcel(Request $request)
    {
        try {
            // ini_set('memory_limit', '2G');

            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            // Header setup
            $sheet->setCellValue('A1', 'Date');
            $sheet->setCellValue('B1', 'Reference No');
            $sheet->setCellValue('C1', 'Billed By');
            $sheet->setCellValue('D1', 'Customer');

            $sheet->mergeCells('E1:L1')->setCellValue('E1', 'Products');
            $sheet->fromArray(['Name', 'Brand', 'Category', 'Quantity', 'Price', 'Sub Total', 'Cost', 'Sub Cost'], null, 'E2');

            $sheet->setCellValue('M1', 'Total Quantity');
            $sheet->setCellValue('N1', 'Total Amount');
            $sheet->setCellValue('O1', 'Total Cost');
            $sheet->setCellValue('P1', 'Discount');
            $sheet->setCellValue('Q1', 'Grand Total');
            $sheet->setCellValue('R1', 'Paid');
            $sheet->setCellValue('S1', 'Due');
            $sheet->setCellValue('T1', 'Profit/Loss');
            $sheet->setCellValue('U1', 'Status');

            // Merge headers
            foreach (['A', 'B', 'C', 'D', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U'] as $col) {
                $sheet->mergeCells("{$col}1:{$col}2");
            }

            $sheet->getStyle('A1:U2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

            $row = 3;

            $startDate = $request->query('starting_date');
            $endDate = $request->query('ending_date');

            // Eager load everything needed
            $sales = Sale::with([
                'biller:id,name',
                'customer:id,name,phone_number',
                'products' => function ($q) {
                    $q->with(['brand:id,title', 'category:id,name']);
                },
                'tracking'
            ])
                ->whereBetween('created_at', [$startDate, $endDate])
                ->orderBy('created_at')
                ->get();

            $unitCodes = DB::table('units')->pluck('unit_code', 'id');

            // Load all product sales in one go
            $allProductSales = DB::table('product_sales')->whereIn('sale_id', $sales->pluck('id'))->get()->groupBy('sale_id');

            foreach ($sales as $sale) {
                $productSales = $allProductSales[$sale->id] ?? collect();
                $productSalesById = $productSales->keyBy('product_id');

                $productCount = $sale->products->count();
                $startRow = $row;
                $endRow = $row + $productCount - 1;

                // Format totals
                $totalQty = $productSales
                    ->groupBy('sale_unit_id')
                    ->map(function ($items, $unitId) use ($unitCodes) {
                        $sum = $items->sum('qty');
                        return number_format($sum, 2) . ' ' . ($unitCodes[$unitId] ?? '');
                    })
                    ->implode(', ');

                $totalAmount = 0;
                $totalCost = 0;
                $totalProfit = 0;

                foreach ($sale->products as $product) {
                    $ps = $productSalesById[$product->id] ?? null;

                    $sheet->setCellValue("E{$row}", $product->name . "\nCode: " . ($product->code ?? ''));
                    $sheet
                        ->getStyle("E{$row}")
                        ->getAlignment()
                        ->setWrapText(true);

                    $sheet->setCellValue("F{$row}", $product->brand->title ?? '');
                    $sheet->setCellValue("G{$row}", $product->category->name ?? '');
                    $sheet->setCellValue("H{$row}", number_format($ps->qty ?? 0, 2) . ' ' . ($unitCodes[$ps->sale_unit_id] ?? ''));
                    $sheet->setCellValue("I{$row}", number_format($ps->net_unit_price ?? 0, 2));
                    $sheet->setCellValue("J{$row}", number_format($ps->total ?? 0, 2));
                    $sheet->setCellValue("K{$row}", number_format($product->cost ?? 0, 2));
                    $sheet->setCellValue("L{$row}", number_format($product->cost * $ps->qty ?? 0, 2));

                    $totalAmount += $ps->total ?? 0;
                    $totalCost += $product->cost * $ps->qty;
                    $row++;
                }

                $sheet->setCellValue(
                    "A{$startRow}",
                    \Carbon\Carbon::parse($sale->created_at)
                        ->timezone('Asia/Dhaka')
                        ->format(config('date_format') . ' h:i a'),
                );
                $sheet->setCellValue("B{$startRow}", $sale->reference_no);
                $sheet->setCellValue("C{$startRow}", $sale->biller ? $sale->biller->name : 'N/A');
                $sheet->setCellValue("D{$startRow}", $sale->customer->name . "\n" . $sale->customer->phone_number);
                $sheet
                    ->getStyle("D{$startRow}")
                    ->getAlignment()
                    ->setWrapText(true);

                $sheet->setCellValue("M{$startRow}", $totalQty);
                $sheet->setCellValue("N{$startRow}", number_format($totalAmount, config('decimal')));
                $sheet->setCellValue("O{$startRow}", number_format($totalCost, config('decimal')));

                $discount = $sale->order_discount_type === 'Percentage' ? $sale->order_discount_value . '% (' . $sale->order_discount . ')' : $sale->order_discount;

                $display_total = $sale->grand_total > 0
                    ? $sale->grand_total
                    : ceil($sale->total_price + $sale->shipping_cost + $sale->total_tax - $sale->order_discount);

                $trackingStatus = $sale->tracking->current_status ?? null;
                $paid_amount = $sale->paid_amount;
                if (strtolower($trackingStatus) === 'delivered') {
                    $paid_amount = $display_total;
                }

                $sheet->setCellValue("P{$startRow}", $discount);
                $sheet->setCellValue("Q{$startRow}", number_format($display_total, config('decimal')));
                $sheet->setCellValue("R{$startRow}", number_format($paid_amount, config('decimal')));
                $sheet->setCellValue("S{$startRow}", number_format($display_total - $paid_amount, config('decimal')));
                $sheet->setCellValue("T{$startRow}", number_format($display_total - $totalCost, config('decimal')));

                $paymentStatuses = [1 => 'Pending', 2 => 'Due', 3 => 'Partial'];
                $sheet->setCellValue("U{$startRow}", $paymentStatuses[$sale->payment_status] ?? 'Paid');
            }

            $lastRow = $row - 1;

            $sheet
                ->getStyle("A3:D{$lastRow}")
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);

            $sheet
                ->getStyle("F3:U{$lastRow}")
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);

            $filename = 'SALES REPORT - ' . date('d-m-Y', strtotime($startDate)) . '- ' . date('d-m-Y', strtotime($endDate)) . '.xlsx';
            $writer = new Xlsx($spreadsheet);

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header("Content-Disposition: attachment;filename=\"{$filename}\"");
            header('Cache-Control: max-age=0');

            $writer->save('php://output');
            exit();
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('message', 'Error: ' . $e->getMessage());
        }
    }

    public function getSoldItem($id)
    {
        $sale = Sale::select('warehouse_id')->find($id);
        $product_sale_data = Product_Sale::where('sale_id', $id)->get();
        $data = [];
        $data['amount'] = $sale->shipping_cost - $sale->sale_discount;
        $flag = 0;
        foreach ($product_sale_data as $key => $product_sale) {
            $product = Product::select('type', 'name', 'code', 'product_list', 'qty_list')->find($product_sale->product_id);
            $data[$key]['combo_in_stock'] = 1;
            $data[$key]['child_info'] = '';
            if ($product->type == 'combo') {
                $child_ids = explode(',', $product->product_list);
                $qty_list = explode(',', $product->qty_list);
                foreach ($child_ids as $index => $child_id) {
                    $child_product = Product::select('name', 'code')->find($child_id);

                    $child_stock = $child_product->initial_qty + $child_product->received_qty;
                    $required_stock = $qty_list[$index] * $product_sale->qty;
                    if ($required_stock > $child_stock) {
                        $data[$key]['combo_in_stock'] = 0;
                        $data[$key]['child_info'] = $child_product->name . '[' . $child_product->code . '] does not have enough stock. In stock: ' . $child_stock;
                        break;
                    }
                }
            }
            $data[$key]['product_id'] = $product_sale->product_id . '|' . $product_sale->variant_id;
            $data[$key]['type'] = $product->type;
            if ($product_sale->variant_id) {
                $variant_data = Variant::select('name')->find($product_sale->variant_id);
                $product_variant_data = ProductVariant::select('item_code')
                    ->where([['product_id', $product_sale->product_id], ['variant_id', $product_sale->variant_id]])
                    ->first();
                $data[$key]['name'] = $product->name . ' [' . $variant_data->name . ']';
                $product->code = $product_variant_data->item_code;
            } else {
                $data[$key]['name'] = $product->name;
            }
            $data[$key]['qty'] = $product_sale->qty;
            $data[$key]['code'] = $product->code;
            $data[$key]['sold_qty'] = $product_sale->qty;
            $product_warehouse = Product_Warehouse::where([['product_id', $product_sale->product_id], ['warehouse_id', $sale->warehouse_id]])->first();
            if ($product_warehouse) {
                $data[$key]['stock'] = $product_warehouse->qty;
            } else {
                $data[$key]['stock'] = $product->qty;
            }

            $data[$key]['unit_price'] = $product_sale->total / $product_sale->qty;
            $data[$key]['total_price'] = $product_sale->total;
            if ($product_sale->is_packing) {
                $data['amount'] = 0;
            } else {
                $flag = 1;
            }
            $data[$key]['is_packing'] = $product_sale->is_packing;
        }
        if ($flag) {
            return $data;
        } else {
            return 'All the items of this sale has already been packed';
        }
    }

    public function getProduct_old($id)
    {
        $query = Product::join('product_warehouse', 'products.id', '=', 'product_warehouse.product_id');
        if (config('without_stock') == 'no') {
            $query = $query->where([['products.is_active', true], ['product_warehouse.warehouse_id', $id], ['product_warehouse.qty', '>', 0]]);
        } else {
            $query = $query->where([['products.is_active', true], ['product_warehouse.warehouse_id', $id]]);
        }

        $lims_product_warehouse_data = $query->whereNull('products.is_imei')->whereNull('product_warehouse.variant_id')->whereNull('product_warehouse.product_batch_id')->select('product_warehouse.*', 'products.name', 'products.code', 'products.type', 'products.product_list', 'products.qty_list', 'products.is_embeded')->get();
        //return $lims_product_warehouse_data;
        config()->set('database.connections.mysql.strict', false);
        DB::reconnect(); //important as the existing connection if any would be in strict mode

        $query = Product::join('product_warehouse', 'products.id', '=', 'product_warehouse.product_id');

        if (config('without_stock') == 'no') {
            $query = $query->where([['products.is_active', true], ['product_warehouse.warehouse_id', $id], ['product_warehouse.qty', '>', 0]]);
        } else {
            $query = $query->where([['products.is_active', true], ['product_warehouse.warehouse_id', $id]]);
        }

        $lims_product_with_batch_warehouse_data = $query->whereNull('product_warehouse.variant_id')->whereNotNull('product_warehouse.product_batch_id')->select('product_warehouse.*', 'products.name', 'products.code', 'products.type', 'products.product_list', 'products.qty_list', 'products.is_embeded')->groupBy('product_warehouse.product_id')->get();

        //now changing back the strict ON
        config()->set('database.connections.mysql.strict', true);
        DB::reconnect();

        $query = Product::join('product_warehouse', 'products.id', '=', 'product_warehouse.product_id');
        if (config('without_stock') == 'no') {
            $query = $query->where([['products.is_active', true], ['product_warehouse.warehouse_id', $id], ['product_warehouse.qty', '>', 0]]);
        } else {
            $query = $query->where([['products.is_active', true], ['product_warehouse.warehouse_id', $id]]);
        }
        $lims_product_with_variant_warehouse_data = $query->whereNotNull('product_warehouse.variant_id')->select('product_warehouse.*', 'products.name', 'products.code', 'products.type', 'products.product_list', 'products.qty_list', 'products.is_embeded')->get();

        $lims_product_with_imei_warehouse_data = Product::join('product_warehouse', 'products.id', '=', 'product_warehouse.product_id')
            ->where([['products.is_active', true], ['products.is_imei', true], ['product_warehouse.warehouse_id', $id], ['product_warehouse.qty', '>', 0]])
            ->whereNull('product_warehouse.variant_id')
            ->whereNotNull('product_warehouse.imei_number')
            ->select('product_warehouse.*', 'products.is_embeded')
            ->groupBy('product_warehouse.product_id')
            ->get();

        $product_code = [];
        $product_name = [];
        $product_qty = [];
        $product_type = [];
        $product_id = [];
        $product_list = [];
        $qty_list = [];
        $product_price = [];
        $batch_no = [];
        $product_batch_id = [];
        $expired_date = [];
        $is_embeded = [];
        $imei_number = [];

        //product without variant
        foreach ($lims_product_warehouse_data as $product_warehouse) {
            $product_qty[] = $product_warehouse->qty;
            $product_price[] = $product_warehouse->price;
            $product_code[] = $product_warehouse->code;
            $product_name[] = htmlspecialchars($product_warehouse->name);
            $product_type[] = $product_warehouse->type;
            $product_id[] = $product_warehouse->product_id;
            $product_list[] = $product_warehouse->product_list;
            $qty_list[] = $product_warehouse->qty_list;
            $batch_no[] = null;
            $product_batch_id[] = null;
            $expired_date[] = null;
            if ($product_warehouse->is_embeded) {
                $is_embeded[] = $product_warehouse->is_embeded;
            } else {
                $is_embeded[] = 0;
            }
            $imei_number[] = null;
        }
        //product with batches
        foreach ($lims_product_with_batch_warehouse_data as $product_warehouse) {
            $product_qty[] = $product_warehouse->qty;
            $product_price[] = $product_warehouse->price;
            $product_code[] = $product_warehouse->code;
            $product_name[] = htmlspecialchars($product_warehouse->name);
            $product_type[] = $product_warehouse->type;
            $product_id[] = $product_warehouse->product_id;
            $product_list[] = $product_warehouse->product_list;
            $qty_list[] = $product_warehouse->qty_list;
            $product_batch_data = ProductBatch::select('id', 'batch_no', 'expired_date')->find($product_warehouse->product_batch_id);
            $batch_no[] = $product_batch_data->batch_no;
            $product_batch_id[] = $product_batch_data->id;
            $expired_date[] = date(config('date_format'), strtotime($product_batch_data->expired_date));
            if ($product_warehouse->is_embeded) {
                $is_embeded[] = $product_warehouse->is_embeded;
            } else {
                $is_embeded[] = 0;
            }

            $imei_number[] = null;
        }
        //product with variant
        foreach ($lims_product_with_variant_warehouse_data as $product_warehouse) {
            $product_qty[] = $product_warehouse->qty;
            $lims_product_variant_data = ProductVariant::select('item_code')->FindExactProduct($product_warehouse->product_id, $product_warehouse->variant_id)->first();
            if ($lims_product_variant_data) {
                $product_code[] = $lims_product_variant_data->item_code;
                $product_name[] = htmlspecialchars($product_warehouse->name);
                $product_type[] = $product_warehouse->type;
                $product_id[] = $product_warehouse->product_id;
                $product_list[] = $product_warehouse->product_list;
                $qty_list[] = $product_warehouse->qty_list;
                $batch_no[] = null;
                $product_batch_id[] = null;
                $expired_date[] = null;
                if ($product_warehouse->is_embeded) {
                    $is_embeded[] = $product_warehouse->is_embeded;
                } else {
                    $is_embeded[] = 0;
                }

                $imei_number[] = null;
            }
        }

        //product with imei
        foreach ($lims_product_with_imei_warehouse_data as $product_warehouse) {
            $imei_numbers = explode(',', $product_warehouse->imei_number);
            foreach ($imei_numbers as $key => $number) {
                $product_qty[] = $product_warehouse->qty;
                $product_price[] = $product_warehouse->price;
                $lims_product_data = Product::find($product_warehouse->product_id);
                $product_code[] = $lims_product_data->code;
                $product_name[] = htmlspecialchars($lims_product_data->name);
                $product_type[] = $lims_product_data->type;
                $product_id[] = $lims_product_data->id;
                $product_list[] = $lims_product_data->product_list;
                $qty_list[] = $lims_product_data->qty_list;
                $batch_no[] = null;
                $product_batch_id[] = null;
                $expired_date[] = null;
                $is_embeded[] = 0;
                $imei_number[] = $number;
            }
        }

        //retrieve product with type of digital and service
        $lims_product_data = Product::whereNotIn('type', ['standard', 'combo'])
            ->where('is_active', true)
            ->get();
        foreach ($lims_product_data as $product) {
            $product_qty[] = $product->qty;
            $product_code[] = $product->code;
            $product_name[] = $product->name;
            $product_type[] = $product->type;
            $product_id[] = $product->id;
            $product_list[] = $product->product_list;
            $qty_list[] = $product->qty_list;
            $batch_no[] = null;
            $product_batch_id[] = null;
            $expired_date[] = null;
            $is_embeded[] = 0;
            $imei_number[] = null;
        }
        $product_data = [$product_code, $product_name, $product_qty, $product_type, $product_id, $product_list, $qty_list, $product_price, $batch_no, $product_batch_id, $expired_date, $is_embeded, $imei_number];
        //return $product_id;
        return $product_data;
    }
    public function getProduct($id)
    {
        $query = Product::join('product_warehouse', 'products.id', '=', 'product_warehouse.product_id')->whereDate('product_warehouse.updated_at', '!=', '2025-07-08');
        if (config('without_stock') == 'no') {
            $query = $query->where([['products.is_active', true], ['product_warehouse.warehouse_id', $id], ['product_warehouse.qty', '>', 0]]);
        } else {
            $query = $query->where([['products.is_active', true], ['product_warehouse.warehouse_id', $id]]);
        }

        $lims_product_warehouse_data = $query->whereNull('products.is_imei')->whereNull('product_warehouse.variant_id')->whereNull('product_warehouse.product_batch_id')->select('product_warehouse.*', 'products.name', 'products.code', 'products.type', 'products.product_list', 'products.qty_list', 'products.is_embeded')->get();
        //return $lims_product_warehouse_data;
        config()->set('database.connections.mysql.strict', false);
        DB::reconnect(); //important as the existing connection if any would be in strict mode

        $query = Product::join('product_warehouse', 'products.id', '=', 'product_warehouse.product_id')->whereDate('product_warehouse.updated_at', '!=', '2025-07-08')->whereNotNull('products.price');

        if (config('without_stock') == 'no') {
            $query = $query->where([['products.is_active', true], ['product_warehouse.warehouse_id', $id], ['product_warehouse.qty', '>', 0], ['products.price', '>', 0]]);
        } else {
            $query = $query->where([['products.is_active', true], ['product_warehouse.warehouse_id', $id]]);
        }

        $lims_product_with_batch_warehouse_data = $query->whereNull('product_warehouse.variant_id')->whereNotNull('product_warehouse.product_batch_id')->select('product_warehouse.*', 'products.name', 'products.code', 'products.type', 'products.product_list', 'products.qty_list', 'products.is_embeded')->groupBy('product_warehouse.product_id')->get();

        //now changing back the strict ON
        config()->set('database.connections.mysql.strict', true);
        DB::reconnect();

        $query = Product::join('product_warehouse', 'products.id', '=', 'product_warehouse.product_id')->whereDate('product_warehouse.updated_at', '!=', '2025-07-08')->whereNotNull('products.price');
        if (config('without_stock') == 'no') {
            $query = $query->where([['products.is_active', true], ['product_warehouse.warehouse_id', $id], ['product_warehouse.qty', '>', 0], ['products.price', '>', 0]]);
        } else {
            $query = $query->where([['products.is_active', true], ['product_warehouse.warehouse_id', $id]]);
        }
        $lims_product_with_variant_warehouse_data = $query->whereNotNull('product_warehouse.variant_id')->select('product_warehouse.*', 'products.name', 'products.code', 'products.type', 'products.product_list', 'products.qty_list', 'products.is_embeded')->get();

        $lims_product_with_imei_warehouse_data = Product::join('product_warehouse', 'products.id', '=', 'product_warehouse.product_id')
            ->whereDate('product_warehouse.updated_at', '!=', '2025-07-08')
            ->whereNotNull('products.price')
            ->where([['products.is_active', true], ['products.is_imei', true], ['product_warehouse.warehouse_id', $id], ['product_warehouse.qty', '>', 0], ['products.price', '>', 0]])
            ->whereNull('product_warehouse.variant_id')
            ->whereNotNull('product_warehouse.imei_number')
            ->select('product_warehouse.*', 'products.is_embeded')
            ->groupBy('product_warehouse.product_id')
            ->get();

        $product_code = [];
        $product_name = [];
        $product_qty = [];
        $product_type = [];
        $product_id = [];
        $product_list = [];
        $qty_list = [];
        $product_price = [];
        $batch_no = [];
        $product_batch_id = [];
        $expired_date = [];
        $is_embeded = [];
        $imei_number = [];

        //product without variant
        foreach ($lims_product_warehouse_data as $product_warehouse) {
            $product_qty[] = $product_warehouse->qty;
            $product_price[] = $product_warehouse->price;
            $product_code[] = $product_warehouse->code;
            $product_name[] = htmlspecialchars($product_warehouse->name);
            $product_type[] = $product_warehouse->type;
            $product_id[] = $product_warehouse->product_id;
            $product_list[] = $product_warehouse->product_list;
            $qty_list[] = $product_warehouse->qty_list;
            $batch_no[] = null;
            $product_batch_id[] = null;
            $expired_date[] = null;
            if ($product_warehouse->is_embeded) {
                $is_embeded[] = $product_warehouse->is_embeded;
            } else {
                $is_embeded[] = 0;
            }
            $imei_number[] = null;
        }
        //product with batches
        foreach ($lims_product_with_batch_warehouse_data as $product_warehouse) {
            $product_qty[] = $product_warehouse->qty;
            $product_price[] = $product_warehouse->price;
            $product_code[] = $product_warehouse->code;
            $product_name[] = htmlspecialchars($product_warehouse->name);
            $product_type[] = $product_warehouse->type;
            $product_id[] = $product_warehouse->product_id;
            $product_list[] = $product_warehouse->product_list;
            $qty_list[] = $product_warehouse->qty_list;
            $product_batch_data = ProductBatch::select('id', 'batch_no', 'expired_date')->find($product_warehouse->product_batch_id);
            $batch_no[] = $product_batch_data->batch_no;
            $product_batch_id[] = $product_batch_data->id;
            $expired_date[] = date(config('date_format'), strtotime($product_batch_data->expired_date));
            if ($product_warehouse->is_embeded) {
                $is_embeded[] = $product_warehouse->is_embeded;
            } else {
                $is_embeded[] = 0;
            }

            $imei_number[] = null;
        }
        //product with variant
        foreach ($lims_product_with_variant_warehouse_data as $product_warehouse) {
            $product_qty[] = $product_warehouse->qty;
            $lims_product_variant_data = ProductVariant::select('item_code')->FindExactProduct($product_warehouse->product_id, $product_warehouse->variant_id)->first();
            if ($lims_product_variant_data) {
                $product_code[] = $lims_product_variant_data->item_code;
                $product_name[] = htmlspecialchars($product_warehouse->name);
                $product_type[] = $product_warehouse->type;
                $product_id[] = $product_warehouse->product_id;
                $product_list[] = $product_warehouse->product_list;
                $qty_list[] = $product_warehouse->qty_list;
                $batch_no[] = null;
                $product_batch_id[] = null;
                $expired_date[] = null;
                if ($product_warehouse->is_embeded) {
                    $is_embeded[] = $product_warehouse->is_embeded;
                } else {
                    $is_embeded[] = 0;
                }

                $imei_number[] = null;
            }
        }

        //product with imei
        foreach ($lims_product_with_imei_warehouse_data as $product_warehouse) {
            $imei_numbers = explode(',', $product_warehouse->imei_number);
            foreach ($imei_numbers as $key => $number) {
                $product_qty[] = $product_warehouse->qty;
                $product_price[] = $product_warehouse->price;
                $lims_product_data = Product::find($product_warehouse->product_id);
                $product_code[] = $lims_product_data->code;
                $product_name[] = htmlspecialchars($lims_product_data->name);
                $product_type[] = $lims_product_data->type;
                $product_id[] = $lims_product_data->id;
                $product_list[] = $lims_product_data->product_list;
                $qty_list[] = $lims_product_data->qty_list;
                $batch_no[] = null;
                $product_batch_id[] = null;
                $expired_date[] = null;
                $is_embeded[] = 0;
                $imei_number[] = $number;
            }
        }

        //retrieve product with type of digital and service
        $lims_product_data = Product::whereNotIn('type', ['standard', 'combo'])
            ->where('is_active', true)
            ->get();
        foreach ($lims_product_data as $product) {
            $product_qty[] = $product->qty;
            $product_code[] = $product->code;
            $product_name[] = $product->name;
            $product_type[] = $product->type;
            $product_id[] = $product->id;
            $product_list[] = $product->product_list;
            $qty_list[] = $product->qty_list;
            $batch_no[] = null;
            $product_batch_id[] = null;
            $expired_date[] = null;
            $is_embeded[] = 0;
            $imei_number[] = null;
        }
        $product_data = [$product_code, $product_name, $product_qty, $product_type, $product_id, $product_list, $qty_list, $product_price, $batch_no, $product_batch_id, $expired_date, $is_embeded, $imei_number];
        //return $product_id;
        return $product_data;
    }

    public function getProductByFilter($category_id, $brand_id)
    {
        $data = [];
        if ($category_id != 0 && $brand_id != 0) {
            $lims_product_list = DB::table('products')
                ->join('categories', 'products.category_id', '=', 'categories.id')
                ->where([['products.is_active', true], ['products.category_id', $category_id], ['brand_id', $brand_id]])
                ->orWhere([['categories.parent_id', $category_id], ['products.is_active', true], ['brand_id', $brand_id]])
                ->select('products.name', 'products.code', 'products.image')
                ->get();
        } elseif ($category_id != 0 && $brand_id == 0) {
            $lims_product_list = DB::table('products')
                ->join('categories', 'products.category_id', '=', 'categories.id')
                ->where([['products.is_active', true], ['products.category_id', $category_id]])
                ->orWhere([['categories.parent_id', $category_id], ['products.is_active', true]])
                ->select('products.id', 'products.name', 'products.code', 'products.image', 'products.is_variant')
                ->paginate(15);
        } elseif ($category_id == 0 && $brand_id != 0) {
            $lims_product_list = Product::where([['brand_id', $brand_id], ['is_active', true]])
                ->select('products.id', 'products.name', 'products.code', 'products.image', 'products.is_variant')
                ->paginate(15);
        } else {
            $lims_product_list = Product::where('is_active', true)->get();
        }

        $index = 0;
        foreach ($lims_product_list as $product) {
            if ($product->is_variant) {
                $lims_product_data = Product::select('id')->find($product->id);
                $lims_product_variant_data = $lims_product_data->variant()->orderBy('position')->get();
                foreach ($lims_product_variant_data as $key => $variant) {
                    $data['name'][$index] = $product->name . ' [' . $variant->name . ']';
                    $data['code'][$index] = $variant->pivot['item_code'];
                    $images = explode(',', $product->image);
                    $data['image'][$index] = $images[0];
                    $index++;
                }
            } else {
                $data['name'][$index] = $product->name;
                $data['code'][$index] = $product->code;
                $images = explode(',', $product->image);
                $data['image'][$index] = $images[0];
                $index++;
            }
        }

        return response()->json([
            'data' => $data,
            'next_page_url' => $lims_product_list->nextPageUrl(), // Return the next page URL for frontend to track
        ]);
    }

    public function getFeatured(Request $request)
    {
        $data = [];

        $lims_product_list = Product::where([['is_active', true], ['featured', true]])
            ->select('products.id', 'products.name', 'products.code', 'products.image', 'products.is_variant')
            ->paginate(15);

        $index = 0;
        foreach ($lims_product_list as $product) {
            if ($product->is_variant) {
                $lims_product_data = Product::select('id')->find($product->id);
                $lims_product_variant_data = $lims_product_data->variant()->orderBy('position')->get();
                foreach ($lims_product_variant_data as $key => $variant) {
                    $data['name'][$index] = $product->name . ' [' . $variant->name . ']';
                    $data['code'][$index] = $variant->pivot['item_code'];
                    $images = explode(',', $product->image);
                    $data['image'][$index] = $images[0];
                    $index++;
                }
            } else {
                $data['name'][$index] = $product->name;
                $data['code'][$index] = $product->code;
                $images = explode(',', $product->image);
                $data['image'][$index] = $images[0];
                $index++;
            }
        }
        return response()->json([
            'data' => $data,
            'next_page_url' => $lims_product_list->nextPageUrl(), // Return the next page URL for frontend to track
        ]);
    }

    public function getCustomerGroup($id)
    {
        $lims_customer_data = Customer::find($id);
        $lims_customer_group_data = CustomerGroup::find($lims_customer_data->customer_group_id);
        return $lims_customer_group_data->percentage;
    }

    public function limsProductSearch(Request $request)
    {
        $todayDate = date('Y-m-d');
        $product_data = explode('|', $request['data']);
        //return $product_data;
        // $product_code = explode("(", $request['data']);
        $product_info = explode('?', $request['data']);
        $customer_id = $product_info[1];
        // if(strpos($request['data'], '|')) {
        //     $product_info = explode("|", $request['data']);
        //     $embeded_code = $product_code[0];
        //     $product_code[0] = substr($embeded_code, 0, 7);
        //     $qty = substr($embeded_code, 7, 5) / 1000;
        // }
        // else {
        //     $product_code[0] = rtrim($product_code[0], " ");
        //     $qty = $product_info[2];
        // }
        if ($product_data[3][0]) {
            $product_info = explode('|', $request['data']);
            $embeded_code = $product_data[0];
            $product_data[0] = substr($embeded_code, 0, 7);
            $qty = substr($embeded_code, 7, 5) / 1000;
        } else {
            $qty = $product_info[2];
        }
        $product_variant_id = null;
        $all_discount = DB::table('discount_plan_customers')
            ->join('discount_plans', 'discount_plans.id', '=', 'discount_plan_customers.discount_plan_id')
            ->join('discount_plan_discounts', 'discount_plans.id', '=', 'discount_plan_discounts.discount_plan_id')
            ->join('discounts', 'discounts.id', '=', 'discount_plan_discounts.discount_id')
            ->where([['discount_plans.is_active', true], ['discounts.is_active', true], ['discount_plan_customers.customer_id', $customer_id]])
            ->select('discounts.*')
            ->get();
        // return $product_data[0];
        $lims_product_data = Product::where([['code', $product_data[0]], ['is_active', true]])
            ->whereNotNull('price')
            ->where('price', '!=', 0)
            ->first();

        if (!$lims_product_data) {
            $lims_product_data = Product::join('product_variants', 'products.id', 'product_variants.product_id')
                ->select('products.*', 'product_variants.id as product_variant_id', 'product_variants.item_code', 'product_variants.additional_price')
                ->where([['product_variants.item_code', $product_data[0]], ['products.is_active', true]])
                ->with(['brand:id,title'])
                ->whereNotNull('price')
                ->where('price', '!=', 0)
                ->first();

            $product_variant_id = $lims_product_data->product_variant_id;
        }

        $product[] = $lims_product_data->name;
        if ($lims_product_data->is_variant) {
            $product[] = $lims_product_data->item_code;
            $lims_product_data->price += $lims_product_data->additional_price;
        } else {
            $product[] = $lims_product_data->code;
        }

        $no_discount = 1;
        foreach ($all_discount as $key => $discount) {
            $product_list = explode(',', $discount->product_list);
            $days = explode(',', $discount->days);

            if (($discount->applicable_for == 'All' || in_array($lims_product_data->id, $product_list)) && ($todayDate >= $discount->valid_from && $todayDate <= $discount->valid_till && in_array(date('D'), $days) && $qty >= $discount->minimum_qty && $qty <= $discount->maximum_qty)) {
                if ($discount->type == 'flat') {
                    $product[] = $lims_product_data->price - $discount->value;
                } elseif ($discount->type == 'percentage') {
                    $product[] = $lims_product_data->price - $lims_product_data->price * ($discount->value / 100);
                }
                $no_discount = 0;
                break;
            } else {
                continue;
            }
        }

        if ($lims_product_data->promotion && $todayDate <= $lims_product_data->last_date && $no_discount) {
            $product[] = $lims_product_data->promotion_price;
        } elseif ($no_discount) {
            $product[] = $lims_product_data->price;
        }

        if ($lims_product_data->tax_id) {
            $lims_tax_data = Tax::find($lims_product_data->tax_id);
            $product[] = $lims_tax_data->rate;
            $product[] = $lims_tax_data->name;
        } else {
            $product[] = 0;
            $product[] = 'No Tax';
        }
        $product[] = $lims_product_data->tax_method;
        if ($lims_product_data->type == 'standard' || $lims_product_data->type == 'combo') {
            $units = Unit::where('base_unit', $lims_product_data->unit_id)->orWhere('id', $lims_product_data->unit_id)->get();
            $unit_name = [];
            $unit_operator = [];
            $unit_operation_value = [];
            foreach ($units as $unit) {
                if ($lims_product_data->sale_unit_id == $unit->id) {
                    array_unshift($unit_name, $unit->unit_name);
                    array_unshift($unit_operator, $unit->operator);
                    array_unshift($unit_operation_value, $unit->operation_value);
                } else {
                    $unit_name[] = $unit->unit_name;
                    $unit_operator[] = $unit->operator;
                    $unit_operation_value[] = $unit->operation_value;
                }
            }
            $product[] = implode(',', $unit_name) . ',';
            $product[] = implode(',', $unit_operator) . ',';
            $product[] = implode(',', $unit_operation_value) . ',';
        } else {
            $product[] = 'n/a' . ',';
            $product[] = 'n/a' . ',';
            $product[] = 'n/a' . ',';
        }
        $product[] = $lims_product_data->id;
        $product[] = $product_variant_id;
        $product[] = $lims_product_data->promotion;
        $product[] = $lims_product_data->is_batch;
        $product[] = $lims_product_data->is_imei;
        $product[] = $lims_product_data->is_variant;
        $product[] = $qty;
        $product[] = $lims_product_data->wholesale_price;
        $product[] = $lims_product_data->cost;
        $product[] = $product_data[2];
        $product[] = $lims_product_data->brand->title ?? 'No Brand';

        return $product;
    }

    public function checkDiscount(Request $request)
    {
        $qty = $request->input('qty');
        $customer_id = $request->input('customer_id');
        $warehouse_id = $request->input('warehouse_id');

        $lims_product_data = Product::select('id', 'price', 'promotion', 'promotion_price', 'last_date')->find($request->input('product_id'));
        $lims_product_warehouse_data = Product_Warehouse::where([['product_id', $request->input('product_id')], ['warehouse_id', $warehouse_id]])->first();
        if ($lims_product_warehouse_data && $lims_product_warehouse_data->price) {
            $lims_product_data->price = $lims_product_warehouse_data->price;
        }
        $todayDate = date('Y-m-d');
        $all_discount = DB::table('discount_plan_customers')
            ->join('discount_plans', 'discount_plans.id', '=', 'discount_plan_customers.discount_plan_id')
            ->join('discount_plan_discounts', 'discount_plans.id', '=', 'discount_plan_discounts.discount_plan_id')
            ->join('discounts', 'discounts.id', '=', 'discount_plan_discounts.discount_id')
            ->where([['discount_plans.is_active', true], ['discounts.is_active', true], ['discount_plan_customers.customer_id', $customer_id]])
            ->select('discounts.*')
            ->get();
        $no_discount = 1;
        foreach ($all_discount as $key => $discount) {
            $product_list = explode(',', $discount->product_list);
            $days = explode(',', $discount->days);

            if (($discount->applicable_for == 'All' || in_array($lims_product_data->id, $product_list)) && ($todayDate >= $discount->valid_from && $todayDate <= $discount->valid_till && in_array(date('D'), $days) && $qty >= $discount->minimum_qty && $qty <= $discount->maximum_qty)) {
                if ($discount->type == 'flat') {
                    $price = $lims_product_data->price - $discount->value;
                } elseif ($discount->type == 'percentage') {
                    $price = $lims_product_data->price - $lims_product_data->price * ($discount->value / 100);
                }
                $no_discount = 0;
                break;
            } else {
                continue;
            }
        }

        if ($lims_product_data->promotion && $todayDate <= $lims_product_data->last_date && $no_discount) {
            $price = $lims_product_data->promotion_price;
        } elseif ($no_discount) {
            $price = $lims_product_data->price;
        }

        $data = [$price, $lims_product_data->promotion];
        return $data;
    }

    public function getGiftCard()
    {
        $gift_card = GiftCard::where('is_active', true)
            ->whereDate('expired_date', '>=', date('Y-m-d'))
            ->get(['id', 'card_no', 'amount', 'expense']);
        return json_encode($gift_card);
    }

    public function productSaleData($id)
    {
        $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
        foreach ($lims_product_sale_data as $key => $product_sale_data) {
            $product = Product::find($product_sale_data->product_id);
            if ($product_sale_data->variant_id) {
                $lims_product_variant_data = ProductVariant::select('item_code')->FindExactProduct($product_sale_data->product_id, $product_sale_data->variant_id)->first();
                $product->code = $lims_product_variant_data->item_code;
            }
            $unit_data = Unit::find($product_sale_data->sale_unit_id);
            if ($unit_data) {
                $unit = $unit_data->unit_code;
            } else {
                $unit = '';
            }
            if ($product_sale_data->product_batch_id) {
                $product_batch_data = ProductBatch::select('batch_no')->find($product_sale_data->product_batch_id);
                $product_sale[7][$key] = $product_batch_data->batch_no;
            } else {
                $product_sale[7][$key] = 'N/A';
            }
            $product_sale[0][$key] = $product->name . ' [' . $product->code . ']';
            $returned_imei_number_data = '';
            if ($product_sale_data->imei_number && !str_contains($product_sale_data->imei_number, 'null')) {
                $product_sale[0][$key] .= '<br>IMEI or Serial Number: ' . $product_sale_data->imei_number;
                $returned_imei_number_data = DB::table('returns')
                    ->join('product_returns', 'returns.id', '=', 'product_returns.return_id')
                    ->where([['returns.sale_id', $id], ['product_returns.product_id', $product_sale_data->product_id]])
                    ->select('product_returns.imei_number')
                    ->first();
            }
            $product_sale[1][$key] = $product_sale_data->qty;
            $product_sale[2][$key] = $unit;
            $product_sale[3][$key] = $product_sale_data->tax;
            $product_sale[4][$key] = $product_sale_data->tax_rate;
            $product_sale[5][$key] = $product_sale_data->discount;
            $product_sale[6][$key] = $product_sale_data->total;
            if ($returned_imei_number_data) {
                $product_sale[8][$key] = $product_sale_data->return_qty . '<br>IMEI or Serial Number: ' . $returned_imei_number_data->imei_number;
            } else {
                $product_sale[8][$key] = $product_sale_data->return_qty;
            }
            if ($product_sale_data->is_delivered) {
                $product_sale[9][$key] = trans('file.Yes');
            } else {
                $product_sale[9][$key] = trans('file.No');
            }
        }
        return $product_sale;
    }

    public function saleByCsv()
    {
        $role = Role::find(Auth::user()->role_id);
        if ($role->hasPermissionTo('sales-add')) {
            $lims_customer_list = Customer::where('is_active', true)->get();
            $lims_warehouse_list = Warehouse::where('is_active', true)->get();
            $lims_biller_list = Biller::where('is_active', true)->get();
            $lims_tax_list = Tax::where('is_active', true)->get();
            $numberOfInvoice = Sale::count();
            return view('backend.sale.import', compact('lims_customer_list', 'lims_warehouse_list', 'lims_biller_list', 'lims_tax_list', 'numberOfInvoice'));
        } else {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
    }

    public function importSale(Request $request)
    {
        //get the file
        $upload = $request->file('file');
        $ext = pathinfo($upload->getClientOriginalName(), PATHINFO_EXTENSION);
        //checking if this is a CSV file
        if ($ext != 'csv') {
            return redirect()->back()->with('message', 'Please upload a CSV file');
        }

        $filePath = $upload->getRealPath();
        $file_handle = fopen($filePath, 'r');
        $i = 0;
        //validate the file
        while (!feof($file_handle)) {
            $current_line = fgetcsv($file_handle);
            if ($current_line && $i > 0) {
                $product_data[] = Product::where('code', $current_line[0])->first();
                if (!$product_data[$i - 1]) {
                    return redirect()->back()->with('message', 'Product does not exist!');
                }
                $unit[] = Unit::where('unit_code', $current_line[2])->first();
                if (!$unit[$i - 1] && $current_line[2] == 'n/a') {
                    $unit[$i - 1] = 'n/a';
                } elseif (!$unit[$i - 1]) {
                    return redirect()->back()->with('message', 'Sale unit does not exist!');
                }
                if (strtolower($current_line[5]) != 'no tax') {
                    $tax[] = Tax::where('name', $current_line[5])->first();
                    if (!$tax[$i - 1]) {
                        return redirect()->back()->with('message', 'Tax name does not exist!');
                    }
                } else {
                    $tax[$i - 1]['rate'] = 0;
                }

                $qty[] = $current_line[1];
                $price[] = $current_line[3];
                $discount[] = $current_line[4];
            }
            $i++;
        }
        //return $unit;
        $data = $request->except('document');
        $data['reference_no'] = 'sr-' . date('Ymd') . '-' . date('his');
        $data['user_id'] = Auth::user()->id;
        $document = $request->document;
        if ($document) {
            $v = Validator::make(
                [
                    'extension' => strtolower($request->document->getClientOriginalExtension()),
                ],
                [
                    'extension' => 'in:jpg,jpeg,png,gif,pdf,csv,docx,xlsx,txt',
                ],
            );
            if ($v->fails()) {
                return redirect()->back()->withErrors($v->errors());
            }

            $ext = pathinfo($document->getClientOriginalName(), PATHINFO_EXTENSION);
            $documentName = date('Ymdhis');
            if (!config('database.connections.saleprosaas_landlord')) {
                $documentName = $documentName . '.' . $ext;
                $document->move(public_path('documents/sale'), $documentName);
            } else {
                $documentName = $this->getTenantId() . '_' . $documentName . '.' . $ext;
                $document->move(public_path('documents/sale'), $documentName);
            }
            $data['document'] = $documentName;
        }
        $item = 0;
        $grand_total = $data['shipping_cost'];
        Sale::create($data);
        $lims_sale_data = Sale::latest()->first();
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);

        foreach ($product_data as $key => $product) {
            if ($product['tax_method'] == 1) {
                $net_unit_price = $price[$key] - $discount[$key];
                $product_tax = $net_unit_price * ($tax[$key]['rate'] / 100) * $qty[$key];
                $total = $net_unit_price * $qty[$key] + $product_tax;
            } elseif ($product['tax_method'] == 2) {
                $net_unit_price = (100 / (100 + $tax[$key]['rate'])) * ($price[$key] - $discount[$key]);
                $product_tax = ($price[$key] - $discount[$key] - $net_unit_price) * $qty[$key];
                $total = ($price[$key] - $discount[$key]) * $qty[$key];
            }
            if ($data['sale_status'] == 1 && $unit[$key] != 'n/a') {
                $sale_unit_id = $unit[$key]['id'];
                if ($unit[$key]['operator'] == '*') {
                    $quantity = $qty[$key] * $unit[$key]['operation_value'];
                } elseif ($unit[$key]['operator'] == '/') {
                    $quantity = $qty[$key] / $unit[$key]['operation_value'];
                }
                $product['qty'] -= $quantity;
                $product_warehouse = Product_Warehouse::where([['product_id', $product['id']], ['warehouse_id', $data['warehouse_id']]])->first();
                $product_warehouse->qty -= $quantity;
                $product->save();
                $product_warehouse->save();
            } else {
                $sale_unit_id = 0;
            }
            //collecting mail data
            $mail_data['products'][$key] = $product['name'];
            if ($product['type'] == 'digital') {
                $mail_data['file'][$key] = url('/product/files') . '/' . $product['file'];
            } else {
                $mail_data['file'][$key] = '';
            }
            if ($sale_unit_id) {
                $mail_data['unit'][$key] = $unit[$key]['unit_code'];
            } else {
                $mail_data['unit'][$key] = '';
            }

            $product_sale = new Product_Sale();
            $product_sale->sale_id = $lims_sale_data->id;
            $product_sale->product_id = $product['id'];
            $product_sale->qty = $mail_data['qty'][$key] = $qty[$key];
            $product_sale->sale_unit_id = $sale_unit_id;
            $product_sale->net_unit_price = number_format((float) $net_unit_price, config('decimal'), '.', '');
            $product_sale->discount = $discount[$key] * $qty[$key];
            $product_sale->tax_rate = $tax[$key]['rate'];
            $product_sale->tax = number_format((float) $product_tax, config('decimal'), '.', '');
            $product_sale->total = $mail_data['total'][$key] = number_format((float) $total, config('decimal'), '.', '');
            $product_sale->save();
            $lims_sale_data->total_qty += $qty[$key];
            $lims_sale_data->total_discount += $discount[$key] * $qty[$key];
            $lims_sale_data->total_tax += number_format((float) $product_tax, config('decimal'), '.', '');
            $lims_sale_data->total_price += number_format((float) $total, config('decimal'), '.', '');
        }
        $lims_sale_data->item = $key + 1;
        $lims_sale_data->order_tax = ($lims_sale_data->total_price - $lims_sale_data->order_discount) * ($data['order_tax_rate'] / 100);
        $lims_sale_data->grand_total = $lims_sale_data->total_price + $lims_sale_data->order_tax + $lims_sale_data->shipping_cost - $lims_sale_data->order_discount;
        $lims_sale_data->save();
        $message = 'Sale imported successfully';
        $mail_setting = MailSetting::latest()->first();
        if ($lims_customer_data->email && $mail_setting) {
            //collecting male data
            $mail_data['email'] = $lims_customer_data->email;
            $mail_data['reference_no'] = $lims_sale_data->reference_no;
            $mail_data['sale_status'] = $lims_sale_data->sale_status;
            $mail_data['payment_status'] = $lims_sale_data->payment_status;
            $mail_data['total_qty'] = $lims_sale_data->total_qty;
            $mail_data['total_price'] = $lims_sale_data->total_price;
            $mail_data['order_tax'] = $lims_sale_data->order_tax;
            $mail_data['order_tax_rate'] = $lims_sale_data->order_tax_rate;
            $mail_data['order_discount'] = $lims_sale_data->order_discount;
            $mail_data['shipping_cost'] = $lims_sale_data->shipping_cost;
            $mail_data['grand_total'] = $lims_sale_data->grand_total;
            $mail_data['paid_amount'] = $lims_sale_data->paid_amount;
            $this->setMailInfo($mail_setting);
            try {
                Mail::to($mail_data['email'])->send(new SaleDetails($mail_data));
            } catch (\Exception $e) {
                $message = 'Sale imported successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
            }
        }
        return redirect('sales')->with('message', $message);
    }

    public function edit($id)
    {
        $role = Role::find(Auth::user()->role_id);

        if ($role->hasPermissionTo('sales-edit')) {
            $lims_customer_list = Customer::where('is_active', true)->get();
            $lims_warehouse_list = Warehouse::where('is_active', true)->get();
            $lims_biller_list = Biller::where('is_active', true)->get();
            $lims_tax_list = Tax::where('is_active', true)->get();
            $lims_sale_data = Sale::find($id);
            $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();

            if ($lims_sale_data->exchange_rate) {
                $currency_exchange_rate = $lims_sale_data->exchange_rate;
            } else {
                $currency_exchange_rate = 1;
            }
            $custom_fields = CustomField::where('belongs_to', 'sale')->get();
            return view('backend.sale.edit', compact('lims_customer_list', 'lims_warehouse_list', 'lims_biller_list', 'lims_tax_list', 'lims_sale_data', 'lims_product_sale_data', 'currency_exchange_rate', 'custom_fields'));
        } else {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
    }

    public function update(Request $request, $id)
    {
        $data = $request->except('document');
        //return dd($data);
        $document = $request->document;
        $lims_sale_data = Sale::find($id);
        // Website orders reserve stock only from the tracking transition to in_transit.
        $shouldSyncInventoryOnSaleEdit = $lims_sale_data && $lims_sale_data->sale_type !== 'website';

        if ($document) {
            $v = Validator::make(
                [
                    'extension' => strtolower($request->document->getClientOriginalExtension()),
                ],
                [
                    'extension' => 'in:jpg,jpeg,png,gif,pdf,csv,docx,xlsx,txt',
                ],
            );
            if ($v->fails()) {
                return redirect()->back()->withErrors($v->errors());
            }

            $this->fileDelete(public_path('documents/sale/'), $lims_sale_data->document);

            $ext = pathinfo($document->getClientOriginalName(), PATHINFO_EXTENSION);
            $documentName = date('Ymdhis');
            if (!config('database.connections.saleprosaas_landlord')) {
                $documentName = $documentName . '.' . $ext;
                $document->move(public_path('documents/sale'), $documentName);
            } else {
                $documentName = $this->getTenantId() . '_' . $documentName . '.' . $ext;
                $document->move(public_path('documents/sale'), $documentName);
            }
            $data['document'] = $documentName;
        }
        $balance = $data['grand_total'] - $data['paid_amount'];
        if ($balance < 0 || $balance > 0) {
            $data['payment_status'] = 2;
        } else {
            $data['payment_status'] = 4;
        }

        $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
        $data['created_at'] = date('Y-m-d', strtotime(str_replace('/', '-', $data['created_at']))) . ' ' . date('H:i:s');
        $product_id = $data['product_id'];
        $imei_number = $data['imei_number'];
        $product_batch_id = $data['product_batch_id'];
        $product_code = $data['product_code'];
        $product_variant_id = $data['product_variant_id'];
        $qty = $data['qty'];
        $sale_unit = $data['sale_unit'];
        $net_unit_price = $data['net_unit_price'];
        $discount = $data['discount'];
        $tax_rate = $data['tax_rate'];
        $tax = $data['tax'];
        $total = $data['subtotal'];
        $old_product_id = [];
        $product_sale = [];
        foreach ($lims_product_sale_data as $key => $product_sale_data) {
            $old_product_id[] = $product_sale_data->product_id;
            $old_product_variant_id[] = null;
            $lims_product_data = Product::find($product_sale_data->product_id);

            if ($shouldSyncInventoryOnSaleEdit && $lims_sale_data->sale_status == 1 && $lims_product_data->type == 'combo') {
                if (!in_array('manufacturing', explode(',', config('addons')))) {
                    $product_list = explode(',', $lims_product_data->product_list);
                    $variant_list = explode(',', $lims_product_data->variant_list);
                    if ($lims_product_data->variant_list) {
                        $variant_list = explode(',', $lims_product_data->variant_list);
                    } else {
                        $variant_list = [];
                    }
                    $qty_list = explode(',', $lims_product_data->qty_list);

                    foreach ($product_list as $index => $child_id) {
                        $child_data = Product::find($child_id);
                        if (count($variant_list) && $variant_list[$index]) {
                            $child_product_variant_data = ProductVariant::where([['product_id', $child_id], ['variant_id', $variant_list[$index]]])->first();

                            $child_warehouse_data = Product_Warehouse::where([['product_id', $child_id], ['variant_id', $variant_list[$index]], ['warehouse_id', $lims_sale_data->warehouse_id]])->first();

                            $child_product_variant_data->qty += $product_sale_data->qty * $qty_list[$index];
                            $child_product_variant_data->save();
                        } else {
                            $child_warehouse_data = Product_Warehouse::where([['product_id', $child_id], ['warehouse_id', $lims_sale_data->warehouse_id]])->first();
                        }

                        $child_data->qty += $product_sale_data->qty * $qty_list[$index];
                        $child_warehouse_data->qty += $product_sale_data->qty * $qty_list[$index];

                        $child_data->save();
                        $child_warehouse_data->save();
                    }
                }
            }

            if ($shouldSyncInventoryOnSaleEdit && $lims_sale_data->sale_status == 1 && $product_sale_data->sale_unit_id != 0) {
                $old_product_qty = $product_sale_data->qty;
                $lims_sale_unit_data = Unit::find($product_sale_data->sale_unit_id);
                if ($lims_sale_unit_data->operator == '*') {
                    $old_product_qty = $old_product_qty * $lims_sale_unit_data->operation_value;
                } else {
                    $old_product_qty = $old_product_qty / $lims_sale_unit_data->operation_value;
                }
                if ($product_sale_data->variant_id) {
                    $lims_product_variant_data = ProductVariant::select('id', 'qty')->FindExactProduct($product_sale_data->product_id, $product_sale_data->variant_id)->first();
                    $lims_product_warehouse_data = Product_Warehouse::FindProductWithVariant($product_sale_data->product_id, $product_sale_data->variant_id, $lims_sale_data->warehouse_id)->first();
                    $old_product_variant_id[$key] = $lims_product_variant_data->id;
                    $lims_product_variant_data->qty += $old_product_qty;
                    $lims_product_variant_data->save();
                } elseif ($product_sale_data->product_batch_id) {
                    $lims_product_warehouse_data = Product_Warehouse::where([['product_id', $product_sale_data->product_id], ['product_batch_id', $product_sale_data->product_batch_id], ['warehouse_id', $lims_sale_data->warehouse_id]])->first();

                    $product_batch_data = ProductBatch::find($product_sale_data->product_batch_id);
                    $product_batch_data->qty += $old_product_qty;
                    $product_batch_data->save();
                } else {
                    $lims_product_warehouse_data = Product_Warehouse::FindProductWithoutVariant($product_sale_data->product_id, $lims_sale_data->warehouse_id)->first();
                }
                $lims_product_data->qty += $old_product_qty;
                $lims_product_warehouse_data->qty += $old_product_qty;

                //returning imei number if exist
                if (!str_contains($product_sale_data->imei_number, 'null')) {
                    if ($lims_product_warehouse_data->imei_number) {
                        $lims_product_warehouse_data->imei_number .= ',' . $product_sale_data->imei_number;
                    } else {
                        $lims_product_warehouse_data->imei_number = $product_sale_data->imei_number;
                    }
                }

                $lims_product_data->save();
                $lims_product_warehouse_data->save();
            } else {
                if ($product_sale_data->variant_id) {
                    $lims_product_variant_data = ProductVariant::select('id', 'qty')->FindExactProduct($product_sale_data->product_id, $product_sale_data->variant_id)->first();
                    $lims_product_warehouse_data = Product_Warehouse::FindProductWithVariant($product_sale_data->product_id, $product_sale_data->variant_id, $lims_sale_data->warehouse_id)->first();
                    $old_product_variant_id[$key] = $lims_product_variant_data->id;
                }
            }

            if ($product_sale_data->variant_id && !in_array($old_product_variant_id[$key], $product_variant_id)) {
                $product_sale_data->delete();
            } elseif (!in_array($old_product_id[$key], $product_id)) {
                $product_sale_data->delete();
            }
        }
        //dealing with new products
        $product_variant_id = [];
        foreach ($product_id as $key => $pro_id) {
            $lims_product_data = Product::find($pro_id);
            $product_sale['variant_id'] = null;
            if ($shouldSyncInventoryOnSaleEdit && $lims_product_data->type == 'combo' && $data['sale_status'] == 1) {
                if (!in_array('manufacturing', explode(',', config('addons')))) {
                    $product_list = explode(',', $lims_product_data->product_list);
                    $variant_list = explode(',', $lims_product_data->variant_list);
                    if ($lims_product_data->variant_list) {
                        $variant_list = explode(',', $lims_product_data->variant_list);
                    } else {
                        $variant_list = [];
                    }
                    $qty_list = explode(',', $lims_product_data->qty_list);

                    foreach ($product_list as $index => $child_id) {
                        $child_data = Product::find($child_id);
                        if (count($variant_list) && $variant_list[$index]) {
                            $child_product_variant_data = ProductVariant::where([['product_id', $child_id], ['variant_id', $variant_list[$index]]])->first();

                            $child_warehouse_data = Product_Warehouse::where([['product_id', $child_id], ['variant_id', $variant_list[$index]], ['warehouse_id', $data['warehouse_id']]])->first();

                            $child_product_variant_data->qty -= $qty[$key] * $qty_list[$index];
                            $child_product_variant_data->save();
                        } else {
                            $child_warehouse_data = Product_Warehouse::where([['product_id', $child_id], ['warehouse_id', $data['warehouse_id']]])->first();
                        }

                        $child_data->qty -= $qty[$key] * $qty_list[$index];
                        $child_warehouse_data->qty -= $qty[$key] * $qty_list[$index];

                        $child_data->save();
                        $child_warehouse_data->save();
                    }
                }
            }
            if ($sale_unit[$key] != 'n/a') {
                $lims_sale_unit_data = Unit::where('unit_name', $sale_unit[$key])->first();
                $sale_unit_id = $lims_sale_unit_data->id;
                if ($lims_product_data->is_variant) {
                    $lims_product_variant_data = ProductVariant::select('id', 'variant_id', 'qty')->FindExactProductWithCode($pro_id, $product_code[$key])->first();
                    $lims_product_warehouse_data = Product_Warehouse::FindProductWithVariant($pro_id, $lims_product_variant_data->variant_id, $data['warehouse_id'])->first();
                    $product_sale['variant_id'] = $lims_product_variant_data->variant_id;
                    $product_variant_id[$key] = $lims_product_variant_data->id;
                } else {
                    $product_variant_id[$key] = null;
                }

                if ($shouldSyncInventoryOnSaleEdit && $data['sale_status'] == 1) {
                    $new_product_qty = $qty[$key];
                    if ($lims_sale_unit_data->operator == '*') {
                        $new_product_qty = $new_product_qty * $lims_sale_unit_data->operation_value;
                    } else {
                        $new_product_qty = $new_product_qty / $lims_sale_unit_data->operation_value;
                    }

                    if ($product_sale['variant_id']) {
                        $lims_product_variant_data->qty -= $new_product_qty;
                        $lims_product_variant_data->save();
                    } elseif ($product_batch_id[$key]) {
                        $lims_product_warehouse_data = Product_Warehouse::where([['product_id', $pro_id], ['product_batch_id', $product_batch_id[$key]], ['warehouse_id', $data['warehouse_id']]])->first();

                        $product_batch_data = ProductBatch::find($product_batch_id[$key]);
                        $product_batch_data->qty -= $new_product_qty;
                        $product_batch_data->save();
                    } else {
                        $lims_product_warehouse_data = Product_Warehouse::FindProductWithoutVariant($pro_id, $data['warehouse_id'])->first();
                    }
                    $lims_product_data->qty -= $new_product_qty;
                    $lims_product_warehouse_data->qty -= $new_product_qty;

                    //deduct imei number if available
                    if (!str_contains($imei_number[$key], 'null')) {
                        $imei_numbers = explode(',', $imei_number[$key]);
                        $all_imei_numbers = explode(',', $lims_product_warehouse_data->imei_number);
                        foreach ($imei_numbers as $number) {
                            if (($j = array_search($number, $all_imei_numbers)) !== false) {
                                unset($all_imei_numbers[$j]);
                            }
                        }
                        $lims_product_warehouse_data->imei_number = implode(',', $all_imei_numbers);
                        $lims_product_warehouse_data->save();
                    }

                    $lims_product_data->save();
                    $lims_product_warehouse_data->save();
                }
            } else {
                $sale_unit_id = 0;
            }

            //collecting mail data
            if ($product_sale['variant_id']) {
                $variant_data = Variant::select('name')->find($product_sale['variant_id']);
                $mail_data['products'][$key] = $lims_product_data->name . ' [' . $variant_data->name . ']';
            } else {
                $mail_data['products'][$key] = $lims_product_data->name;
            }

            if ($lims_product_data->type == 'digital') {
                $mail_data['file'][$key] = url('/product/files') . '/' . $lims_product_data->file;
            } else {
                $mail_data['file'][$key] = '';
            }
            if ($sale_unit_id) {
                $mail_data['unit'][$key] = $lims_sale_unit_data->unit_code;
            } else {
                $mail_data['unit'][$key] = '';
            }

            $product_sale['sale_id'] = $id;
            $product_sale['product_id'] = $pro_id;
            $product_sale['imei_number'] = $imei_number[$key];
            $product_sale['product_batch_id'] = $product_batch_id[$key];
            $product_sale['qty'] = $mail_data['qty'][$key] = $qty[$key];
            $product_sale['sale_unit_id'] = $sale_unit_id;
            $product_sale['net_unit_price'] = $net_unit_price[$key];
            $product_sale['discount'] = $discount[$key];
            $product_sale['tax_rate'] = $tax_rate[$key];
            $product_sale['tax'] = $tax[$key];
            $product_sale['total'] = $mail_data['total'][$key] = $total[$key];
            //return $old_product_variant_id;

            if ($product_sale['variant_id'] && in_array($product_variant_id[$key], $old_product_variant_id)) {
                Product_Sale::where([['product_id', $pro_id], ['variant_id', $product_sale['variant_id']], ['sale_id', $id]])->update($product_sale);
            } elseif ($product_sale['variant_id'] === null && in_array($pro_id, $old_product_id)) {
                Product_Sale::where([['sale_id', $id], ['product_id', $pro_id]])->update($product_sale);
            } else {
                Product_Sale::create($product_sale);
            }
        }
        //return $product_variant_id;
        $lims_sale_data->update($data);
        //inserting data for custom fields
        $custom_field_data = [];
        $custom_fields = CustomField::where('belongs_to', 'sale')->select('name', 'type')->get();
        foreach ($custom_fields as $type => $custom_field) {
            $field_name = str_replace(' ', '_', strtolower($custom_field->name));
            if (isset($data[$field_name])) {
                if ($custom_field->type == 'checkbox' || $custom_field->type == 'multi_select') {
                    $custom_field_data[$field_name] = implode(',', $data[$field_name]);
                } else {
                    $custom_field_data[$field_name] = $data[$field_name];
                }
            }
        }
        if (count($custom_field_data)) {
            DB::table('sales')->where('id', $lims_sale_data->id)->update($custom_field_data);
        }
        $lims_customer_data = Customer::find($data['customer_id']);
        $message = 'Sale updated successfully';
        //collecting mail data
        $mail_setting = MailSetting::latest()->first();
        if ($lims_customer_data->email && $mail_setting) {
            $mail_data['email'] = $lims_customer_data->email;
            $mail_data['reference_no'] = $lims_sale_data->reference_no;
            $mail_data['sale_status'] = $lims_sale_data->sale_status;
            $mail_data['payment_status'] = $lims_sale_data->payment_status;
            $mail_data['total_qty'] = $lims_sale_data->total_qty;
            $mail_data['total_price'] = $lims_sale_data->total_price;
            $mail_data['order_tax'] = $lims_sale_data->order_tax;
            $mail_data['order_tax_rate'] = $lims_sale_data->order_tax_rate;
            $mail_data['order_discount'] = $lims_sale_data->order_discount;
            $mail_data['shipping_cost'] = $lims_sale_data->shipping_cost;
            $mail_data['grand_total'] = $lims_sale_data->grand_total;
            $mail_data['paid_amount'] = $lims_sale_data->paid_amount;
            $this->setMailInfo($mail_setting);
            try {
                Mail::to($mail_data['email'])->send(new SaleDetails($mail_data));
            } catch (\Exception $e) {
                $message = 'Sale updated successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
            }
        }

        return redirect('sales')->with('message', $message);
    }

    public function printLastReciept()
    {
        try {
            $sale = Sale::where('sale_status', 1)->latest()->first();
            return redirect()->route('sale.invoice', $sale->id);
        } catch (Exception $e) {
            return redirect()->back()->withErrors($e->getMessage());
        }
    }

    public function genInvoice($id)
    {
        $lims_sale_data = Sale::find($id);
        $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();

        if (cache()->has('biller_list')) {
            $lims_biller_data = cache()->get('biller_list')->find($lims_sale_data->biller_id);
        } else {
            $lims_biller_data = Biller::find($lims_sale_data->biller_id);
        }
        if (cache()->has('warehouse_list')) {
            $lims_warehouse_data = cache()->get('warehouse_list')->find($lims_sale_data->warehouse_id);
        } else {
            $lims_warehouse_data = Warehouse::find($lims_sale_data->warehouse_id);
        }

        if (cache()->has('customer_list')) {
            $lims_customer_data = cache()->get('customer_list')->find($lims_sale_data->customer_id);
        } else {
            $lims_customer_data = Customer::find($lims_sale_data->customer_id);
        }

        $lims_payment_data = Payment::where('sale_id', $id)->get();

        if (cache()->has('pos_setting')) {
            $lims_pos_setting_data = cache()->get('pos_setting');
        } else {
            $lims_pos_setting_data = PosSetting::select('invoice_option', 'thermal_invoice_size')->latest()->first();
        }

        $supportedIdentifiers = ['al', 'fr_BE', 'pt_BR', 'bg', 'cs', 'dk', 'nl', 'et', 'ka', 'de', 'fr', 'hu', 'id', 'it', 'lt', 'lv', 'ms', 'fa', 'pl', 'ro', 'sk', 'es', 'ru', 'sv', 'tr', 'tk', 'ua', 'yo']; //ar, az, ku, mk - not supported

        $defaultLocale = App::getLocale();
        $numberToWords = new NumberToWords();

        if (in_array($defaultLocale, $supportedIdentifiers)) {
            $numberTransformer = $numberToWords->getNumberTransformer($defaultLocale);
        } else {
            $numberTransformer = $numberToWords->getNumberTransformer('en');
        }

        if (config('is_zatca')) {
            //generating base64 TLV format qrtext for qrcode
            $qrText = GenerateQrCode::fromArray([
                new Seller(config('company_name')), // seller name
                new TaxNumber(config('vat_registration_number')), // seller tax number
                new InvoiceDate($lims_sale_data->created_at->toDateString() . 'T' . $lims_sale_data->created_at->toTimeString()), // invoice date as Zulu ISO8601 @see https://en.wikipedia.org/wiki/ISO_8601
                new InvoiceTotalAmount(number_format((float) $lims_sale_data->grand_total, 4, '.', '')), // invoice total amount
                new InvoiceTaxAmount(number_format((float) ($lims_sale_data->total_tax + $lims_sale_data->order_tax), 4, '.', '')), // invoice tax amount
                // TODO :: Support others tags
            ])->toBase64();
        } else {
            $qrText = $lims_sale_data->reference_no;
        }
        if (is_null($lims_sale_data->exchange_rate)) {
            $numberInWords = $numberTransformer->toWords($lims_sale_data->grand_total);
            $currency_code = cache()->get('currency')->code;
        } else {
            $numberInWords = $numberTransformer->toWords($lims_sale_data->grand_total);
            $sale_currency = DB::table('currencies')->select('code')->where('id', $lims_sale_data->currency_id)->first();
            $currency_code = $sale_currency->code;
        }
        $paying_methods = Payment::where('sale_id', $id)->pluck('paying_method')->toArray();
        $paid_by_info = '';
        foreach ($paying_methods as $key => $paying_method) {
            if ($key) {
                $paid_by_info .= ', ' . $paying_method;
            } else {
                $paid_by_info = $paying_method;
            }
        }
        $sale_custom_fields = CustomField::where([['belongs_to', 'sale'], ['is_invoice', true]])->pluck('name');
        $customer_custom_fields = CustomField::where([['belongs_to', 'customer'], ['is_invoice', true]])->pluck('name');
        $product_custom_fields = CustomField::where([['belongs_to', 'product'], ['is_invoice', true]])->pluck('name');
        $returned_amount = DB::table('sales')
            ->join('returns', 'sales.id', '=', 'returns.sale_id')
            ->where([['sales.customer_id', $lims_customer_data->id], ['sales.payment_status', '!=', 4]])
            ->sum('returns.grand_total');
        $saleData = DB::table('sales')
            ->where([['customer_id', $lims_customer_data->id], ['id', $lims_sale_data->id]])
            ->selectRaw('SUM(grand_total) as grand_total,SUM(paid_amount) as paid_amount')
            ->first();
        $totalDue = $saleData->grand_total - $returned_amount - $saleData->paid_amount;

        if ($lims_pos_setting_data->invoice_option == 'A4') {
            return view('backend.sale.a4_invoice', compact('lims_sale_data', 'currency_code', 'lims_product_sale_data', 'lims_biller_data', 'lims_warehouse_data', 'lims_customer_data', 'lims_payment_data', 'numberInWords', 'paid_by_info', 'sale_custom_fields', 'customer_custom_fields', 'product_custom_fields', 'qrText', 'totalDue'));
        } elseif ($lims_sale_data->sale_type == 'online') {
            return view('backend.sale.a4_invoice', compact('lims_sale_data', 'currency_code', 'lims_product_sale_data', 'lims_biller_data', 'lims_warehouse_data', 'lims_customer_data', 'lims_payment_data', 'numberInWords', 'paid_by_info', 'sale_custom_fields', 'customer_custom_fields', 'product_custom_fields', 'qrText', 'totalDue'));
        } elseif ($lims_pos_setting_data->invoice_option == 'thermal' && $lims_pos_setting_data->thermal_invoice_size == '58') {
            return view('backend.sale.invoice58', compact('lims_sale_data', 'currency_code', 'lims_product_sale_data', 'lims_biller_data', 'lims_warehouse_data', 'lims_customer_data', 'lims_payment_data', 'numberInWords', 'sale_custom_fields', 'customer_custom_fields', 'product_custom_fields', 'qrText', 'totalDue'));
        } else {
            return view('backend.sale.invoice', compact('lims_sale_data', 'currency_code', 'lims_product_sale_data', 'lims_biller_data', 'lims_warehouse_data', 'lims_customer_data', 'lims_payment_data', 'numberInWords', 'sale_custom_fields', 'customer_custom_fields', 'product_custom_fields', 'qrText', 'totalDue'));
        }
    }

    public function addPayment(Request $request)
    {
        $data = $request->all();
        if (!$data['amount']) {
            $data['amount'] = 0.0;
        }

        $lims_sale_data = Sale::find($data['sale_id']);
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);
        $lims_sale_data->paid_amount += $data['amount'];
        $balance = $lims_sale_data->grand_total - $lims_sale_data->paid_amount;
        if ($balance > 0 || $balance < 0) {
            $lims_sale_data->payment_status = 2;
        } elseif ($balance == 0) {
            $lims_sale_data->payment_status = 4;
        }

        if ($data['paid_by_id'] == 1) {
            $paying_method = 'Cash';
        } elseif ($data['paid_by_id'] == 2) {
            $paying_method = 'Gift Card';
        } elseif ($data['paid_by_id'] == 3) {
            $paying_method = 'Credit Card';
        } elseif ($data['paid_by_id'] == 4) {
            $paying_method = 'Cheque';
        } elseif ($data['paid_by_id'] == 5) {
            $paying_method = 'Paypal';
        } elseif ($data['paid_by_id'] == 6) {
            $paying_method = 'Deposit';
        } elseif ($data['paid_by_id'] == 7) {
            $paying_method = 'Points';
        }

        $cash_register_data = CashRegister::where([['user_id', Auth::id()], ['warehouse_id', $lims_sale_data->warehouse_id], ['status', true]])->first();

        $lims_payment_data = new Payment();
        $lims_payment_data->user_id = Auth::id();
        $lims_payment_data->sale_id = $lims_sale_data->id;
        if ($cash_register_data) {
            $lims_payment_data->cash_register_id = $cash_register_data->id;
        }
        $lims_payment_data->account_id = $data['account_id'];
        $data['payment_reference'] = 'spr-' . date('Ymd') . '-' . date('his');
        $lims_payment_data->payment_reference = $data['payment_reference'];
        $lims_payment_data->amount = $data['amount'];
        $lims_payment_data->change = $data['paying_amount'] - $data['amount'];
        $lims_payment_data->paying_method = $paying_method;
        $lims_payment_data->payment_note = $data['payment_note'];
        $lims_payment_data->payment_receiver = $data['payment_receiver'];
        $lims_payment_data->save();
        $lims_sale_data->save();

        $lims_payment_data = Payment::latest()->first();
        $data['payment_id'] = $lims_payment_data->id;

        if ($paying_method == 'Gift Card') {
            $lims_gift_card_data = GiftCard::find($data['gift_card_id']);
            $lims_gift_card_data->expense += $data['amount'];
            $lims_gift_card_data->save();
            PaymentWithGiftCard::create($data);
        } elseif ($paying_method == 'Credit Card') {
            $lims_pos_setting_data = PosSetting::latest()->first();
            if ($lims_pos_setting_data->stripe_secret_key) {
                Stripe::setApiKey($lims_pos_setting_data->stripe_secret_key);
                $token = $data['stripeToken'];
                $amount = $data['amount'];

                $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('customer_id', $lims_sale_data->customer_id)->first();

                if (!$lims_payment_with_credit_card_data) {
                    // Create a Customer:
                    $customer = \Stripe\Customer::create([
                        'source' => $token,
                    ]);

                    // Charge the Customer instead of the card:
                    $charge = \Stripe\Charge::create([
                        'amount' => $amount * 100,
                        'currency' => 'usd',
                        'customer' => $customer->id,
                    ]);
                    $data['customer_stripe_id'] = $customer->id;
                } else {
                    $customer_id = $lims_payment_with_credit_card_data->customer_stripe_id;

                    $charge = \Stripe\Charge::create([
                        'amount' => $amount * 100,
                        'currency' => 'usd',
                        'customer' => $customer_id, // Previously stored, then retrieved
                    ]);
                    $data['customer_stripe_id'] = $customer_id;
                }
                $data['customer_id'] = $lims_sale_data->customer_id;
                $data['charge_id'] = $charge->id;
                PaymentWithCreditCard::create($data);
            }
        } elseif ($paying_method == 'Cheque') {
            PaymentWithCheque::create($data);
        } elseif ($paying_method == 'Paypal') {
            $provider = new ExpressCheckout();
            $paypal_data['items'] = [];
            $paypal_data['items'][] = [
                'name' => 'Paid Amount',
                'price' => $data['amount'],
                'qty' => 1,
            ];
            $paypal_data['invoice_id'] = $lims_payment_data->payment_reference;
            $paypal_data['invoice_description'] = "Reference: {$paypal_data['invoice_id']}";
            $paypal_data['return_url'] = url('/sale/paypalPaymentSuccess/' . $lims_payment_data->id);
            $paypal_data['cancel_url'] = url('/sale');

            $total = 0;
            foreach ($paypal_data['items'] as $item) {
                $total += $item['price'] * $item['qty'];
            }

            $paypal_data['total'] = $total;
            $response = $provider->setExpressCheckout($paypal_data);
            return redirect($response['paypal_link']);
        } elseif ($paying_method == 'Deposit') {
            $lims_customer_data->expense += $data['amount'];
            $lims_customer_data->save();
        } elseif ($paying_method == 'Points') {
            $lims_reward_point_setting_data = RewardPointSetting::latest()->first();
            $used_points = ceil($data['amount'] / $lims_reward_point_setting_data->per_point_amount);

            $lims_payment_data->used_points = $used_points;
            $lims_payment_data->save();

            $lims_customer_data->points -= $used_points;
            $lims_customer_data->save();
        }
        $message = 'Payment created successfully';
        $mail_setting = MailSetting::latest()->first();
        if ($lims_customer_data->email && $mail_setting) {
            $mail_data['email'] = $lims_customer_data->email;
            $mail_data['sale_reference'] = $lims_sale_data->reference_no;
            $mail_data['payment_reference'] = $lims_payment_data->payment_reference;
            $mail_data['payment_method'] = $lims_payment_data->paying_method;
            $mail_data['grand_total'] = $lims_sale_data->grand_total;
            $mail_data['paid_amount'] = $lims_payment_data->amount;
            $mail_data['currency'] = config('currency');
            $mail_data['due'] = $balance;
            $this->setMailInfo($mail_setting);
            try {
                Mail::to($mail_data['email'])->send(new PaymentDetails($mail_data));
            } catch (\Exception $e) {
                $message = 'Payment created successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
            }
        }
        return redirect('sales')->with('message', $message);
    }

    public function getPayment($id)
    {
        $lims_payment_list = Payment::where('sale_id', $id)->get();
        $date = [];
        $payment_reference = [];
        $paid_amount = [];
        $paying_method = [];
        $payment_id = [];
        $payment_note = [];
        $gift_card_id = [];
        $cheque_no = [];
        $change = [];
        $paying_amount = [];
        $payment_receiver = [];
        $account_name = [];
        $account_id = [];

        foreach ($lims_payment_list as $payment) {
            $date[] = date(config('date_format'), strtotime($payment->created_at->toDateString())) . ' ' . $payment->created_at->toTimeString();
            $payment_reference[] = $payment->payment_reference;
            $paid_amount[] = $payment->amount;
            $change[] = $payment->change;
            $paying_method[] = $payment->paying_method;
            $paying_amount[] = $payment->amount + $payment->change;
            $payment_receiver[] = $payment->payment_receiver;
            if ($payment->paying_method == 'Gift Card') {
                $lims_payment_gift_card_data = PaymentWithGiftCard::where('payment_id', $payment->id)->first();
                $gift_card_id[] = $lims_payment_gift_card_data->gift_card_id;
            } elseif ($payment->paying_method == 'Cheque') {
                $lims_payment_cheque_data = PaymentWithCheque::where('payment_id', $payment->id)->first();
                if ($lims_payment_cheque_data) {
                    $cheque_no[] = $lims_payment_cheque_data->cheque_no;
                } else {
                    $cheque_no[] = null;
                }
            } else {
                $cheque_no[] = $gift_card_id[] = null;
            }
            $payment_id[] = $payment->id;
            $payment_note[] = $payment->payment_note;
            $lims_account_data = Account::find($payment->account_id);
            $account_name[] = $lims_account_data->name;
            $account_id[] = $lims_account_data->id;
        }
        $payments[] = $date;
        $payments[] = $payment_reference;
        $payments[] = $paid_amount;
        $payments[] = $paying_method;
        $payments[] = $payment_id;
        $payments[] = $payment_note;
        $payments[] = $cheque_no;
        $payments[] = $gift_card_id;
        $payments[] = $change;
        $payments[] = $paying_amount;
        $payments[] = $account_name;
        $payments[] = $account_id;
        $payments[] = $payment_receiver;

        return $payments;
    }

    public function updatePayment(Request $request)
    {
        $data = $request->all();
        //return $data;
        $lims_payment_data = Payment::find($data['payment_id']);
        $lims_sale_data = Sale::find($lims_payment_data->sale_id);
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);
        //updating sale table
        $amount_dif = $lims_payment_data->amount - $data['edit_amount'];
        $lims_sale_data->paid_amount = $lims_sale_data->paid_amount - $amount_dif;
        $balance = $lims_sale_data->grand_total - $lims_sale_data->paid_amount;
        if ($balance > 0 || $balance < 0) {
            $lims_sale_data->payment_status = 2;
        } elseif ($balance == 0) {
            $lims_sale_data->payment_status = 4;
        }
        $lims_sale_data->save();

        if ($lims_payment_data->paying_method == 'Deposit') {
            $lims_customer_data->expense -= $lims_payment_data->amount;
            $lims_customer_data->save();
        } elseif ($lims_payment_data->paying_method == 'Points') {
            $lims_customer_data->points += $lims_payment_data->used_points;
            $lims_customer_data->save();
            $lims_payment_data->used_points = 0;
        }
        if ($data['edit_paid_by_id'] == 1) {
            $lims_payment_data->paying_method = 'Cash';
        } elseif ($data['edit_paid_by_id'] == 2) {
            if ($lims_payment_data->paying_method == 'Gift Card') {
                $lims_payment_gift_card_data = PaymentWithGiftCard::where('payment_id', $data['payment_id'])->first();

                $lims_gift_card_data = GiftCard::find($lims_payment_gift_card_data->gift_card_id);
                $lims_gift_card_data->expense -= $lims_payment_data->amount;
                $lims_gift_card_data->save();

                $lims_gift_card_data = GiftCard::find($data['gift_card_id']);
                $lims_gift_card_data->expense += $data['edit_amount'];
                $lims_gift_card_data->save();

                $lims_payment_gift_card_data->gift_card_id = $data['gift_card_id'];
                $lims_payment_gift_card_data->save();
            } else {
                $lims_payment_data->paying_method = 'Gift Card';
                $lims_gift_card_data = GiftCard::find($data['gift_card_id']);
                $lims_gift_card_data->expense += $data['edit_amount'];
                $lims_gift_card_data->save();
                PaymentWithGiftCard::create($data);
            }
        } elseif ($data['edit_paid_by_id'] == 3) {
            $lims_pos_setting_data = PosSetting::latest()->first();
            if ($lims_pos_setting_data->stripe_secret_key) {
                Stripe::setApiKey($lims_pos_setting_data->stripe_secret_key);
                if ($lims_payment_data->paying_method == 'Credit Card') {
                    $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('payment_id', $lims_payment_data->id)->first();

                    \Stripe\Refund::create([
                        'charge' => $lims_payment_with_credit_card_data->charge_id,
                    ]);

                    $customer_id = $lims_payment_with_credit_card_data->customer_stripe_id;

                    $charge = \Stripe\Charge::create([
                        'amount' => $data['edit_amount'] * 100,
                        'currency' => 'usd',
                        'customer' => $customer_id,
                    ]);
                    $lims_payment_with_credit_card_data->charge_id = $charge->id;
                    $lims_payment_with_credit_card_data->save();
                } else {
                    $token = $data['stripeToken'];
                    $amount = $data['edit_amount'];
                    $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('customer_id', $lims_sale_data->customer_id)->first();

                    if (!$lims_payment_with_credit_card_data) {
                        $customer = \Stripe\Customer::create([
                            'source' => $token,
                        ]);

                        $charge = \Stripe\Charge::create([
                            'amount' => $amount * 100,
                            'currency' => 'usd',
                            'customer' => $customer->id,
                        ]);
                        $data['customer_stripe_id'] = $customer->id;
                    } else {
                        $customer_id = $lims_payment_with_credit_card_data->customer_stripe_id;

                        $charge = \Stripe\Charge::create([
                            'amount' => $amount * 100,
                            'currency' => 'usd',
                            'customer' => $customer_id,
                        ]);
                        $data['customer_stripe_id'] = $customer_id;
                    }
                    $data['customer_id'] = $lims_sale_data->customer_id;
                    $data['charge_id'] = $charge->id;
                    PaymentWithCreditCard::create($data);
                }
            }
            $lims_payment_data->paying_method = 'Credit Card';
        } elseif ($data['edit_paid_by_id'] == 4) {
            if ($lims_payment_data->paying_method == 'Cheque') {
                $lims_payment_cheque_data = PaymentWithCheque::where('payment_id', $data['payment_id'])->first();
                if ($lims_payment_cheque_data) {
                    $lims_payment_cheque_data->cheque_no = $data['edit_cheque_no'];
                    $lims_payment_cheque_data->save();
                } elseif ($data['edit_cheque_no']) {
                    PaymentWithCheque::create([
                        'payment_id' => $lims_payment_data->id,
                        'cheque_no' => $data['edit_cheque_no'],
                    ]);
                }
            } else {
                $lims_payment_data->paying_method = 'Cheque';
                $data['cheque_no'] = $data['edit_cheque_no'];
                PaymentWithCheque::create($data);
            }
        } elseif ($data['edit_paid_by_id'] == 5) {
            //updating payment data
            $lims_payment_data->amount = $data['edit_amount'];
            $lims_payment_data->paying_method = 'Paypal';
            $lims_payment_data->payment_note = $data['edit_payment_note'];
            $lims_payment_data->save();

            $provider = new ExpressCheckout();
            $paypal_data['items'] = [];
            $paypal_data['items'][] = [
                'name' => 'Paid Amount',
                'price' => $data['edit_amount'],
                'qty' => 1,
            ];
            $paypal_data['invoice_id'] = $lims_payment_data->payment_reference;
            $paypal_data['invoice_description'] = "Reference: {$paypal_data['invoice_id']}";
            $paypal_data['return_url'] = url('/sale/paypalPaymentSuccess/' . $lims_payment_data->id);
            $paypal_data['cancel_url'] = url('/sale');

            $total = 0;
            foreach ($paypal_data['items'] as $item) {
                $total += $item['price'] * $item['qty'];
            }

            $paypal_data['total'] = $total;
            $response = $provider->setExpressCheckout($paypal_data);
            return redirect($response['paypal_link']);
        } elseif ($data['edit_paid_by_id'] == 6) {
            $lims_payment_data->paying_method = 'Deposit';
            $lims_customer_data->expense += $data['edit_amount'];
            $lims_customer_data->save();
        } elseif ($data['edit_paid_by_id'] == 7) {
            $lims_payment_data->paying_method = 'Points';
            $lims_reward_point_setting_data = RewardPointSetting::latest()->first();
            $used_points = ceil($data['edit_amount'] / $lims_reward_point_setting_data->per_point_amount);
            $lims_payment_data->used_points = $used_points;
            $lims_customer_data->points -= $used_points;
            $lims_customer_data->save();
        }
        //updating payment data
        $lims_payment_data->account_id = $data['account_id'];
        $lims_payment_data->amount = $data['edit_amount'];
        $lims_payment_data->change = $data['edit_paying_amount'] - $data['edit_amount'];
        $lims_payment_data->payment_note = $data['edit_payment_note'];
        $lims_payment_data->payment_note = $data['edit_payment_note'];
        $lims_payment_data->payment_receiver = $data['payment_receiver'];
        $lims_payment_data->save();
        $message = 'Payment updated successfully';
        //collecting male data
        $mail_setting = MailSetting::latest()->first();
        if ($lims_customer_data->email && $mail_setting) {
            $mail_data['email'] = $lims_customer_data->email;
            $mail_data['sale_reference'] = $lims_sale_data->reference_no;
            $mail_data['payment_reference'] = $lims_payment_data->payment_reference;
            $mail_data['payment_method'] = $lims_payment_data->paying_method;
            $mail_data['grand_total'] = $lims_sale_data->grand_total;
            $mail_data['paid_amount'] = $lims_payment_data->amount;
            $mail_data['currency'] = config('currency');
            $mail_data['due'] = $balance;
            $this->setMailInfo($mail_setting);
            try {
                Mail::to($mail_data['email'])->send(new PaymentDetails($mail_data));
            } catch (\Exception $e) {
                $message = 'Payment updated successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
            }
        }
        return redirect('sales')->with('message', $message);
    }

    public function deletePayment(Request $request)
    {
        $lims_payment_data = Payment::find($request['id']);
        $lims_sale_data = Sale::where('id', $lims_payment_data->sale_id)->first();
        $lims_sale_data->paid_amount -= $lims_payment_data->amount;
        $balance = $lims_sale_data->grand_total - $lims_sale_data->paid_amount;
        if ($balance > 0 || $balance < 0) {
            $lims_sale_data->payment_status = 2;
        } elseif ($balance == 0) {
            $lims_sale_data->payment_status = 4;
        }
        $lims_sale_data->save();

        if ($lims_payment_data->paying_method == 'Gift Card') {
            $lims_payment_gift_card_data = PaymentWithGiftCard::where('payment_id', $request['id'])->first();
            $lims_gift_card_data = GiftCard::find($lims_payment_gift_card_data->gift_card_id);
            $lims_gift_card_data->expense -= $lims_payment_data->amount;
            $lims_gift_card_data->save();
            $lims_payment_gift_card_data->delete();
        } elseif ($lims_payment_data->paying_method == 'Credit Card') {
            $lims_pos_setting_data = PosSetting::latest()->first();
            if ($lims_pos_setting_data->stripe_secret_key) {
                $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('payment_id', $request['id'])->first();
                Stripe::setApiKey($lims_pos_setting_data->stripe_secret_key);
                \Stripe\Refund::create([
                    'charge' => $lims_payment_with_credit_card_data->charge_id,
                ]);

                $lims_payment_with_credit_card_data->delete();
            }
        } elseif ($lims_payment_data->paying_method == 'Cheque') {
            $lims_payment_cheque_data = PaymentWithCheque::where('payment_id', $request['id'])->first();
            $lims_payment_cheque_data->delete();
        } elseif ($lims_payment_data->paying_method == 'Paypal') {
            $lims_payment_paypal_data = PaymentWithPaypal::where('payment_id', $request['id'])->first();
            if ($lims_payment_paypal_data) {
                $provider = new ExpressCheckout();
                $response = $provider->refundTransaction($lims_payment_paypal_data->transaction_id);
                $lims_payment_paypal_data->delete();
            }
        } elseif ($lims_payment_data->paying_method == 'Deposit') {
            $lims_customer_data = Customer::find($lims_sale_data->customer_id);
            $lims_customer_data->expense -= $lims_payment_data->amount;
            $lims_customer_data->save();
        } elseif ($lims_payment_data->paying_method == 'Points') {
            $lims_customer_data = Customer::find($lims_sale_data->customer_id);
            $lims_customer_data->points += $lims_payment_data->used_points;
            $lims_customer_data->save();
        }
        $lims_payment_data->delete();
        return redirect('sales')->with('not_permitted', 'Payment deleted successfully');
    }

    public function todaySale()
    {
        $data['total_sale_amount'] = Sale::whereDate('created_at', date('Y-m-d'))->sum('grand_total');
        $data['total_payment'] = Payment::whereDate('created_at', date('Y-m-d'))->sum('amount');
        $data['cash_payment'] = Payment::where([['paying_method', 'Cash']])
            ->whereDate('created_at', date('Y-m-d'))
            ->sum('amount');
        $data['credit_card_payment'] = Payment::where([['paying_method', 'Credit Card']])
            ->whereDate('created_at', date('Y-m-d'))
            ->sum('amount');
        $data['gift_card_payment'] = Payment::where([['paying_method', 'Gift Card']])
            ->whereDate('created_at', date('Y-m-d'))
            ->sum('amount');
        $data['deposit_payment'] = Payment::where([['paying_method', 'Deposit']])
            ->whereDate('created_at', date('Y-m-d'))
            ->sum('amount');
        $data['cheque_payment'] = Payment::where([['paying_method', 'Cheque']])
            ->whereDate('created_at', date('Y-m-d'))
            ->sum('amount');
        $data['paypal_payment'] = Payment::where([['paying_method', 'Paypal']])
            ->whereDate('created_at', date('Y-m-d'))
            ->sum('amount');
        $data['total_sale_return'] = Returns::whereDate('created_at', date('Y-m-d'))->sum('grand_total');
        $data['total_expense'] = Expense::whereDate('created_at', date('Y-m-d'))->sum('amount');
        $data['total_cash'] = $data['total_payment'] - ($data['total_sale_return'] + $data['total_expense']);
        return $data;
    }

    public function todayProfit($warehouse_id)
    {
        if ($warehouse_id == 0) {
            $product_sale_data = Product_Sale::select(DB::raw('product_id, product_batch_id, sum(qty) as sold_qty, sum(total) as sold_amount'))->whereDate('created_at', date('Y-m-d'))->groupBy('product_id', 'product_batch_id')->get();
        } else {
            $product_sale_data = Sale::join('product_sales', 'sales.id', '=', 'product_sales.sale_id')->select(DB::raw('product_sales.product_id, product_sales.product_batch_id, sum(product_sales.qty) as sold_qty, sum(product_sales.total) as sold_amount'))->where('sales.warehouse_id', $warehouse_id)->whereDate('sales.created_at', date('Y-m-d'))->groupBy('product_sales.product_id', 'product_sales.product_batch_id')->get();
        }

        $product_revenue = 0;
        $product_cost = 0;
        $profit = 0;
        foreach ($product_sale_data as $key => $product_sale) {
            if ($warehouse_id == 0) {
                if ($product_sale->product_batch_id) {
                    $product_purchase_data = ProductPurchase::where([['product_id', $product_sale->product_id], ['product_batch_id', $product_sale->product_batch_id]])->get();
                } else {
                    $product_purchase_data = ProductPurchase::where('product_id', $product_sale->product_id)->get();
                }
            } else {
                if ($product_sale->product_batch_id) {
                    $product_purchase_data = Purchase::join('product_purchases', 'purchases.id', '=', 'product_purchases.purchase_id')
                        ->where([['product_purchases.product_id', $product_sale->product_id], ['product_purchases.product_batch_id', $product_sale->product_batch_id], ['purchases.warehouse_id', $warehouse_id]])
                        ->select('product_purchases.*')
                        ->get();
                } else {
                    $product_purchase_data = Purchase::join('product_purchases', 'purchases.id', '=', 'product_purchases.purchase_id')
                        ->where([['product_purchases.product_id', $product_sale->product_id], ['purchases.warehouse_id', $warehouse_id]])
                        ->select('product_purchases.*')
                        ->get();
                }
            }

            $purchased_qty = 0;
            $purchased_amount = 0;
            $sold_qty = $product_sale->sold_qty;
            $product_revenue += $product_sale->sold_amount;
            foreach ($product_purchase_data as $key => $product_purchase) {
                $purchased_qty += $product_purchase->qty;
                $purchased_amount += $product_purchase->total;
                if ($purchased_qty >= $sold_qty) {
                    $qty_diff = $purchased_qty - $sold_qty;
                    $unit_cost = $product_purchase->total / $product_purchase->qty;
                    $purchased_amount -= $qty_diff * $unit_cost;
                    break;
                }
            }

            $product_cost += $purchased_amount;
            $profit += $product_sale->sold_amount - $purchased_amount;
        }

        $data['product_revenue'] = $product_revenue;
        $data['product_cost'] = $product_cost;
        if ($warehouse_id == 0) {
            $data['expense_amount'] = Expense::whereDate('created_at', date('Y-m-d'))->sum('amount');
        } else {
            $data['expense_amount'] = Expense::where('warehouse_id', $warehouse_id)->whereDate('created_at', date('Y-m-d'))->sum('amount');
        }

        $data['profit'] = $profit - $data['expense_amount'];
        return $data;
    }

    public function deleteBySelection(Request $request)
    {
        $sale_id = $request['saleIdArray'];
        foreach ($sale_id as $id) {
            $lims_sale_data = Sale::find($id);
            if (!$lims_sale_data || $lims_sale_data->sale_status == 1) {
                continue;
            }

            // 1. Delete Returns
            $return_ids = Returns::where('sale_id', $id)->pluck('id')->toArray();
            if (count($return_ids)) {
                ProductReturn::whereIn('return_id', $return_ids)->delete();
                Returns::whereIn('id', $return_ids)->delete();
            }

            // 2. Adjust inventory and delete product_sales
            $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
            $tracking = OrderTracking::where('sale_id', $id)->first();
            $trackingStatus = $tracking->current_status ?? '';

            if ($lims_sale_data->sale_type == 'website'
                && !empty($lims_sale_data->stock_reserved_at)
                && empty($lims_sale_data->stock_deducted_at)
                && empty($lims_sale_data->stock_released_at)
            ) {
                $this->releaseOnlineOrderReservation($lims_sale_data);
                $lims_sale_data->stock_released_at = now();
                $lims_sale_data->stock_released_by = Auth::id();
                $lims_sale_data->save();
            }

            // Should we restore inventory?
            // Yes if:
            // 1. Sale status is 1 (Completed/Delivered)
            // 2. Sale type is website AND inventory was deducted
            $restoreInventory = ($lims_sale_data->sale_status == 1) ||
                ($lims_sale_data->sale_type == 'website' && !empty($lims_sale_data->stock_deducted_at));

            foreach ($lims_product_sale_data as $product_sale) {
                $lims_product_data = Product::find($product_sale->product_id);
                if ($lims_product_data && $restoreInventory) {
                    if ($lims_product_data->type == 'combo') {
                        if (!in_array('manufacturing', explode(',', config('addons')))) {
                            $product_list = explode(',', $lims_product_data->product_list);
                            $variant_list = $lims_product_data->variant_list ? explode(',', $lims_product_data->variant_list) : [];
                            $qty_list = explode(',', $lims_product_data->qty_list);

                            foreach ($product_list as $index => $child_id) {
                                $child_data = Product::find($child_id);
                                if ($child_data) {
                                    $qty_to_add = $product_sale->qty * ($qty_list[$index] ?? 1);
                                    if (count($variant_list) && !empty($variant_list[$index])) {
                                        $child_product_variant_data = ProductVariant::where([['product_id', $child_id], ['variant_id', $variant_list[$index]]])->first();
                                        if ($child_product_variant_data) {
                                            $child_product_variant_data->qty += $qty_to_add;
                                            $child_product_variant_data->save();
                                        }
                                        $child_warehouse_data = Product_Warehouse::where([['product_id', $child_id], ['variant_id', $variant_list[$index]], ['warehouse_id', $lims_sale_data->warehouse_id]])->first();
                                    } else {
                                        $child_warehouse_data = Product_Warehouse::where([['product_id', $child_id], ['warehouse_id', $lims_sale_data->warehouse_id]])->first();
                                    }

                                    $child_data->qty += $qty_to_add;
                                    $child_data->save();
                                    if ($child_warehouse_data) {
                                        $child_warehouse_data->qty += $qty_to_add;
                                        $child_warehouse_data->save();
                                    }
                                }
                            }
                        }
                    } else {
                        $qty = $product_sale->qty;
                        if ($product_sale->sale_unit_id != 0) {
                            $lims_sale_unit_data = Unit::find($product_sale->sale_unit_id);
                            if ($lims_sale_unit_data) {
                                if ($lims_sale_unit_data->operator == '*') {
                                    $qty = $product_sale->qty * $lims_sale_unit_data->operation_value;
                                } else {
                                    $qty = $product_sale->qty / $lims_sale_unit_data->operation_value;
                                }
                            }
                        }

                        if ($product_sale->variant_id) {
                            $lims_product_variant_data = ProductVariant::FindExactProduct($lims_product_data->id, $product_sale->variant_id)->first();
                            if ($lims_product_variant_data) {
                                $lims_product_variant_data->qty += $qty;
                                $lims_product_variant_data->save();
                            }
                            $lims_product_warehouse_data = Product_Warehouse::FindProductWithVariant($lims_product_data->id, $product_sale->variant_id, $lims_sale_data->warehouse_id)->first();
                        } elseif ($product_sale->product_batch_id) {
                            $lims_product_batch_data = ProductBatch::find($product_sale->product_batch_id);
                            if ($lims_product_batch_data) {
                                $lims_product_batch_data->qty += $qty;
                                $lims_product_batch_data->save();
                            }
                            $lims_product_warehouse_data = Product_Warehouse::where([['product_batch_id', $product_sale->product_batch_id], ['warehouse_id', $lims_sale_data->warehouse_id]])->first();
                        } else {
                            $lims_product_warehouse_data = Product_Warehouse::FindProductWithoutVariant($lims_product_data->id, $lims_sale_data->warehouse_id)->first();
                        }

                        $lims_product_data->qty += $qty;
                        $lims_product_data->save();
                        if ($lims_product_warehouse_data) {
                            $lims_product_warehouse_data->qty += $qty;
                            if ($product_sale->imei_number) {
                                if ($lims_product_warehouse_data->imei_number) {
                                    $lims_product_warehouse_data->imei_number .= ',' . $product_sale->imei_number;
                                } else {
                                    $lims_product_warehouse_data->imei_number = $product_sale->imei_number;
                                }
                            }
                            $lims_product_warehouse_data->save();
                        }
                    }
                }
                $product_sale->delete();
            }

            // 3. Delete Payments and adjust adjustments
            $lims_payment_data = Payment::where('sale_id', $id)->get();
            foreach ($lims_payment_data as $payment) {
                if ($payment->paying_method == 'Gift Card') {
                    $lims_payment_with_gift_card_data = PaymentWithGiftCard::where('payment_id', $payment->id)->first();
                    if ($lims_payment_with_gift_card_data) {
                        $lims_gift_card_data = GiftCard::find($lims_payment_with_gift_card_data->gift_card_id);
                        if ($lims_gift_card_data) {
                            $lims_gift_card_data->expense -= $payment->amount;
                            $lims_gift_card_data->save();
                        }
                        $lims_payment_with_gift_card_data->delete();
                    }
                } elseif ($payment->paying_method == 'Cheque') {
                    PaymentWithCheque::where('payment_id', $payment->id)->delete();
                } elseif ($payment->paying_method == 'Credit Card') {
                    PaymentWithCreditCard::where('payment_id', $payment->id)->delete();
                } elseif ($payment->paying_method == 'Paypal') {
                    PaymentWithPaypal::where('payment_id', $payment->id)->delete();
                } elseif ($payment->paying_method == 'Deposit') {
                    $lims_customer_data = Customer::find($lims_sale_data->customer_id);
                    if ($lims_customer_data) {
                        $lims_customer_data->expense -= $payment->amount;
                        $lims_customer_data->save();
                    }
                }
                $payment->delete();
            }

            // 4. Delete Tracking
            if ($tracking) {
                OrderTrackingHistory::where('tracking_id', $tracking->id)->delete();
                $tracking->delete();
            }

            // 5. Delete Delivery
            Delivery::where('sale_id', $id)->delete();

            // 6. Adjust Coupon
            if ($lims_sale_data->coupon_id) {
                $lims_coupon_data = Coupon::find($lims_sale_data->coupon_id);
                if ($lims_coupon_data) {
                    $lims_coupon_data->used -= 1;
                    $lims_coupon_data->save();
                }
            }

            // 7. Delete Reward Point Usage
            RewardPointUsage::where('order_id', $id)->delete();

            // 8. Delete document file and Sale
            $document = $lims_sale_data->document;
            $lims_sale_data->delete();
            if ($document) {
                $this->fileDelete(public_path('documents/sale/'), $document);
            }
        }
        return 'Sale deleted successfully!';
    }

    public function destroy($id)
    {
        $lims_sale_data = Sale::find($id);
        if (!$lims_sale_data) {
            return redirect()->back()->with('not_permitted', 'Sale not found');
        }
        if ($lims_sale_data->sale_status == 1) {
            return redirect()->back()->with('not_permitted', 'Completed/Delivered sale cannot be deleted');
        }

        // 1. Delete Returns
        $return_ids = Returns::where('sale_id', $id)->pluck('id')->toArray();
        if (count($return_ids)) {
            ProductReturn::whereIn('return_id', $return_ids)->delete();
            Returns::whereIn('id', $return_ids)->delete();
        }

        // 2. Adjust inventory and delete product_sales
        $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
        $tracking = OrderTracking::where('sale_id', $id)->first();
        $trackingStatus = $tracking->current_status ?? '';

        if ($lims_sale_data->sale_type == 'website'
            && !empty($lims_sale_data->stock_reserved_at)
            && empty($lims_sale_data->stock_deducted_at)
            && empty($lims_sale_data->stock_released_at)
        ) {
            $this->releaseOnlineOrderReservation($lims_sale_data);
            $lims_sale_data->stock_released_at = now();
            $lims_sale_data->stock_released_by = Auth::id();
            $lims_sale_data->save();
        }

        // Should we restore inventory?
        // Yes if:
        // 1. Sale status is 1 (Completed/Delivered)
        // 2. Sale type is website AND inventory was deducted
        $restoreInventory = ($lims_sale_data->sale_status == 1) ||
            ($lims_sale_data->sale_type == 'website' && !empty($lims_sale_data->stock_deducted_at));

        foreach ($lims_product_sale_data as $product_sale) {
            $lims_product_data = Product::find($product_sale->product_id);
            if ($lims_product_data && $restoreInventory) {
                if ($lims_product_data->type == 'combo') {
                    if (!in_array('manufacturing', explode(',', config('addons')))) {
                        $product_list = explode(',', $lims_product_data->product_list);
                        $variant_list = $lims_product_data->variant_list ? explode(',', $lims_product_data->variant_list) : [];
                        $qty_list = explode(',', $lims_product_data->qty_list);

                        foreach ($product_list as $index => $child_id) {
                            $child_data = Product::find($child_id);
                            if ($child_data) {
                                $qty_to_add = $product_sale->qty * ($qty_list[$index] ?? 1);
                                if (count($variant_list) && !empty($variant_list[$index])) {
                                    $child_product_variant_data = ProductVariant::where([['product_id', $child_id], ['variant_id', $variant_list[$index]]])->first();
                                    if ($child_product_variant_data) {
                                        $child_product_variant_data->qty += $qty_to_add;
                                        $child_product_variant_data->save();
                                    }
                                    $child_warehouse_data = Product_Warehouse::where([['product_id', $child_id], ['variant_id', $variant_list[$index]], ['warehouse_id', $lims_sale_data->warehouse_id]])->first();
                                } else {
                                    $child_warehouse_data = Product_Warehouse::where([['product_id', $child_id], ['warehouse_id', $lims_sale_data->warehouse_id]])->first();
                                }

                                $child_data->qty += $qty_to_add;
                                $child_data->save();
                                if ($child_warehouse_data) {
                                    $child_warehouse_data->qty += $qty_to_add;
                                    $child_warehouse_data->save();
                                }
                            }
                        }
                    }
                } else {
                    $qty = $product_sale->qty;
                    if ($product_sale->sale_unit_id != 0) {
                        $lims_sale_unit_data = Unit::find($product_sale->sale_unit_id);
                        if ($lims_sale_unit_data) {
                            if ($lims_sale_unit_data->operator == '*') {
                                $qty = $product_sale->qty * $lims_sale_unit_data->operation_value;
                            } else {
                                $qty = $product_sale->qty / $lims_sale_unit_data->operation_value;
                            }
                        }
                    }

                    if ($product_sale->variant_id) {
                        $lims_product_variant_data = ProductVariant::FindExactProduct($lims_product_data->id, $product_sale->variant_id)->first();
                        if ($lims_product_variant_data) {
                            $lims_product_variant_data->qty += $qty;
                            $lims_product_variant_data->save();
                        }
                        $lims_product_warehouse_data = Product_Warehouse::FindProductWithVariant($lims_product_data->id, $product_sale->variant_id, $lims_sale_data->warehouse_id)->first();
                    } elseif ($product_sale->product_batch_id) {
                        $lims_product_batch_data = ProductBatch::find($product_sale->product_batch_id);
                        if ($lims_product_batch_data) {
                            $lims_product_batch_data->qty += $qty;
                            $lims_product_batch_data->save();
                        }
                        $lims_product_warehouse_data = Product_Warehouse::where([['product_batch_id', $product_sale->product_batch_id], ['warehouse_id', $lims_sale_data->warehouse_id]])->first();
                    } else {
                        $lims_product_warehouse_data = Product_Warehouse::FindProductWithoutVariant($lims_product_data->id, $lims_sale_data->warehouse_id)->first();
                    }

                    $lims_product_data->qty += $qty;
                    $lims_product_data->save();
                    if ($lims_product_warehouse_data) {
                        $lims_product_warehouse_data->qty += $qty;
                        if ($product_sale->imei_number) {
                            if ($lims_product_warehouse_data->imei_number) {
                                $lims_product_warehouse_data->imei_number .= ',' . $product_sale->imei_number;
                            } else {
                                $lims_product_warehouse_data->imei_number = $product_sale->imei_number;
                            }
                        }
                        $lims_product_warehouse_data->save();
                    }
                }
            }
            $product_sale->delete();
        }

        // 3. Delete Payments and adjust adjustments
        $lims_payment_data = Payment::where('sale_id', $id)->get();
        foreach ($lims_payment_data as $payment) {
            if ($payment->paying_method == 'Gift Card') {
                $lims_payment_with_gift_card_data = PaymentWithGiftCard::where('payment_id', $payment->id)->first();
                if ($lims_payment_with_gift_card_data) {
                    $lims_gift_card_data = GiftCard::find($lims_payment_with_gift_card_data->gift_card_id);
                    if ($lims_gift_card_data) {
                        $lims_gift_card_data->expense -= $payment->amount;
                        $lims_gift_card_data->save();
                    }
                    $lims_payment_with_gift_card_data->delete();
                }
            } elseif ($payment->paying_method == 'Cheque') {
                PaymentWithCheque::where('payment_id', $payment->id)->delete();
            } elseif ($payment->paying_method == 'Credit Card') {
                PaymentWithCreditCard::where('payment_id', $payment->id)->delete();
            } elseif ($payment->paying_method == 'Paypal') {
                PaymentWithPaypal::where('payment_id', $payment->id)->delete();
            } elseif ($payment->paying_method == 'Deposit') {
                $lims_customer_data = Customer::find($lims_sale_data->customer_id);
                if ($lims_customer_data) {
                    $lims_customer_data->expense -= $payment->amount;
                    $lims_customer_data->save();
                }
            }
            $payment->delete();
        }

        // 4. Delete Tracking
        if ($tracking) {
            OrderTrackingHistory::where('tracking_id', $tracking->id)->delete();
            $tracking->delete();
        }

        // 5. Delete Delivery
        Delivery::where('sale_id', $id)->delete();

        // 6. Adjust Coupon
        if ($lims_sale_data->coupon_id) {
            $lims_coupon_data = Coupon::find($lims_sale_data->coupon_id);
            if ($lims_coupon_data) {
                $lims_coupon_data->used -= 1;
                $lims_coupon_data->save();
            }
        }

        // 7. Delete Reward Point Usage
        RewardPointUsage::where('order_id', $id)->delete();

        // 8. Delete document file and Sale
        $document = $lims_sale_data->document;
        $message = $lims_sale_data->sale_status == 3 ? 'Draft deleted successfully' : 'Sale deleted successfully';
        $lims_sale_data->delete();
        if ($document) {
            $this->fileDelete(public_path('documents/sale/'), $document);
        }

        return redirect()->route('online-sales.index')->with('message', $message);
    }
}
