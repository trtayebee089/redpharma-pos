@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <h3 class="mb-3">Online Orders &amp; Steadfast Payouts</h3>
    @if(session('message'))
        <div class="alert alert-success" role="status">{{ session('message') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card mb-3">
        <form class="card-body form-inline" method="GET" action="{{ route('report.online-orders.index') }}">
            <label class="mr-2" for="report-from">From</label>
            <input class="form-control mr-3 mb-2" type="date" id="report-from" name="from" value="{{ $filters['from'] }}" required>
            <label class="mr-2" for="report-to">To</label>
            <input class="form-control mr-3 mb-2" type="date" id="report-to" name="to" value="{{ $filters['to'] }}" required>
            <label class="mr-2" for="report-delivery">Delivery</label>
            <select class="form-control mr-3 mb-2" id="report-delivery" name="delivery">
                <option value="">All statuses</option>
                @foreach(['pending', 'assigned', 'processing', 'in_transit', 'delivered', 'returned', 'untracked'] as $status)
                    <option value="{{ $status }}" @selected(($filters['delivery'] ?? null) === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary mr-2 mb-2">Apply filters</button>
            <a class="btn btn-outline-secondary mb-2" href="{{ route('report.online-orders.export', $filters) }}">Export orders CSV</a>
        </form>
    </div>

    @if($canSettle)
        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
                <h4 class="mb-0">Steadfast bank payouts</h4>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('report.online-orders.export-payouts', $filters) }}">Export payouts CSV</a>
            </div>
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead><tr><th>Bank date</th><th>Payout reference</th><th>Bank reference</th><th>Consignments</th><th>Gross COD</th><th>Fees</th><th>Adjustments</th><th>Expected net</th><th>Bank received</th><th>Variance</th><th>POS account</th></tr></thead>
                    <tbody>
                        @forelse($payouts as $batch)
                            @php($variance = round($batch->received_amount - $batch->expected_net, 2))
                            <tr>
                                <td>{{ $batch->paid_on }}</td><td>{{ $batch->payout_reference }}</td><td>{{ $batch->bank_reference }}</td>
                                <td><a href="{{ route('report.online-orders.index', ['from' => $filters['from'], 'to' => $filters['to'], 'payout' => $batch->id]) }}#online-order-rows">{{ $batch->consignments }}</a></td>
                                <td>{{ number_format($batch->gross_cod, 2) }}</td><td>{{ number_format($batch->fees, 2) }}</td>
                                <td>{{ number_format($batch->adjustments, 2) }}</td><td>{{ number_format($batch->expected_net, 2) }}</td>
                                <td>{{ number_format($batch->received_amount, 2) }}</td>
                                <td class="{{ $variance == 0 ? '' : 'text-danger font-weight-bold' }}">{{ number_format($variance, 2) }}</td>
                                <td>{{ $batch->account_name ?? 'Report only' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="text-center text-muted">No payouts recorded for these bank dates.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($payouts->hasPages())
                <div class="card-body">{{ $payouts->links('pagination::bootstrap-4') }}</div>
            @endif
        </div>

        <details class="card mb-3" @if($errors->hasAny(['payout_reference', 'bank_reference', 'paid_on', 'received_amount', 'account_id', 'statement'])) open @endif>
            <summary class="card-header">Record a verified Steadfast payout</summary>
            <form class="card-body" enctype="multipart/form-data" method="POST" action="{{ route('report.online-orders.payouts.store') }}">
                @csrf
                <p>Use the merchant payout statement and the matching bank credit. Enter positive fees and signed adjustments. Expected net is gross COD minus fees plus adjustments.</p>
                <div class="form-row">
                    <div class="form-group col-md-3"><label for="payout-reference">Payout reference</label>
                        <input class="form-control" id="payout-reference" name="payout_reference" value="{{ old('payout_reference') }}" required maxlength="100">
                    </div>
                    <div class="form-group col-md-3"><label for="bank-reference">Bank reference</label>
                        <input class="form-control" id="bank-reference" name="bank_reference" value="{{ old('bank_reference') }}" required maxlength="100">
                    </div>
                    <div class="form-group col-md-3"><label for="paid-on">Bank date</label>
                        <input class="form-control" id="paid-on" type="date" name="paid_on" value="{{ old('paid_on') }}" max="{{ today()->toDateString() }}" required>
                    </div>
                    <div class="form-group col-md-3"><label for="received-amount">Bank amount received</label>
                        <input class="form-control" id="received-amount" type="number" min="0" step="0.01" name="received_amount" value="{{ old('received_amount') }}" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="bank-account">POS account</label>
                    <select class="form-control" id="bank-account" name="account_id" aria-describedby="bank-account-help">
                        <option value="">Record in the report only</option>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}" @selected((string) old('account_id') === (string) $account->id)>{{ $account->name }}</option>
                        @endforeach
                    </select>
                    <small id="bank-account-help" class="form-text text-muted">Select an account to credit a new bank deposit. Leave blank if the deposit has already been posted.</small>
                </div>
                <div class="form-group">
                    <label for="payout-statement">Consignment CSV</label>
                    <input class="form-control-file" id="payout-statement" type="file" name="statement" accept=".csv" required aria-describedby="payout-csv-help">
                    <small id="payout-csv-help" class="form-text text-muted">CSV header <code>order_reference,consignment_id,gross_cod,fees,adjustments</code><br>For a report-only payout, append the optional <code>cod_already_recorded</code> column and enter <code>1</code> for COD already posted as an order payment.</small>
                </div>
                <button class="btn btn-primary">Record payout</button>
            </form>
        </details>
    @endif

    <div class="card mb-3" id="online-order-rows">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
            <h4 class="mb-0">{{ empty($filters['payout']) ? 'Website orders by order date' : 'Orders in the selected payout' }}</h4>
            @if(!empty($filters['payout']))
                <a href="{{ route('report.online-orders.index', ['from' => $filters['from'], 'to' => $filters['to']]) }}#online-order-rows">Clear payout filter</a>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead><tr><th>Order</th><th>Order date</th><th>Courier</th><th>Delivery</th><th>Payment</th><th>Total</th><th>Direct paid</th><th>COD collected</th><th>Due</th>@if($canSettle)<th>Payout / Consignment</th><th>Gross COD</th><th>Fees</th><th>Adjustments</th><th>Expected net</th>@endif</tr></thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td>{{ strtoupper($order->reference_no) }}</td><td>{{ $order->created_at->toDateString() }}</td>
                            <td>{{ $order->tracking?->rider?->full_name ?? 'â€”' }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $order->tracking?->current_status ?? 'untracked')) }}</td><td>{{ $order->onlinePaymentLabel() }}</td>
                            <td>{{ number_format($order->grand_total, 2) }}</td><td>{{ number_format($order->payments->sum('amount'), 2) }}</td>
                            <td>{{ number_format($order->courierReceipt?->amount ?? 0, 2) }}</td>
                            <td>{{ number_format(max(0, $order->grand_total - $order->onlineCollectedAmount()), 2) }}</td>
                            @if($canSettle)
                                @if($order->payout_reference)
                                    <td>{{ $order->payout_reference }}<br><small>{{ $order->consignment_id }}@if($order->cod_already_recorded) / COD already posted @endif</small></td>
                                    <td>{{ number_format($order->gross_cod, 2) }}</td><td>{{ number_format($order->fees, 2) }}</td>
                                    <td>{{ number_format($order->adjustments, 2) }}</td><td>{{ number_format($order->gross_cod - $order->fees + $order->adjustments, 2) }}</td>
                                @else
                                    <td>Unsettled</td><td>â€”</td><td>â€”</td><td>â€”</td><td>â€”</td>
                                @endif
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canSettle ? 14 : 9 }}" class="text-center text-muted">No website orders match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($orders->hasPages())
            <div class="card-body">{{ $orders->links('pagination::bootstrap-4') }}</div>
        @endif
    </div>
</section>
@endsection
