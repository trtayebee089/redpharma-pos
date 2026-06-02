@extends('backend.layout.main') @section('content')
<section class="forms">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header mt-2">
                <h3 class="text-center">{{__('file.Payroll')}} {{__('file.Report')}}</h3>
            </div>
            {!! Form::open(['route' => 'report.payroll', 'method' => 'get', 'id' => 'report-form']) !!}
            <div class="col-md-12 mt-3 mb-3">
                <div class="row">
                    <div class="col-md-2">
                        <div class="form-group">
                            <label><strong>{{__('file.Warehouse')}}</strong></label>
                            <select name="warehouse_id" class="selectpicker form-control" data-live-search="true" data-live-search-style="begins" >
                                <option value="0">{{__('file.All Warehouse')}}</option>
                                @foreach($lims_warehouse_list as $warehouse)
                                <option value="{{$warehouse->id}}" {{$warehouse_id == $warehouse->id ? 'selected' : ''}}>{{$warehouse->name}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label><strong>{{__('file.From')}} {{__('file.Date')}}</strong></label>
                            <input type="text" name="start_date" class="form-control date" value="{{$start_date}}" required />
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label><strong>{{__('file.To')}} {{__('file.Date')}}</strong></label>
                            <input type="text" name="end_date" class="form-control date" value="{{$end_date}}" required />
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label><strong>{{__('file.Employee')}}</strong></label>
                            <select name="employee_id" class="selectpicker form-control" data-live-search="true" data-live-search-style="begins" >
                                <option value="0">{{__('file.All Employee')}}</option>
                                @foreach($lims_employee_list as $employee)
                                <option value="{{$employee->id}}" {{$employee_id == $employee->id ? 'selected' : ''}}>{{$employee->name}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button class="btn btn-primary btn-block" type="submit">{{__('file.submit')}}</button>
                        </div>
                    </div>
                </div>
            </div>
            {!! Form::close() !!}
        </div>
    </div>
    <div class="table-responsive mb-4">
        <table id="report-table" class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th class="not-exported"></th>
                    <th>{{__('file.Date')}}</th>
                    <th>{{__('file.reference')}}</th>
                    <th>{{__('file.Employee')}}</th>
                    <th>{{__('file.Designation')}}</th>
                    <th>{{__('file.Present')}}</th>
                    <th>{{__('file.Absent')}}</th>
                    <th>{{__('file.Holiday')}}</th>
                    <th>{{__('file.Weekend')}}</th>
                    <th>{{__('file.Total Off Day')}}</th>
                    <th>{{__('file.Total Pay Day')}}</th>
                    <th>{{__('file.Salary')}}</th>
                    <th>{{__('file.Addition')}}</th>
                    <th>{{__('file.Total Salary')}}</th>
                    <th>{{__('file.Advance')}}</th>
                    <th>{{__('file.Deduction')}}</th>
                    <th>{{__('file.Total Payment')}}</th>
                    <th>{{__('file.Account')}}</th>
                    <th>{{__('file.Method')}}</th>
                </tr>
            </thead>
            <tbody>
            </tbody>
            <tfoot>
                <tr>
                    <th></th>
                    <th>Total:</th>
                    <th></th>
                    <th></th>
                    <th></th>
                    <th></th>
                    <th></th>
                    <th></th>
                    <th></th>
                    <th></th>
                    <th></th>
                    <th></th>
                    <th></th>
                    <th></th>
                    <th></th>
                    <th></th>
                    <th></th>
                    <th></th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>
</section>

@endsection

@push('scripts')
<script type="text/javascript">
    $("ul#hrm").siblings('a').attr('aria-expanded','true');
    $("ul#hrm").addClass("show");
    $("ul#hrm li#payroll-report-menu").addClass("active");

    // Prevent form submission
    $('#report-form').on('submit', function(e){
        e.preventDefault();
        loadReport();
    });

    function loadReport() {
        if ($.fn.DataTable.isDataTable('#report-table')) {
            $('#report-table').DataTable().ajax.reload();
            return;
        }

        $('#report-table').DataTable( {
            "processing": true,
            "serverSide": true,
            "ajax":{
                url:"{{ route('report.payroll_data') }}",
                data: function(d) {
                    d.start_date = $('input[name="start_date"]').val();
                    d.end_date = $('input[name="end_date"]').val();
                    d.warehouse_id = $('select[name="warehouse_id"]').val();
                    d.employee_id = $('select[name="employee_id"]').val();
                    d._token = "{{ csrf_token() }}";
                },
                type:"POST"
            },
            "columns": [
                {"data": "key"},
                {"data": "date"},
                {"data": "reference"},
                {"data": "employee"},
                {"data": "designation"},
                {"data": "present"},
                {"data": "absent"},
                {"data": "holiday"},
                {"data": "weekend"},
                {"data": "total_off_day"},
                {"data": "total_pay_day"},
                {"data": "salary"},
                {"data": "addition"},
                {"data": "total_salary"},
                {"data": "advance"},
                {"data": "deduction"},
                {"data": "total_payment"},
                {"data": "account"},
                {"data": "method"}
            ],
            "order": [],
            'language': {
                'lengthMenu': '_MENU_ {{trans("file.records per page")}}',
                 "info":      '<small>{{trans("file.Showing")}} _START_ - _END_ (_TOTAL_)</small>',
                "search":  '{{trans("file.Search")}}',
                'paginate': {
                        'previous': '<i class="dripicons-chevron-left"></i>',
                        'next': '<i class="dripicons-chevron-right"></i>'
                }
            },
            'columnDefs': [
                {
                    "orderable": false,
                    'targets': [0, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18]
                },
                {
                    'render': function(data, type, row, meta){
                        if(type === 'display'){
                            data = '<div class="checkbox"><input type="checkbox" class="dt-checkboxes"><label></label></div>';
                        }

                       return data;
                    },
                    'checkboxes': {
                       'selectRow': true,
                       'selectAllRender': '<div class="checkbox"><input type="checkbox" class="dt-checkboxes"><label></label></div>'
                    },
                    'targets': [0]
                }
            ],
            'select': { style: 'multi',  selector: 'td:first-child'},
            'lengthMenu': [[10, 25, 50, -1], [10, 25, 50, "All"]],
            dom: '<"row"lfB>rtip',
            buttons: [
                {
                    extend: 'pdf',
                    text: '<i title="export to pdf" class="fa fa-file-pdf-o"></i>',
                    exportOptions: {
                        columns: ':visible:Not(.not-exported)',
                        rows: ':visible'
                    },
                    action: function(e, dt, button, config) {
                        datatable_sum(dt, true);
                        $.fn.dataTable.ext.buttons.pdfHtml5.action.call(this, e, dt, button, config);
                        datatable_sum(dt, false);
                    },
                    footer:true
                },
                {
                    extend: 'excel',
                    text: '<i title="export to excel" class="dripicons-document-new"></i>',
                    exportOptions: {
                        columns: ':visible:Not(.not-exported)',
                        rows: ':visible'
                    },
                    action: function(e, dt, button, config) {
                        datatable_sum(dt, true);
                        $.fn.dataTable.ext.buttons.excelHtml5.action.call(this, e, dt, button, config);
                        datatable_sum(dt, false);
                    },
                    footer:true
                },
                {
                    extend: 'csv',
                    text: '<i title="export to csv" class="fa fa-file-text-o"></i>',
                    exportOptions: {
                        columns: ':visible:Not(.not-exported)',
                        rows: ':visible'
                    },
                    action: function(e, dt, button, config) {
                        datatable_sum(dt, true);
                        $.fn.dataTable.ext.buttons.csvHtml5.action.call(this, e, dt, button, config);
                        datatable_sum(dt, false);
                    },
                    footer:true
                },
                {
                    extend: 'print',
                    text: '<i title="print" class="fa fa-print"></i>',
                    exportOptions: {
                        columns: ':visible:Not(.not-exported)',
                        rows: ':visible'
                    },
                    action: function(e, dt, button, config) {
                        datatable_sum(dt, true);
                        $.fn.dataTable.ext.buttons.print.action.call(this, e, dt, button, config);
                        datatable_sum(dt, false);
                    },
                    footer:true
                },
                {
                    extend: 'colvis',
                    text: '<i title="column visibility" class="fa fa-eye"></i>',
                    columns: ':gt(0)'
                }
            ],
            drawCallback: function () {
                var api = this.api();
                datatable_sum(api, false);
            }
        } );
    }

    function datatable_sum(dt_selector, is_calling_first) {
        if (dt_selector.rows( '.selected' ).any() && is_calling_first) {
            var rows = dt_selector.rows( '.selected' ).indexes();

            $( dt_selector.column( 11 ).footer() ).html(dt_selector.cells( rows, 11, { page: 'current' } ).data().sum().toFixed({{$general_setting->decimal}}));
            $( dt_selector.column( 12 ).footer() ).html(dt_selector.cells( rows, 12, { page: 'current' } ).data().sum().toFixed({{$general_setting->decimal}}));
            $( dt_selector.column( 13 ).footer() ).html(dt_selector.cells( rows, 13, { page: 'current' } ).data().sum().toFixed({{$general_setting->decimal}}));
            $( dt_selector.column( 14 ).footer() ).html(dt_selector.cells( rows, 14, { page: 'current' } ).data().sum().toFixed({{$general_setting->decimal}}));
            $( dt_selector.column( 15 ).footer() ).html(dt_selector.cells( rows, 15, { page: 'current' } ).data().sum().toFixed({{$general_setting->decimal}}));
            $( dt_selector.column( 16 ).footer() ).html(dt_selector.cells( rows, 16, { page: 'current' } ).data().sum().toFixed({{$general_setting->decimal}}));
        }
        else {
            $( dt_selector.column( 11 ).footer() ).html(dt_selector.column( 11, {page:'current'} ).data().sum().toFixed({{$general_setting->decimal}}));
            $( dt_selector.column( 12 ).footer() ).html(dt_selector.column( 12, {page:'current'} ).data().sum().toFixed({{$general_setting->decimal}}));
            $( dt_selector.column( 13 ).footer() ).html(dt_selector.column( 13, {page:'current'} ).data().sum().toFixed({{$general_setting->decimal}}));
            $( dt_selector.column( 14 ).footer() ).html(dt_selector.column( 14, {page:'current'} ).data().sum().toFixed({{$general_setting->decimal}}));
            $( dt_selector.column( 15 ).footer() ).html(dt_selector.column( 15, {page:'current'} ).data().sum().toFixed({{$general_setting->decimal}}));
            $( dt_selector.column( 16 ).footer() ).html(dt_selector.column( 16, {page:'current'} ).data().sum().toFixed({{$general_setting->decimal}}));
        }
    }

    $(".date").datepicker({
        format: 'yyyy-mm-dd',
        autoclose: true,
        todayHighlight: true
    });
</script>
@endpush