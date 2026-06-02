@extends('backend.layout.main') @section('content')
<section class="forms">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header mt-2">
                <h3 class="text-center">{{ "Update Order Report"}}</h3>
            </div>
            {{-- <div class="row mb-3">
                <div class="col-md-3 offset-md-1 mt-3">
                    <div class="form-group row">
                        <label class="d-tc mt-2"><strong>{{__('file.Choose Your Date')}}</strong> &nbsp;</label>
                       <div class="d-tc w-75">
                            <div class="input-group">
                                <input type="text" class="daterangepicker-field form-control" value="{{$start_date}} To {{$end_date}}" required />
                                <input type="hidden" id="start_date" name="start_date" value="{{$start_date}}" />
                                <input type="hidden" id= "end_date" name="end_date" value="{{$end_date}}" />
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mt-3">
                    <div class="form-group row">
                        <label class="d-tc mt-2"><strong>{{__('file.Choose Supplier')}}</strong> &nbsp;</label>
                        <div class="d-tc w-75">
                            <select id="supplier_id" name="supplier_id" class="selectpicker form-control" data-live-search="true" data-live-search-style="begins" >
                                @foreach($lims_supplier_list as $supplier)
                                <option value="{{$supplier->id}}">{{$supplier->title}}</option>

                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="col-md-2" style="margin-top: 3rem !important;">
                    <div class="form-group">
                        <button class="btn btn-primary" id="product_order_quantity" type="submit">{{__('file.submit')}}</button>
                    </div>
                </div>
                <div class="col-md-2" style="margin-top: 3rem !important;">
                    <div class="form-group">
                        <a href="{{ route('report.OrderqtyLists') }}" class="btn btn-primary" id="product_order_quantity">
                            View Draft Orders
                        </a>
                    </div>
                </div>
            </div> --}}
            <div class="row">
                <div class="col-md-4">
                </div>
            <div class="col-md-3 mt-3">
                <div class="form-group row">
                    <label class="d-tc mt-2 text-center"><strong>{{__('file.Choose Supplier')}}</strong> &nbsp;</label>
                    <div class="d-tc w-75">
                        <select id="supplier_id" name="supplier_id" class="selectpicker form-control" data-live-search="true" data-live-search-style="begins" >
                            @foreach($lims_supplier_lists as $supplier)
                            <option value="{{$supplier->id}}" {{$supplier_id == $supplier->id ? 'selected' : ''}}>{{$supplier->name}} ({{$supplier->company_name}})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="table-responsive">
        <table id="product-report-table" class="table table-hover" style="width: 100%">
            <thead>
                <tr>
                    <th>{{ __('Code') }}</th>
                    <th>{{ __('file.Product') }}</th>
                    <th >{{ __('file.category') }}</th>
                    <th class="text-center">{{ __('file.Sold') }} {{ __('file.qty') }}</th>
                    <th class="text-center">{{ __('file.In Stock') }}</th>
                    <th class="text-center">{{ "Box Qty" }}</th>
                    <th class="text-center">{{ "Stripe Qty" }}</th>
                    <th class="text-center">{{ "Order Qty" }}</th>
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
        <div style="margin-left: 19px; margin-top: 10px;">
            <button id="submitOrderTable" class="btn btn-primary">Update Orders</button>
            <button id="addPurchaseBtn" class="btn btn-success" style="margin-left: 10px;">Add Purchase</button>
        </div>

    </div>
</section>



