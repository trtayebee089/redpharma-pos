@extends('backend.layout.main')
@section('content')
<section class="forms">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex align-items-center">
                        <h4>{{__('file.Update Adjustment')}}</h4>
                    </div>
                    <div class="card-body">
                        <p class="italic"><small>{{__('file.The field labels marked with * are required input fields')}}.</small></p>
                        {!! Form::open(['route' => ['qty_adjustment.update', $lims_adjustment_data->id], 'method' => 'put', 'files' => true, 'id' => 'adjustment-form']) !!}
                        <div class="row">
                            <div class="col-md-12">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>{{__('file.reference')}}</label>
                                            <p><strong>{{$lims_adjustment_data->reference_no}}</strong></p>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>{{__('file.Warehouse')}} *</label>
                                            <select required id="warehouse_id" name="warehouse_id" class="selectpicker form-control" data-live-search="true" data-live-search-style="begins" title="Select warehouse...">
                                                @foreach($lims_warehouse_list as $warehouse)
                                                <option value="{{$warehouse->id}}">{{$warehouse->name}}</option>
                                                @endforeach
                                            </select>
                                            <input type="hidden" name="warehouse_id_hidden" value="{{$lims_adjustment_data->warehouse_id}}">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>{{__('file.Attach Document')}}</label>
                                            <input type="file" name="document" class="form-control" >
                                        </div>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-md-12">
                                        <label>{{__('file.Select Product')}}</label>
                                        <div class="search-box input-group">
                                            <!-- <button type="button" class="btn btn-secondary btn-lg"><i class="fa fa-barcode"></i></button> -->
                                            <select class="form-control" id="lims_productcodeSearch" name="product_code_name">
                                                <option value=""></option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mt-5">
                                    <div class="col-md-12">
                                        <h5>{{__('file.Order Table')}} *</h5>
                                        <div class="table-responsive mt-3">
                                            <table id="myTable" class="table table-hover order-list">
                                                <thead>
                                                    <tr>
                                                        <th>{{__('file.name')}}</th>
                                                        <th>{{__('file.Code')}}</th>
                                                        <th>{{__('file.Unit Cost')}}</th>
                                                        <th>{{__('file.Quantity')}}</th>
                                                        <th>{{__('file.action')}}</th>
                                                        <th><i class="dripicons-trash"></i></th>
                                                    </tr>
                                                </thead>
                                                    <tbody>
									@foreach($lims_product_adjustment_data as $product_adjustment_data)
									<tr>
									<?php
									   $product = DB::table('products')->find($product_adjustment_data->product_id);
									   $display_name = $product ? $product->name : 'N/A';
									   $display_code = $product ? $product->code : 'N/A';
									   if($product_adjustment_data->variant_id) {
									        $product_variant = \App\Models\ProductVariant::select('id', 'item_code')->FindExactProduct($product_adjustment_data->product_id, $product_adjustment_data->variant_id)->first();
									        if($product_variant){
									            $display_code = $product_variant->item_code;
									            $product_variant_id = $product_variant->id;
									        } else {
									            $product_variant_id = null;
									        }
									   } else {
									        $product_variant_id = null;
									   }
									?>
									<td>{{ $display_name }}</td>
									<td>{{ $display_code }}</td>
                                                        <td>{{$product_adjustment_data->unit_cost}}<input type="hidden" name="unit_cost[]" value="{{$product_adjustment_data->unit_cost}}" /></td>
									<td><input type="number" class="form-control qty" name="qty[]" value="{{$product_adjustment_data->qty}}" required step="any" /></td>
									<td class="action">
										<select name="action[]" class="form-control act-val">
											@if($product_adjustment_data->action == '+')
											<option value="+">{{trans("file.Addition")}}</option>
											<option value="-">{{trans("file.Subtraction")}}</option>
											@else
											<option value="-">{{trans("file.Subtraction")}}</option><option value="+">{{trans("file.Addition")}}</option>
											@endif
										</select>
									</td>
									<td><button type="button" class="ibtnDel btn btn-md btn-danger">{{trans("file.delete")}}</button>
									<input type="hidden" name="product_code[]" class="product-code" value="{{ $display_code }}" />
									<input type="hidden" class="product-id" name="product_id[]" value="{{$product_adjustment_data->product_id}}" />
                                                        <input type="hidden" name="product_variant_id[]" value="{{$product_variant_id}}" />
									</td>
									@endforeach
									</tr>
                                                </tbody>
                                                <tfoot class="tfoot active">
                                                    <th colspan="3">{{__('file.Total')}}</th>
                                                    <th id="total-qty" colspan="2">0</th>
                                                    <th><i class="dripicons-trash"></i></th>
                                                </tfoot>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <input type="hidden" name="total_qty" />
                                            <input type="hidden" name="item" />
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label>{{__('file.Note')}}</label>
                                            <textarea rows="5" class="form-control" name="note">{{$lims_adjustment_data->note}}</textarea>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <input type="submit" value="{{__('file.submit')}}" class="btn btn-primary" id="submit-button">
                                </div>
                            </div>
                        </div>
                        {!! Form::close() !!}
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection

