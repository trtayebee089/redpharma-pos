@extends('backend.layout.main')

@section('content')
<section class="forms">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header mt-2">
                <h3 class="text-center">Adjustment Report</h3>
            </div>
            <div class="row mb-3 align-items-end">
                <div class="col-md-3 mt-3">
                    <div class="form-group">
                        <label class="d-tc mt-2"><strong>{{ __('file.Choose Your Date') }}</strong> &nbsp;</label>
                        <div class="input-group">
                            <input type="text" class="daterangepicker-field form-control" value="{{ $start_date }} To {{ $end_date }}" required />
                            <input type="hidden" id="start_date" value="{{ $start_date }}" />
                            <input type="hidden" id="end_date" value="{{ $end_date }}" />
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mt-3">
                    <div class="form-group">
                        <label><strong>{{ __('file.Choose Warehouse') }}</strong></label>
                        <select class="form-control selectpicker" id="warehouse_filter" data-live-search="true" data-live-search-style="begins" style="width:100%">
                            <option value="0">{{ __('file.All Warehouse') }}</option>
                            @foreach($lims_warehouse_list as $warehouse)
                            <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3 mt-3">
                    <div class="form-group">
                        <label><strong>Product</strong></label>
                        <select class="form-control" id="product_filter" style="width:100%">
                            <option value=""></option>
                        </select>
                    </div>
                </div>
                <div class="col-md-2 mt-3">
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button class="btn btn-primary btn-block" id="filterReport">
                            <i class="dripicons-search"></i> {{ __('file.submit') }}
                        </button>
                    </div>
                </div>
                <div class="col-md-1 mt-3">
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button class="btn btn-secondary btn-block" id="resetFilter" title="Reset Filters">
                            <i class="fa fa-refresh"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="table-responsive">
        <table id="adjustment-report-table" class="table table-hover table-bordered" style="width: 100%">
            <thead class="thead-light">
                <tr>
                    <th>Date</th>
                    <th>Reference</th>
                    <th>Warehouse</th>
                    <th>Product</th>
                    <th>Code</th>
                    <th class="text-center">Action</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Unit Cost</th>
                    <th>User</th>
                    <th>Note</th>
                </tr>
            </thead>
            <tbody>
            </tbody>
        </table>
    </div>
</section>
@endsection

