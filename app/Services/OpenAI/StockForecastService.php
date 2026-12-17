<?php

namespace App\Services\OpenAI;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class StockForecastService
{
    /** Forecast only the products on one visible table page. */
    public function forecasts($products, Carbon $start, Carbon $end, bool $refresh = false): array
    {
        $products = $products->values();
        if ($products->isEmpty()) {
            return [];
        }

        $results = [];
        $missing = [];
        foreach ($products as $product) {
            $key = $this->cacheKey($product, $start, $end);
            $cached = $refresh ? null : Cache::get($key);
            if (is_array($cached)) {
                $results[$product->id] = $cached;
            } else {
                $missing[$product->id] = $product;
            }
        }
        if (!$missing) {
            return $results;
        }

        $historyStart = $start->lessThan($end->copy()->subDays(29)) ? $start : $end->copy()->subDays(29);
        $rows = DB::table('product_sales')
            ->select('product_id', 'sale_unit_id', DB::raw('DATE(created_at) as sale_date'), DB::raw('SUM(qty) as quantity'))
            ->whereIn('product_id', array_keys($missing))
            ->whereBetween('created_at', [$historyStart->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->groupBy('product_id', 'sale_unit_id', DB::raw('DATE(created_at)'))
            ->get();
        $units = DB::table('units')->whereIn('id', $rows->pluck('sale_unit_id')->filter()->unique())->get()->keyBy('id');
        $daily = [];
        foreach ($rows as $row) {
            $qty = (float) $row->quantity;
            if ($row->sale_unit_id) {
                $unit = $units->get($row->sale_unit_id);
                if (!$unit || (float) $unit->operation_value <= 0) {
                    continue;
                }
                $qty = $unit->operator === '*' ? $qty * (float) $unit->operation_value : $qty / (float) $unit->operation_value;
            }
            $daily[$row->product_id][$row->sale_date] = ($daily[$row->product_id][$row->sale_date] ?? 0) + $qty;
        }

        $payload = [];
        foreach ($missing as $product) {
            $sales = [];
            for ($day = $end->copy()->subDays(29); $day->lte($end); $day->addDay()) {
                $date = $day->toDateString();
                $sales[] = ['date' => $date, 'quantity' => round($daily[$product->id][$date] ?? 0, 2)];
            }
            $selected = 0;
            foreach ($daily[$product->id] ?? [] as $date => $quantity) {
                if ($date >= $start->toDateString() && $date <= $end->toDateString()) {
                    $selected += $quantity;
                }
            }
            $payload[$product->id] = [
                'id' => (int) $product->id,
                'code' => $product->code,
                'name' => $product->name,
                'category' => $product->category_name,
                'current_stock' => max(0, (float) $product->qty),
                'selected_period_sold_qty' => round($selected, 2),
                'daily_sales_last_30_days' => $sales,
                'sales_last_7_days' => round(array_sum(array_column(array_slice($sales, -7), 'quantity')), 2),
                'sales_last_14_days' => round(array_sum(array_column(array_slice($sales, -14), 'quantity')), 2),
                'sales_last_30_days' => round(array_sum(array_column($sales, 'quantity')), 2),
            ];
        }

        $ai = [];
        try {
            $ai = $this->requestBatch(array_values($payload), $end);
        } catch (Throwable $e) {
            Log::warning('Stock forecast OpenAI batch failed', ['exception' => $e->getMessage()]);
        }
        foreach ($payload as $id => $item) {
            $forecast = $ai[$id] ?? $this->fallback($item);
            $forecast['selected_period_sold_qty'] = $item['selected_period_sold_qty'];
            $results[$id] = $forecast;
            Cache::put($this->cacheKey($missing[$id], $start, $end), $forecast, now()->addMinutes(($forecast['source'] ?? '') === 'ai' ? 720 : 20));
        }
        return $results;
    }

    private function cacheKey($product, Carbon $start, Carbon $end): string
    {
        return 'stock_forecast:v2:'.$product->id.':'.$start->toDateString().':'.$end->toDateString().':'.sha1((string) $product->qty);
    }

    private function requestBatch(array $products, Carbon $end): array
    {
        $key = config('services.openai.api_key');
        if (!$key) {
            throw new RuntimeException('OpenAI API key is not configured.');
        }
        $schema = [
            'type' => 'object',
            'properties' => ['forecasts' => ['type' => 'array', 'items' => [
                'type' => 'object',
                'properties' => [
                    'id' => ['type' => 'integer'],
                    'forecast_7_days' => ['type' => 'integer'],
                    'recommended_order_qty' => ['type' => 'integer'],
                    'confidence' => ['type' => 'string', 'enum' => ['low', 'medium', 'high']],
                    'reason' => ['type' => 'string'],
                ],
                'required' => ['id', 'forecast_7_days', 'recommended_order_qty', 'confidence', 'reason'],
                'additionalProperties' => false,
            ]]],
            'required' => ['forecasts'],
            'additionalProperties' => false,
        ];
        $response = Http::withToken($key)->acceptJson()->connectTimeout(5)->timeout(25)
            ->post('https://api.openai.com/v1/responses', [
                'model' => config('services.openai.forecast_model', 'gpt-4.1-mini'),
                'store' => false,
                'max_output_tokens' => 2000,
                'input' => [
                    ['role' => 'system', 'content' => 'You assist a pharmacy inventory system. Estimate each product\'s demand for the next 7 days using supplied historical sales. Do not invent sales or seasonality without evidence. Consider recent trend, spikes, drops, zero-sales days, and longer history. Use low confidence when data is insufficient. Return only valid JSON. Recommended order is the nonnegative difference between forecast demand and usable current stock, rounded to whole units. This is advice only.'],
                    ['role' => 'user', 'content' => json_encode(['forecast_from' => $end->copy()->addDay()->toDateString(), 'forecast_days' => 7, 'products' => $products])],
                ],
                'text' => ['format' => ['type' => 'json_schema', 'name' => 'stock_forecasts', 'strict' => true, 'schema' => $schema]],
            ]);
        if (!$response->successful() || $response->json('status') !== 'completed') {
            throw new RuntimeException('OpenAI forecast request failed (HTTP '.$response->status().').');
        }
        $content = null;
        foreach ($response->json('output', []) as $output) {
            foreach ($output['content'] ?? [] as $part) {
                if (($part['type'] ?? '') === 'output_text') {
                    $content = $part['text'] ?? null;
                    break 2;
                }
            }
        }
        $decoded = is_string($content) ? json_decode($content, true) : null;
        if (!is_array($decoded) || !isset($decoded['forecasts']) || !is_array($decoded['forecasts'])) {
            throw new RuntimeException('OpenAI forecast returned malformed JSON.');
        }
        $byId = array_column($products, null, 'id');
        $valid = [];
        foreach ($decoded['forecasts'] as $row) {
            $id = $row['id'] ?? null;
            if (!is_int($id) || !isset($byId[$id]) || !is_int($row['forecast_7_days'] ?? null) || $row['forecast_7_days'] < 0
                || !is_int($row['recommended_order_qty'] ?? null) || $row['recommended_order_qty'] < 0
                || !in_array($row['confidence'] ?? null, ['low', 'medium', 'high'], true)
                || !is_string($row['reason'] ?? null) || trim($row['reason']) === '' || mb_strlen($row['reason']) > 240) {
                continue;
            }
            $demand = $row['forecast_7_days'];
            $valid[$id] = [
                'forecast_7_days' => $demand,
                'recommended_order_qty' => max(0, (int) ceil($demand - $byId[$id]['current_stock'])),
                'confidence' => $row['confidence'],
                'reason' => trim($row['reason']),
                'source' => 'ai',
            ];
        }
        if (count($valid) !== count($products)) {
            Log::warning('Stock forecast had missing or invalid products', ['expected' => count($products), 'valid' => count($valid)]);
        }
        return $valid;
    }

    private function fallback(array $product): array
    {
        $daily = array_column($product['daily_sales_last_30_days'], 'quantity');
        $recent = array_sum(array_slice($daily, -7));
        $previous = array_sum(array_slice($daily, -14, 7));
        $baseline = array_sum($daily) / 30 * 7;
        $trend = $previous > 0 ? max(0.75, min(1.35, $recent / $previous)) : 1;
        $demand = max(0, (int) ceil((0.65 * $recent + 0.35 * $baseline) * $trend));
        return [
            'forecast_7_days' => $demand,
            'recommended_order_qty' => max(0, (int) ceil($demand - $product['current_stock'])),
            'confidence' => 'low',
            'reason' => 'Estimated from recent sales because AI forecasting is unavailable.',
            'source' => 'fallback',
        ];
    }
}