@push('scripts')
<script type="text/javascript">
    (function(){
        var css = '.select2, .select2-container, .select2-selection__rendered, #select2-lims_productcodeSearch-container{width: calc(100% - 42px) !important;} .selection, .select2-container .select2-selection{width:100% !important; height:100%;} .select2-selection__rendered{line-height:38px !important; height:100% !important;}';
        var style = document.createElement('style'); style.innerHTML = css; document.head.appendChild(style);
    })();
    $("ul#product").siblings('a').attr('aria-expanded','true');
    $("ul#product").addClass("show");
// array data depend on warehouse
var lims_product_array = [];
var product_code = [];
var product_name = [];
var product_qty = [];
var unit_cost = [];
var stockByCode = {};

var exist_code = [];
var exist_qty = [];

var rownumber = $('table.order-list tbody tr:last').index();

for(rowindex  =0; rowindex <= rownumber; rowindex++){
    exist_code.push($('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('td:nth-child(2)').text());
    var quantity = parseFloat($('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.qty').val());
    exist_qty.push(quantity);
}

	$('.selectpicker').selectpicker({
	    style: 'btn-link',
	});
	//assigning value
	$('select[name="warehouse_id"]').val($('input[name="warehouse_id_hidden"]').val());
	$('.selectpicker').selectpicker('refresh');
	calculateTotal();

	$('#lims_productcodeSearch').on('input', function(){
	    var warehouse_id = $('#warehouse_id').val();
	    temp_data = $('#lims_productcodeSearch').val();

	    if(!warehouse_id){
	        $('#lims_productcodeSearch').val(temp_data.substring(0, temp_data.length - 1));
	        alert('Please select Warehouse!');
	    }
	});

    stockByCode = {};

    var lims_productcodeSearch = $('#lims_productcodeSearch');
    try { $('#lims_productcodeSearch').selectpicker('destroy'); } catch(e) {}

    $('#lims_productcodeSearch').on('select2:open', function () {
        setTimeout(() => {
            if ($('#product-search-header').length === 0) {
                $('.select2-results__options').before(`
                    <div id="product-search-header" style="display: flex; justify-content: space-between; font-weight: bold; padding: 5px 10px; background: #f1f1f1;">
                        <div style="width: 10%; text-align: center;">ID</div>
                        <div style="flex: 1; text-align: center;">Name</div>
                        <div style="flex: 1; text-align: center;">Brand</div>
                        <div style="width: 10%; text-align: center;">Cost</div>
                        <div style="width: 15%; text-align: center;">Category</div>
                        <div style="width: 10%; text-align: center;">Qty</div>
                        <div style="width: 10%; text-align: center;">Price</div>
                    </div>
                `);
            }
        }, 10);
    });

    function formatProductResult(item) {
        if (item.loading) return item.text;
        return `
            <div style="display: flex; justify-content: space-between; padding: 3px 10px;">
                <div style="width: 10%; text-align: center;">${item.id}</div>
                <div style="flex: 1; text-align: center;">${item.name}</div>
                <div style="flex: 1; text-align: center;">${item.brand}</div>
                <div style="width: 10%; text-align: center;">৳${item.cost}</div>
                <div style="width: 15%; text-align: center;">${item.category}</div>
                <div style="width: 10%; text-align: center;">${item.quantity}</div>
                <div style="width: 10%; text-align: center;">৳${item.price}</div>
            </div>
        `;
    }

    $('#lims_productcodeSearch').on('select2:select', function (e) {
        const item = e.params.data;
        const formatted = `${item.id}| ${item.name}`;
        var qtynum = parseFloat(String(item.quantity).replace(/[^\d\.]/g,'')) || 0;
        if(item.code){ stockByCode[item.code] = qtynum; }
        productSearch(formatted);
        $(this).val(null).trigger('change');
    });

    function initProductSelect2(){
      $('#lims_productcodeSearch').select2({
        ajax: {
            url: '{{ url("/products/get-search-library") }}',
            dataType: 'json',
            delay: 200,
            data: params => ({
                _token: "{{ csrf_token() }}",
                search: params.term || '',
                warehouse_id: $('#warehouse_id').val() || 0
            }),
            processResults: function (data) {
                return {
                    results: data.map(item => ({
                        id: item.code,
                        text: `${item.name} | ${item.code}`,
                        name: item.name,
                        code: item.code,
                        price: item.price,
                        cost: item.cost,
                        quantity: item.quantity,
                        category: item.category,
                        brand: item.brand
                    }))
                };
            },
            cache: true
        },
        placeholder: 'Scan/Search product by name/code',
        minimumInputLength: 0,
        templateResult: formatProductResult,
        templateSelection: item => item.name || item.text,
        escapeMarkup: markup => markup
      });
    }

    if(!$.fn || !$.fn.select2){
        var css = document.createElement('link');
        css.rel = 'stylesheet';
        css.href = 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css';
        document.head.appendChild(css);
        var s = document.createElement('script');
        s.src = 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js';
        s.onload = initProductSelect2;
        document.body.appendChild(s);
    } else {
        initProductSelect2();
    }

    

    $('select[name="warehouse_id"]').on('change', function() {
        stockByCode = {};
    });

	$("#myTable").on('input', '.qty', function() {
	    rowindex = $(this).closest('tr').index();
	    checkQuantity($(this).val(), true);
	});

	$("table.order-list tbody").on("click", ".ibtnDel", function(event) {
	    rowindex = $(this).closest('tr').index();
	    $(this).closest("tr").remove();
	    calculateTotal();
	});

    $(window).keydown(function(e){
        if (e.which == 13) {
            var $targ = $(e.target);
            if (!$targ.is("textarea") && !$targ.is(":button,:submit")) {
                var focusNext = false;
                $(this).find(":input:visible:not([disabled],[readonly]), a").each(function(){
                    if (this === e.target) {
                        focusNext = true;
                    }
                    else if (focusNext){
                        $(this).focus();
                        return false;
                    }
                });
                return false;
            }
        }
    });

    $('#adjustment-form').on('submit',function(e){
        var rownumber = $('table.order-list tbody tr:last').index();
        if (rownumber < 0) {
            alert("Please insert product to order table!")
            e.preventDefault();
        }
    });

    function productSearch(data){
        $.ajax({
            type: 'GET',
            url: '../lims_product_search',
            data: {
                data: data,
                warehouse_id: $('#warehouse_id').val()
            },
            success: function(data) {
                var flag = 1;
                $(".product-code").each(function(i) {
                    if ($(this).val() == data[1]) {
                        rowindex = i;
                        var qty = parseFloat($('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val()) + 1;
                        $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val(qty);
                        checkQuantity(qty);
                        flag = 0;
                    }
                });
                $("input[name='product_code_name']").val('');
                if(flag){
                    var newRow = $("<tr>");
                    var cols = '';
                    cols += '<td>' + data[0] + '</td>';
                    cols += '<td>' + data[1] + '</td>';
                    cols += '<td>' + data[4] + '<input type="hidden" name="unit_cost[]" value="'+data[4]+'" /></td>';
                    cols += '<td><input type="number" class="form-control qty" name="qty[]" value="1" required step="any"/></td>';
                    cols += '<td class="action"><select name="action[]" class="form-control act-val"><option value="-">{{trans("file.Subtraction")}}</option><option value="+">{{trans("file.Addition")}}</option></select></td>';
                    cols += '<td><button type="button" class="ibtnDel btn btn-md btn-danger">{{trans("file.delete")}}</button></td>';
                    cols += '<input type="hidden" class="product-code" name="product_code[]" value="' + data[1] + '"/>';
                    cols += '<input type="hidden" class="product-id" name="product_id[]" value="' + data[2] + '"/>';
                    cols += '<input type="hidden" name="product_variant_id[]" value="' + data[3] + '"/>';

                    newRow.append(cols);
                    $("table.order-list tbody").append(newRow);
                    $('.selectpicker').selectpicker('refresh');
                    rowindex = newRow.index();
                    calculateTotal();
                }
            }
        });
    }

    function checkQuantity(qty) {
        var row_product_code = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('td:nth-child(2)').text();
        var action = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.act-val').val();
        var available = stockByCode[row_product_code];
        if(action == '-' && typeof available !== 'undefined'){
            var totalRequested = 0;
            $('table.order-list tbody tr').each(function(){
                var code = $(this).find('.product-code').val();
                var q = parseFloat($(this).find('.qty').val()) || 0;
                if(code == row_product_code){ totalRequested += q; }
            });
            if(totalRequested > available){
                alert('Quantity exceeds stock quantity!');
                var current = parseFloat($('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.qty').val()) || 0;
                var excess = totalRequested - available;
                var adjusted = Math.max(0, current - excess);
                $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.qty').val(adjusted);
            } else {
                $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.qty').val(qty);
            }
        } else {
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.qty').val(qty);
        }
        calculateTotal();
    }

	function calculateTotal() {
	    var total_qty = 0;
	    $(".qty").each(function() {

	        if ($(this).val() == '') {
	            total_qty += 0;
	        } else {
	            total_qty += parseFloat($(this).val());
	        }
	    });
	    $("#total-qty").text(total_qty);
	    $('input[name="total_qty"]').val(total_qty);
	    $('input[name="item"]').val($('table.order-list tbody tr:last').index() + 1);
	}
</script>
@endpush
