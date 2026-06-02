@extends('backend.layout.main')
@section('content')
@if(session()->has('message'))
  <div class="alert alert-success alert-dismissible text-center"><button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>{!! session()->get('message') !!}</div>
@endif
@if(session()->has('not_permitted'))
  <div class="alert alert-danger alert-dismissible text-center"><button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>{{ session()->get('not_permitted') }}</div>
@endif

<section>
    <div class="container-fluid">
        <div class="card mt-3">
            <div class="card-header">
                <h3 class="text-center">{{__('file.Custom Products')}}</h3>
                @if(isset($sale))
                    <p class="text-center"><strong>Sale Reference:</strong> {{$sale->reference_no}} | <strong>Date:</strong> {{$sale->created_at->format('Y-m-d')}}</p>
                @endif
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="custom-product-table" class="table table-hover">
                        <thead>
                            <tr>
                                <th>{{__('file.Sale Reference')}}</th>
                                <th>{{__('file.Product Name')}}</th>
                                <th>{{__('file.Product Code')}}</th>
                                <th>{{__('file.Brand')}}</th>
                                <th>{{__('file.Quantity')}}</th>
                                <th>{{__('file.Unit Price')}}</th>
                                <th>{{__('file.Discount')}}</th>
                                <th>{{__('file.Tax')}}</th>
                                <th>{{__('file.Total')}}</th>
                                <th>{{__('file.Date')}}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($custom_products as $product)
                            <tr>
                                <td>
                                    @if($product->sale)
                                        <a href="{{url('sales/' . $product->sale_id)}}">{{$product->sale->reference_no}}</a>
                                    @else
                                        {{$product->sale_id}}
                                    @endif
                                </td>
                                <td>{{$product->product_name}}</td>
                                <td>{{$product->product_code}}</td>
                                <td>{{$product->brand ?? 'N/A'}}</td>
                                <td>{{$product->qty}}</td>
                                <td>{{number_format($product->net_unit_price, 2)}}</td>
                                <td>{{number_format($product->discount, 2)}}</td>
                                <td>{{number_format($product->tax, 2)}}</td>
                                <td><strong>{{number_format($product->total, 2)}}</strong></td>
                                <td>{{$product->created_at->format('Y-m-d H:i')}}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if(method_exists($custom_products, 'links'))
                    <div class="mt-3">
                        {{$custom_products->links()}}
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

<script type="text/javascript">
    $(document).ready(function() {
        $('#custom-product-table').DataTable({
            "pageLength": 25,
            "order": [[9, "desc"]]
        });
    });
</script>
@endsection











