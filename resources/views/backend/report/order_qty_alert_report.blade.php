@extends('backend.layout.main')

@section('content')
<section class="forecast-report">
    <div class="container-fluid forecast-workspace">
        <div class="card forecast-panel">
            <div class="forecast-heading">
                <div>
                    <h3>Product order forecasting</h3>
                    <p>Generate an AI forecast when needed. Review or edit the quantities and save when the draft is ready.</p>
                </div>
                <a href="{{ route('report.OrderQtyLists') }}" class="btn forecast-secondary">
                    <i class="fa fa-folder-open-o" aria-hidden="true"></i> View draft orders
                </a>
            </div>
            <form id="forecast-filters" class="forecast-filters">
                <div class="forecast-field">
                    <label for="start_date">Start date</label>
                    <input id="start_date" name="start_date" type="date" class="form-control" value="{{ $start_date }}" max="{{ $end_date }}" required>
                </div>
                <div class="forecast-field">
                    <label for="end_date">End date</label>
                    <input id="end_date" name="end_date" type="date" class="form-control" value="{{ $end_date }}" max="{{ $end_date }}" required>
                </div>
                <div class="forecast-field">
                    <label for="forecast_days">Forecast days</label>
                    <input id="forecast_days" name="forecast_days" type="number" min="1" max="366" step="1" class="form-control" placeholder="Use date range">
                </div>
                <div class="forecast-field forecast-supplier-field">
                    <label for="supplier_id">Supplier / brand</label>
                    <select id="supplier_id" name="supplier_id" class="selectpicker form-control" data-live-search="true" required>
                        @foreach($lims_supplier_list as $supplier)
                            <option value="{{ $supplier->id }}" @if((string) $supplier_id === (string) $supplier->id) selected @endif>{{ $supplier->title }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn forecast-secondary" id="product_order_quantity" type="submit">
                    <i class="fa fa-filter" aria-hidden="true"></i> Apply filters
                </button>
            </form>
            <div id="filter-status" class="forecast-filter-status d-none" role="status" aria-live="polite"></div>
        </div>

        <div class="forecast-action-bar">
            <div class="forecast-summary" aria-live="polite">
                <div><strong id="draft-line-count">0</strong><span>Products to order</span></div>
                <div><strong id="draft-unit-count">0</strong><span>Total pieces</span></div>
            </div>
            <div class="forecast-actions">
                <button class="btn forecast-secondary" id="generate-ai-forecast" type="button">
                    <i class="fa fa-line-chart" aria-hidden="true"></i> Generate AI Forecast
                </button>
                <button class="btn forecast-generate" id="ai-generate-order" type="button" title="Calculate order quantities from selected-period sales, available stock and pack sizes">
                    <i class="fa fa-magic" aria-hidden="true"></i> <span>Generate from sales</span>
                </button>
                <button id="submitOrderTable" class="btn forecast-primary" type="button" disabled>
                    <i class="fa fa-save" aria-hidden="true"></i> <span>Save draft order</span>
                </button>
            </div>
        </div>

        <div class="card forecast-panel forecast-table-panel">
            <div class="forecast-table-heading">
                <div>
                    <h4>Low-stock products</h4>
                    <div class="forecast-source-note">
                        @unless(config('services.openai.api_key'))
                            <span class="forecast-source-label estimate">Sales-history mode</span>
                            OpenAI API key is not configured.
                        @else
                            <span class="forecast-source-label ai">Forecasting enabled</span>
                        @endunless
                    </div>
                </div>
                <div id="forecast-progress" class="forecast-progress" role="status" aria-live="polite">Loading products…</div>
            </div>
            <div id="ai-order-status" class="alert d-none" role="status" aria-live="polite"></div>
            <div class="forecast-table-content">
                <table id="product-report-table" class="table forecast-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th class="product-name">Product</th>
                            <th>Category</th>
                            <th>Sold</th>
                            <th class="stock-quantity">Stock</th>
                            <th class="forecast-td"><span id="forecast-heading-label">Forecast</span></th>
                            <th class="quantity-td">Boxes</th>
                            <th class="quantity-td">Strips</th>
                            <th class="quantity-td">Pieces</th>
                            <th class="not-exported">Include</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</section>
<div id="forecast-print-preview" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="forecast-print-title" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h4 class="modal-title" id="forecast-print-title">Order forecast print preview</h4>
                    <div id="forecast-print-filters" class="text-muted"></div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close preview"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive"><table id="forecast-print-table" class="table table-bordered table-sm"></table></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="forecast-print-confirm"><i class="fa fa-print" aria-hidden="true"></i> Print report</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('css')
<style>
    .forecast-report {
        --forecast-ink: #24313e;
        --forecast-muted: #63717f;
        --forecast-line: #dfe5e9;
        --forecast-surface: #fff;
        --forecast-tint: #f5f8f7;
        --forecast-accent: #08765e;
        --forecast-accent-dark: #075a48;
        color: var(--forecast-ink);
        padding: 16px 0 24px;
    }
    .dark-mode .forecast-report {
        --forecast-ink: #edf2f5;
        --forecast-muted: #b2beca;
        --forecast-line: #414b57;
        --forecast-surface: #29313b;
        --forecast-tint: #323c46;
        --forecast-accent: #0b8067;
        --forecast-accent-dark: #086c57;
    }
    .forecast-workspace { min-width: 0; }
    .forecast-panel, .forecast-action-bar {
        min-width: 0;
        margin: 0 0 14px;
        background: var(--forecast-surface);
        color: var(--forecast-ink);
        border: 1px solid var(--forecast-line);
        border-radius: 10px;
        box-shadow: 0 2px 6px rgba(34, 47, 58, .035);
    }
    .forecast-heading, .forecast-table-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 16px 20px;
        border-bottom: 1px solid var(--forecast-line);
    }
    .forecast-heading h3 { margin: 0 0 4px; font-size: 22px; font-weight: 700; line-height: 1.2; }
    .forecast-heading p, .forecast-source-note { margin: 0; font-size: 13px; color: var(--forecast-muted); }
    .forecast-table-heading h4 { margin: 0 0 5px; font-size: 16px; font-weight: 700; }
    .forecast-filters {
        display: grid;
        grid-template-columns: minmax(125px, 1fr) minmax(125px, 1fr) minmax(112px, .8fr) minmax(180px, 1.6fr) auto;
        align-items: end;
        gap: 12px;
        padding: 16px 20px;
    }
    .forecast-field { min-width: 0; }
    .forecast-field label { display: block; margin: 0 0 6px; color: var(--forecast-muted); font-size: 12px; font-weight: 600; }
    .forecast-report .form-control,
    .forecast-report .bootstrap-select > .dropdown-toggle {
        height: 39px;
        border: 1px solid var(--forecast-line);
        border-radius: 6px;
        background: var(--forecast-surface);
        color: var(--forecast-ink);
    }
    .forecast-report .form-control:focus { border-color: var(--forecast-accent); box-shadow: 0 0 0 2px rgba(8,118,94,.12); }
    .forecast-field .bootstrap-select { width: 100% !important; }
    .forecast-field .bootstrap-select > .dropdown-toggle { display: block; padding: 8px 10px; }
    .forecast-filter-status { margin: 0 20px 14px; color: var(--forecast-muted); font-size: 12px; }
    .forecast-report .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 39px;
        padding: 8px 13px;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.2;
        white-space: nowrap;
        text-transform: none;
    }
    .forecast-report .btn:focus-visible, .forecast-info:focus-visible {
        outline: 2px solid var(--forecast-accent);
        outline-offset: 2px;
    }
    .forecast-report .btn.forecast-secondary {
        color: var(--forecast-ink);
        border: 1px solid var(--forecast-line);
        background: var(--forecast-surface);
    }
    .forecast-report .btn.forecast-secondary:hover { background: var(--forecast-tint); }
    .forecast-report .btn.forecast-generate {
        background: #e7f4ef;
        border: 1px solid #b7dfd0;
        color: #075a48;
    }
    .forecast-report .btn.forecast-generate:hover { background: #d3ebe1; }
    .forecast-report .btn.forecast-primary {
        border: 1px solid var(--forecast-accent);
        background: var(--forecast-accent);
        color: #fff;
    }
    .forecast-report .btn.forecast-primary:hover { background: var(--forecast-accent-dark); }
    .forecast-report .btn:disabled { opacity: .55; cursor: not-allowed; }
    .forecast-action-bar {
        position: sticky;
        top: 0;
        z-index: 12;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        padding: 12px 16px;
    }
    .forecast-summary, .forecast-actions { display: flex; align-items: center; gap: 9px; flex-wrap: wrap; }
    .forecast-summary > div { display: flex; flex-direction: column; min-width: 99px; padding-right: 13px; }
    .forecast-summary > div + div { border-left: 1px solid var(--forecast-line); padding-left: 13px; }
    .forecast-summary strong { font-size: 21px; font-variant-numeric: tabular-nums; line-height: 1.2; color: var(--forecast-ink); }
    .forecast-summary span { margin-top: 2px; color: var(--forecast-muted); font-size: 11px; white-space: nowrap; }
    .forecast-source-label, .forecast-confidence {
        display: inline-block;
        border-radius: 4px;
        font-size: 10px;
        line-height: 15px;
        font-weight: 700;
        padding: 1px 6px;
        white-space: nowrap;
    }
    .forecast-source-label.estimate { background: #fff0ca; color: #805006; }
    .forecast-source-label.ai { background: #dff1e8; color: #176b54; }
    .forecast-progress { font-size: 12px; font-weight: 600; color: var(--forecast-muted); }
    #ai-order-status { margin: 12px 16px 0; padding: 10px 12px; border-radius: 6px; font-size: 13px; }
    .forecast-table-content { min-width: 0; padding: 0 16px 12px; }
    .forecast-table-content .dataTables_wrapper { margin: 0; padding: 0; }
    .forecast-table-tools, .forecast-table-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        padding: 12px 0;
        min-width: 0;
    }
    .forecast-table-tools .dataTables_length,
    .forecast-table-tools .dataTables_filter,
    .forecast-table-tools .dt-buttons { float: none !important; margin: 0; padding: 0; width: auto; text-align: left; }
    .forecast-table-tools label { margin: 0; font-size: 12px; color: var(--forecast-muted); }
    .forecast-table-tools .dataTables_filter input { width: 180px; max-width: 100%; height: 35px; margin-left: 6px; }
    .forecast-table-tools .dataTables_length .bootstrap-select { width: 90px !important; }
    .forecast-table-tools .dataTables_length .bootstrap-select > .dropdown-toggle { display: block; padding: 6px 12px; min-height: 34px; }
    .forecast-table-tools .dt-buttons { display: flex; gap: 4px; flex-wrap: wrap; }
    .forecast-report .dt-buttons .dt-button,
    .forecast-report .dt-buttons .btn {
        min-height: 32px;
        padding: 6px 9px;
        margin: 0;
        color: var(--forecast-ink) !important;
        background: var(--forecast-surface) !important;
        border: 1px solid var(--forecast-line) !important;
        border-radius: 5px;
        font-size: 12px;
        box-shadow: none;
    }
    .forecast-report .dt-buttons .dt-button:hover,
    .forecast-report .dt-buttons .btn:hover { background: var(--forecast-tint) !important; }
    .forecast-report .dt-buttons button span,
    .forecast-report .dt-buttons .dropdown-toggle::after { color: var(--forecast-ink) !important; }
    .forecast-table-scroll {
        overflow-x: auto;
        border: 1px solid var(--forecast-line);
        border-radius: 6px;
    }
    .forecast-table { table-layout: fixed; font-size: 13px; margin: 0 !important; min-width: 940px; }
    .forecast-table th, .forecast-table td { text-align: center; }
    .forecast-table .product-name { text-align: left; }
    .forecast-table th {
        position: sticky !important;
        top: 0;
        z-index: 2;
        background: var(--forecast-tint);
        color: var(--forecast-muted);
        font-size: 12px;
        font-weight: 700;
        white-space: normal !important;
        padding: 9px 6px !important;
    }
    .forecast-table th.sorting, .forecast-table th.sorting_asc, .forecast-table th.sorting_desc {
        padding-left: 18px !important;
        padding-right: 18px !important;
    }
    .forecast-table th.product-name { padding-left: 6px !important; }
    .forecast-table td {
        vertical-align: middle;
        padding: 8px 6px !important;
        border-color: var(--forecast-line) !important;
        color: var(--forecast-ink);
        overflow-wrap: anywhere;
        line-height: 1.35;
    }
    .forecast-table td.product-name { font-weight: 600; }
    .forecast-table td.stock-quantity { font-weight: 700; }
    .forecast-table td:nth-child(1), .forecast-table td:nth-child(3) { color: var(--forecast-muted); font-size: 12px; }
    .forecast-table td:nth-child(4), .forecast-table td:nth-child(5),
    .forecast-table .quantity-td input { font-variant-numeric: tabular-nums; }
    .forecast-table .quantity-td input {
        height: 33px;
        min-width: 0;
        width: 100%;
        padding: 6px;
        text-align: center;
        font-size: 13px;
    }
    .forecast-table tbody tr.has-order, .forecast-table tbody tr.has-order:hover { background: rgba(8,118,94,.15); }
    .forecast-table tbody tr.is-excluded { opacity: .58; background: var(--forecast-tint); }
    .forecast-table tbody tr:hover { background: var(--forecast-tint); }
    .forecast-cell { text-align: center; line-height: 1.25; }
    .forecast-metrics { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
    .forecast-metric { min-width: 0; display: flex; flex-direction: column; }
    .forecast-value { font-size: 15px; font-weight: 700; line-height: 1.2; font-variant-numeric: tabular-nums; }
    .forecast-metric:first-child .forecast-value { font-weight: 400; }
    .forecast-label, .forecast-status { color: var(--forecast-muted); font-size: 10px; }
    .forecast-meta { display: flex; align-items: center; justify-content: center; gap: 4px; flex-wrap: wrap; margin-top: 5px; }
    .forecast-confidence { background: var(--forecast-tint); color: var(--forecast-muted); padding: 1px 3px; }
    .forecast-info { border: 0; background: transparent; color: var(--forecast-muted); cursor: pointer; padding: 0 2px; font-size: 14px; }
    .forecast-info:hover, .forecast-info:focus { color: var(--forecast-accent); }
    .forecast-report .btn.forecast-row-toggle {
        min-height: 30px;
        padding: 4px 7px;
        width: 100%;
        font-size: 11px;
        border: 1px solid var(--forecast-line);
        background: transparent;
        color: var(--forecast-muted);
        white-space: normal;
    }
    .forecast-report .btn.forecast-row-toggle:hover { color: var(--forecast-ink); background: var(--forecast-tint); }
    .forecast-table-footer .dataTables_info, .forecast-table-footer .dataTables_paginate { margin: 0; padding: 0; }
    @media (max-width: 900px) {
        .forecast-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .forecast-heading, .forecast-table-heading { padding: 14px 16px; }
        .forecast-filters { padding: 14px 16px; }
        .forecast-table-content { padding: 0 12px 10px; }
    }
    @media (max-width: 560px) {
        .forecast-heading h3 { font-size: 19px; }
        .forecast-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px; }
        .forecast-supplier-field { grid-column: 1 / -1; }
        #product_order_quantity { grid-column: 1 / -1; }
        .forecast-actions { width: 100%; }
        .forecast-actions .btn { flex: 1 1 auto; }
        .forecast-action-bar { padding: 10px; }
        .forecast-summary { gap: 5px; }
        .forecast-table-tools .dataTables_filter input { width: 150px; }
    }
    #forecast-print-preview .modal-dialog { max-width: min(1120px, 94vw); }
    #forecast-print-preview .modal-body { max-height: 65vh; overflow: auto; }
    #forecast-print-table { font-size: 12px; }
    #forecast-print-table th { font-weight: 700; background: #f5f8f7; }
    @media print {
        body.forecast-printing > :not(#forecast-print-preview) { display: none !important; }
        body.forecast-printing { overflow: visible !important; }
        #forecast-print-preview { position: static !important; display: block !important; width: 100% !important; overflow: visible !important; }
        #forecast-print-preview .modal-dialog { margin: 0; width: 100%; max-width: none; transform: none !important; }
        #forecast-print-preview .modal-content { border: 0; box-shadow: none; }
        #forecast-print-preview .modal-body, #forecast-print-preview .table-responsive { max-height: none; overflow: visible !important; }
        #forecast-print-preview .modal-footer, #forecast-print-preview .close { display: none !important; }
        #forecast-print-table thead { display: table-header-group; }
        #forecast-print-table tr { break-inside: avoid; }
        @page { size: landscape; margin: 12mm; }
    }
</style>
@endpush

@push('scripts')
<script type="text/javascript">
(function () {
    'use strict';

    $.ajaxSetup({
        headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')}
    });

    var $filters = $('#forecast-filters');
    var $table = $('#product-report-table');
    var $status = $('#ai-order-status');
    var $progress = $('#forecast-progress');
    var $printPreview = $('#forecast-print-preview').appendTo('body');
    var draftRows = {};
    var draftQuantities = {};
    var quantityOverrides = {};
    var excludedProducts = {};
    var reportLoading = true;
    var forecastLoading = false;
    var generating = false;
    var saving = false;
    var reportHasRows = false;
    var forecastDraw = 0;
    var forecastRequest;
    var table;

    $('#supplier_id').selectpicker('refresh');
    $table.tooltip({selector: '.forecast-info', container: 'body', trigger: 'hover focus'});

    function readFilters() {
        return {
            supplier_id: $('#supplier_id').val() || '',
            start_date: $('#start_date').val(),
            end_date: $('#end_date').val()
        };
    }

    var appliedFilters = readFilters();

    function filtersChanged() {
        var current = readFilters();
        return Object.keys(appliedFilters).some(function (key) { return current[key] !== appliedFilters[key]; });
    }

    function setStatus(type, message) {
        $status.removeClass('d-none alert-info alert-success alert-warning alert-danger')
            .addClass('alert-' + type).text(message);
    }

    function clearStatus() {
        $status.addClass('d-none').text('');
    }

    function normalizedQuantity(value) {
        var quantity = Number(value);
        return Number.isFinite(quantity) && quantity > 0 ? Math.round(quantity * 10000) / 10000 : 0;
    }

    function formatQuantity(value) {
        return normalizedQuantity(value).toLocaleString(undefined, {maximumFractionDigits: 4});
    }

    function packSizes(row) {
        return {
            stripsPerBox: Math.max(1, Number(row.package_stripe_qty) || 1),
            piecesPerStrip: Math.max(1, Number(row.package_piece_qty) || 1)
        };
    }

    function convertedQuantitiesFromBox(row, boxQty) {
        var pack = packSizes(row);
        return {
            box_qty: normalizedQuantity(boxQty),
            stripe_qty: normalizedQuantity(boxQty * pack.stripsPerBox),
            order_qty: normalizedQuantity(boxQty * pack.stripsPerBox * pack.piecesPerStrip)
        };
    }

    function convertedQuantitiesFromPieces(row, pieceQty) {
        var pack = packSizes(row);
        var pieces = normalizedQuantity(pieceQty);
        return {
            box_qty: normalizedQuantity(pieces / (pack.stripsPerBox * pack.piecesPerStrip)),
            stripe_qty: normalizedQuantity(pieces / pack.piecesPerStrip),
            order_qty: pieces
        };
    }

    function wholeBoxesForPieces(row, pieceQty) {
        var pack = packSizes(row);
        return Math.ceil(normalizedQuantity(pieceQty) / (pack.stripsPerBox * pack.piecesPerStrip));
    }

    function boxQuantityFromShortage(row) {
        var shortage = Math.max(0, normalizedQuantity(row.sold_qty) - normalizedQuantity(row.in_stock));
        return wholeBoxesForPieces(row, shortage);
    }

    function draftOrdersForSubmission() {
        return Object.keys(draftQuantities).filter(function (id) {
            return !excludedProducts[id] && draftQuantities[id].order_qty > 0;
        }).map(function (id) {
            var row = draftRows[id];
            var quantity = draftQuantities[id];
            return {
                code: row.code || '',
                name: row.name || '',
                product_id: row.id,
                category: row.category || '',
                sold_qty: normalizedQuantity(row.sold_qty),
                in_stock: Number(row.in_stock) || 0,
                box_qty: quantity.box_qty,
                stripe_qty: quantity.stripe_qty,
                order_qty: quantity.order_qty
            };
        });
    }

    function syncActions() {
        var orders = draftOrdersForSubmission();
        var dirty = filtersChanged();
        var busy = reportLoading || generating || saving;
        var usable = !dirty && !busy && reportHasRows;
        $('#draft-line-count').text(orders.length.toLocaleString());
        $('#draft-unit-count').text(formatQuantity(orders.reduce(function (sum, order) { return sum + order.order_qty; }, 0)));
        $('#ai-generate-order').prop('disabled', !usable || forecastLoading);
        $('#generate-ai-forecast').prop('disabled', !usable || forecastLoading);
        $('#forecast_days').prop('disabled', saving || forecastLoading);
        $('#submitOrderTable').prop('disabled', dirty || busy || !orders.length);
        $('#product_order_quantity').prop('disabled', saving || generating);
        $('#forecast-filters :input').not('#product_order_quantity, #forecast_days').prop('disabled', saving);
        $('#filter-status').toggleClass('d-none', !dirty).text(
            dirty && orders.length ? 'Apply filters to change the report. Unsaved quantities will be cleared.' :
            dirty ? 'Apply filters to update the report.' : ''
        );
        $table.find('tbody tr').each(function () {
            var $row = $(this);
            $row.find('.quantity-input').prop('disabled', dirty || busy || $row.hasClass('is-excluded'));
            $row.find('.forecast-row-toggle').prop('disabled', dirty || busy);
        });
    }

    function updateRow($row, row, quantities, editedField) {
        var excluded = Boolean(excludedProducts[row.id]);
        var $toggle = $row.find('.forecast-row-toggle');
        $row.toggleClass('is-excluded', excluded).toggleClass('has-order', !excluded && quantities.order_qty > 0);
        ['box_qty', 'stripe_qty', 'order_qty'].forEach(function (field) {
            if (field !== editedField) $row.find('[data-field="' + field + '"]').val(quantities[field]);
        });
        $toggle.text(excluded ? 'Restore' : 'Exclude')
            .attr('aria-label', (excluded ? 'Restore ' : 'Exclude ') + row.name)
            .attr('aria-pressed', String(excluded));
    }

    function restorePageQuantities(dataTable) {
        dataTable.rows({page: 'current'}).every(function () {
            var row = this.data();
            var quantities = draftQuantities[row.id] || {box_qty: 0, stripe_qty: 0, order_qty: 0};
            updateRow($(this.node()), row, quantities);
        });
    }

    function forecastState($cell, state) {
        var $content = $('<div class="forecast-cell"></div>');
        $content.append($('<div class="forecast-status"></div>').text(state === 'loading' ? 'Analyzing…' : 'Unavailable'));
        $cell.empty().append($content);
    }

    function showForecast($cell, forecast) {
        var source = forecast.source === 'ai' ? 'ai' : 'estimate';
        var confidence = String(forecast.confidence || 'low').toLowerCase();
        var $content = $('<div class="forecast-cell"></div>');
        var $metrics = $('<div class="forecast-metrics"></div>');

        [['Demand', forecast.forecast_qty ?? forecast.forecast_7_days], ['Suggested', forecast.recommended_order_qty]].forEach(function (metric) {
            $metrics.append($('<span class="forecast-metric"></span>')
                .append($('<strong class="forecast-value"></strong>').text(formatQuantity(metric[1])))
                .append($('<span class="forecast-label"></span>').text(metric[0])));
        });

        var $meta = $('<div class="forecast-meta"></div>');
        $meta.append($('<span class="forecast-source-label"></span>').addClass(source).text(source === 'ai' ? 'AI' : 'Estimate'));
        $meta.append($('<span class="forecast-confidence"></span>').text(confidence.charAt(0).toUpperCase() + confidence.slice(1)));
        $meta.append($('<button type="button" class="forecast-info" data-toggle="tooltip" aria-label="Forecast explanation"></button>')
            .attr('title', forecast.reason || 'Forecast explanation unavailable.')
            .append('<i class="fa fa-info-circle" aria-hidden="true"></i>'));
        $cell.empty().append($content.append($metrics, $meta));
    }

    function stopForecasts() {
        forecastDraw++;
        if (forecastRequest) {
            var request = forecastRequest;
            forecastRequest = null;
            request.abort();
        }
        forecastLoading = false;
    }

    function loadForecasts(dataTable, days) {
        stopForecasts();
        var draw = forecastDraw;
        var ids = dataTable.rows({page: 'current'}).data().toArray().map(function (row) { return Number(row.id); });
        var filters = $.extend({}, appliedFilters, {forecast_days: days});
        var offset = 0;
        var counts = {ai: 0, estimate: 0, unavailable: 0};
        forecastLoading = Boolean(ids.length && filters.supplier_id);
        $progress.text(forecastLoading ? 'Preparing 0 / ' + ids.length + ' forecasts' : 'No results to forecast');
        syncActions();

        function requestNextBatch() {
            if (draw !== forecastDraw || !forecastLoading) return;
            if (offset >= ids.length) {
                forecastLoading = false;
                $progress.text(counts.ai + ' AI · ' + counts.estimate + ' estimates' + (counts.unavailable ? ' · ' + counts.unavailable + ' unavailable' : ''));
                syncActions();
                return;
            }
            var batchIds = ids.slice(offset, offset + 20);
            offset += batchIds.length;
            forecastRequest = $.ajax({
                timeout: 35000,
                url: "{{ route('report.OrderqtyAiForecast') }}",
                type: 'POST',
                dataType: 'json',
                data: $.extend({}, filters, {product_ids: batchIds})
            }).done(function (response) {
                if (draw !== forecastDraw) return;
                dataTable.rows({page: 'current'}).every(function () {
                    var id = Number(this.data().id);
                    if (batchIds.indexOf(id) === -1) return;
                    var $cell = $(dataTable.cell(this.index(), 5).node());
                    var forecast = response.forecasts && response.forecasts[id];
                    if (forecast) {
                        counts[forecast.source === 'ai' ? 'ai' : 'estimate']++;
                        showForecast($cell, forecast);
                        if (!quantityOverrides[id]) {
                            var row = this.data();
                            var quantities = convertedQuantitiesFromBox(row, wholeBoxesForPieces(row, forecast.recommended_order_qty));
                            draftRows[id] = row;
                            draftQuantities[id] = quantities;
                            updateRow($(this.node()), row, quantities);
                        }
                    } else {
                        counts.unavailable++;
                        forecastState($cell, 'unavailable');
                    }
                });
                syncActions();
            }).fail(function () {
                if (draw !== forecastDraw) return;
                dataTable.rows({page: 'current'}).every(function () {
                    if (batchIds.indexOf(Number(this.data().id)) !== -1) {
                        counts.unavailable++;
                        forecastState($(dataTable.cell(this.index(), 5).node()), 'unavailable');
                    }
                });
            }).always(function () {
                if (draw !== forecastDraw) return;
                $progress.text('Preparing ' + offset + ' / ' + ids.length + ' forecasts');
                requestNextBatch();
            });
        }
        requestNextBatch();
    }

    function renderQuantity(label, field) {
        return function (data, type) {
            if (type !== 'display') return data || 0;
            return $('<input>', {
                type: 'number', min: 0, step: 'any', value: data || 0,
                class: 'form-control quantity-input', 'data-field': field, 'aria-label': label
            }).prop('outerHTML');
        };
    }

    function exportCell(data, row, column, node) {
        var $cell = $(node);
        if ($cell.hasClass('forecast-td')) {
            var values = $cell.find('.forecast-value').map(function () { return $(this).text(); }).get();
            return values.length === 2
                ? 'Demand: ' + values[0] + '; Suggested: ' + values[1] + '; ' + $cell.find('.forecast-source-label').text()
                : $cell.find('.forecast-status').text();
        }
        var $input = $cell.find('.quantity-input');
        return $input.length ? $input.val() : $cell.text().trim();
    }

    var exportOptions = {
        columns: ':visible:not(.not-exported)',
        rows: function (index, data) { return !excludedProducts[data.id]; },
        format: {body: exportCell}
    };

    function openPrintPreview(dataTable) {
        var report = dataTable.buttons.exportData(exportOptions);
        var $previewTable = $('#forecast-print-table').empty();
        var $header = $('<tr></tr>');
        var $body = $('<tbody></tbody>');
        report.header.forEach(function (label) { $header.append($('<th></th>').text(label)); });
        report.body.forEach(function (values) {
            var $row = $('<tr></tr>');
            values.forEach(function (value) { $row.append($('<td></td>').text(value)); });
            $body.append($row);
        });
        $previewTable.append($('<thead></thead>').append($header), $body);
        var supplierName = $('#supplier_id option').filter(function () { return this.value === appliedFilters.supplier_id; }).text().trim();
        $('#forecast-print-filters').text(supplierName + ' · ' + appliedFilters.start_date + ' to ' + appliedFilters.end_date);
        $printPreview.modal('show');
    }

    $printPreview.on('show.bs.modal', function () { $('body').addClass('forecast-printing'); });
    $printPreview.on('hidden.bs.modal', function () { $('body').removeClass('forecast-printing'); });
    $('#forecast-print-confirm').on('click', function () { window.print(); });

    $table.on('processing.dt', function (event, settings, processing) {
        reportLoading = processing;
        syncActions();
    });

    table = $table.DataTable({
        processing: true,
        autoWidth: false,
        serverSide: true,
        ajax: {
            url: "{{ route('report.OrderqtyRepotData') }}",
            type: 'GET',
            data: function (data) { $.extend(data, appliedFilters); }
        },
        columns: [
            {data: 'code', width: '76px', render: $.fn.dataTable.render.text()},
            {data: 'name', width: '175px', className: 'product-name', render: $.fn.dataTable.render.text()},
            {data: 'category', width: '95px', render: $.fn.dataTable.render.text()},
            {data: 'sold_qty', width: '46px'},
            {data: 'in_stock', width: '46px', className: 'stock-quantity'},
            {data: null, width: '132px', className: 'forecast-td', orderable: false, searchable: false,
                render: function () { return '<div class="forecast-status">Ready to forecast</div>'; }},
            {data: 'box_qty', width: '60px', className: 'quantity-td', orderable: false, searchable: false, render: renderQuantity('Box quantity', 'box_qty')},
            {data: 'stripe_qty', width: '60px', className: 'quantity-td', orderable: false, searchable: false, render: renderQuantity('Strip quantity', 'stripe_qty')},
            {data: 'order_qty', width: '66px', className: 'quantity-td', orderable: false, searchable: false, render: renderQuantity('Piece quantity', 'order_qty')},
            {data: null, width: '64px', orderable: false, searchable: false, className: 'not-exported',
                render: function () { return '<button type="button" class="btn forecast-row-toggle">Exclude</button>'; }}
        ],
        order: [[3, 'desc']],
        pageLength: 500,
        lengthMenu: [[10, 25, 50, 100, 500], [10, 25, 50, 100, 500]],
        language: {
            search: '',
            searchPlaceholder: 'Search name or code',
            processing: 'Loading products…',
            emptyTable: 'No low-stock products found for this supplier.',
            zeroRecords: 'No products match your search.'
        },
        dom: '<"forecast-table-tools"lfB>r<"forecast-table-scroll"t><"forecast-table-footer"ip>',
        buttons: [
            {extend: 'pdf', text: 'PDF', titleAttr: 'Export this page as PDF', exportOptions: exportOptions, orientation: 'landscape'},
            {extend: 'excel', text: 'Excel', titleAttr: 'Export this page as Excel', exportOptions: exportOptions},
            {extend: 'csv', text: 'CSV', titleAttr: 'Export this page as CSV', exportOptions: exportOptions},
            {text: 'Print preview', titleAttr: 'Preview this page for printing', action: function (event, dataTable) { openPrintPreview(dataTable); }},
            {extend: 'colvis', text: 'Columns', columns: ':not(.not-exported)'}
        ],
        drawCallback: function () {
            var dataTable = this.api();
            reportHasRows = dataTable.page.info().recordsDisplay > 0;
            stopForecasts();
            $('#forecast-heading-label').text('Forecast');
            restorePageQuantities(dataTable);
            $progress.text(reportHasRows ? 'Generate a forecast to analyze the visible products.' : 'No results to forecast.');
            syncActions();
        }
    });

    $filters.on('change input', 'input, select', syncActions);
    $filters.on('submit', function (event) {
        event.preventDefault();
        var pending = readFilters();
        var days = (new Date(pending.end_date) - new Date(pending.start_date)) / 86400000;
        if (!pending.supplier_id || !pending.start_date || !pending.end_date || days < 0 || days > 365) {
            setStatus('warning', 'Choose a supplier and a valid date range of up to 365 days.');
            return;
        }
        if (filtersChanged()) {
            draftRows = {};
            draftQuantities = {};
            quantityOverrides = {};
            excludedProducts = {};
            appliedFilters = pending;
            table.search('');
        }
        stopForecasts();
        clearStatus();
        table.ajax.reload();
    });

    $('#generate-ai-forecast').on('click', function () {
        if (filtersChanged() || reportLoading || forecastLoading || saving || generating || !reportHasRows) return;
        var explicitDays = $('#forecast_days').val();
        var days = explicitDays === '' ?
            (Date.parse(appliedFilters.end_date) - Date.parse(appliedFilters.start_date)) / 86400000 + 1 :
            Number(explicitDays);
        if (!Number.isInteger(days) || days < 1 || days > 366) {
            setStatus('warning', 'Choose a forecast duration between 1 and 366 days.');
            return;
        }
        clearStatus();
        $('#forecast-heading-label').text(days + '-day forecast');
        table.rows({page: 'current'}).every(function () {
            forecastState($(table.cell(this.index(), 5).node()), 'loading');
        });
        loadForecasts(table, days);
    });

    function setGenerating(loading) {
        generating = loading;
        var $button = $('#ai-generate-order');
        $button.find('i').attr('class', loading ? 'fa fa-spinner fa-spin' : 'fa fa-magic');
        $button.find('span').text(loading ? 'Generating…' : 'Generate from sales');
        syncActions();
    }

    $('#ai-generate-order').on('click', function () {
        if (filtersChanged() || generating || saving || forecastLoading) return;
        var supplierName = $('#supplier_id option:selected').text().trim();
        setGenerating(true);
        setStatus('info', 'Calculating quantities for ' + supplierName + ' using sales, stock and pack sizes.');
        var request = $.extend(true, {}, table.ajax.params(), appliedFilters, {
            start: 0,
            length: 100000,
            search: {value: '', regex: false}
        });
        $.ajax({
            url: "{{ route('report.OrderqtyRepotData') }}",
            type: 'GET',
            dataType: 'json',
            data: request
        }).done(function (response) {
            var rows = response.data || [];
            if (!rows.length) {
                setStatus('warning', 'No eligible products were found for this supplier.');
                return;
            }
            draftRows = {};
            draftQuantities = {};
            quantityOverrides = {};
            excludedProducts = {};
            rows.forEach(function (row) {
                var quantities = convertedQuantitiesFromBox(row, boxQuantityFromShortage(row));
                quantityOverrides[row.id] = true;
                if (quantities.order_qty > 0) {
                    draftRows[row.id] = row;
                    draftQuantities[row.id] = quantities;
                }
            });
            restorePageQuantities(table);
            var count = draftOrdersForSubmission().length;
            setStatus('success', count
                ? count + (count === 1 ? ' product needs' : ' products need') + ' replenishment. Quantities are rounded up to whole boxes for review.'
                : 'No positive shortages for the selected date range.');
        }).fail(function () {
            setStatus('danger', 'Order quantities could not be generated. Please try again.');
        }).always(function () {
            setGenerating(false);
        });
    });

    $table.on('input', '.quantity-input', function () {
        var $row = $(this).closest('tr');
        var row = table.row($row).data();
        if (!row || excludedProducts[row.id]) return;
        var field = $(this).attr('data-field');
        var value = normalizedQuantity($(this).val());
        var pack = packSizes(row);
        var quantities;
        if (field === 'box_qty') {
            quantities = convertedQuantitiesFromBox(row, value);
        } else if (field === 'stripe_qty') {
            quantities = {box_qty: normalizedQuantity(value / pack.stripsPerBox), stripe_qty: value, order_qty: normalizedQuantity(value * pack.piecesPerStrip)};
        } else {
            quantities = convertedQuantitiesFromPieces(row, value);
        }
        quantityOverrides[row.id] = true;
        draftRows[row.id] = row;
        draftQuantities[row.id] = quantities;
        updateRow($row, row, quantities, field);
        syncActions();
    });

    $table.on('change', '.quantity-input', function () {
        $(this).val(normalizedQuantity($(this).val()));
    });

    $table.on('click', '.forecast-row-toggle', function () {
        var $row = $(this).closest('tr');
        var row = table.row($row).data();
        if (!row) return;
        excludedProducts[row.id] = !excludedProducts[row.id];
        updateRow($row, row, draftQuantities[row.id] || {box_qty: 0, stripe_qty: 0, order_qty: 0});
        syncActions();
    });

    $('#submitOrderTable').on('click', function () {
        if (filtersChanged() || saving || generating || reportLoading) return;
        var orders = draftOrdersForSubmission();
        if (!orders.length) return;
        if (forecastLoading) {
            stopForecasts();
            $table.find('.forecast-status').filter(function () { return $(this).text() === 'Analyzing…'; }).text('Forecast paused');
            $progress.text('Saving the quantities entered so far.');
        }
        var $button = $(this);
        saving = true;
        $button.find('i').attr('class', 'fa fa-spinner fa-spin');
        $button.find('span').text('Saving draft…');
        syncActions();
        $.ajax({
            url: "{{ route('report.OrderqtyRepotDataEntry') }}",
            type: 'POST',
            dataType: 'json',
            contentType: 'application/json; charset=UTF-8',
            data: JSON.stringify({
                orders: orders,
                supplierId: appliedFilters.supplier_id,
                startDate: appliedFilters.start_date,
                endDate: appliedFilters.end_date
            })
        }).done(function (response) {
            setStatus('success', response.message || 'Draft order saved.');
            window.location.href = response.draft_report_url || "{{ route('report.OrderQtyLists') }}";
        }).fail(function (xhr) {
            setStatus('danger', (xhr.responseJSON || {}).message || 'The draft could not be saved. Review the quantities and try again.');
        }).always(function () {
            saving = false;
            $button.find('i').attr('class', 'fa fa-save');
            $button.find('span').text('Save draft order');
            syncActions();
        });
    });
})();
</script>
@endpush