@push('scripts')
<script type="text/javascript">
    $(function () {
        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

        // Initialize warehouse filter
        $('#warehouse_filter').selectpicker();

        // Initialize product filter
        $("#product_filter").select2({
            ajax: {
                url: '{{ url("/products/get-search-library") }}',
                dataType: 'json',
                delay: 200,
                data: params => ({ search: params.term || '' }),
                processResults: function (data) {
                    return { results: data.map(item => ({ id: item.code, text: `${item.name} | ${item.code}` })) };
                },
                cache: true
            },
            placeholder: 'Search product by name/code',
            minimumInputLength: 1,
            allowClear: true
        });

        var dr = $(".daterangepicker-field").daterangepicker({
            ranges: {
                'Today': [moment(), moment()],
                'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                'This Month': [moment().startOf('month'), moment().endOf('month')],
                'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
            },
            locale: { format: 'YYYY-MM-DD', cancelLabel: 'Clear' },
            maxDate: moment(),
            startDate: moment($('#start_date').val()),
            endDate: moment($('#end_date').val())
        }, function (start, end) {
            $('#start_date').val(start.format('YYYY-MM-DD'));
            $('#end_date').val(end.format('YYYY-MM-DD'));
            $('.daterangepicker-field').val(start.format('YYYY-MM-DD') + ' To ' + end.format('YYYY-MM-DD'));
        });

        var table; // Declare table variable first

        $(".daterangepicker-field").on('apply.daterangepicker', function(ev, picker) {
            var s = picker.startDate.format('YYYY-MM-DD');
            var e = picker.endDate.format('YYYY-MM-DD');
            $('#start_date').val(s);
            $('#end_date').val(e);
            $(this).val(s + ' To ' + e);
            if (table) table.ajax.reload();
        });

        // Initialize DataTable
        table = $('#adjustment-report-table').DataTable({
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: {
                url: "{{ route('report.adjustmentData') }}",
                type: 'POST',
                data: function (d) {
                    d.start_date = $('#start_date').val();
                    d.end_date = $('#end_date').val();
                    d.warehouse_id = $('#warehouse_filter').val() || 0;
                    d.product_code = $('#product_filter').val() || '';
                },
                error: function(xhr, error, thrown) {
                    console.error('DataTables Error:', error);
                    console.error('Response:', xhr.responseText);
                    alert('Error loading data. Please check console for details.');
                }
            },
            columns: [
                { data: 'date', name: 'a.created_at', className: 'text-nowrap' },
                { data: 'reference_no', name: 'a.reference_no' },
                { data: 'warehouse', name: 'w.name' },
                { data: 'product_name', name: 'p.name' },
                { data: 'product_code', name: 'product_code' },
                { 
                    data: 'action', 
                    name: 'pa.action', 
                    className: 'text-center', 
                    orderable: false,
                    render: function(data, type, row) {
                        if (type === 'display' || type === 'type') {
                            return data;
                        }
                        return data.replace(/<[^>]*>/g, ''); // Strip HTML for sorting/export
                    }
                },
                { data: 'qty', name: 'pa.qty', className: 'text-right' },
                { data: 'unit_cost', name: 'pa.unit_cost', className: 'text-right' },
                { data: 'user', name: 'u.name' },
                { 
                    data: 'note', 
                    name: 'a.note',
                    render: function(data, type, row) {
                        if (data && data !== '-') {
                            return '<span title="' + data.replace(/"/g, '&quot;') + '">' + (data.length > 50 ? data.substring(0, 50) + '...' : data) + '</span>';
                        }
                        return data || '-';
                    }
                }
            ],
            order: [[0, 'desc']],
            lengthMenu: [[10, 25, 50, 100, 200, -1], [10, 25, 50, 100, 200, "All"]],
            pageLength: 25,
            language: {
                'lengthMenu': 'Show _MENU_ entries',
                'info': 'Showing _START_ to _END_ of _TOTAL_ entries',
                'infoEmpty': 'Showing 0 to 0 of 0 entries',
                'infoFiltered': '(filtered from _MAX_ total entries)',
                'search': 'Search:',
                'paginate': {
                    'previous': '<i class="dripicons-chevron-left"></i>',
                    'next': '<i class="dripicons-chevron-right"></i>'
                },
                'processing': '<i class="fa fa-spinner fa-spin fa-3x fa-fw"></i><span class="sr-only">Loading...</span>',
                'emptyTable': 'No data available in table',
                'zeroRecords': 'No matching records found'
            },
            dom: '<"row"lfB>rtip',
            buttons: [
                { 
                    extend: 'pdf', 
                    text: '<i title="export to pdf" class="fa fa-file-pdf-o"></i>', 
                    exportOptions: { 
                        columns: ':visible:not(.not-exported)'
                    },
                    action: function(e, dt, button, config) {
                        exportAllFilteredData(dt, 'pdf', config);
                    }
                },
                { 
                    extend: 'excel', 
                    text: '<i title="export to excel" class="dripicons-document-new"></i>', 
                    exportOptions: { 
                        columns: ':visible:not(.not-exported)'
                    },
                    action: function(e, dt, button, config) {
                        exportAllFilteredData(dt, 'excel', config);
                    }
                },
                { 
                    extend: 'csv', 
                    text: '<i title="export to csv" class="fa fa-file-text-o"></i>', 
                    exportOptions: { 
                        columns: ':visible:not(.not-exported)'
                    },
                    action: function(e, dt, button, config) {
                        exportAllFilteredData(dt, 'csv', config);
                    }
                },
                { 
                    extend: 'print', 
                    text: '<i title="print" class="fa fa-print"></i>', 
                    exportOptions: { 
                        columns: ':visible:not(.not-exported)'
                    }
                },
                { extend: 'colvis', text: '<i title="column visibility" class="fa fa-eye"></i>', columns: ':gt(0)' }
            ]
        });

        // Warehouse filter change
        $('#warehouse_filter').on('changed.bs.select', function () {
            if (table) table.ajax.reload();
        });

        // Product filter change
        $('#product_filter').on('select2:select', function (e) {
            if (table) table.ajax.reload();
        });
        $('#product_filter').on('select2:clear', function () {
            if (table) table.ajax.reload();
        });

        // Reset filter button
        $('#resetFilter').on('click', function () {
            $('#warehouse_filter').selectpicker('val', '0');
            $('#product_filter').val(null).trigger('change');
            $('.daterangepicker-field').data('daterangepicker').setStartDate(moment($('#start_date').val()));
            $('.daterangepicker-field').data('daterangepicker').setEndDate(moment($('#end_date').val()));
            if (table) table.ajax.reload();
        });

        $('#filterReport').on('click', function () {
            var dateRange = $('.daterangepicker-field').val();
            if (dateRange && dateRange.indexOf(' To ') !== -1) {
                var dates = dateRange.split(' To ');
                if (dates.length === 2) {
                    $('#start_date').val(dates[0].trim());
                    $('#end_date').val(dates[1].trim());
                }
            }
            if (table) table.ajax.reload();
        });

        // Function to export all filtered data
        function exportAllFilteredData(dt, format, config) {
            // Get current filters
            var start_date = $('#start_date').val();
            var end_date = $('#end_date').val();
            var warehouse_id = $('#warehouse_filter').val() || 0;
            var product_code = $('#product_filter').val() || '';
            
            // Fetch all filtered data
            $.ajax({
                url: "{{ route('report.adjustmentData') }}",
                type: 'POST',
                data: {
                    start: 0,
                    length: -1, // Get all records
                    start_date: start_date,
                    end_date: end_date,
                    warehouse_id: warehouse_id,
                    product_code: product_code,
                    draw: 1
                },
                success: function(response) {
                    if (response.data && response.data.length > 0) {
                        // Create a temporary table with all data
                        var tempTable = $('<table id="temp-export-table"></table>');
                        var thead = $('<thead><tr><th>Date</th><th>Reference</th><th>Warehouse</th><th>Product</th><th>Code</th><th>Action</th><th>Qty</th><th>Unit Cost</th><th>User</th><th>Note</th></tr></thead>');
                        var tbody = $('<tbody></tbody>');
                        
                        response.data.forEach(function(row) {
                            var tr = $('<tr></tr>');
                            tr.append('<td>' + (row.date || '-') + '</td>');
                            tr.append('<td>' + (row.reference_no || '-') + '</td>');
                            tr.append('<td>' + (row.warehouse || '-') + '</td>');
                            tr.append('<td>' + (row.product_name || '-') + '</td>');
                            tr.append('<td>' + (row.product_code || '-') + '</td>');
                            tr.append('<td>' + (row.action || '').replace(/<[^>]*>/g, '') + '</td>');
                            tr.append('<td>' + (row.qty || '0.00') + '</td>');
                            tr.append('<td>' + (row.unit_cost || '0.00') + '</td>');
                            tr.append('<td>' + (row.user || 'N/A') + '</td>');
                            tr.append('<td>' + (row.note || '-') + '</td>');
                            tbody.append(tr);
                        });
                        
                        tempTable.append(thead).append(tbody);
                        $('body').append(tempTable);
                        
                        // Create temporary DataTable for export
                        var tempDT = tempTable.DataTable({
                            dom: 'B',
                            buttons: [{
                                extend: format,
                                text: 'Export',
                                exportOptions: {
                                    columns: ':visible'
                                }
                            }]
                        });
                        
                        // Trigger export
                        tempDT.button(0).trigger();
                        
                        // Clean up
                        setTimeout(function() {
                            tempDT.destroy();
                            tempTable.remove();
                        }, 1000);
                    } else {
                        alert('No data to export');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Export error:', error);
                    alert('Error exporting data. Please try again.');
                }
            });
        }
    });
</script>
@endpush