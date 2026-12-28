<?php

namespace Tests\Unit;

use App\Services\OpenAI\StockForecastService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StockForecastServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Schema::create('product_sales', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('sale_unit_id')->nullable();
            $table->decimal('qty', 12, 2);
            $table->dateTime('created_at');
        });
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('operator');
            $table->decimal('operation_value', 12, 2);
        });
    }

    public function test_it_batches_daily_history_and_caches_valid_forecasts(): void
    {
        config()->set('services.openai.api_key', 'test-key');
        config()->set('services.openai.forecast_model', 'gpt-4.1-mini');
        DB::table('units')->insert(['id' => 2, 'operator' => '*', 'operation_value' => 10]);
        DB::table('product_sales')->insert([
            ['product_id' => 1, 'sale_unit_id' => 2, 'qty' => 2, 'created_at' => '2026-09-15 12:00:00'],
            ['product_id' => 1, 'sale_unit_id' => null, 'qty' => 3, 'created_at' => '2026-09-16 12:00:00'],
            ['product_id' => 1, 'sale_unit_id' => null, 'qty' => 100, 'created_at' => '2026-09-17 12:00:00'],
        ]);
        Http::fake(['api.openai.com/v1/responses' => Http::response([
            'status' => 'completed', 'output' => [['content' => [['type' => 'output_text', 'text' => json_encode([
                'forecasts' => [
                    ['id' => 1, 'forecast_qty' => 35, 'recommended_order_qty' => 99, 'confidence' => 'medium', 'reason' => str_repeat('Recent sales rose. ', 16)],
                    ['id' => 2, 'forecast_qty' => 4, 'recommended_order_qty' => 4, 'confidence' => 'low', 'reason' => 'Little history.'],
                ],
            ])]]]],
        ])]);
        $products = collect([
            (object) ['id' => 1, 'code' => 'P1', 'name' => 'First', 'category_name' => 'Medicine', 'qty' => 20],
            (object) ['id' => 2, 'code' => 'P2', 'name' => 'Second', 'category_name' => 'Medicine', 'qty' => 10],
        ]);
        $service = app(StockForecastService::class);
        $start = Carbon::parse('2026-09-09');
        $end = Carbon::parse('2026-09-16');
        $result = $service->forecasts($products, $start, $end);

        $this->assertSame(15, $result[1]['recommended_order_qty']);
        $this->assertSame(0, $result[2]['recommended_order_qty']);
        $this->assertSame('ai', $result[1]['source']);
        $this->assertSame(240, mb_strlen($result[1]['reason']));
        $this->assertSame(8, $result[1]['forecast_days']);
        $this->assertSame(35, $result[1]['forecast_qty']);
        $this->assertSame(35, $result[1]['forecast_7_days']);
        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            $payload = json_decode($request['input'][1]['content'], true);
            return count($payload['products']) === 2
                && $payload['forecast_from'] === '2026-09-17'
                && $payload['forecast_days'] === 8
                && (float) $payload['products'][0]['sales_last_7_days'] === 23.0
                && (float) $payload['products'][0]['daily_sales_last_30_days'][29]['quantity'] === 3.0
                && $request['store'] === false;
        });
        $this->assertSame($result, $service->forecasts($products, $start, $end));
        Http::assertSentCount(1);
    }

    public function test_invalid_json_uses_a_low_confidence_fallback_including_zero_sales(): void
    {
        config()->set('services.openai.api_key', 'test-key');
        Http::fake(['api.openai.com/v1/responses' => Http::response(['status' => 'completed', 'output' => []])]);
        DB::table('product_sales')->insert([
            ['product_id' => 1, 'sale_unit_id' => null, 'qty' => 2, 'created_at' => '2026-09-14 12:00:00'],
            ['product_id' => 1, 'sale_unit_id' => null, 'qty' => 4, 'created_at' => '2026-09-15 12:00:00'],
            ['product_id' => 1, 'sale_unit_id' => null, 'qty' => 8, 'created_at' => '2026-09-16 12:00:00'],
        ]);
        $products = collect([
            (object) ['id' => 1, 'code' => 'P1', 'name' => 'Rising', 'category_name' => 'Medicine', 'qty' => 0],
            (object) ['id' => 2, 'code' => 'P2', 'name' => 'No sales', 'category_name' => 'Medicine', 'qty' => 0],
        ]);
        $result = app(StockForecastService::class)->forecasts($products, Carbon::parse('2026-09-09'), Carbon::parse('2026-09-16'));

        $this->assertSame('fallback', $result[1]['source']);
        $this->assertSame('low', $result[1]['confidence']);
        $this->assertGreaterThan(0, $result[1]['forecast_qty']);
        $this->assertSame($result[1]['forecast_qty'], $result[1]['recommended_order_qty']);
        $this->assertSame(0, $result[2]['forecast_qty']);
        $this->assertSame(0, $result[2]['recommended_order_qty']);
    }

    public function test_fallback_scales_to_the_forecast_period_and_caches_each_horizon_separately(): void
    {
        config()->set('services.openai.api_key', null);
        $end = Carbon::parse('2026-09-16');
        $sales = [];
        for ($windowDay = 0; $windowDay < 30; $windowDay++) {
            $sales[] = [
                'product_id' => 1,
                'created_at' => $end->copy()->subDays($windowDay)->setTime(12, 0),
                'qty' => 10,
            ];
        }
        DB::table('product_sales')->insert($sales);

        $products = collect([(object) [
            'id' => 1, 'code' => 'P1', 'name' => 'First', 'category_name' => 'Medicine', 'qty' => 3,
        ]]);
        $service = app(StockForecastService::class);

        $oneDay = $service->forecasts($products, $end, $end)[1];
        $twoWeeks = $service->forecasts($products, $end->copy()->subDays(13), $end)[1];
        $explicitHorizon = $service->forecasts($products, $end, $end, false, 3)[1];

        $this->assertSame(1, $oneDay['forecast_days']);
        $this->assertSame(10, $oneDay['forecast_qty']);
        $this->assertSame(7, $oneDay['recommended_order_qty']);
        $this->assertSame(14, $twoWeeks['forecast_days']);
        $this->assertSame(140, $twoWeeks['forecast_qty']);
        $this->assertSame(137, $twoWeeks['recommended_order_qty']);
        $this->assertSame(3, $explicitHorizon['forecast_days']);
        $this->assertSame(30, $explicitHorizon['forecast_qty']);
        $this->assertSame($oneDay, $service->forecasts($products, $end, $end)[1]);
    }
}
