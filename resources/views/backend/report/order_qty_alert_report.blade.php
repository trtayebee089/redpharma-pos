@extends('backend.layout.main') @section('content')
<section class="forms">
    <div class="container-fluid">
        <div class="card product-report-filter order-report-filter-card">
            <div class="card-header report-filter-header">
                <div class="report-filter-heading">
                    <h3>Order Report</h3>
                    <p>Generate a forecast when needed. Review quantities and save a draft whenever it is ready.</p>
                </div>
                <div class="report-filter-actions report-forecast-actions">
                    <div class="report-forecast-days">
                        <label for="forecast-days">Forecast days</label>
                        <input id="forecast-days" class="form-control" type="number" min="1" max="366" step="1" inputmode="numeric" aria-describedby="forecast-days-hint">
                        <small id="forecast-days-hint">Blank uses the date range.</small>
                    </div>
                    <button class="btn btn-outline-primary" id="generate-forecast" type="button">Generate Forecast</button>
                    <button class="btn btn-primary" id="submitOrderTable" type="button">Save Draft Order</button>
                </div>
            </div>
            <div class="card-body report-filter-body">
                <div class="report-filter-grid">
                    <div class="report-filter-field">
                        <label for="report_date_range">Date Range</label>
                        <input id="report_date_range" type="text" class="daterangepicker-field form-control" value="{{$start_date}} To {{$end_date}}" required />
                        <input type="hidden" id="start_date" name="start_date" value="{{$start_date}}" />
                        <input type="hidden" id="end_date" name="end_date" value="{{$end_date}}" />
                    </div>
                    <div class="report-filter-field">
                        <label for="supplier_id">Supplier</label>
                        <select id="supplier_id" name="supplier_id" class="selectpicker form-control" data-live-search="true" data-live-search-style="begins">
                            @foreach($lims_supplier_list as $supplier)
                            <option value="{{$supplier->id}}">{{$supplier->title}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="report-filter-actions">
                        <button class="btn btn-primary" id="product_order_quantity" type="submit">{{__('file.submit')}}</button>
                        <button class="btn btn-outline-info" id="ai-generate-order" type="button" title="Calculate box quantities for the selected supplier">
                            <i class="fa fa-magic" aria-hidden="true"></i>
                            <span>Generate from sales</span>
                        </button>
                        <a href="{{ route('report.OrderQtyLists') }}" class="btn btn-outline-secondary">View Draft Orders</a>
                    </div>
                </div>
                <div id="forecast-progress" role="status"></div>
                <div id="ai-order-status" class="alert d-none" role="status" aria-live="polite"></div>
            </div>
        </div>
    </div>
    <div class="table-responsive order-report-table-container">
        <table id="product-report-table" class="table table-hover" style="width: 100%">
            <thead>
                <tr>
                    <th>{{ __('Code') }}</th>
                    <th>{{ __('file.Product') }}</th>
                    <th >{{ __('file.category') }}</th>
                    <th class="text-center">{{ __('file.Sold') }} {{ __('file.qty') }}</th>
                    <th class="text-center">{{ __('file.In Stock') }}</th>
                    <th class="forecast-td">AI Forecast<span id="forecast-period"></span></th>
                    <th class="text-center quantity-td">{{ "Box Qty" }}</th>
                    <th class="text-center quantity-td">{{ "Stripe Qty" }}</th>
                    <th class="text-center quantity-td">{{ "Order Qty" }}</th>
                    <th></th>
                </tr>
            </thead>



            {{-- <tfoot class="tfoot active">
                <th></th>
                <th>{{__('file.Total')}}</th>
                <th></th>
                <th></th>
                <th></th>
            </tfoot> --}}
        </table>

    </div>
</section>



@endsection

@push('css')
<style>
    .order-report-filter-card {
        border: 1px solid #e4e6fc;
        border-radius: 6px;
        box-shadow: none;
        margin-bottom: 1rem;
    }
    .order-report-filter-card .report-filter-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 12px 20px;
        border-bottom: 1px solid #e4e6fc;
    }
    .report-filter-heading h3 {
        margin: 0 0 3px;
        font-size: 18px;
        line-height: 1.3;
        font-weight: 600;
    }
    .report-filter-heading p {
        margin: 0;
        color: #6c757d;
        font-size: 12px;
        line-height: 1.4;
    }
    .order-report-filter-card .report-filter-body { padding: 15px 20px 18px; }
    .report-filter-grid {
        display: grid;
        grid-template-columns: minmax(220px, 280px) minmax(260px, 380px) minmax(0, 1fr);
        align-items: end;
        gap: 18px;
    }
    .report-filter-field label {
        display: block;
        margin: 0 0 6px;
        font-size: 12px;
        font-weight: 600;
    }
    .report-filter-field .form-control,
    .report-filter-field .bootstrap-select > .dropdown-toggle {
        height: 38px;
        border-radius: 5px;
    }
    .report-filter-field .form-control { padding: 7px 12px; }
    .report-filter-field .bootstrap-select { width: 100% !important; }
    .report-filter-field .bootstrap-select > .dropdown-toggle { padding: 7px 12px; }
    .report-filter-actions { display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 8px; }
    .report-filter-actions .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 38px;
        white-space: nowrap;
    }
    .report-forecast-actions { align-items: flex-start; }
    .report-forecast-days {
        display: grid;
        grid-template-columns: auto 5rem;
        align-items: center;
        gap: 2px 8px;
    }
    .report-forecast-days label { margin: 0; font-size: 12px; font-weight: 600; }
    .report-forecast-days input { height: 38px; }
    .report-forecast-days small { grid-column: 1 / -1; font-size: 11px; }
    #ai-generate-order i { margin-right: 6px; }
    #ai-order-status {
        margin: 12px 0 0;
        padding: 8px 12px;
        border-radius: 5px;
        font-size: 12px;
        line-height: 1.4;
    }
    .dark-mode .order-report-filter-card,
    .dark-mode .order-report-filter-card .report-filter-header { border-color: #3b4255; }
    .dark-mode .report-filter-heading p { color: #a8b2c1; }
    #forecast-progress:not(:empty) { margin-top: 12px; font-size: 12px; }
    .order-report-table-container {
        height: auto;
        max-height: none;
        overflow-x: auto;
    }
    #product-report-table { min-width: 1320px; table-layout: fixed; }
    #product-report-table th:nth-child(1) { width: 110px; }
    #product-report-table th:nth-child(3) { width: 160px; }
    #product-report-table th:nth-child(4),
    #product-report-table th:nth-child(5) { width: 60px; }
    #product-report-table th:nth-child(10) { width: 50px; }
    #product-report-table th.quantity-td,
    #product-report-table td.quantity-td {
        box-sizing: border-box;
        width: 108px !important;
        min-width: 108px;
        max-width: 108px;
        padding-right: 7px;
        padding-left: 7px;
        text-align: center;
    }
    #product-report-table td.quantity-td .form-control {
        width: 100%;
        max-width: 94px;
        margin: 0 auto;
        padding-right: 5px;
        padding-left: 8px;
    }
    #product-report-table th.forecast-td,
    #product-report-table td.forecast-td {
        box-sizing: border-box;
        width: 160px !important;
        min-width: 160px;
        max-width: 160px;
        padding-right: 8px;
        padding-left: 8px;
        text-align: center;
        vertical-align: middle;
    }
    #product-report-table td.forecast-td {
        padding-top: .25rem;
        padding-bottom: .25rem;
    }
    .forecast-cell {
        display: inline-block;
        min-width: 122px;
        line-height: 1.1;
        white-space: normal;
        text-align: left;
    }
    .forecast-cell .forecast-metrics {
        display: flex;
        align-items: flex-start;
    }
    .forecast-cell .forecast-metric {
        display: flex;
        flex-direction: column;
        min-width: 51px;
    }
    .forecast-cell .forecast-metric + .forecast-metric {
        margin-left: 12px;
    }
    .forecast-cell .forecast-value {
        font-size: 14px;
        line-height: 16px;
        font-weight: 700;
        color: inherit;
        overflow-wrap: anywhere;
    }
    .forecast-cell .forecast-label {
        margin-top: 1px;
        font-size: 10px;
        line-height: 11px;
        color: #6c757d;
    }
    .forecast-cell .forecast-meta {
        display: flex;
        align-items: center;
        min-height: 15px;
        margin-top: 2px;
    }
    .forecast-cell .forecast-confidence {
        padding: 2px 5px;
        font-size: 10px;
        line-height: 11px;
        font-weight: 600;
    }
    .forecast-cell .forecast-info {
        border: 0;
        background: transparent;
        color: #6c757d;
        cursor: pointer;
        font-size: 12px;
        line-height: 14px;
        padding: 0 3px;
        margin-left: 5px;
    }
    .forecast-cell .forecast-info:hover,
    .forecast-cell .forecast-info:focus {
        color: #007bff;
        outline: none;
    }
    .forecast-cell .forecast-status {
        color: #6c757d;
        font-size: 10px;
        line-height: 13px;
    }
    @media (max-width: 991px) {
        .report-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .report-filter-actions { grid-column: 1 / -1; }
    }
    @media (max-width: 767px) {
        .order-report-filter-card .report-filter-header { align-items: flex-start; flex-wrap: wrap; }
        .order-report-filter-card .report-filter-body { padding: 14px 16px 16px; }
        .report-filter-grid { grid-template-columns: minmax(0, 1fr); gap: 12px; }
        .report-filter-actions { grid-column: auto; justify-content: flex-start; }
        #product-report-table th.forecast-td,
        #product-report-table td.forecast-td { min-width: 160px; width: 160px !important; }
        .forecast-cell { min-width: 114px; }
        .forecast-cell .forecast-metric + .forecast-metric { margin-left: 8px; }
    }
