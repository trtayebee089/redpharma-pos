@extends('backend.layout.main')

@section('content')
<section class="forms">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header mt-2">
                <h3 class="text-center">{{ __('Custom Product Sales Report') }}</h3>
            </div>
            <div class="row mb-3 align-items-end">
                <div class="col-md-4 offset-md-1 mt-3">
                    <div class="form-group">
                        <label class="d-tc mt-2"><strong>{{ __('file.Choose Your Date') }}</strong> &nbsp;</label>
                        <div class="input-group">
                            <input type="text" class="daterangepicker-field form-control" value="{{ $start_date }} To {{ $end_date }}" required />
                            <input type="hidden" id="start_date" value="{{ $start_date }}" />
                            <input type="hidden" id="end_date" value="{{ $end_date }}" />
                        </div>
                    </div>
                </div>
                <div class="col-md-2 mt-3">
                    <button class="btn btn-primary" id="filterReport">{{ __('file.submit') }}</button>
                </div>
            </div>
        </div>
    </div>
    <div class="table-responsive">
        <table id="custom-product-report-table" class="table table-hover" style="width: 100%">
            <thead>
                <tr>
                    <th>{{ __('Code') }}</th>
                    <th>{{ __('Product') }}</th>
                    <th>{{ __('Brand') }}</th>
                    <th>{{ __('Sale Reference') }}</th>
                    <th>{{ __('Customer') }}</th>
                    <th class="text-right">{{ __('Quantity') }}</th>
                    <th class="text-right">{{ __('Unit Price') }}</th>
                    <th class="text-right">{{ __('Discount') }}</th>
                    <th class="text-right">{{ __('Tax') }}</th>
                    <th class="text-right">{{ __('Total') }}</th>
                    <th>{{ __('Sale Date') }}</th>
                    <th>{{ __('Created At') }}</th>
                </tr>
            </thead>
        </table>
    </div>
</section>
@endsection

@push('scripts')
<script type="text/javascript">
    $(function () {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        var daterangepicker = $(".daterangepicker-field").daterangepicker({
            ranges: {
                'Today': [moment(), moment()],
                'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                'This Month': [moment().startOf('month'), moment().endOf('month')],
                'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
            },
            locale: {
                format: 'YYYY-MM-DD',
                cancelLabel: 'Clear'
            },
            startDate: moment($('#start_date').val()),
            endDate: moment($('#end_date').val())
        }, function (start, end) {
            $('#start_date').val(start.format('YYYY-MM-DD'));
            $('#end_date').val(end.format('YYYY-MM-DD'));
            $('.daterangepicker-field').val(start.format('YYYY-MM-DD') + ' To ' + end.format('YYYY-MM-DD'));
        });

        var table = $('#custom-product-report-table').DataTable({
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: {
                url: "{{ route('report.customProductData') }}",
                data: function (d) {
                    d.start_date = $('#start_date').val();
                    d.end_date = $('#end_date').val();
                }
            },
            columns: [
                { data: 'product_code', name: 'cps.product_code' },
                { data: 'product_name', name: 'cps.product_name' },
                { data: 'brand', name: 'cps.brand' },
                { data: 'reference_no', name: 'sales.reference_no' },
                { data: 'customer_name', name: 'customer_name' },
                { data: 'qty', name: 'cps.qty', className: 'text-right' },
                { data: 'net_unit_price', name: 'cps.net_unit_price', className: 'text-right' },
                { data: 'discount', name: 'cps.discount', className: 'text-right' },
                { data: 'tax', name: 'cps.tax', className: 'text-right' },
                { data: 'total', name: 'cps.total', className: 'text-right' },
                { data: 'sale_date', name: 'sales.created_at' },
                { data: 'created_at', name: 'cps.created_at' }
            ],
            order: [[11, 'desc']],
            lengthMenu: [[25, 50, 100, 200], [25, 50, 100, 200]],
            dom: '<"row"lfB>rtip',
            buttons: [
                {
                    extend: 'pdf',
                    text: '<i title="export to pdf" class="fa fa-file-pdf-o"></i>',
                    exportOptions: {
                        columns: ':visible:not(.not-exported)'
                    }
                },
                {
                    extend: 'excel',
                    text: '<i title="export to excel" class="dripicons-document-new"></i>',
                    exportOptions: {
                        columns: ':visible:not(.not-exported)'
                    }
                },
                {
                    extend: 'csv',
                    text: '<i title="export to csv" class="fa fa-file-text-o"></i>',
                    exportOptions: {
                        columns: ':visible:not(.not-exported)'
                    }
                },
                {
                    extend: 'print',
                    text: '<i title="print" class="fa fa-print"></i>',
                    exportOptions: {
                        columns: ':visible:not(.not-exported)'
                    }
                },
                {
                    extend: 'colvis',
                    text: '<i title="column visibility" class="fa fa-eye"></i>',
                    columns: ':gt(0)'
                },
            ]
        });

        $('#filterReport').on('click', function () {
            // Update dates from daterangepicker before reloading
            var dateRange = $('.daterangepicker-field').val();
            if (dateRange && dateRange.indexOf(' To ') !== -1) {
                var dates = dateRange.split(' To ');
                if (dates.length === 2) {
                    $('#start_date').val(dates[0].trim());
                    $('#end_date').val(dates[1].trim());
                }
            }
            table.ajax.reload();
        });
    });
</script>
@endpush