@endsection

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
    var date = <?php echo json_encode($start_date)?>;
    
    // Initialize selectpicker
    if(supplier_id) {
        $('#supplier_id').val(supplier_id);
    }
    $('#supplier_id').selectpicker('refresh');

    // Date range picker
    $(".daterangepicker-field").daterangepicker({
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
        date = start.format('YYYY-MM-DD');
    });

    var table = $('#product-report-table').DataTable({
        processing: true,
        autoWidth: false,
        serverSide: true,
         ajax: {
            url: "product-order-draft-edite",
            type: "GET",
            data: function (d) {
                d.supplier_id = supplier_id;
                d.start_date = date;
                d.end_date = date;
            }
        },

      columns: [
            {
                "data": "code",
                "render": function (data, type, row) {
                    // Remove "CUSTOM-" prefix from product code if it exists
                    if (data && typeof data === 'string' && data.startsWith('CUSTOM-')) {
                        return data.replace(/^CUSTOM-/, '');
                    }
                    return data || '';
                }
            },
            {"data": "name"},
            {"data": "category"},
            {"data": "sold_qty"},
            {"data": "in_stock"},
            {
                data: 'box_qty',
                render: function (data, type, row, meta) {
                    return `
                        <input type="number" class="form-control box-qty-input" data-row="${meta.row}" value="${data || 0}" step="any">
                    `;
                }
            },
            {
                data: 'stripe_qty',
                render: function (data, type, row, meta) {
                    return `
                        <input type="number" class="form-control stripe-qty-input" data-row="${meta.row}" value="${data || 0}" step="any">
                    `;
                }
            },
            {
                data: 'order_qty',
                render: function (data, type, row, meta) {
                    return `
                        <input type="number" class="form-control order-qty-input" data-row="${meta.row}" value="${data || 0}" step="any">
                        <input type="hidden" class="form-control order-id-input" data-row="${meta.row}" value="${row.id}">
                        <input type="hidden" class="form-control order-product_id-input" data-row="${meta.row}" value="${row.product_id}">
                        <input type="hidden" class="form-control order-date-input" data-row="${meta.row}" value="${row.date}">
                        <input type="hidden" class="form-control order-supplier-input" data-row="${meta.row}" value="${row.supplier_id}">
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
                targets: [8],
                orderable: false,
                searchable: false
            }
        ],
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
                            if (column === 0) {
                                data = String(data);
                                data = data.split("<br/>").join("\n");
                            }
                            if (column === 2) {
                                data = String(data);
                                data = data.split("<br/>").join("\n");
                            }
                            if ($(node).find('input').length > 0) {
                                return $(node).find('input').val(); // input value return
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
    } );

    $('#submitOrderTable').on('click', function () {
    let tableData = [];

    $('#product-report-table tbody tr').not('.d-none').each(function () {
        const row = $(this);
        const name = row.find('td:eq(0)').text().trim();
        const category = row.find('td:eq(1)').text().trim();
        const sold_qty = row.find('td:eq(2)').text().trim();
        const in_stock = row.find('td:eq(3)').text().trim();
        const box_qty = row.find('.box-qty-input').val();
        const stripe_qty = row.find('.stripe-qty-input').val();
        const order_qty = row.find('.order-qty-input').val();
        const product_id = row.find('.order-product_id-input').val();
        const id = row.find('.order-id-input').val();
        const supplier_id = row.find('.order-supplier-input').val();
        const date = row.find('.order-date-input').val();

        tableData.push({
            name,
            id,
            product_id,
            supplier_id,
            date,
            category,
            sold_qty,
            in_stock,
            box_qty,
            stripe_qty,
            order_qty,
        });
      });

        $.ajax({
            url: 'product-order-draft-update',
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                orders: tableData,
            },
            success: function (response) {
                alert('Order submitted successfully!');

                const url = 'product-order-list';
                window.open(url, '_blank');
                console.log(response);
            },
            error: function (xhr) {
                alert('Submission failed!');
                console.error(xhr.responseText);
            }
        });
    });



    // Handle supplier dropdown change
    $('#supplier_id').on('changed.bs.select', function () {
        supplier_id = $(this).val();
    });

    // Handle submit button click
    $('#product_order_quantity').on('click', function () {
        supplier_id = $('#supplier_id').val();
        date = $('#start_date').val();
        if (!supplier_id) {
            alert('Please select a supplier!');
            return;
        }
        if (!date) {
            alert('Please select a date!');
            return;
        }
        table.ajax.reload();
    });
    // Automatic calculation functionality for all three fields
    $(document).on('input', '.box-qty-input', function () {
        let row = $(this).data('row');
        let boxQty = parseFloat($(this).val()) || 0;
        
        // Get the product data from the row
        let productId = $(this).closest('tr').find('.order-product_id-input').val();
        
        // Fetch product data to get the conversion rates
        $.ajax({
            url: 'get-product-conversion-data',
            type: 'GET',
            data: { product_id: productId },
            success: function(response) {
                let productBoxQty = parseFloat(response.box_qty) || 1;
                let productStripeQty = parseFloat(response.stripe_qty) || 1;
                let productPieceQty = parseFloat(response.piece_qty) || 1;
                
                // Calculate Stripe Qty: Box Qty * Product's stripe_qty per box
                let stripeQty = boxQty * productStripeQty;
                
                // Calculate Order Qty (Piece Qty): Stripe Qty * Product's piece_qty per stripe
                let orderQty = stripeQty * productPieceQty;
                
                // Update the stripe qty and order qty fields
                $('.box-qty-input[data-row="' + row + '"]').closest('tr').find('.stripe-qty-input').val(stripeQty);
                $('.box-qty-input[data-row="' + row + '"]').closest('tr').find('.order-qty-input').val(orderQty);
                
                console.log(`Row ${row} Box Qty: ${boxQty}, Stripe Qty: ${stripeQty}, Order Qty: ${orderQty}`);
            },
            error: function() {
                // Fallback calculation if AJAX fails
                let stripeQty = boxQty * 10; // Default: 1 box = 10 stripes
                let orderQty = stripeQty * 5; // Default: 1 stripe = 5 pieces
                
                $('.box-qty-input[data-row="' + row + '"]').closest('tr').find('.stripe-qty-input').val(stripeQty);
                $('.box-qty-input[data-row="' + row + '"]').closest('tr').find('.order-qty-input').val(orderQty);
            }
        });
    });

    $(document).on('input', '.stripe-qty-input', function () {
        let row = $(this).data('row');
        let stripeQty = parseFloat($(this).val()) || 0;
        
        // Get the product data from the row
        let productId = $(this).closest('tr').find('.order-product_id-input').val();
        
        // Fetch product data to get the conversion rates
        $.ajax({
            url: 'get-product-conversion-data',
            type: 'GET',
            data: { product_id: productId },
            success: function(response) {
                let productBoxQty = parseFloat(response.box_qty) || 1;
                let productStripeQty = parseFloat(response.stripe_qty) || 1;
                let productPieceQty = parseFloat(response.piece_qty) || 1;
                
                // Calculate Box Qty: Stripe Qty / Product's stripe_qty per box
                let boxQty = stripeQty / productStripeQty;
                
                // Calculate Order Qty (Piece Qty): Stripe Qty * Product's piece_qty per stripe
                let orderQty = stripeQty * productPieceQty;
                
                // Update the box qty and order qty fields
                $('.stripe-qty-input[data-row="' + row + '"]').closest('tr').find('.box-qty-input').val(boxQty);
                $('.stripe-qty-input[data-row="' + row + '"]').closest('tr').find('.order-qty-input').val(orderQty);
                
                console.log(`Row ${row} Box Qty: ${boxQty}, Stripe Qty: ${stripeQty}, Order Qty: ${orderQty}`);
            },
            error: function() {
                // Fallback calculation if AJAX fails
                let boxQty = stripeQty / 10; // Default: 1 box = 10 stripes
                let orderQty = stripeQty * 5; // Default: 1 stripe = 5 pieces
                
                $('.stripe-qty-input[data-row="' + row + '"]').closest('tr').find('.box-qty-input').val(boxQty);
                $('.stripe-qty-input[data-row="' + row + '"]').closest('tr').find('.order-qty-input').val(orderQty);
            }
        });
    });

    $(document).on('input', '.order-qty-input', function () {
        let row = $(this).data('row');
        let orderQty = parseFloat($(this).val()) || 0;
        
        // Get the product data from the row
        let productId = $(this).closest('tr').find('.order-product_id-input').val();
        
        // Fetch product data to get the conversion rates
        $.ajax({
            url: 'get-product-conversion-data',
            type: 'GET',
            data: { product_id: productId },
            success: function(response) {
                let productBoxQty = parseFloat(response.box_qty) || 1;
                let productStripeQty = parseFloat(response.stripe_qty) || 1;
                let productPieceQty = parseFloat(response.piece_qty) || 1;
                
                // Calculate Stripe Qty: Order Qty / Product's piece_qty per stripe
                let stripeQty = orderQty / productPieceQty;
                
                // Calculate Box Qty: Stripe Qty / Product's stripe_qty per box
                let boxQty = stripeQty / productStripeQty;
                
                // Update the box qty and stripe qty fields
                $('.order-qty-input[data-row="' + row + '"]').closest('tr').find('.box-qty-input').val(boxQty);
                $('.order-qty-input[data-row="' + row + '"]').closest('tr').find('.stripe-qty-input').val(stripeQty);
                
                console.log(`Row ${row} Box Qty: ${boxQty}, Stripe Qty: ${stripeQty}, Order Qty: ${orderQty}`);
            },
            error: function() {
                // Fallback calculation if AJAX fails
                let stripeQty = orderQty / 5; // Default: 1 stripe = 5 pieces
                let boxQty = stripeQty / 10; // Default: 1 box = 10 stripes
                
                $('.order-qty-input[data-row="' + row + '"]').closest('tr').find('.box-qty-input').val(boxQty);
                $('.order-qty-input[data-row="' + row + '"]').closest('tr').find('.stripe-qty-input').val(stripeQty);
            }
        });
    });

    $(document).on('input', '.order-qty-input', function () {
        let row = $(this).data('row');
        let newVal = $(this).val();
        console.log(`Row ${row} new Order Qty: ${newVal}`);
    });
    $(document).on('click', '.delete-row-tabel', function () {
        $(this).closest('tr').addClass('d-none');
    });

    // Handle Add Purchase button click
    $('#addPurchaseBtn').on('click', function () {
        // Get supplier_id from dropdown
        const selectedSupplierId = $('#supplier_id').val();
        
        if (!selectedSupplierId) {
            alert('Please select a supplier from the dropdown!');
            return;
        }

        let tableData = [];
        let hasOrderQty = false;

        // Get current date from input or use today's date
        const currentDate = $('#start_date').val() || new Date().toISOString().split('T')[0];

        $('#product-report-table tbody tr').not('.d-none').each(function () {
            const row = $(this);
            const order_qty = parseFloat(row.find('.order-qty-input').val()) || 0;
            const product_id = row.find('.order-product_id-input').val();
            const rowDate = row.find('.order-date-input').val() || currentDate; // Use current date if not available

            if (order_qty > 0 && product_id) {
                hasOrderQty = true;
                tableData.push({
                    product_id: product_id,
                    supplier_id: selectedSupplierId, // Use supplier_id from dropdown
                    date: rowDate,
                    order_qty: order_qty
                });
            }
        });

        if (!hasOrderQty) {
            alert('Please add order quantities (Order Qty > 0) before creating purchase!');
            return;
        }

        if (tableData.length === 0) {
            alert('No valid order data found!');
            return;
        }

        // Confirm before creating purchase
        if (!confirm('Are you sure you want to create a Purchase order with Pending status from these orders?')) {
            return;
        }

        // Disable button to prevent multiple clicks
        $(this).prop('disabled', true).text('Creating...');

        $.ajax({
            url: '{{ route("report.createPurchaseFromOrders") }}',
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                orders: tableData,
            },
            success: function (response) {
                alert('Purchase order created successfully!');
                if (response.purchase_id) {
                    window.location.href = '/purchases/' + response.purchase_id + '/edit';
                } else {
                    window.location.href = '/purchases';
                }
            },
            error: function (xhr) {
                alert('Purchase creation failed! ' + (xhr.responseJSON?.message || xhr.responseText || ''));
                $('#addPurchaseBtn').prop('disabled', false).text('Add Purchase');
            }
        });
    });
// });

</script>
@endpush
