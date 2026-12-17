<?php

namespace Tests\Feature;

use App\Http\Controllers\ReportController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrderForecastDraftResponseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('product_order_quantitys', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->unique();
            $table->unsignedBigInteger('supplier_id');
            $table->unsignedBigInteger('created_by');
            $table->date('date');
            $table->string('code');
            $table->string('name');
            $table->string('category');
            $table->decimal('box_qty');
            $table->decimal('stripe_qty');
            $table->decimal('order_qty');
            $table->decimal('sold_qty');
            $table->decimal('in_stock');
            $table->timestamps();
        });

        Auth::shouldReceive('id')->andReturn(11);
    }

    public function test_forecast_report_saves_a_draft_using_the_legacy_schema(): void
    {
        $response = app(ReportController::class)->productOrderQuantityRepotDataEntry($this->forecastRequest());

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(route('report.OrderQtyLists'), $response->getData()->draft_report_url);
        $this->assertDatabaseHas('product_order_quantitys', [
            'product_id' => 5, 'supplier_id' => 7, 'created_by' => 11, 'order_qty' => 12,
        ]);
    }

    public function test_forecast_report_reports_a_failed_save_and_rolls_back(): void
    {
        $controller = app(ReportController::class);
        $controller->productOrderQuantityRepotDataEntry($this->forecastRequest());

        $response = $controller->productOrderQuantityRepotDataEntry($this->forecastRequest());

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame(0, DB::transactionLevel());
        $this->assertDatabaseCount('product_order_quantitys', 1);
    }

    public function test_the_other_draft_form_still_receives_a_redirect(): void
    {
        $request = Request::create('/report/product-order-report-data-entry', 'POST', $this->draftPayload(), [], [], [
            'HTTP_ACCEPT' => '*/*',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        $response = app(ReportController::class)->productOrderQuantityRepotDataEntry($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('report.OrderQtyLists'), $response->getTargetUrl());
        $this->assertDatabaseCount('product_order_quantitys', 1);
    }

    private function forecastRequest(): Request
    {
        return Request::create('/report/product-order-report-data-entry', 'POST', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], json_encode($this->draftPayload(), JSON_THROW_ON_ERROR));
    }

    private function draftPayload(): array
    {
        return [
            'supplierId' => 7,
            'orders' => [['product_id' => 5, 'order_qty' => 12, 'box_qty' => 1, 'stripe_qty' => 2]],
        ];
    }
}
