@extends('backend.layout.main')

@push('css')
    <style>
        .order-show-page {
            background: #f6f8fb;
            margin: -15px;
            padding: 22px 15px 30px;
            min-height: calc(100vh - 80px);
        }

        .order-page-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 20px;
        }

        .order-page-title {
            font-size: 24px;
            font-weight: 700;
            color: #111827;
            margin-bottom: 6px;
        }

        .order-page-meta {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            color: #6b7280;
        }

        .order-header-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 10px;
        }

        .order-card {
            border: 1px solid #e9eef5;
            border-radius: 16px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
            background: #fff;
            margin-bottom: 20px;
        }

        .order-card .card-header {
            background: #fff;
            border-bottom: 1px solid #eef2f7;
            border-radius: 16px 16px 0 0;
            padding: 18px 20px;
        }

        .order-card .card-body {
            padding: 20px;
        }

        .section-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 18px;
        }

        .summary-card {
            height: 100%;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            padding: 9px 0;
            border-bottom: 1px solid #f1f4f8;
        }

        .summary-row:last-child {
            border-bottom: 0;
        }

        .summary-label {
            color: #6b7280;
            font-size: 13px;
        }

        .summary-value {
            color: #111827;
            font-weight: 600;
            text-align: right;
            word-break: break-word;
        }

        .status-update-panel {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            padding: 16px;
            border: 1px solid #e7efff;
            border-radius: 14px;
            background: #f7fbff;
        }

        .status-update-control {
            min-width: 220px;
        }

        .product-table {
            margin-bottom: 0;
        }

        .product-table thead th {
            border-top: 0;
            border-bottom: 1px solid #e9eef5;
            color: #6b7280;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .02em;
            background: #f8fafc;
        }

        .product-table td {
            vertical-align: middle;
        }

        .order-timeline {
            position: relative;
            padding: 18px 18px 18px 32px;
            background: #f7fbff;
            border: 1px solid #e7efff;
            border-radius: 16px;
        }

        .order-timeline::before {
            content: "";
            position: absolute;
            top: 34px;
            bottom: 34px;
            left: 31px;
            width: 1px;
            background: #6c7cff;
        }

        .order-timeline-item {
            position: relative;
            display: grid;
            grid-template-columns: 140px minmax(0, 1fr);
            gap: 18px;
            padding: 0 0 28px 38px;
        }

        .order-timeline-item:last-child {
            padding-bottom: 0;
        }

        .order-timeline-dot {
            position: absolute;
            left: -8px;
            top: 4px;
            width: 20px;
            height: 20px;
            background: #fff;
            border: 2px solid #6c7cff;
            border-radius: 50%;
            box-shadow: 0 0 0 4px #eef2ff;
            z-index: 2;
        }

        .order-timeline-item.is-latest .order-timeline-dot {
            background: #6c7cff;
            box-shadow: 0 0 0 5px #e7eaff;
        }

        .order-timeline-time strong {
            display: block;
            font-size: 15px;
            color: #111827;
            margin-bottom: 4px;
        }

        .order-timeline-time span {
            display: block;
            color: #6b7280;
            font-size: 14px;
        }

        .order-timeline-content {
            min-width: 0;
        }

        .order-timeline-content p {
            color: #374151;
            margin-bottom: 0;
        }

        .order-timeline-remarks {
            background: #fff;
            border: 1px solid #e5eaf1;
            border-radius: 12px;
            padding: 12px 14px;
            color: #4b5563;
        }

        .badge-soft-warning {
            color: #b45309;
            background: #fffbeb;
            border: 1px solid #fde68a;
        }

        .badge-soft-info {
            color: #0369a1;
            background: #f0f9ff;
            border: 1px solid #bae6fd;
        }

        .badge-soft-primary {
            color: #4f46e5;
            background: #eef2ff;
            border: 1px solid #c7d2fe;
        }

        .badge-soft-success {
            color: #047857;
            background: #ecfdf5;
            border: 1px solid #bbf7d0;
        }

        .badge-soft-danger {
            color: #b91c1c;
            background: #fef2f2;
            border: 1px solid #fecaca;
        }

        .badge-soft-secondary {
            color: #4b5563;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
        }

        .empty-state {
            text-align: center;
            padding: 32px;
            color: #6b7280;
            background: #f9fafb;
            border: 1px dashed #d8dee8;
            border-radius: 14px;
        }

        @media (max-width: 767.98px) {
            .order-page-header {
                display: block;
            }

            .order-header-actions {
                justify-content: flex-start;
                margin-top: 14px;
            }

            .status-update-panel {
                display: block;
            }

            .status-update-control {
                min-width: 100%;
                margin-top: 12px;
            }

            .order-timeline {
                padding-left: 24px;
            }

            .order-timeline::before {
                left: 23px;
            }

            .order-timeline-item {
                grid-template-columns: 1fr;
                gap: 8px;
                padding-left: 30px;
            }

            .order-timeline-dot {
                left: -10px;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $currentStatus = $sale->tracking?->current_status ?? ($sale->tracking ? 'pending' : 'untracked');
        $statusClassMap = [
            'pending' => 'warning',
            'processing' => 'info',
            'confirmed' => 'primary',
            'assigned' => 'primary',
            'in_transit' => 'primary',
            'delivered' => 'success',
            'returned' => 'warning',
            'cancelled' => 'danger',
            'canceled' => 'danger',
        ];
        $badgeColor = $statusClassMap[$currentStatus] ?? 'secondary';
        $statusText = ucwords(str_replace('_', ' ', $currentStatus));

        $paymentLabel = $sale->onlinePaymentLabel();
        $paymentBadge = match ($paymentLabel) {
            'Paid' => 'success',
            'Partial' => 'info',
            default => 'warning',
        };
        $display_total = (float) $sale->grand_total;
        $dueAmount = max(0, $display_total - $sale->onlineCollectedAmount());
        $histories = ($sale?->tracking?->histories ?? collect())->sortByDesc('created_at')->values();
    @endphp

    <section class="content order-show-page" style="margin-top:5px;">
        <div class="container-fluid">
            @if($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            <div class="order-page-header">
                <div>
                    <h1 class="order-page-title">Online Order Details</h1>
                    <div class="order-page-meta">
                        <span>Order #{{ strtoupper($sale->reference_no) }}</span>
                        <span class="badge badge-soft-{{ $badgeColor }}">{{ $statusText }}</span>
                    </div>
                </div>

                <div class="order-header-actions">
                    <a href="{{ route('online-sales.index') }}" class="btn btn-outline-secondary">
                        <i class="fa fa-arrow-left mr-1"></i> Back to Online Sales
                    </a>
                    <a href="{{ route('sale.invoice', $sale->id) }}?redirect={{ url()->current() }}" class="btn btn-info">
                        <i class="fa fa-copy mr-1"></i>{{ trans('file.Generate Invoice') }}
                    </a>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card order-card summary-card">
                        <div class="card-header">
                            <h5 class="mb-0">Customer Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="summary-row">
                                <div class="summary-label">Name</div>
                                <div class="summary-value">{{ $sale->customer->name ?? '-' }}</div>
                            </div>
                            <div class="summary-row">
                                <div class="summary-label">Phone</div>
                                <div class="summary-value">
                                    @if (!empty($sale->customer->phone_number))
                                        <a href="tel:{{ $sale->customer->phone_number }}">{{ $sale->customer->phone_number }}</a>
                                    @else
                                        -
                                    @endif
                                </div>
                            </div>
                            <div class="summary-row">
                                <div class="summary-label">Email</div>
                                <div class="summary-value">
                                    @if (!empty($sale->customer->email))
                                        <a href="mailto:{{ $sale->customer->email }}">{{ $sale->customer->email }}</a>
                                    @else
                                        -
                                    @endif
                                </div>
                            </div>
                            <div class="summary-row">
                                <div class="summary-label">Address</div>
                                <div class="summary-value">{{ $sale->customer->address ?? '-' }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card order-card summary-card">
                        <div class="card-header">
                            <h5 class="mb-0">Order Summary</h5>
                        </div>
                        <div class="card-body">
                            <div class="summary-row">
                                <div class="summary-label">Reference No</div>
                                <div class="summary-value">{{ strtoupper($sale->reference_no) }}</div>
                            </div>
                            <div class="summary-row">
                                <div class="summary-label">Tracking Code</div>
                                <div class="summary-value">{{ $sale->tracking->tracking_no ?? '-' }}</div>
                            </div>
                            <div class="summary-row">
                                <div class="summary-label">Status</div>
                                <div class="summary-value"><span class="badge badge-soft-{{ $badgeColor }}">{{ $statusText }}</span></div>
                            </div>
                            <div class="summary-row">
                                <div class="summary-label">Created At</div>
                                <div class="summary-value">{{ optional($sale->created_at)->format('d M Y, h:i A') }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card order-card summary-card">
                        <div class="card-header">
                            <h5 class="mb-0">Payment Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="summary-row">
                                <div class="summary-label">Payment Status</div>
                                <div class="summary-value"><span class="badge badge-soft-{{ $paymentBadge }}">{{ $paymentLabel }}</span></div>
                            </div>
                            <div class="summary-row">
                                <div class="summary-label">Discount</div>
                                <div class="summary-value">
                                    {{ number_format($sale->order_discount, 2) }}
                                    @if($sale->order_discount_type == 'percentage')
                                        ({{ $sale->order_discount_value }}%)
                                    @endif
                                </div>
                            </div>
                            <div class="summary-row">
                                <div class="summary-label">Grand Total</div>
                                <div class="summary-value">{{ number_format(ceil($display_total), 2) }}</div>
                            </div>
                            <div class="summary-row">
                                <div class="summary-label">Paid</div>
                                <div class="summary-value">{{ number_format($sale->onlineCollectedAmount(), 2) }}</div>
                            </div>
                            @if($sale->courierReceipt)
                                <div class="summary-row">
                                    <div class="summary-label">Confirmed COD</div>
                                    <div class="summary-value">{{ number_format($sale->courierReceipt->amount, 2) }}</div>
                                </div>
                            @endif
                            <div class="summary-row">
                                <div class="summary-label">Due</div>
                                <div class="summary-value">{{ number_format($dueAmount, 2) }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="card order-card summary-card">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <h5 class="mb-0">Delivery Information</h5>
                            @if ($sale->tracking && in_array($currentStatus, ['pending', 'assigned', 'processing'], true))
                                <button class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#assignRiderModal">
                                    {{ $sale->tracking->rider ? 'Change rider' : 'Assign rider' }}
                                </button>
                            @endif
                        </div>
                        <div class="card-body">
                            <div class="summary-row">
                                <div class="summary-label">Warehouse</div>
                                <div class="summary-value">{{ $sale->warehouse->name ?? '-' }}</div>
                            </div>
                            <div class="summary-row">
                                <div class="summary-label">Shipping Cost</div>
                                <div class="summary-value">{{ number_format($sale->shipping_cost, 2) }}</div>
                            </div>
                            <div class="summary-row">
                                <div class="summary-label">Rider</div>
                                <div class="summary-value">
                                    @if ($sale?->tracking?->rider)
                                        {{ $sale->tracking->rider->full_name }} ({{ $sale->tracking->rider->phone }})
                                    @else
                                        Not assigned
                                    @endif
                                </div>
                            </div>
                            <div class="summary-row">
                                <div class="summary-label">Ship To</div>
                                <div class="summary-value">{{ $sale->shipping_address ?? $sale->customer->address ?? '-' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card order-card">
                <div class="card-body">
                    <div class="section-heading">
                        <div>
                            <h5 class="mb-1">Status Update</h5>
                            <p class="text-muted mb-0">Set the shipment status and confirm courier collections.</p>
                        </div>
                    </div>

                    <div class="status-update-panel">
                        <div>
                            <div class="text-muted small mb-1">Current Status</div>
                            <span class="badge badge-soft-{{ $badgeColor }}">{{ $statusText }}</span>
                        </div>

                        <div class="status-update-control">
                            @if($sale->tracking)
                                @php
                                    $transitions = \App\Services\OnlineOrderFlow::allowedStatuses($currentStatus);
                                @endphp
                                <form id="online-status-form" method="POST" action="{{ route('admin.online-sale.update-status') }}">
                                    @csrf
                                    <input type="hidden" name="order_id" value="{{ $sale->id }}">
                                    <div class="form-group">
                                        <label for="order_status" class="small mb-1 font-weight-bold text-info">Change Tracking Status</label>
                                        <select name="status" id="order_status" class="form-control">
                                            @foreach($transitions as $status)
                                                <option value="{{ $status }}" @selected($currentStatus === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @if($sale->needsDispatchStockReview())
                                        <div class="form-group" id="dispatch-stock-field" hidden>
                                            <label for="dispatch-stock-option">Verify stock for this older order</label>
                                            <select class="form-control" id="dispatch-stock-option" name="stock_handling" disabled>
                                                <option value="">Choose after checking inventory</option>
                                                <option value="deduct">Deduct stock now</option>
                                                <option value="already_deducted">Stock was already deducted</option>
                                            </select>
                                        </div>
                                    @endif
                                    @if(!$sale->courierReceipt)
                                        <div class="form-group" id="online-cod-field" hidden>
                                            <label for="online-cod-amount">Confirmed COD collected (optional)</label>
                                            <input class="form-control" type="number" name="cod_amount" id="online-cod-amount" min="0.01" step="0.01" disabled>
                                            <small class="form-text text-muted">Enter the amount confirmed by the courier. A bank payout is recorded separately.</small>
                                        </div>
                                    @endif
                                    <p class="text-danger" id="online-status-error" role="alert" hidden></p>
                                    <button type="submit" class="btn btn-primary">Update order</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            @if($currentStatus === 'returned' && ($sale->stock_deducted_at || $histories->contains(fn ($event) => in_array($event->status, ['in_transit', 'delivered'], true))))
                <a class="btn btn-outline-secondary mb-3" href="{{ url('return-sale/create') . '?' . http_build_query(['reference_no' => $sale->reference_no]) }}">Process received items in Sales Returns</a>
            @endif

            <div class="card order-card">
                <div class="card-header">
                    <h5 class="mb-0">Products Ordered</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table product-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Product</th>
                                    <th>SKU / IMEI</th>
                                    <th>Quantity (pcs)</th>
                                    <th>Unit Price</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sale->productSales as $index => $item)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $item->name }}</td>
                                        <td>{{ $item->imei_number ?? $item->code }}</td>
                                        <td>{{ $item->pivot->qty }}</td>
                                        <td>{{ number_format($item->pivot->net_unit_price, 2) }}</td>
                                        <td>{{ number_format($item->pivot->total, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card order-card">
                <div class="card-body">
                    <div class="section-heading">
                        <div>
                            <h5 class="mb-1">Tracking History</h5>
                            <p class="text-muted mb-0">Order status updates and movement history</p>
                        </div>
                    </div>

                    @if ($histories->count())
                        <div class="order-timeline">
                            @foreach ($histories as $history)
                                @php
                                    $rawStatus = $history->status ?? 'pending';
                                    $status = strtolower(str_replace([' ', '-'], '_', $rawStatus));
                                    $label = ucwords(str_replace('_', ' ', $status));
                                    $badge = $statusClassMap[$status] ?? 'secondary';
                                    $isLatest = $loop->first;
                                    $historyDate = $history->created_at ? \Carbon\Carbon::parse($history->created_at) : null;
                                    $remarks = $history->remarks ?? $history->note ?? null;
                                    $defaultMessage = 'Order status changed to ' . $label;
                                    $message = $remarks ?: $defaultMessage;
                                    $updatedBy = $history->updatedBy->name
                                        ?? $history->updated_by_name
                                        ?? $history->created_by_name
                                        ?? $history->admin_name
                                        ?? $history->user_name
                                        ?? null;
                                    $lowerRemarks = strtolower(trim($remarks ?? ''));
                                    $showRemarksBox = $remarks
                                        && trim($remarks) !== trim($defaultMessage)
                                        && strpos($lowerRemarks, 'order status changed to') !== 0;
                                @endphp

                                <div class="order-timeline-item {{ $isLatest ? 'is-latest' : '' }}">
                                    <div class="order-timeline-dot"></div>

                                    <div class="order-timeline-time">
                                        <strong>{{ $historyDate ? $historyDate->format('h:i A') : '-' }}</strong>
                                        <span>{{ $historyDate ? $historyDate->format('d M Y') : '-' }}</span>
                                    </div>

                                    <div class="order-timeline-content">
                                        <div class="d-flex justify-content-between align-items-start flex-wrap mb-2">
                                            <span class="badge badge-soft-{{ $badge }}">{{ $label }}</span>

                                            @if ($isLatest)
                                                <span class="badge badge-light text-primary border">
                                                    Latest Update
                                                </span>
                                            @endif
                                        </div>

                                        <p class="mb-3">{{ $message }}</p>

                                        @if (!empty($updatedBy))
                                            <div class="text-muted small mb-3">
                                                Updated by: {{ $updatedBy }}
                                            </div>
                                        @endif

                                        @if ($showRemarksBox)
                                            <div class="order-timeline-remarks">
                                                <div class="font-weight-bold text-{{ $badge }} mb-1">Remarks</div>
                                                <div>{{ $remarks }}</div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state">
                            No tracking history found.
                        </div>
                    @endif
                </div>
            </div>

            <div id="assignRiderModal" tabindex="-1" role="dialog" aria-labelledby="assignRiderModal" aria-hidden="true" class="modal fade text-left">
                <div role="document" class="modal-dialog" style="max-width: 500px!important;">
                    <div class="modal-content">
                        <form action="{{ route('admin.online-sale.assign-rider') }}" method="POST">
                            @csrf
                            <div class="modal-header">
                                <h5 class="modal-title" id="assignRiderModalLabel">Assign Rider</h5>
                                <button type="button" data-dismiss="modal" aria-label="Close" class="close">
                                    <span aria-hidden="true"><i class="dripicons-cross"></i></span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="form-group">
                                    <label for="rider_id" class="form-label">Select Rider</label>
                                    <input type="hidden" name="order_id" value="{{ $sale->id }}">
                                    <select class="form-control" name="rider_id" id="rider_id" required>
                                        <option value="">-- Select Rider --</option>
                                        @foreach ($riders as $rider)
                                            <option value="{{ $rider->id }}">{{ $rider->full_name }} ({{ $rider->phone }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" class="btn btn-success">Assign</button>
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    $(function () {
        const form = $('#online-status-form');
        const status = $('#order_status');
        const codField = $('#online-cod-field');
        const dispatch = $('#dispatch-stock-field');
        const errorMessage = $('#online-status-error');

        function showStatusFields() {
            const delivered = status.val() === 'delivered';
            codField.prop('hidden', !delivered).find('input').prop('disabled', !delivered);
            const inTransit = status.val() === 'in_transit';
            dispatch.prop('hidden', !inTransit).find('select').prop('disabled', !inTransit).prop('required', inTransit);
        }

        status.on('change', showStatusFields);
        showStatusFields();
        form.on('submit', function (event) {
            event.preventDefault();
            const submit = form.find('button[type="submit"]');
            errorMessage.prop('hidden', true);
            submit.prop('disabled', true);
            $.ajax({
                url: this.action,
                method: 'POST',
                data: form.serialize(),
                dataType: 'json'
            }).done(function () {
                window.location.reload();
            }).fail(function (xhr) {
                const response = xhr.responseJSON || {};
                const errors = Object.values(response.errors || {});
                errorMessage.text(errors.length ? errors[0][0] : (response.message || 'The order update failed.'))
                    .prop('hidden', false);
                submit.prop('disabled', false);
            });
        });
    });
</script>
@endpush
