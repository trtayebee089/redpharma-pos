<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Sale;
use App\Services\SteadfastPayouts;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class OnlineOrderReportController extends Controller
{
    public function index(Request $request)
    {
        $canSettle = $this->authorizeReport($request);
        $filters = $this->filters($request, $canSettle);
        $orders = $this->orders($request, $filters, $canSettle)->paginate(50)->withQueryString();
        $payouts = $canSettle ? $this->payouts($filters)->paginate(25, ['*'], 'payout_page')->withQueryString() : null;
        $accounts = $canSettle ? Account::where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect();

        return view('backend.report.online_orders', compact('orders', 'payouts', 'accounts', 'filters', 'canSettle'));
    }

    public function export(Request $request)
    {
        $canSettle = $this->authorizeReport($request);
        $filters = $this->filters($request, $canSettle);
        $query = $this->orders($request, $filters, $canSettle);

        return response()->streamDownload(function () use ($query, $canSettle) {
            $out = fopen('php://output', 'w');
            $header = ['Order', 'Order date', 'Courier', 'Delivery', 'Payment', 'Total', 'Direct payments', 'Confirmed COD', 'Due'];
            if ($canSettle) {
                $header = array_merge($header, ['Payout reference', 'Consignment ID', 'Bank date', 'Gross COD', 'Fees', 'Adjustments', 'Expected net', 'COD previously posted']);
            }
            fputcsv($out, $header, ',', '"', '');
            foreach ($query->lazy(250) as $sale) {
                $row = [
                    $this->csvText($sale->reference_no), $sale->created_at->toDateString(),
                    $this->csvText($sale->tracking?->rider?->full_name), $sale->tracking?->current_status ?? 'untracked',
                    $sale->onlinePaymentLabel(), $sale->grand_total, $sale->payments->sum('amount'),
                    $sale->courierReceipt?->amount ?? 0, max(0, round($sale->grand_total - $sale->onlineCollectedAmount(), 2)),
                ];
                if ($canSettle) {
                    $row = array_merge($row, [
                        $this->csvText($sale->payout_reference), $this->csvText($sale->consignment_id), $sale->paid_on,
                        $sale->gross_cod, $sale->fees, $sale->adjustments,
                        $sale->payout_reference ? round($sale->gross_cod - $sale->fees + $sale->adjustments, 2) : null,
                        $sale->payout_reference ? ($sale->cod_already_recorded ? 'Yes' : 'No') : null,
                    ]);
                }
                fputcsv($out, $row, ',', '"', '');
            }
            fclose($out);
        }, 'online-orders.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPayouts(Request $request)
    {
        abort_unless($this->authorizeReport($request), 403);
        $filters = $this->filters($request, true);

        return response()->streamDownload(function () use ($filters) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Payout reference', 'Bank reference', 'Bank date', 'Consignments', 'Gross COD', 'Fees',
                'Adjustments', 'Expected net', 'Bank received', 'Variance', 'POS account'], ',', '"', '');
            foreach ($this->payouts($filters)->lazy(250) as $batch) {
                fputcsv($out, [
                    $this->csvText($batch->payout_reference), $this->csvText($batch->bank_reference), $batch->paid_on,
                    $batch->consignments, $batch->gross_cod, $batch->fees, $batch->adjustments, $batch->expected_net,
                    $batch->received_amount, round($batch->received_amount - $batch->expected_net, 2),
                    $this->csvText($batch->account_name),
                ], ',', '"', '');
            }
            fclose($out);
        }, 'steadfast-payouts.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request, SteadfastPayouts $payouts)
    {
        abort_unless($this->authorizeReport($request), 403);
        $request->merge([
            'payout_reference' => strtoupper(trim((string) $request->input('payout_reference'))),
            'bank_reference' => strtoupper(trim((string) $request->input('bank_reference'))),
        ]);
        $data = $request->validate([
            'payout_reference' => 'required|string|max:100|unique:online_order_payouts',
            'bank_reference' => 'required|string|max:100|unique:online_order_payouts',
            'paid_on' => 'required|date_format:Y-m-d|before_or_equal:today',
            'received_amount' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'regex:/^\d+(\.\d{1,2})?$/'],
            'account_id' => ['nullable', 'integer', Rule::exists('accounts', 'id')->where('is_active', true)],
            'statement' => 'required|file|extensions:csv|max:1024',
        ]);

        try {
            $payouts->record($data, $request->file('statement')->getRealPath(), $request->user()->id);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['statement' => 'This payout, bank reference or consignment was already recorded.']);
        }

        return redirect()->route('report.online-orders.index', [
            'from' => $data['paid_on'], 'to' => $data['paid_on'],
        ])->with('message', 'Steadfast payout recorded.');
    }

    private function authorizeReport(Request $request): bool
    {
        $user = $request->user();
        $role = Role::findOrFail($user->role_id);
        $finance = $role->permissions->contains('name', 'payment-report');
        abort_unless($user->role_id <= 2 || $finance || $role->permissions->contains('name', 'online-orders')
            || $role->permissions->contains('name', 'sales-index'), 403);

        return $user->role_id <= 2 || ($finance && !in_array(config('staff_access'), ['own', 'warehouse'], true));
    }

    private function filters(Request $request, bool $canSettle): array
    {
        $request->merge([
            'from' => $request->input('from', today()->startOfMonth()->toDateString()),
            'to' => $request->input('to', today()->toDateString()),
        ]);

        return $request->validate([
            'from' => 'required|date_format:Y-m-d',
            'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            'delivery' => 'nullable|in:pending,assigned,processing,in_transit,delivered,returned,untracked',
            'payout' => $canSettle ? 'nullable|integer|exists:online_order_payouts,id' : 'prohibited',
        ]);
    }

    private function orders(Request $request, array $filters, bool $canSettle)
    {
        $orders = Sale::websiteOrders()->visibleToStaff($request->user())
            ->with(['tracking.rider', 'payments', 'courierReceipt'])
            ->select('sales.*')->orderByDesc('sales.created_at')->orderByDesc('sales.id');
        if ($canSettle) {
            $orders->leftJoin('online_order_payout_lines as line', 'sales.id', '=', 'line.sale_id')
                ->leftJoin('online_order_payouts as payout', 'line.payout_id', '=', 'payout.id')
                ->addSelect('payout.payout_reference', 'payout.paid_on', 'line.consignment_id', 'line.gross_cod', 'line.fees', 'line.adjustments', 'line.cod_already_recorded');
        }
        if (!empty($filters['payout'])) {
            $orders->where('payout.id', $filters['payout']);
        } else {
            $orders->whereBetween('sales.created_at', [$filters['from'] . ' 00:00:00', $filters['to'] . ' 23:59:59']);
        }
        if (($filters['delivery'] ?? null) === 'untracked') {
            $orders->whereDoesntHave('tracking');
        } elseif (!empty($filters['delivery'])) {
            $orders->whereHas('tracking', fn ($tracking) => $tracking->where('current_status', $filters['delivery']));
        }
        return $orders;
    }

    private function payouts(array $filters)
    {
        $totals = DB::table('online_order_payout_lines')->groupBy('payout_id')
            ->selectRaw('payout_id, COUNT(*) AS consignments, SUM(gross_cod) AS gross_cod, SUM(fees) AS fees, SUM(adjustments) AS adjustments')
            ->selectRaw('SUM(gross_cod - fees + adjustments) AS expected_net');

        return DB::table('online_order_payouts as payout')
            ->joinSub($totals, 'totals', 'payout.id', '=', 'totals.payout_id')
            ->leftJoin('accounts', 'payout.account_id', '=', 'accounts.id')
            ->whereBetween('payout.paid_on', [$filters['from'], $filters['to']])
            ->select('payout.*', 'totals.*', 'accounts.name AS account_name')
            ->orderByDesc('payout.paid_on')->orderByDesc('payout.id');
    }

    private function csvText(?string $value): string
    {
        $value = (string) $value;
        return preg_match('/^[\s]*[=+\-@]|^[\t\r\n]/', $value) ? "'" . $value : $value;
    }
}
