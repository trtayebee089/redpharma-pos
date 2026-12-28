<?php

namespace App\Services;

use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SteadfastPayouts
{
    public function __construct(private OnlineOrderFlow $flow)
    {
    }

    public function record(array $batch, string $csvPath, int $actor): void
    {
        $lines = $this->readLines($csvPath);
        DB::transaction(function () use ($batch, $lines, $actor) {
            $payoutId = DB::table('online_order_payouts')->insertGetId([
                'payout_reference' => $batch['payout_reference'],
                'bank_reference' => $batch['bank_reference'],
                'paid_on' => $batch['paid_on'],
                'received_amount' => $batch['received_amount'],
                'account_id' => $batch['account_id'] ?? null,
                'recorded_by' => $actor,
                'created_at' => now(),
            ]);

            foreach ($lines as $reference => $line) {
                $sale = Sale::websiteOrders()->whereRaw('UPPER(sales.reference_no) = ?', [$reference])
                    ->lockForUpdate()->first();
                $tracking = $sale?->tracking()->lockForUpdate()->first();
                $courier = strtolower(preg_replace('/\s+/', '', $tracking?->rider?->full_name ?? ''));
                if (!$sale || $courier !== 'steadfast' || !in_array($tracking->current_status, ['delivered', 'returned'], true)) {
                    $this->invalid("{$reference} must be a delivered or returned order assigned to Steadfast.");
                }
                if (DB::table('online_order_payout_lines')->where('sale_id', $sale->id)
                    ->orWhere('consignment_id', $line['consignment_id'])->exists()) {
                    $this->invalid("{$reference} or its consignment already belongs to a recorded payout.");
                }
                if ($line['cod_already_recorded']) {
                    if (!empty($batch['account_id']) || (float) $line['gross_cod'] <= 0
                        || round((float) $sale->payments()->sum('amount'), 2) < (float) $line['gross_cod']) {
                        $this->invalid("{$reference} can use previously recorded COD only with a matching POS payment amount and a report-only payout.");
                    }
                } elseif ((float) $line['gross_cod'] > 0) {
                    try {
                        $this->flow->recordCollection($sale, (float) $line['gross_cod'], $actor);
                    } catch (ValidationException $exception) {
                        $this->invalid($reference . ': ' . $exception->validator->errors()->first());
                    }
                }

                DB::table('online_order_payout_lines')->insert($line + ['payout_id' => $payoutId, 'sale_id' => $sale->id]);
            }
        }, 3);
    }

    private function readLines(string $path): array
    {
        $file = new \SplFileObject($path, 'r');
        $header = $file->fgetcsv(',', '"', '');
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($header[0] ?? ''));
        $expected = ['order_reference', 'consignment_id', 'gross_cod', 'fees', 'adjustments'];
        $normalizedHeader = array_map(fn ($column) => strtolower(trim((string) $column)), $header);
        $withLegacyFlag = $normalizedHeader === [...$expected, 'cod_already_recorded'];
        if ($normalizedHeader !== $expected && !$withLegacyFlag) {
            $this->invalid('Use the CSV column names shown on the report, in the same order.');
        }

        $lines = [];
        $consignments = [];
        while (!$file->eof()) {
            $row = $file->fgetcsv(',', '"', '');
            $line = $file->key() + 1;
            if ($row === [null] || $row === false) {
                continue;
            }
            if (count($row) !== count($normalizedHeader) || count($lines) >= 1000) {
                $this->invalid("CSV row {$line} is invalid. Each payout supports up to 1,000 consignments.");
            }

            [$reference, $consignment, $gross, $fees, $adjustments, $legacyFlag] =
                array_pad(array_map(fn ($item) => trim((string) $item), $row), 6, '');
            if (!in_array($legacyFlag, ['', '0', '1'], true)) {
                $this->invalid("CSV row {$line} must use 1 for previously recorded COD or leave the field blank.");
            }
            $reference = strtoupper($reference);
            $consignment = strtoupper($consignment);
            if ($reference === '' || strlen($reference) > 100 || $consignment === '' || strlen($consignment) > 100) {
                $this->invalid("CSV row {$line} needs a valid order reference and consignment ID.");
            }
            if (isset($lines[$reference]) || isset($consignments[$consignment])) {
                $this->invalid("CSV row {$line} repeats an order or consignment.");
            }
            if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/D', $gross) || !preg_match('/^\d{1,10}(\.\d{1,2})?$/D', $fees)
                || !preg_match('/^-?\d{1,10}(\.\d{1,2})?$/D', $adjustments)) {
                $this->invalid("CSV row {$line} has an invalid amount. Use numbers with up to two decimal places.");
            }

            $consignments[$consignment] = true;
            $lines[$reference] = [
                'consignment_id' => $consignment, 'gross_cod' => $gross, 'fees' => $fees,
                'adjustments' => $adjustments, 'cod_already_recorded' => $legacyFlag === '1',
            ];
        }

        if (!$lines) {
            $this->invalid('The payout CSV has no consignments.');
        }

        ksort($lines);
        return $lines;
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['statement' => $message]);
    }
}