</style>
@endpush

@push('scripts')
<script type="text/javascript">
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });


    $('#btn-export').on('click', function(){
        const startDate = $(".product-report-filter input[name=start_date]").val();
        const endDate = $(".product-report-filter input[name=end_date]").val();

        const url = $(this).attr('data-href');

        // Build URL with query parameters
        const fullUrl = `${url}?starting_date=${encodeURIComponent(startDate)}&ending_date=${encodeURIComponent(endDate)}`;

        // Trigger download
        window.location.href = fullUrl;
    });

    var supplier_id = <?php echo json_encode($supplier_id)?>;
    $('.product-report-filter select[name="supplier_id"]').val(supplier_id);
    $('.selectpicker').selectpicker('refresh');

    // $(".daterangepicker-field").daterangepicker({
    //   callback: function(startDate, endDate, period){
    //     var start_date = startDate.format('YYYY-MM-DD');
    //     var end_date = endDate.format('YYYY-MM-DD');
    //     var title = start_date + ' To ' + end_date;
    //     $(this).val(title);
    //     $(".product-report-filter input[name=start_date]").val(start_date);
    //     $(".product-report-filter input[name=end_date]").val(end_date);

    //     console.log($(".product-report-filter input[name=start_date]").val(), end_date)
    //   }
    // });
    //  $('.daterangepicker-field').daterangepicker({
    //     autoUpdateInput: true,
    //     locale: {
    //         format: 'YYYY-MM-DD',
    //         cancelLabel: 'Clear'
    //     }
    // }, function(start, end) {
    //     $('#start_date').val(start.format('YYYY-MM-DD'));
    //     $('#end_date').val(end.format('YYYY-MM-DD'));
    //     $('.daterangepicker-field').val(start.format('YYYY-MM-DD') + ' To ' + end.format('YYYY-MM-DD'));
    // });
    $('.daterangepicker-field').daterangepicker({
        ranges: {
            'Today': [moment(), moment()],
            'This Week': [moment().startOf('week'), moment().endOf('week')],
            'This Month': [moment().startOf('month'), moment().endOf('month')],
        },
        locale: {
            format: 'YYYY-MM-DD',
            cancelLabel: 'Clear'
        }
    }, function (start, end) {
        $('#start_date').val(start.format('YYYY-MM-DD'));
        $('#end_date').val(end.format('YYYY-MM-DD'));
        $('.daterangepicker-field').val(start.format('YYYY-MM-DD') + ' To ' + end.format('YYYY-MM-DD'));
    });

    var reportFilters = readReportFilters();
    showForecastPeriod();
    var reportReady = false;
    var forecastRun = 0;
    var forecastRequest;
    var aiOrderRun = 0;
    var forecastsByProduct = new Map();
    var pendingForecastIds = new Set();
    var draftOrders = new Map();
    var excludedProducts = new Set();

    function readReportFilters() {
        return {
            supplier_id: $('#supplier_id').val(),
            start_date: $('#start_date').val(),
            end_date: $('#end_date').val()
        };
    }

    $('#product-report-table').tooltip({selector: '.forecast-info', container: 'body', trigger: 'hover focus'});

    function selectedRangeDays() {
        return (Date.parse(reportFilters.end_date) - Date.parse(reportFilters.start_date)) / 86400000 + 1;
    }

    function requestedForecastDays() {
        var input = document.getElementById('forecast-days');
        if (!input.validity.valid) return NaN;
        return input.value === '' ? selectedRangeDays() : input.valueAsNumber;
    }

    function showForecastPeriod() {
        var defaultDays = selectedRangeDays();
        $('#forecast-days').attr('placeholder', Number.isInteger(defaultDays) && defaultDays > 0 ? defaultDays : '');
        var days = requestedForecastDays();
        $('#forecast-period').text(Number.isInteger(days) && days > 0 && days <= 366
            ? ' (' + days + (days === 1 ? ' day)' : ' days)')
            : '');
    }

    function setAiOrderStatus(type, message) {
        $('#ai-order-status')
            .removeClass('d-none alert-info alert-success alert-warning alert-danger')
            .addClass('alert-' + type)
            .text(message);
    }

    function setAiGenerateLoading(loading, progress) {
        var $button = $('#ai-generate-order');
        $button.prop('disabled', loading);
        if (loading) {
            $button.find('i').attr('class', 'fa fa-spinner fa-spin');
            $button.find('span').text(progress || 'Generating…');
        } else {
            $button.find('i').attr('class', 'fa fa-magic');
            $button.find('span').text('Generate from sales');
        }
    }

    function normalizedQuantity(value) {
        var quantity = Number(value);
        if (!Number.isFinite(quantity) || quantity <= 0) return 0;
        return Math.round(quantity * 10000) / 10000;
    }

    function convertedQuantitiesFromBox(row, boxQty) {
        var piecesPerStripe = Math.max(1, parseFloat(row.package_piece_qty) || 1);
        var stripesPerBox = Math.max(1, parseFloat(row.package_stripe_qty) || 1);
        var stripeQty = normalizedQuantity(boxQty * stripesPerBox);

        return {
            box_qty: normalizedQuantity(boxQty),
            stripe_qty: stripeQty,
            order_qty: normalizedQuantity(stripeQty * piecesPerStripe)
        };
    }

    function boxQuantityFromShortage(row) {
        var soldQty = Math.max(0, parseFloat(row.sold_qty) || 0);
        var currentStock = Math.max(0, parseFloat(row.in_stock) || 0);
        var piecesPerStripe = Math.max(1, parseFloat(row.package_piece_qty) || 1);
        var stripesPerBox = Math.max(1, parseFloat(row.package_stripe_qty) || 1);
        var piecesPerBox = piecesPerStripe * stripesPerBox;
        var shortage = Math.max(0, soldQty - currentStock);
        return shortage > 0 ? Math.ceil(shortage / piecesPerBox) : 0;
    }

    function showDraftQuantities(dataTable, rowIndex, quantities) {
        $(dataTable.cell(rowIndex, 6).node()).find('.box-qty-input').val(quantities.box_qty);
        $(dataTable.cell(rowIndex, 7).node()).find('.stripe-qty-input').val(quantities.stripe_qty);
        $(dataTable.cell(rowIndex, 8).node()).find('.order-qty-input').val(quantities.order_qty);
    }

    function setDraftOrder(row, quantities) {
        if (quantities.order_qty <= 0) {
            draftOrders.delete(row.id);
            return;
        }

        draftOrders.set(row.id, {
            code: row.code || '',
            name: row.name || '',
            product_id: row.id,
            category: row.category || '',
            sold_qty: normalizedQuantity(row.sold_qty),
            in_stock: Number(row.in_stock) || 0,
            ...quantities
        });
    }

    function applyDraftQuantities(dataTable) {
        dataTable.rows({ page: 'current' }).every(function () {
            var productId = this.data().id;
            $(this.node()).toggleClass('d-none', excludedProducts.has(productId));
            var quantities = draftOrders.get(productId);
            if (quantities) showDraftQuantities(dataTable, this.index(), quantities);
        });
    }

    function forecastState($cell, state) {
        var label = state === 'loading' ? 'Analyzing' : 'Unavailable';
        var $content = $('<div class="forecast-cell"></div>').addClass('forecast-' + state);
        var $metrics = $('<div class="forecast-metrics"></div>');
        $metrics.append($('<span class="forecast-metric"></span>')
            .append($('<strong class="forecast-value"></strong>').text(state === 'loading' ? '…' : '—'))
            .append('<span class="forecast-label">Forecast</span>'));
        $metrics.append($('<span class="forecast-metric"></span>')
            .append($('<strong class="forecast-value"></strong>').text(state === 'loading' ? '…' : '—'))
            .append('<span class="forecast-label">Order</span>'));
        $content.append($metrics).append($('<div class="forecast-meta forecast-status"></div>').text(label));
        $cell.empty().append($content);
    }

    function showForecast($cell, forecast) {
        var confidence = String(forecast.confidence || 'low').toLowerCase();
        var badgeClass = confidence === 'high' ? 'badge-success' : (confidence === 'medium' ? 'badge-warning' : 'badge-secondary');
        var $content = $('<div class="forecast-cell"></div>');
        var $metrics = $('<div class="forecast-metrics"></div>');
        $metrics.append($('<span class="forecast-metric"></span>')
            .append($('<strong class="forecast-value"></strong>').text(forecast.forecast_qty))
            .append('<span class="forecast-label">Forecast</span>'));
        $metrics.append($('<span class="forecast-metric"></span>')
            .append($('<strong class="forecast-value"></strong>').text(forecast.recommended_order_qty))
            .append('<span class="forecast-label">Order</span>'));
        var $meta = $('<div class="forecast-meta"></div>');
        $meta.append($('<span class="badge forecast-confidence"></span>').addClass(badgeClass)
            .text(confidence.charAt(0).toUpperCase() + confidence.slice(1)));
        $meta.append($('<button type="button" class="forecast-info" data-toggle="tooltip" aria-label="Forecast explanation"></button>')
            .attr('title', forecast.reason || 'Forecast explanation unavailable.')
            .append('<i class="fa fa-info-circle" aria-hidden="true"></i>'));
        $cell.empty().append($content.append($metrics, $meta));
    }

    function forecastExportText(node, data) {
        var $cell = $(node);
        if (!$cell.hasClass('forecast-td')) return data;
        var values = $cell.find('.forecast-value').map(function () { return $(this).text(); }).get();
        if (values.length !== 2 || values[0] === '…' || values[0] === '—') return $cell.find('.forecast-status').text();
        return 'Forecast: ' + values[0] + '; Order: ' + values[1] + '; Confidence: ' + $cell.find('.forecast-confidence').text();
    }

    function updateForecastCells(dataTable, productIds) {
        dataTable.rows({ page: 'current' }).every(function () {
            var productId = this.data().id;
            if (productIds && !productIds.has(productId)) return;

            var $cell = $(dataTable.cell(this.index(), 5).node());
            if (pendingForecastIds.has(productId)) {
                forecastState($cell, 'loading');
            } else if (forecastsByProduct.has(productId)) {
                var forecast = forecastsByProduct.get(productId);
                if (forecast) {
                    showForecast($cell, forecast);
                } else {
                    forecastState($cell, 'unavailable');
                }
            } else if (productIds) {
                $cell.empty().append($('<span class="forecast-status"></span>').text('Not generated'));
            }
        });
    }

    function clearForecasts(dataTable) {
        var previousIds = new Set([...forecastsByProduct.keys(), ...pendingForecastIds]);
        forecastRun++;
        if (forecastRequest) forecastRequest.abort();
        forecastRequest = null;
        forecastsByProduct.clear();
        pendingForecastIds.clear();
        if (previousIds.size) updateForecastCells(dataTable, previousIds);
        $('#generate-forecast').prop('disabled', !reportReady);
        $('#forecast-progress').empty();
    }

    function loadForecasts(dataTable) {
        var days = requestedForecastDays();
        if (!Number.isInteger(days) || days < 1 || days > 366) {
            $('#forecast-progress').text('Enter a whole number between 1 and 366 for forecast days.');
            return;
        }

        var ids = dataTable.rows({ page: 'current' }).data().toArray()
            .map(function (row) { return row.id; })
            .filter(function (id) { return !excludedProducts.has(id); });
        if (!ids.length) {
            $('#forecast-progress').text('No products to forecast for this selection.');
            return;
        }

        var run = ++forecastRun;
        var filters = reportFilters;
        var offset = 0;
        $('#generate-forecast').prop('disabled', true);
        pendingForecastIds = new Set(ids);
        updateForecastCells(dataTable, pendingForecastIds);
        $('#forecast-progress').text('Processing forecasts: 0 of ' + ids.length + '.');

        function requestNextBatch() {
            var batchIds = ids.slice(offset, offset + 20);
            forecastRequest = $.ajax({
                url: "{{ route('report.OrderqtyAiForecast') }}",
                type: 'POST',
                data: {
                    product_ids: batchIds,
                    supplier_id: filters.supplier_id,
                    start_date: filters.start_date,
                    end_date: filters.end_date,
                    forecast_days: days,
                    refresh: 1
                }
            }).done(function (response) {
                if (run !== forecastRun) return;
                batchIds.forEach(function (id) {
                    var forecast = response.forecasts && response.forecasts[id];
                    var matchesPeriod = forecast && forecast.forecast_days === days && Number.isInteger(forecast.forecast_qty);
                    forecastsByProduct.set(id, matchesPeriod ? forecast : null);
                });
            }).fail(function () {
                if (run !== forecastRun) return;
                batchIds.forEach(function (id) { forecastsByProduct.set(id, null); });
            }).always(function () {
                if (run !== forecastRun) return;
                batchIds.forEach(function (id) { pendingForecastIds.delete(id); });
                updateForecastCells(dataTable, new Set(batchIds));
                offset += batchIds.length;
                $('#forecast-progress').text('Forecasts processed: ' + offset + ' of ' + ids.length + '.');
                if (offset < ids.length) {
                    requestNextBatch();
                } else {
                    forecastRequest = null;
                    $('#generate-forecast').prop('disabled', !reportReady);
                }
            });
        }

        requestNextBatch();
    }

    var table = $('#product-report-table').DataTable({
        processing: true,
        autoWidth: false,
        serverSide: true,
         ajax: {
            url: "{{ route('report.OrderqtyRepotData') }}",
            type: "GET",
            data: function (d) {
                $.extend(d, reportFilters);
            }
        },

      columns: [
            {"data": "code"},
            {"data": "name"},
            {"data": "category"},
            {"data": "sold_qty"},
            {"data": "in_stock"},
            {
                data: null,
                className: 'forecast-td',
                orderable: false,
                searchable: false,
                render: function () { return '<span class="forecast-status">Not generated</span>'; }
            },
            {
                data: 'box_qty',
                className: 'quantity-td',
                render: function (data, type, row, meta) {
                    return `
                        <input type="number" class="form-control box-qty-input" data-row="${meta.row}" value="${data || 0}" step="any">
                    `;
                }
            },
            {
                data: 'stripe_qty',
                className: 'quantity-td',
                render: function (data, type, row, meta) {
                    return `
                        <input type="number" class="form-control stripe-qty-input" data-row="${meta.row}" value="${data || 0}" step="any">
                    `;
                }
            },
            {
                data: 'order_qty',
                className: 'quantity-td',
                render: function (data, type, row, meta) {
                    return `
                        <input type="hidden" class="form-control order-id-input" data-row="${meta.row}" value="${row.id}">
                        <input type="number" class="form-control order-qty-input" data-row="${meta.row}" value="${data || 0}" step="any">
                    `;
                }
            },
            {
                data: null,
                orderable: false,
                searchable: false,
                render: function () {
                    return `<button class="btn btn-sm btn-danger delete-row-tabel"><i class="fa fa-trash"></i></button>`;
                }
            }
        ],


        order:[['1', 'desc']],
        columnDefs: [
            {
                targets: [5, 9],
                orderable: false,
                searchable: false
            },
            { targets: 0, width: '110px' },
            { targets: 2, width: '160px' },
            { targets: [3, 4], width: '60px' },
            { targets: 5, width: '160px' },
            { targets: [6, 7, 8], width: '108px' },
            { targets: 9, width: '50px' }
        ],
        pageLength: 500,
        lengthMenu: [[50, 100, 500], [50, 100, 500]],
        dom: '<"row"lfB>rtip',
        buttons: [
            {
                extend: 'pdf',
                text: '<i title="export to pdf" class="fa fa-file-pdf-o"></i>',
                exportOptions: {
                    columns: ':visible:Not(.not-exported)',
                    rows: ':visible',
                    format: {
                        body: function (data, row, column, node) {
                            if ($(node).hasClass('forecast-td')) return forecastExportText(node, data);
                            if ($(node).find('input').length > 0) {
                                return $(node).find('input').val(); // input value return
                            }
                            return data;
                        }
                    }
                },
            },
            {
                extend: 'excel',
                text: '<i title="export to excel" class="dripicons-document-new"></i>',
                exportOptions: {
                    columns: ':visible:not(.not-exported)',
                    // rows: ':visible',
                    rows: function (idx, data, node) {
                        return !$(node).hasClass('d-none');
                    },
                    // columns: [0, 1, 2],
                    format: {
                        body: function (data, row, column, node) {
                            if ($(node).hasClass('forecast-td')) return forecastExportText(node, data);
                            if ($(node).find('input').length > 0) {
                                return $(node).find('input').val(); // input value return
                            }

                            return data;
                        }
                    }
                },
            },
            {
                extend: 'csv',
                text: '<i title="export to csv" class="fa fa-file-text-o"></i>',
                exportOptions: {
                    columns: ':visible:not(.not-exported)',
                    rows: ':visible',

                    format: {
                        body: function(data, row, column, node) {
                            if ($(node).hasClass('forecast-td')) return forecastExportText(node, data);
                            if (column === 0) {
                                data = String(data);
                                data = data.split("<br/>").join("\n");
                            }
                            if (column === 2) {
                                data = String(data);
                                data = data.split("<br/>").join("\n");
                            }
                            return data ?? "";
                        }
                    }
                },
            },
            {
                extend: 'print',
                text: '<i title="print" class="fa fa-print"></i>',
                exportOptions: {
                    columns: ':visible:not(.not-exported)',
                    rows: ':visible',
                    format: {
                        body: function (data, row, column, node) {
                            if ($(node).hasClass('forecast-td')) return forecastExportText(node, data);
                            if ($(node).find('input').length > 0) {
                                return $(node).find('input').val(); // input value return
                            }
                            return data;
                        }
                    }
                },
            },
            {
                extend: 'colvis',
                text: '<i title="column visibility" class="fa fa-eye"></i>',
                columns: ':gt(0)'
            },
        ],
        drawCallback: function () {
            var dataTable = this.api();
            reportReady = true;
            applyDraftQuantities(dataTable);
            updateForecastCells(dataTable);
            $('#generate-forecast').prop('disabled', pendingForecastIds.size > 0);
        },
    } );

    $('#forecast-days').on('input', function () {
        showForecastPeriod();
        clearForecasts(table);
    });

    $('#generate-forecast').on('click', function () {
        if (reportReady && !pendingForecastIds.size) loadForecasts(table);
    });

    $('#ai-generate-order').on('click', function () {
        if ($(this).prop('disabled') || !reportReady) return;
        var browserRun = ++aiOrderRun;
        var selectedSupplierId = reportFilters.supplier_id;
        var selectedSupplierName = $('#supplier_id option').filter(function () {
            return this.value === selectedSupplierId;
        }).text().trim();
        if (!selectedSupplierId) {
            setAiOrderStatus('warning', 'Select a supplier before generating order quantities.');
            return;
        }

        setAiGenerateLoading(true, 'Loading products…');
        setAiOrderStatus('info', 'Calculating box quantities for ' + selectedSupplierName + ' from sold quantity, current stock and pack size.');
        var request = $.extend(true, {}, table.ajax.params());
        request.start = 0;
        request.length = 100000;
        request.search = {value: '', regex: false};
        request.supplier_id = selectedSupplierId;
        request.start_date = reportFilters.start_date;
        request.end_date = reportFilters.end_date;

        $.ajax({
            url: "{{ route('report.OrderqtyRepotData') }}",
            type: 'GET',
            data: request
        }).done(function (response) {
            if (browserRun !== aiOrderRun) return;
            var rows = response.data || [];
            if (!rows.length) {
                setAiGenerateLoading(false);
                setAiOrderStatus('warning', 'No medicines are available for the selected supplier and date range.');
                return;
            }

            var generatedOrders = new Map();
            var processed = 0;
            var orderLines = 0;

            function calculateNextChunk() {
                if (browserRun !== aiOrderRun) return;
                var end = Math.min(processed + 50, rows.length);
                for (; processed < end; processed++) {
                    var row = rows[processed];
                    var boxQty = boxQuantityFromShortage(row);
                    var quantities = convertedQuantitiesFromBox(row, boxQty);
                    generatedOrders.set(row, quantities);
                    if (quantities.box_qty > 0) orderLines++;
                }
                setAiGenerateLoading(true, 'Calculating ' + processed + '/' + rows.length + '…');
                setAiOrderStatus('info', 'Calculating box quantities for ' + selectedSupplierName + ': ' + processed + ' of ' + rows.length + ' medicines processed.');
                if (processed < rows.length) {
                    window.setTimeout(calculateNextChunk, 0);
                    return;
                }

                draftOrders.clear();
                excludedProducts.clear();
                generatedOrders.forEach(function (quantities, row) { setDraftOrder(row, quantities); });
                table.rows({ page: 'current' }).every(function () {
                    var quantities = draftOrders.get(this.data().id) || convertedQuantitiesFromBox(this.data(), 0);
                    showDraftQuantities(table, this.index(), quantities);
                    $(this.node()).removeClass('d-none');
                });
                setAiGenerateLoading(false);
                setAiOrderStatus('success', 'Box quantities generated for ' + selectedSupplierName + '. ' + orderLines + ' medicines require boxes; the remaining medicines stay at 0. Stripe and order quantities were derived using the existing pack conversion and are ready for review.');
            }

            calculateNextChunk();
        }).fail(function (xhr) {
            if (browserRun !== aiOrderRun) return;
            setAiGenerateLoading(false);
            setAiOrderStatus('danger', 'Order quantities could not be generated for the selected supplier.');
        });
    });

    $('#submitOrderTable').on('click', function () {
        var $button = $(this);
        var orders = Array.from(draftOrders.values());
        if (!orders.length) {
            setAiOrderStatus('warning', 'Enter at least one order quantity before saving the draft.');
            return;
        }

        var originalLabel = $button.text();
        $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Saving Draft…');
        $.ajax({
            url: "{{ route('report.OrderqtyRepotDataEntry') }}",
            type: 'POST',
            dataType: 'json',
            contentType: 'application/json; charset=UTF-8',
            data: JSON.stringify({
                orders: orders,
                supplierId: reportFilters.supplier_id,
                startDate: reportFilters.start_date,
                endDate: reportFilters.end_date
            }),
            success: function (response) {
                setAiOrderStatus('success', response.message || 'Draft order saved. The quantities are ready for review.');
                window.location.href = response.draft_report_url || "{{ route('report.OrderQtyLists') }}";
            },
            error: function (xhr) {
                var response = xhr.responseJSON || {};
                setAiOrderStatus('danger', response.message || 'The draft order could not be saved. Please review the quantities and try again.');
            },
            complete: function () {
                $button.prop('disabled', false).text(originalLabel);
            }
        });
    });



    $('#product_order_quantity').on('click', function () {
        reportFilters = readReportFilters();
        showForecastPeriod();
        reportReady = false;
        clearForecasts(table);
        aiOrderRun++;
        draftOrders.clear();
        excludedProducts.clear();
        setAiGenerateLoading(false);
        $('#ai-order-status').addClass('d-none').text('');
        table.ajax.reload();
    });

    $('#product-report-table').on('input', '.box-qty-input, .stripe-qty-input, .order-qty-input', function () {
        var row = table.row($(this).closest('tr'));
        var product = row.data();
        if (!reportReady || !product || excludedProducts.has(product.id)) return;

        var quantity = normalizedQuantity(this.value);
        var stripesPerBox = Math.max(1, parseFloat(product.package_stripe_qty) || 1);
        var piecesPerStripe = Math.max(1, parseFloat(product.package_piece_qty) || 1);
        var quantities;

        if ($(this).hasClass('box-qty-input')) {
            quantities = convertedQuantitiesFromBox(product, quantity);
        } else if ($(this).hasClass('stripe-qty-input')) {
            quantities = {
                box_qty: normalizedQuantity(quantity / stripesPerBox),
                stripe_qty: quantity,
                order_qty: normalizedQuantity(quantity * piecesPerStripe)
            };
        } else {
            quantities = {
                box_qty: normalizedQuantity(quantity / piecesPerStripe / stripesPerBox),
                stripe_qty: normalizedQuantity(quantity / piecesPerStripe),
                order_qty: quantity
            };
        }

        var activeInput = this;
        [quantities.box_qty, quantities.stripe_qty, quantities.order_qty].forEach(function (value, index) {
            var $input = $(table.cell(row.index(), index + 6).node()).find('input[type="number"]');
            if ($input[0] !== activeInput) $input.val(value);
        });
        setDraftOrder(product, quantities);
    });

    $('#product-report-table').on('click', '.delete-row-tabel', function () {
        var $row = $(this).closest('tr');
        var product = table.row($row).data();
        if (!reportReady || !product) return;
        excludedProducts.add(product.id);
        draftOrders.delete(product.id);
        $row.addClass('d-none');
    });
</script>
@endpush
