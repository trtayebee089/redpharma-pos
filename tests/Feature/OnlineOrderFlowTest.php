<?php

namespace Tests\Feature;

use App\Http\Controllers\AccountsController;
use App\Http\Controllers\HomeController;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OnlineOrderFlowTest extends TestCase
{
    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        config(['date_format' => 'd-m-Y', 'decimal' => 2, 'staff_access' => 'all', 'addons' => '']);

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no')->unique();
            $table->string('sale_type')->nullable();
            foreach (['user_id', 'warehouse_id', 'customer_id', 'biller_id', 'payment_status', 'sale_status'] as $column) {
                $table->integer($column)->default(1);
            }
            $table->decimal('grand_total', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->text('sale_note')->default('');
            $table->text('staff_note')->default('');
            $table->timestamps();
        });
        Schema::create('order_trackings', function (Blueprint $table) {
            $table->id();
            $table->integer('sale_id')->unique();
            $table->string('current_status');
            $table->integer('assigned_rider_id')->nullable();
            $table->timestamps();
        });
        Schema::create('order_tracking_histories', function (Blueprint $table) {
            $table->id();
            $table->integer('tracking_id');
            $table->string('status');
            $table->text('note');
            $table->timestamp('created_at');
        });
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('standard');
            $table->decimal('qty', 12, 2);
            $table->decimal('reserved_qty', 12, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('product_warehouse', function (Blueprint $table) {
            $table->id();
            $table->integer('product_id');
            $table->integer('warehouse_id');
            $table->integer('variant_id')->nullable();
            $table->integer('product_batch_id')->nullable();
            $table->decimal('qty', 12, 2);
            $table->decimal('reserved_qty', 12, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('product_sales', function (Blueprint $table) {
            $table->id();
            $table->integer('sale_id');
            $table->integer('product_id');
            $table->integer('variant_id')->nullable();
            $table->integer('product_batch_id')->nullable();
            $table->integer('sale_unit_id')->nullable();
            $table->string('imei_number')->nullable();
            $table->decimal('qty', 12, 2);
            $table->decimal('net_unit_price', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
        });
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->integer('sale_id')->nullable();
            $table->integer('purchase_id')->nullable();
            $table->integer('account_id')->nullable();
            $table->integer('user_id')->nullable();
            $table->string('payment_reference')->nullable();
            $table->string('paying_method')->default('Cash');
            $table->decimal('amount', 12, 2);
            $table->decimal('change', 12, 2)->default(0);
            $table->string('payment_note')->nullable();
            $table->string('payment_receiver')->nullable();
            $table->timestamps();
        });
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            foreach (['name', 'phone_number', 'address', 'city'] as $column) {
                $table->string($column)->nullable();
            }
            $table->integer('deposit')->default(0);
            $table->integer('expense')->default(0);
            $table->integer('points')->default(0);
            $table->string('email')->nullable();
        });
        Schema::create('billers', function (Blueprint $table) {
            $table->id();
            foreach (['name', 'company_name', 'email', 'phone_number', 'address', 'city'] as $column) {
                $table->string($column)->nullable();
            }
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
        });
        foreach (['warehouses', 'riders', 'accounts'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) use ($tableName) {
                $table->id();
                $table->string($tableName === 'riders' ? 'full_name' : 'name');
                $table->boolean('is_active')->default(true);
            });
        }
        Schema::create('custom_fields', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('belongs_to');
            $table->boolean('is_table');
        });
        Schema::create('mail_settings', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
        Schema::create('cash_registers', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->integer('warehouse_id');
            $table->boolean('status');
        });
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->integer('sale_id');
            $table->integer('status');
        });
        Schema::create('returns', function (Blueprint $table) {
            $table->id();
            $table->integer('sale_id');
            $table->decimal('grand_total', 12, 2);
        });
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code');
        });
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->string('code');
        });
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('unit_code');
            $table->string('operator');
            $table->decimal('operation_value', 12, 2);
        });

        Schema::create('money_transfers', function (Blueprint $table) {
            $table->id();
            $table->integer('to_account_id');
            $table->string('reference_no');
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });
        Schema::create('return_purchases', function (Blueprint $table) {
            $table->id();
            $table->integer('account_id');
            $table->string('reference_no');
            $table->decimal('grand_total', 12, 2);
            $table->timestamps();
        });

        require_once database_path('migrations/2018_06_02_050905_create_roles_table.php');
        (new \CreateRolesTable)->up();
        require_once database_path('migrations/2018_06_03_053738_create_permission_tables.php');
        (new \CreatePermissionTables)->up();
        (require database_path('migrations/2026_12_28_180000_add_online_order_audit_and_settlements.php'))->up();

        $role = Role::create(['name' => 'Administrator', 'guard_name' => 'web', 'is_active' => true]);
        $role->givePermissionTo(Permission::create(['name' => 'sales-index', 'guard_name' => 'web']));
        DB::table('users')->insert(['id' => 1, 'name' => 'Operator', 'email' => 'operator@example.test']);
        $this->operator = User::findOrFail(1);
        $this->operator->role_id = $role->id;
        $this->operator->warehouse_id = 1;
        $this->actingAs($this->operator)->withoutMiddleware();

        DB::table('customers')->insert(['id' => 1, 'name' => 'Example Customer', 'phone_number' => '5550123']);
        DB::table('billers')->insert(['id' => 1, 'name' => 'Store']);
        DB::table('warehouses')->insert(['id' => 1, 'name' => 'Warehouse']);
        DB::table('riders')->insert(['id' => 1, 'full_name' => 'Stead Fast']);
        DB::table('accounts')->insert(['id' => 1, 'name' => 'Bank']);
        DB::table('products')->insert(['id' => 1, 'name' => 'Example product', 'qty' => 30]);
        DB::table('product_warehouse')->insert(['product_id' => 1, 'warehouse_id' => 1, 'qty' => 30]);
    }

    public function test_dispatch_deducts_stock_once_and_confirmed_cod_does_not_create_a_cash_payment(): void
    {
        $website = $this->sale('WEBR-20261228-120000', 'website', 'pending', true);
        $store = $this->sale('20261228-120001', null, null);
        DB::table('payments')->insert(['sale_id' => $store->id, 'amount' => 50]);
        $counterBefore = (array) DB::table('sales')->find($store->id);
        $paymentsBefore = DB::table('payments')->get()->all();

        $this->setOrderStatus($website, 'delivered')->assertUnprocessable();
        $this->setOrderStatus($website, 'in_transit', 100)->assertUnprocessable();
        $this->assertStock(30);
        $this->setOrderStatus($website, 'in_transit')->assertOk();
        $this->setOrderStatus($website, 'in_transit')->assertOk();
        $this->assertStock(27);

        $this->setOrderStatus($website, 'delivered')->assertOk();
        $this->assertSame('Unpaid', $website->fresh()->onlinePaymentLabel());
        $this->setOrderStatus($website, 'delivered', 100)->assertOk();
        $this->setOrderStatus($website, 'delivered', 100)->assertOk();
        $this->setOrderStatus($website, 'delivered', 25)->assertUnprocessable();
        $this->assertStock(27);
        $this->assertSame('Paid', $website->fresh()->onlinePaymentLabel());
        $this->assertDatabaseCount('online_order_cod_receipts', 1);
        $this->assertDatabaseCount('order_tracking_histories', 2);
        $this->assertEquals($paymentsBefore, DB::table('payments')->get()->all());
        $this->assertSame($counterBefore, (array) DB::table('sales')->find($store->id));

        $summary = new \ReflectionMethod(HomeController::class, 'onlineSalesSummary');
        $this->assertSame(['count' => 1, 'total' => 100.0], $summary->invoke(app(HomeController::class),
            today()->startOfDay()->toDateTimeString(), today()->endOfDay()->toDateTimeString(), 1));
        $this->assertSame(['count' => 0, 'total' => 0.0], $summary->invoke(app(HomeController::class),
            today()->startOfDay()->toDateTimeString(), today()->endOfDay()->toDateTimeString(), 2));
    }

    public function test_legacy_dispatch_requires_stock_review_and_stock_shortages_roll_back(): void
    {
        $legacy = $this->sale('WEBR-20261228-120010', 'website', 'pending');
        $this->setOrderStatus($legacy, 'in_transit')->assertUnprocessable()->assertJsonValidationErrors('stock_handling');
        $this->setOrderStatus($legacy, 'in_transit', null, 'already_deducted')->assertOk();
        $this->assertStock(30);

        $legacyTransit = $this->sale('WEBR-20261228-120011', 'website', 'in_transit');
        $this->setOrderStatus($legacyTransit, 'delivered')->assertOk();
        $this->assertStock(30);

        $new = $this->sale('WEBR-20261228-120012', 'website', 'pending', true, 31);
        $this->setOrderStatus($new, 'in_transit')->assertUnprocessable();
        $this->assertStock(30);
        $this->assertNull($new->fresh()->stock_deducted_at);
        $this->assertSame('pending', $new->tracking->current_status);
    }

    public function test_dispatch_releases_the_warehouse_row_selected_by_the_live_checkout(): void
    {
        $reserved = $this->sale('WEBR-20261228-120013', 'website', 'pending');
        $reserved->update(['stock_reserved_at' => now()]);
        DB::table('products')->where('id', 1)->update(['reserved_qty' => 3]);
        DB::table('product_warehouse')->where('id', 1)->update([
            'product_batch_id' => 7, 'reserved_qty' => 3,
        ]);
        DB::table('product_warehouse')->insert([
            'id' => 2, 'warehouse_id' => 1, 'product_id' => 1, 'qty' => 80, 'reserved_qty' => 0,
        ]);

        // Checkout selects the first product/warehouse row for a line without variant or batch.
        $this->setOrderStatus($reserved, 'in_transit')->assertOk();
        $this->setOrderStatus($reserved, 'in_transit')->assertOk();
        $this->assertDatabaseHas('products', ['id' => 1, 'qty' => 27, 'reserved_qty' => 0]);
        $this->assertDatabaseHas('product_warehouse', ['id' => 1, 'qty' => 27, 'reserved_qty' => 0]);
        $this->assertDatabaseHas('product_warehouse', ['id' => 2, 'qty' => 80, 'reserved_qty' => 0]);
        $this->assertNotNull($reserved->fresh()->stock_released_at);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_sales_list_and_online_list_keep_channels_separate_and_pos_payment_still_posts(): void
    {
        $online = $this->sale('WEBR-20261228-120020', 'website', 'in_transit');
        $online->update(['payment_status' => 4, 'paid_amount' => 100]);
        $pos = $this->sale('20261228-120021', null, null);
        $params = [
            'starting_date' => today()->toDateString(), 'ending_date' => today()->toDateString(),
            'start' => 0, 'length' => 10, 'order' => [['column' => 1, 'dir' => 'desc']],
            'draw' => 1, 'all_permission' => [],
        ];

        $routes = app('router')->getRoutes();
        $this->assertSame('sales.export', $routes->match(Request::create('/sales/export-all'))->getName());
        $this->assertSame('online-sales.export', $routes->match(Request::create('/online-sales/export-all'))->getName());

        foreach (['', 'Example Customer'] as $search) {
            $filtered = $params + ['search' => ['value' => $search]];
            $this->postJson('/sales/sale-data', $filtered)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $pos->id);
            $this->postJson(route('admin.online-sale.saledata'), $filtered)->assertOk()->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.key', $online->id)
                ->assertJsonPath('data.0.paid_amount', fn ($amount) => (float) $amount === 0.0)
                ->assertJsonPath('data.0.payment_status', 'Unpaid');
        }

        $onlineList = route('admin.online-sale.saledata');
        $this->postJson($onlineList, $params + ['delivery_status' => 'in_transit', 'payment_status' => 2, 'sale_status' => 2])
            ->assertOk()->assertJsonCount(1, 'data');
        $this->postJson($onlineList, $params + ['payment_status' => 4])->assertOk()->assertJsonCount(0, 'data');

        $payment = ['amount' => 100, 'paid_by_id' => 1, 'account_id' => 1, 'paying_amount' => 100, 'payment_note' => '', 'payment_receiver' => 'Cashier'];
        $this->postJson('/sales/add_payment', $payment + ['sale_id' => $online->id])->assertNotFound();
        $this->post('/sales/add_payment', $payment + ['sale_id' => $pos->id])->assertRedirect();
        $this->assertDatabaseHas('payments', ['sale_id' => $pos->id, 'paying_method' => 'Cash', 'amount' => 100]);
        $this->assertSame(4, (int) $pos->fresh()->payment_status);
        $this->assertDatabaseMissing('payments', ['sale_id' => $online->id]);
    }

    public function test_an_online_direct_payment_can_cover_a_partial_cod_balance(): void
    {
        $role = Role::findOrFail($this->operator->role_id);
        $role->givePermissionTo(Permission::create(['name' => 'sale-payment-add', 'guard_name' => 'web']));
        $order = $this->sale('WEBR-20261228-120025', 'website', 'in_transit');
        $this->setOrderStatus($order, 'delivered', 65)->assertOk();
        $this->assertSame('Partial', $order->fresh()->onlinePaymentLabel());
        $payment = [
            'sale_id' => $order->id, 'paid_by_id' => 1, 'account_id' => 1,
            'paying_amount' => 35, 'payment_note' => '', 'payment_receiver' => 'Cashier',
        ];
        $this->postJson(route('online-sale.add-payment'), $payment + ['amount' => 36])->assertUnprocessable();
        $this->post(route('online-sale.add-payment'), $payment + ['amount' => 35])->assertRedirect();
        $this->assertSame('Paid', $order->fresh()->onlinePaymentLabel());
        $this->assertDatabaseHas('payments', ['sale_id' => $order->id, 'amount' => 35]);
        $this->assertDatabaseHas('online_order_cod_receipts', ['sale_id' => $order->id, 'amount' => 65]);
    }

    public function test_payout_reconciles_bank_credit_without_changing_existing_payments_and_failed_import_is_atomic(): void
    {
        $online = $this->sale('WEBR-20261228-120030', 'website', 'delivered');
        $other = $this->sale('WEBR-20261228-120031', 'website', 'delivered');
        DB::table('payments')->insert(['sale_id' => $online->id, 'amount' => 20, 'account_id' => 1,
            'payment_reference' => 'spr-example', 'created_at' => now()]);
        $batch = [
            'payout_reference' => 'SF-P1', 'bank_reference' => 'BANK1',
            'paid_on' => today()->toDateString(), 'received_amount' => '72', 'account_id' => 1,
        ];
        $header = "order_reference,consignment_id,gross_cod,fees,adjustments\n";

        $this->postJson(route('report.online-orders.payouts.store'), $batch + [
            'statement' => UploadedFile::fake()->createWithContent('invalid.csv', $header . "{$online->reference_no},SF-1,80,10,3\nZZ-UNKNOWN,SF-2,20,0,0\n"),
        ])->assertUnprocessable();
        $this->assertDatabaseCount('online_order_payouts', 0);
        $this->assertDatabaseCount('online_order_cod_receipts', 0);

        $file = fn () => UploadedFile::fake()->createWithContent('payout.csv', $header . "{$online->reference_no},SF-1,80,10,3\n");
        $this->post(route('report.online-orders.payouts.store'), $batch + ['statement' => $file()])->assertRedirect();
        $this->postJson(route('report.online-orders.payouts.store'), $batch + ['statement' => $file()])->assertUnprocessable();
        $this->assertDatabaseCount('online_order_payouts', 1);
        $this->assertDatabaseCount('online_order_payout_lines', 1);
        $this->assertDatabaseHas('online_order_payouts', ['account_id' => 1, 'received_amount' => 72]);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('Paid', $online->fresh()->onlinePaymentLabel());
        $this->assertSame('Unpaid', $other->fresh()->onlinePaymentLabel());

        $statement = app(AccountsController::class)->accountStatement(new Request([
            'account_id' => 1, 'start_date' => today()->toDateString(), 'end_date' => today()->toDateString(), 'type' => '2',
        ]))->getData()['all_transaction_list'];
        $this->assertCount(2, $statement);
        $payout = $statement->first(fn ($entry) => $entry->is_steadfast_payout ?? false);
        $this->assertSame('Steadfast payout SF-P1 / BANK1', $payout->reference_no);
        $this->assertSame(72.0, (float) $payout->amount);

        $csv = $this->get(route('report.online-orders.export-payouts'))->assertOk()->streamedContent();
        $this->assertStringContainsString('80,10,3,73,72,-1,Bank', $csv);
        $orders = $this->get(route('report.online-orders.export', ['payout' => 1]))->assertOk()->streamedContent();
        $this->assertStringContainsString($online->reference_no, $orders);
        $this->assertStringNotContainsString($other->reference_no, $orders);
    }

    public function test_existing_online_payment_can_be_reconciled_without_a_second_credit(): void
    {
        $order = $this->sale('WEBR-20261228-120040', 'online', 'delivered');
        DB::table('payments')->insert(['sale_id' => $order->id, 'amount' => 100, 'account_id' => 1]);
        $batch = [
            'payout_reference' => 'SF-HISTORIC', 'bank_reference' => 'BANK-HISTORIC',
            'paid_on' => today()->toDateString(), 'received_amount' => '95',
        ];
        $file = fn () => UploadedFile::fake()->createWithContent('payout.csv',
            "order_reference,consignment_id,gross_cod,fees,adjustments,cod_already_recorded\n{$order->reference_no},SF-H1,100,5,0,1\n");

        $this->postJson(route('report.online-orders.payouts.store'), $batch + ['statement' => $file(), 'account_id' => 1])
            ->assertUnprocessable();
        $this->post(route('report.online-orders.payouts.store'), $batch + ['statement' => $file()])->assertRedirect();
        $this->assertDatabaseHas('online_order_payouts', ['account_id' => null, 'received_amount' => 95]);
        $this->assertDatabaseHas('online_order_payout_lines', ['sale_id' => $order->id, 'cod_already_recorded' => true]);
        $this->assertDatabaseCount('online_order_cod_receipts', 0);
        $this->assertDatabaseCount('payments', 1);
        $this->assertFalse(Sale::counterSales()->whereKey($order->id)->exists());
    }

    public function test_sale_reference_search_does_not_match_every_sale_on_the_reference_date(): void
    {
        $day = '2026-12-30';
        $target = $this->sale('sr-20261230-021942', null, null);
        $other = $this->sale('sr-20261230-022728', null, null);
        $online = $this->sale('WEBR-20261230-021942', 'website', 'pending');
        Sale::whereKey([$target->id, $other->id, $online->id])->update(['created_at' => $day . ' 02:19:42']);
        $params = ['starting_date' => $day, 'ending_date' => $day, 'length' => 10, 'draw' => 1, 'all_permission' => []];

        $this->postJson('/sales/sale-data', $params + ['search' => ['value' => '20261230-021942']])
            ->assertOk()->assertJsonPath('recordsTotal', 2)->assertJsonPath('recordsFiltered', 1)
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $target->id);
        $this->postJson('/sales/sale-data', $params + ['search' => ['value' => '30/12/2026']])
            ->assertOk()->assertJsonPath('recordsFiltered', 2);
    }

    public function test_cancelling_an_order_releases_the_reservation_once_and_removes_it_from_pending(): void
    {
        $order = $this->sale('WEBR-20261228-121501', 'website', 'pending', true);
        $order->forceFill(['stock_reserved_at' => now()])->save();
        DB::table('products')->where('id', 1)->update(['reserved_qty' => 3]);
        DB::table('product_warehouse')->where('product_id', 1)->update(['reserved_qty' => 3]);
        $trackedWithOldSpelling = $this->sale('WEBR-20261228-121502', 'website', 'canceled');

        $this->setOrderStatus($order, 'cancelled')->assertOk();
        $this->setOrderStatus($order, 'cancelled')->assertOk();
        $this->setOrderStatus($order, 'in_transit')->assertUnprocessable();
        $this->assertDatabaseHas('order_trackings', ['sale_id' => $order->id, 'current_status' => 'cancelled']);
        $this->assertDatabaseCount('order_tracking_histories', 1);
        $this->assertDatabaseHas('order_tracking_histories', ['tracking_id' => $order->tracking->id, 'status' => 'cancelled']);
        $this->assertNotNull($order->fresh()->stock_released_at);
        $this->assertSame(0, (int) $order->fresh()->stock_dispatch_pending);
        $this->assertDatabaseHas('products', ['id' => 1, 'qty' => 30, 'reserved_qty' => 0]);
        $this->assertDatabaseHas('product_warehouse', ['warehouse_id' => 1, 'qty' => 30, 'reserved_qty' => 0]);
        $this->assertDatabaseCount('payments', 0);

        $date = today()->toDateString();
        $params = ['starting_date' => $date, 'ending_date' => $date, 'length' => 10, 'draw' => 1];
        $list = route('admin.online-sale.saledata');
        $this->postJson($list, $params + ['sale_status' => 2])->assertOk()->assertJsonCount(0, 'data');
        $this->postJson($list, $params + ['delivery_status' => 'cancelled'])->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonFragment(['key' => $trackedWithOldSpelling->id]);
        $this->assertStringContainsString('Cancelled', $this->postJson($list, $params)->json('data.0.status'));

        $dispatched = $this->sale('WEBR-20261228-121503', 'website', 'in_transit');
        $this->setOrderStatus($dispatched, 'cancelled')->assertUnprocessable();
        $alreadyDeducted = $this->sale('WEBR-20261228-121504', 'website', 'pending');
        $alreadyDeducted->forceFill(['stock_deducted_at' => now()])->save();
        $this->setOrderStatus($alreadyDeducted, 'cancelled')->assertUnprocessable();
    }

    public function test_online_notifications_count_only_pending_website_orders_the_operator_can_access(): void
    {
        $route = route('online-sales.pending-notifications');
        $pending = $this->sale('WEBR-20261228-121511', 'website', 'pending');
        $this->sale('WEBR-20261228-121512', 'website', 'cancelled');
        $this->sale('SR-20261228-121513', null, 'pending');
        $this->getJson($route)->assertOk()->assertExactJson(['pending_count' => 1, 'latest_pending_id' => $pending->id]);

        $new = $this->sale('WEBR-20261228-121514', 'online', 'pending');
        $this->getJson($route)->assertOk()->assertExactJson(['pending_count' => 2, 'latest_pending_id' => $new->id]);

        $manager = new Role(['name' => 'Warehouse staff', 'guard_name' => 'web', 'is_active' => true]);
        $manager->id = 3;
        $manager->save();
        $this->operator->role_id = $manager->id;
        $this->getJson($route)->assertForbidden();

        $manager->givePermissionTo(Permission::create(['name' => 'online-orders', 'guard_name' => 'web']));
        config(['staff_access' => 'warehouse']);
        $new->update(['warehouse_id' => 2]);
        $this->getJson($route)->assertOk()->assertExactJson(['pending_count' => 1, 'latest_pending_id' => $pending->id]);

        $this->setOrderStatus($pending, 'cancelled')->assertOk();
        $this->getJson($route)->assertOk()->assertExactJson(['pending_count' => 0, 'latest_pending_id' => 0]);
    }

    private function sale(string $reference, ?string $type, ?string $status, ?bool $defer = null, int $quantity = 3): Sale
    {
        $id = DB::table('sales')->insertGetId([
            'reference_no' => $reference, 'sale_type' => $type, 'stock_dispatch_pending' => $defer,
            'sale_status' => $type === 'website' ? 0 : 1, 'payment_status' => 2,
            'grand_total' => 100, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('product_sales')->insert(['sale_id' => $id, 'product_id' => 1, 'qty' => $quantity]);
        if ($status) {
            DB::table('order_trackings')->insert(['sale_id' => $id, 'current_status' => $status, 'assigned_rider_id' => 1]);
        }
        return Sale::findOrFail($id);
    }

    private function setOrderStatus(Sale $sale, string $status, ?float $cod = null, ?string $stockHandling = null)
    {
        return $this->postJson(route('admin.online-sale.update-status'), [
            'order_id' => $sale->id, 'status' => $status, 'cod_amount' => $cod, 'stock_handling' => $stockHandling,
        ]);
    }

    private function assertStock(int $quantity): void
    {
        $this->assertSame($quantity, (int) DB::table('products')->where('id', 1)->value('qty'));
        $this->assertSame($quantity, (int) DB::table('product_warehouse')->where('product_id', 1)->value('qty'));
    }
}
