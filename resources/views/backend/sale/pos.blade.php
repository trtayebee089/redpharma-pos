@extends('backend.layout.top-head')

@push('css')
<style type="text/css">
    .select2-results__options {
        max-height: 400px !important; /* Adjust this height as needed */
        overflow-y: auto;
    }
    body{font-family:'Inter',sans-serif}
    .bootstrap-select-sm .btn {font-size: 13px;padding: 3px 25px 3px 10px;height: 30px !important}
    .minus,.plus {padding: .35rem .75rem}
    .numkey.qty {font-size: 13px;padding: 0 0;max-width: 50px;text-align: center}
    .sub-total{font-weight:500;}
    .bootstrap-select.form-control:not([class*="col-"]) {
    height: 37px;
}
    .pos-page .container-fluid {padding: 0 15px}
    .pos-page .side-navbar {top: 0}
    section.pos-section {padding: 10px 0}
    .pos-page .table-fixed {margin-bottom: 0}
    .pos-text {line-height: 1.8}
    .pos-page section header {padding: 0 0 5px}
    .pos .bootstrap-select button {padding-right: 21px !important}
    .pos .bootstrap-select.form-control:not([class*=col-]) {width: 100px}
    .pos-page .order-list .btn {padding: 2px 5px}
    .pos-page [class=row] {margin-left:-10px;margin-right:-10px}
    .pos-page [class*=col-] {padding: 0 10px}
    .pos-page #myTable [class*=col-] {padding: .5rem}
    .pos-page #myTable tr th {background: #f5f6f7;color:#5e5873}
    .pos-selected-row {background: rgba(220, 53, 69, 0.06)}
    .pos-selected-row .qty {border-color: #dc3545}
    .pos-selected-row .qty,
    .pos-qty-focus {
        border-width: 2px !important;
        border-color: #dc3545 !important;
        box-shadow: 0 0 0 .2rem rgba(220, 53, 69, .12) !important;
        caret-color: #000 !important;
    }
    .pos-discount-line{display:flex;align-items:center;justify-content:flex-start;gap:6px;flex-wrap:nowrap;white-space:nowrap}
    .pos-discount-amount{white-space:nowrap;margin-left:6px}
    .pos-discount-line .btn.btn-link{padding:0 4px;line-height:1}
    .product-btns{margin:5px -5px}
    .edit-product{white-space: break-spaces;font-size:13px;font-weight:500;text-align:left;padding:0 0!important}
    .edit-product i{color:#00cec9}
    .product-title span{font-size:12px}
    .more-options{box-shadow: -5px 0px 10px 0px rgba(44,44,44,0.3);font-size:12px;margin:10px 0;padding-left:3px;padding-right:3px}
    label{font-size:13px}
    #tbody-id tr td {font-size:13px;padding: 0}
    table,tr,td {border-collapse: collapse;}
    .top-fields{margin-top:10px;position: relative;}
    .top-fields label {background:#FFF;font-size:11px;margin-left:10px;padding:0 3px;position:absolute;top:-8px;z-index:9;}
    .top-fields input,.top-fields .btn{font-size:13px;height:37px}
    .product-grid{display: flex;flex-wrap: wrap;padding: 0;margin: 0;width: 100%;}
    .product-grid > div {border: 1px solid #e4e6fc;overflow: hidden;padding:.5rem;position: relative;max-width: 300px;min-width: 100px;vertical-align: top;width: calc(100%/4);}
    .product-grid > div p {color: #5e5873;font-size:12px;font-weight: 500;margin: 10px 0 0;min-height: 36px;display: -webkit-box;-webkit-line-clamp: 2;overflow: hidden;text-overflow: ellipsis;-webkit-box-orient: vertical}
    .product-grid > div span {font-size: 12px}
    .more-payment-options.column-5{margin:0;padding:0}
    .ui-helper-hidden-accessible{display: none;}
    #print-layout{padding: 0 0;margin: 0 0;}
    .category-img p,.brand-img p{color: #5e5873;font-size:12px;font-weight:500}
    .brand-img,.category-img{display:flex;flex-direction:column;justify-content:center;align-items:center;}
    .brand-img img{max-width:70%}
    .load-more{margin-top:15px}
    .load-more:disabled{opacity:0.5}
    .ui-helper-hidden-accessible{display:none!important}
    .btn-custom{font-size:13px;}
    @media (max-width: 500px) {
        .product-grid > div {width: calc(100%/3);}
    }
    @media (max-width: 375px) {
        .product-grid > div {width: calc(100%/2);}
    }
    @media all and (max-width:767px){
        section.pos-section {padding: 0 5px}
        nav.navbar{margin: 0 -10px}
        .pos-form{padding:0 0 !important}
        .payment-options {padding: 5px 0}
        .payment-options .column-5{margin:5px 0;}
        .payment-options .btn-sm{font-size:12px;}
        .more-payment-options, .more-payment-options .btn-group{width:100%}
        .more-payment-options.column-5{padding:0 5px;}
        .product-btns{margin:0 -15px 10px -15px}
        .product-btns .btn{font-size: 12px;}
        .more-options{margin-top: 0;}
        .transaction-list {height: 35vh;}
        .filter-window{position:fixed;}
    }

    @media print {
        .hidden-print {display: none !important;}
    }

    /* Custom Product Modal Styles */
    #customProductModal .modal-header {
        border-bottom: 2px solid rgba(102, 126, 234, 0.2);
    }
    #customProductModal .modal-content {
        border-radius: 10px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.2);
    }
    #customProductModal .form-control:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
    }
    #customProductModal .btn-success {
        transition: all 0.3s ease;
    }
    #customProductModal .btn-success:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }
    .btn-custom-product {
        transition: all 0.3s ease;
    }
    .btn-custom-product:hover {
        transform: scale(1.05);
        box-shadow: 0 3px 10px rgba(40, 167, 69, 0.3);
    }
    /* .select2, .select2-container, .select2-selection__rendered, #select2-lims_productcodeSearch-container
        {
            width: calc(100% - 80px) !important;
        } */
    #print-layout * {font-size: 10px;line-height: 20px;font-family: 'Ubuntu', sans-serif;text-transform: capitalize;}
    #print-layout .btn {padding: 7px 10px;text-decoration: none;border: none;display: block;text-align: center;margin: 7px;cursor:pointer;}

    #print-layout .btn-info {background-color: #999;color: #FFF;}

    #print-layout .btn-primary {background-color: #6449e7;color: #FFF;width: 100%;}
    #print-layout td,
    #print-layout th,
    #print-layout tr,
    #print-layout table {border-collapse: collapse;}
    #print-layout tr {border-bottom: 1px dotted #ddd;}
    #print-layout td,#print-layout th {padding: 7px 0;width: 50%;}

    #print-layout table {width: 100%;}

    #print-layout .centered {display: block;text-align: center;align-content: center;}
    #print-layout small{font-size:10px;}

    @media print {
        #print-layout * {font-size:10px!important;line-height: 20px;}
        #print-layout table {width: 100%;margin: 0 0;}
        #print-layout td,#print-layout th {padding: 5px 0;}
        #print-layout .hidden-print {display: none !important;}
    }
</style>
@endpush
@section('content')
@if($errors->has('phone_number'))
<div class="alert alert-danger alert-dismissible text-center">
    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>{{ $errors->first('phone_number') }}
</div>
@endif
@if(session()->has('message'))
<div class="alert alert-success alert-dismissible text-center"><button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>{!! session()->get('message') !!}</div>
@endif
@if(session()->has('error'))
<div class="alert alert-danger alert-dismissible text-center"><button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>{!! session()->get('error') !!}</div>
@endif
@if(session()->has('not_permitted'))
<div class="alert alert-danger alert-dismissible text-center"><button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>{{ session()->get('not_permitted') }}</div>
@endif
<section id="pos-layout" class="forms pos-section hidden-print">
    <div class="container-fluid">
        <div class="row">
            <audio id="mysoundclip1" preload="auto">
                <source src="{{url('beep/beep-timber.mp3')}}">
                </source>
            </audio>
            <audio id="mysoundclip2" preload="auto">
                <source src="{{url('beep/beep-07.mp3')}}">
                </source>
            </audio>
            <div class="col-md-12 pos-form">
                <header>
                    <nav class="navbar">

                        <a class="menu-btn" href="{{url('/dashboard')}}"><i class="dripicons-home"></i></a>
                        <ul class="nav-menu list-unstyled d-flex flex-md-row align-items-md-center">
                            <li class="nav-item ml-4 d-md-none"><a  data-toggle="collapse" href="#collapseProducts" role="button" aria-expanded="false" aria-controls="collapseProducts"><i class="fa fa-cubes"></i></a></li>
                            <li class="nav-item ml-4 d-none d-lg-block"><a id="btnFullscreen" data-toggle="tooltip" title="Full Screen"><i class="dripicons-expand"></i> Full Screen</a></li>
                            <?php
                            $general_setting_permission = $permission_list->where('name', 'general_setting')->first();
                            $general_setting_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $general_setting_permission->id],
                                ['role_id', Auth::user()->role_id]
                            ])->first();

                            $pos_setting_permission = $permission_list->where('name', 'pos_setting')->first();

                            $pos_setting_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $pos_setting_permission->id],
                                ['role_id', Auth::user()->role_id]
                            ])->first();

                            $authUser = Auth::user()->role_id;
                            ?>
                            @if($pos_setting_permission_active)
                            <li class="nav-item"><a class="dropdown-item" data-toggle="tooltip" href="{{route('setting.pos')}}" title="{{__('file.POS Setting')}}"><i class="dripicons-gear"></i> POS Settings</a> </li>
                            @endif
                            <li class="nav-item">
                                <a href="{{route('sales.printLastReciept')}}" data-toggle="tooltip" title="{{__('file.Print Last Reciept')}}"><i class="dripicons-print"></i> Print Last Reciept</a>
                            </li>
                            <li class="nav-item d-none d-lg-block">
                                <a href="" id="register-details-btn" data-toggle="tooltip" title="{{__('file.Cash Register Details')}}"><i class="dripicons-briefcase"></i> Cash Register Details</a>
                            </li>
                            <?php
                            $today_sale_permission = $permission_list->where('name', 'today_sale')->first();
                            $today_sale_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $today_sale_permission->id],
                                ['role_id', Auth::user()->role_id]
                            ])->first();

                            $today_profit_permission = $permission_list->where('name', 'today_profit')->first();
                            $today_profit_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $today_profit_permission->id],
                                ['role_id', Auth::user()->role_id]
                            ])->first();
                            ?>

                            @if($today_sale_permission_active)
                            <li class="nav-item d-none d-lg-block">
                                <a href="" id="today-sale-btn" data-toggle="tooltip" title="{{__('file.Today Sale')}}"><i class="dripicons-shopping-bag"></i> Today Sale</a>
                            </li>
                            @endif
                            @if($today_profit_permission_active)
                            <li class="nav-item d-none d-lg-block">
                                <a href="" id="today-profit-btn" data-toggle="tooltip" title="{{__('file.Today Profit')}}"><i class="dripicons-graph-line"></i> Today Profit</a>
                            </li>
                            @endif
                            @if(($alert_product + count(\Auth::user()->unreadNotifications)) > 0)
                            <li class="nav-item d-none d-lg-block" id="notification-icon">
                                <a rel="nofollow" data-toggle="tooltip" title="{{__('Notifications')}}" class="nav-link dropdown-item"><i class="dripicons-bell"></i><span class="badge badge-danger notification-number">{{$alert_product + count(\Auth::user()->unreadNotifications)}}</span>
                                    <span class="caret"></span>
                                    <span class="sr-only">Toggle Dropdown</span>
                                </a>
                                <ul class="right-sidebar" user="menu">
                                    <li class="notifications">
                                        <a href="{{route('report.qtyAlert')}}" class="btn btn-link">{{$alert_product}} product exceeds alert quantity</a>
                                    </li>
                                    @foreach(\Auth::user()->unreadNotifications as $key => $notification)
                                    <li class="notifications">
                                        <a href="#" class="btn btn-link">{{ $notification->data['message'] }}</a>
                                    </li>
                                    @endforeach
                                </ul>
                            </li>
                            @endif
                            <li class="nav-item">
                                <a rel="nofollow" data-toggle="tooltip" class="nav-link dropdown-item"><i class="dripicons-user"></i> <span>{{ucfirst(Auth::user()->name)}}</span> <i class="fa fa-angle-down"></i>
                                </a>
                                <ul class="right-sidebar">
                                    <li>
                                        <a href="{{route('user.profile', ['id' => Auth::id()])}}"><i class="dripicons-user"></i> {{__('file.profile')}}</a>
                                    </li>
                                    @if($general_setting_permission_active)
                                    <li>
                                        <a href="{{route('setting.general')}}"><i class="dripicons-gear"></i> {{__('file.settings')}}</a>
                                    </li>
                                    @endif
                                    <li>
                                        <a href="{{url('my-transactions/'.date('Y').'/'.date('m'))}}"><i class="dripicons-swap"></i> {{__('file.My Transaction')}}</a>
                                    </li>
                                    @if(Auth::user()->role_id != 5)
                                    <li>
                                        <a href="{{url('holidays/my-holiday/'.date('Y').'/'.date('m'))}}"><i class="dripicons-vibrate"></i> {{__('file.My Holiday')}}</a>
                                    </li>
                                    @endif
                                    <li>
                                        <a href="{{ route('logout') }}"
                                            onclick="event.preventDefault();
                                                        document.getElementById('logout-form').submit();"><i class="dripicons-power"></i>
                                            {{__('file.logout')}}
                                        </a>
                                        <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                                            @csrf
                                        </form>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </nav>
                </header>
                {!! Form::open(['route' => 'sales.store', 'method' => 'post', 'files' => true, 'class' => 'payment-form']) !!}
                
                @php
                if($lims_pos_setting_data)
                $keybord_active = $lims_pos_setting_data->keybord_active;
                else
                $keybord_active = 0;

                $customer_active = DB::table('permissions')
                ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                ->where([
                ['permissions.name', 'customers-add'],
                ['role_id', \Auth::user()->role_id] ])->first();
                @endphp
                <div class="row">
                    <div class="col-md-11 col-12">
                        <div class="row">
                            <div class="col-md-3 col-6">
                                <div class="form-group top-fields">
                                    <label>{{__('file.Date')}}</label>
                                    <div class="input-group">
                                        <input type="text" name="created_at" class="form-control date" value="{{date($general_setting->date_format,strtotime('now'))}}" onkeyup='saveValue(this);' />
                                    </div>
                                </div>
                            </div>
                            @if(isset(auth()->user()->warehouse_id))
                            <input type="hidden" name="warehouse_id" id="warehouse_id" value="{{auth()->user()->warehouse_id}}" />
                            @else
                            <div class="col-md-3 col-6">
                                <div class="form-group top-fields">
                                    @if(isset($lims_sale_data) && !empty($lims_sale_data) && $lims_sale_data->warehouse_id)
                                    <input type="hidden" name="warehouse_id_hidden" value="{{$lims_sale_data->warehouse_id}}">
                                    @elseif($lims_pos_setting_data)
                                    <input type="hidden" name="warehouse_id_hidden" value="{{$lims_pos_setting_data->warehouse_id}}">
                                    @endif
                                    <label>{{__('file.Warehouse')}}</label>
                                    <select required id="warehouse_id" name="warehouse_id" class="selectpicker form-control" data-live-search="true" data-live-search-style="begins" title="Select warehouse...">
                                        @foreach($lims_warehouse_list as $warehouse)
                                        <option value="{{$warehouse->id}}">{{$warehouse->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            @endif
                            @if(isset(auth()->user()->biller_id))
                            <input type="hidden" name="biller_id" id="biller_id" value="{{auth()->user()->biller_id}}" />
                            @else
                            <div class="col-md-3 col-6">
                                <div class="form-group top-fields">
                                    @if(isset($lims_sale_data) && !empty($lims_sale_data) && $lims_sale_data->biller_id)

                                    <input type="hidden" name="biller_id_hidden" value="{{$lims_sale_data->biller_id}}">
                                    @elseif($lims_pos_setting_data)
                                    <input type="hidden" name="biller_id_hidden" value="{{$lims_pos_setting_data->biller_id}}">
                                    @endif
                                    <label>{{__('file.Biller')}}</label>
                                    <select required id="biller_id" name="biller_id" class="selectpicker form-control" data-live-search="true" data-live-search-style="begins" title="Select Biller...">
                                        @foreach($lims_biller_list as $biller)
                                        <option value="{{$biller->id}}">{{$biller->name . ' (' . $biller->company_name . ')'}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            @endif
                            <div class="col-md-3 col-6">
                                <div class="form-group top-fields">
                                    @if(isset($lims_sale_data) && !empty($lims_sale_data) && $lims_sale_data->customer_id)
                                    <input type="hidden" name="customer_id_hidden" value="{{$lims_sale_data->customer_id}}">
                                    @elseif($lims_pos_setting_data)
                                    <input type="hidden" name="customer_id_hidden" value="{{$lims_pos_setting_data->customer_id}}">
                                    @endif
                                    <label>{{__('file.customer')}}</label>
                                    <div class="input-group pos">
                                        <select required name="customer_id" id="customer_id" class="selectpicker form-control" data-live-search="true" title="Select customer..." style="width: 100px">
                                            <?php
                                            $deposit = [];
                                            $points = [];
                                            ?>
                                            @foreach($lims_customer_list as $customer)
                                                @php
                                                $deposit[$customer->id] = $customer->deposit - $customer->expense;

                                                $points[$customer->id] = $customer->points;
                                                @endphp
                                                <option value="{{$customer->id}}">{{$customer->name}} @if($customer->phone_number)({{$customer->phone_number}})@endif</option>
                                            @endforeach
                                        </select>
                                        @if($customer_active)
                                        <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#addCustomer"><i class="dripicons-plus"></i></button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @if(in_array('restaurant',explode(',',$general_setting->modules)))
                            <div class="col-md-3 col-6">
                                <div class="form-group top-fields">
                                    <label>{{__('file.Service')}}</label>
                                    <div class="input-group pos">
                                        <select required id="service_id" name="service_id" class="selectpicker form-control" title="Select service...">
                                            <option value="1" selected>{{__('file.Dine In')}}</option>
                                            <option value="2">{{__('file.Take Away')}}</option>
                                            <option value="3">{{__('file.Delivery')}}</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="form-group top-fields">
                                    <label>{{__('file.table')}}</label>
                                    <div class="input-group pos">
                                        <select required id="table_id" name="table_id" class="selectpicker form-control" data-live-search="true" data-live-search-style="begins" title="Select table...">
                                            @foreach($lims_table_list as $table)
                                            <option value="{{$table->id}}">{{$table->name}} at {{$table->floor}} ( 👤 {{$table->number_of_person}})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-3 col-6">
                                <div class="form-group top-fields">
                                    <label>{{__('file.Waiter')}}</label>
                                    <div class="input-group pos">
                                        <select required id="waiter_id" name="waiter_id" class="selectpicker form-control" title="Select waiter...">
                                            @if(auth()->user()->service_staff == 1)
                                            <option value="{{auth()->user()->id}}" selected >{{auth()->user()->name}}</option>
                                            @else
                                                @foreach($waiter_list as $waiter)
                                                <option value="{{$waiter->id}}">{{$waiter->name}}</option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-1 col-12">
                        <a class="btn btn-primary btn-block more-options" data-toggle="collapse" href="#moreOptions" role="button" aria-expanded="false" aria-controls="moreOptions"><i class="dripicons-dots-3"></i></a>
                    </div>
                </div>
                <div>
                    <div class="collapse" id="moreOptions">
                        <div class="card card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <label>{{__('file.Sale Reference No.')}}</label>
                                    <div class="form-group">
                                        <input type="text" id="reference-no" name="reference_no" class="form-control" placeholder="Type reference number" onkeyup='saveValue(this);' />
                                    </div>
                                    @if($errors->has('reference_no'))
                                    <span>
                                        <strong>{{ $errors->first('reference_no') }}</strong>
                                    </span>
                                    @endif
                                </div>
                                <div class="col-md-4">
                                    <label>{{__('file.Currency')}} & {{__('file.Exchange Rate')}}</label>
                                    <div class="form-group d-flex">
                                        <div class="input-group-prepend">
                                            <select name="currency_id" id="currency" class="form-control selectpicker" data-toggle="tooltip" title="" data-original-title="Sale currency">
                                                @foreach($currency_list as $currency_data)
                                                <option value="{{$currency_data->id}}" data-rate="{{$currency_data->exchange_rate}}">{{$currency_data->code}}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <input class="form-control" type="text" id="exchange_rate" name="exchange_rate" value="{{$currency->exchange_rate}}">
                                        <div class="input-group-append">
                                            <span class="input-group-text" data-toggle="tooltip" title="" data-original-title="currency exchange rate">i</span>
                                        </div>
                                    </div>
                                </div>
                                @foreach($custom_fields as $field)
                                @if(!$field->is_admin || \Auth::user()->role_id == 1)
                                <div class="{{'col-md-'.$field->grid_value}}">
                                    <div class="form-group">
                                        <label>{{$field->name}}</label>
                                        @if($field->type == 'text')
                                        <input type="text" name="{{str_replace(' ', '_', strtolower($field->name))}}" value="{{$field->default_value}}" class="form-control" @if($field->is_required){{'required'}}@endif>
                                        @elseif($field->type == 'number')
                                        <input type="number" name="{{str_replace(' ', '_', strtolower($field->name))}}" value="{{$field->default_value}}" class="form-control" @if($field->is_required){{'required'}}@endif>
                                        @elseif($field->type == 'textarea')
                                        <textarea rows="5" name="{{str_replace(' ', '_', strtolower($field->name))}}" value="{{$field->default_value}}" class="form-control" @if($field->is_required){{'required'}}@endif></textarea>
                                        @elseif($field->type == 'checkbox')
                                        <br>
                                        <?php $option_values = explode(",", $field->option_value); ?>
                                        @foreach($option_values as $value)
                                        <label>
                                            <input type="checkbox" name="{{str_replace(' ', '_', strtolower($field->name))}}[]" value="{{$value}}" @if($value==$field->default_value){{'checked'}}@endif @if($field->is_required){{'required'}}@endif> {{$value}}
                                        </label>
                                        &nbsp;
                                        @endforeach
                                        @elseif($field->type == 'radio_button')
                                        <br>
                                        <?php $option_values = explode(",", $field->option_value); ?>
                                        @foreach($option_values as $value)
                                        <label class="radio-inline">
                                            <input type="radio" name="{{str_replace(' ', '_', strtolower($field->name))}}" value="{{$value}}" @if($value==$field->default_value){{'checked'}}@endif @if($field->is_required){{'required'}}@endif> {{$value}}
                                        </label>
                                        &nbsp;
                                        @endforeach
                                        @elseif($field->type == 'select')
                                        <?php $option_values = explode(",", $field->option_value); ?>
                                        <select class="form-control" name="{{str_replace(' ', '_', strtolower($field->name))}}" @if($field->is_required){{'required'}}@endif>
                                            @foreach($option_values as $value)
                                            <option value="{{$value}}" @if($value==$field->default_value){{'selected'}}@endif>{{$value}}</option>
                                            @endforeach
                                        </select>
                                        @elseif($field->type == 'multi_select')
                                        <?php $option_values = explode(",", $field->option_value); ?>
                                        <select class="form-control" name="{{str_replace(' ', '_', strtolower($field->name))}}[]" @if($field->is_required){{'required'}}@endif multiple>
                                            @foreach($option_values as $value)
                                            <option value="{{$value}}" @if($value==$field->default_value){{'selected'}}@endif>{{$value}}</option>
                                            @endforeach
                                        </select>
                                        @elseif($field->type == 'date_picker')
                                        <input type="text" name="{{str_replace(' ', '_', strtolower($field->name))}}" value="{{$field->default_value}}" class="form-control date" @if($field->is_required){{'required'}}@endif>
                                        @endif
                                    </div>
                                </div>
                                @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @if($lims_pos_setting_data->is_table && !in_array('restaurant',explode(',',$general_setting->modules)))
                    <div class="col-12 pl-0 pr-0">
                        <div class="form-group">
                            <select required id="table_id" name="table_id" class="selectpicker form-control" data-live-search="true" data-live-search-style="begins" title="Select table...">
                                @foreach($lims_table_list as $table)
                                <option value="{{$table->id}}">{{$table->name}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    @endif
                    <div class="col-12 pl-0 pr-0">
                        <div class="search-box form-group mb-2">
                            <div class="input-group pos">
                                <style>
                                    .select2,
                                    .select2-container,
                                    .select2-selection__rendered,
                                    #select2-lims_productcodeSearch-container {
                                        width: calc(100% - 80px) !important;
                                    }

                                    .select2-selection {
                                        display: block !important;
                                    }

                                    .selection,
                                    .select2-container .select2-selection {
                                        width: 100% !important;
                                        height: 100%;
                                    }

                                    .select2-selection__rendered {
                                        line-height: 38px !important;
                                        height: 100% !important;
                                    }
                                </style>
                                <!--<input style="border: 1px solid #7c5cc4;" type="text" name="product_code_name" id="lims_productcodeSearch" placeholder="Scan/Search product by name/code" class="form-control" />-->
                                <select class="form-control"
                                    style="width: calc(100% - 90px)!important;border: 1px solid #7c5cc4;"
                                    id="lims_productcodeSearch" name="product_code_name">
                                    {{-- <option value="">Select Product</option> --}}
                                </select>
                                <button type="button" class="btn btn-success btn-custom-product" data-toggle="modal" data-target="#customProductModal" title="Add Custom Product" style="margin-right: 2px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border: none;"><i class="fa fa-plus"></i></button>
                                <button type="button" class="btn btn-primary" onclick="barcode()"><i class="fa fa-barcode"></i></button>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive transaction-list">
                        <table id="myTable" class="table table-hover table-striped order-list table-fixed">
                            <thead>
                                <tr>
                                    <th class="col-sm-3 col-3">{{__('file.product')}}</th>
                                    <th class="col-sm-2">{{__('Brand')}}</th>
                                    <th class="col-sm-2">{{__('file.Price')}}</th>
                                    <th class="col-sm-3">{{__('file.Quantity')}}</th>
                                    <th class="col-sm-2">{{__('file.Subtotal')}}</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-id">
                                @if(isset($lims_product_sale_data))
                                <?php
                                    $temp_unit_name = [];
                                    $temp_unit_operator = [];
                                    $temp_unit_operation_value = [];
                                ?>
                                @foreach($lims_product_sale_data as $product_sale)
                                <tr>
                                    <?php
                                        $product_data = DB::table('products')->find($product_sale->product_id);
                                        
                                        // Get warehouse stock for this product
                                        $warehouse_stock = DB::table('product_warehouse')
                                            ->where('product_id', $product_sale->product_id)
                                            ->where('warehouse_id', $lims_sale_data->warehouse_id ?? 1)
                                            ->first();
                                        $product_data->in_stock = $warehouse_stock->qty ?? 0;
                                        
                                        // Get brand data
                                        $brand_data = DB::table('brands')->find($product_data->brand_id);
                                        $product_data->brand = $brand_data;
                                        
                                        if($product_sale->variant_id) {
                                            $product_variant_data = \App\Models\ProductVariant::select('id', 'item_code')->FindExactProduct($product_data->id, $product_sale->variant_id)->first();
                                            $product_data->code = $product_variant_data->item_code;
                                        }

                                        if($product_data->tax_method == 1){
                                            $product_price = $product_sale->net_unit_price + ($product_sale->discount / $product_sale->qty);
                                        }
                                        elseif ($product_data->tax_method == 2) {
                                            $product_price =($product_sale->total / $product_sale->qty) + ($product_sale->discount / $product_sale->qty);
                                        }

                                        $tax = DB::table('taxes')->where('rate',$product_sale->tax_rate)->first();
                                        $unit_name = array();
                                        $unit_operator = array();
                                        $unit_operation_value = array();
                                        if($product_data->type == 'standard'){
                                            $units = DB::table('units')->where('base_unit', $product_data->unit_id)->orWhere('id', $product_data->unit_id)->get();

                                            foreach($units as $unit) {
                                                if($product_sale->sale_unit_id == $unit->id) {
                                                    array_unshift($unit_name, $unit->unit_name);
                                                    array_unshift($unit_operator, $unit->operator);
                                                    array_unshift($unit_operation_value, $unit->operation_value);
                                                }
                                                else {
                                                    $unit_name[]  = $unit->unit_name;
                                                    $unit_operator[] = $unit->operator;
                                                    $unit_operation_value[] = $unit->operation_value;
                                                }
                                            }

                                            if($unit_operator[0] == '*'){
                                                $product_price = $product_price / $unit_operation_value[0];
                                            }
                                            elseif($unit_operator[0] == '/'){
                                                $product_price = $product_price * $unit_operation_value[0];
                                            }
                                        }
                                        else {
                                            $unit_name[] = 'n/a'. ',';
                                            $unit_operator[] = 'n/a'. ',';
                                            $unit_operation_value[] = 'n/a'. ',';
                                        }
                                        $temp_unit_name = $unit_name = implode(",",$unit_name) . ',';

                                        $temp_unit_operator = $unit_operator = implode(",",$unit_operator) .',';

                                        $temp_unit_operation_value = $unit_operation_value =  implode(",",$unit_operation_value) . ',';

                                        $product_batch_data = \App\Models\ProductBatch::select('batch_no', 'expired_date')->find($product_sale->product_batch_id);
                                    ?>
                                    <td class="col-sm-3 col-3 product-title">
                                    <strong class="edit-product btn btn-link" data-toggle="modal" data-target="#editModal">{{$product_data->name}} <i class="fa fa-edit"></i></strong><br><span>{{$product_data->code}}</span> | In Stock: <span class="in-stock">{{$product_data->in_stock}}</span>

                                    @if($product_batch_data)
                                    <br><input style="font-size:13px;padding:3px 25px 3px 10px;height:30px !important" type="text" class="form-control batch-no" value="{{$product_batch_data->batch_no}}" required/> <input type="hidden" class="product-batch-id" name="product_batch_id[]" value="{{$product_sale->product_batch_id}}"/>
                                    @else
                                    <input type="text" class="form-control batch-no d-none" disabled/> <input type="hidden" class="product-batch-id" name="product_batch_id[]"/>
                                    @endif
                                    </td>
                                    <td class="col-sm-2 product-category">{{$product_data->brand->title ?? 'N/A'}}</td>
                                    <td class="col-sm-2 product-price">{{ number_format((float)($product_sale->total / $product_sale->qty), $general_setting->decimal, '.', '')}}</td>
                                    <td class="col-sm-3"><div class="input-group"><span class="input-group-btn"><button type="button" class="ibtnDel btn btn-danger btn-sm mr-3"><i class="dripicons-cross"></i></button><button type="button" class="btn btn-default minus"><span class="dripicons-minus"></span></button></span><input type="text" name="qty[]" class="form-control qty numkey input-number" value="{{$product_sale->qty}}" step="any" required><span class="input-group-btn"><button type="button" class="btn btn-default plus"><span class="dripicons-plus"></span></button></span></div></td>
                                    <td class="col-sm-2 sub-total">{{ number_format((float)$product_sale->total, $general_setting->decimal, '.', '')}}</td>
                                    <input type="hidden" class="product-code" name="product_code[]" value="{{$product_data->code}}"/>
                                    <input type="hidden" class="product-id" name="product_id[]" value="{{$product_data->id}}"/>
                                    <input type="hidden" class="product_price" name="product_price[]" value="{{$product_price}}"/>
                                    <input type="hidden" class="net_unit_price" name="net_unit_price[]" value="{{$product_sale->net_unit_price}}" />
                                    <input type="hidden" class="discount-value" name="discount[]" value="{{$product_sale->discount}}" />
                                    <input type="hidden" class="tax-rate" name="tax_rate[]" value="{{$product_sale->tax_rate}}"/>
                                    @if($tax)
                                    <input type="hidden" class="tax-name" value="{{$tax->name}}" />
                                    @else
                                    <input type="hidden" class="tax-name" value="No Tax" />
                                    @endif
                                    <input type="hidden" class="tax-method" value="{{$product_data->tax_method}}"/>
                                    <input type="hidden" class="tax-value" name="tax[]" value="{{$product_sale->tax}}" />
                                    <input type="hidden" class="total-discount" value="{{$product_sale->discount}}">
                                    <input type="hidden" class="subtotal-value" name="subtotal[]" value="{{$product_sale->total}}" />
                                    <input type="hidden" class="sale-unit" name="sale_unit[]" value="{{$unit_name}}"/>
                                    <input type="hidden" class="sale-unit-operator" value="{{$unit_operator}}"/>
                                    <input type="hidden" class="sale-unit-operation-value" value="{{$unit_operation_value}}"/>
                                    <input type="hidden" class="imei-number" name="imei_number[]"  value="{{$product_sale->imei_number}}" />
                                </tr>
                                @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>
                    <div class="row" style="display: none;">
                        <div class="col-md-2">
                            <div class="form-group">
                                <input type="hidden" name="total_qty" value="{{$lims_sale_data->total_qty ?? 0}}" />
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <input type="hidden" name="total_discount" value="@if(isset($lims_sale_data)) {{$lims_sale_data->total_discount}} @else {{number_format(0, $general_setting->decimal, '.', '')}} @endif" />
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <input type="hidden" name="total_tax" value="@if(isset($lims_sale_data)) {{$lims_sale_data->total_tax}} @else {{number_format(0, $general_setting->decimal, '.', '')}} @endif" />
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <input type="hidden" name="total_price" value="@if(isset($lims_sale_data)) {{$lims_sale_data->total_discount}} @else {{number_format(0, $general_setting->decimal, '.', '')}} @endif" />
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <input type="hidden" name="item" value="{{$lims_sale_data->item ?? 0}}" />
                                <input type="hidden" name="order_tax" value="@if(isset($lims_sale_data)) {{$lims_sale_data->order_tax}} @else {{number_format(0, $general_setting->decimal, '.', '')}} @endif" />
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <input type="hidden" name="grand_total" value="@if(isset($lims_sale_data)) {{number_format((float)$lims_sale_data->grand_total, $general_setting->decimal, '.', '')}} @else {{number_format(0, $general_setting->decimal, '.', '')}} @endif"/>
                                <input type="hidden" name="used_points" />

                                @if(in_array('restaurant',explode(',',$general_setting->modules)))
                                <input type="hidden" name="sale_status" value="5" />
                                @else
                                <input type="hidden" name="sale_status" value="1" />
                                @endif

                                @if(isset($lims_sale_data) && $lims_sale_data->coupon_id)
                                    @php
                                        $coupon = \App\Models\Coupon::find($lims_sale_data->coupon_id)
                                    @endphp
                                    <input type="hidden" name="coupon_active" value="1">
                                @else
                                    <input type="hidden" name="coupon_active">
                                @endif
                                <input type="hidden" name="coupon_id" value="{{$lims_sale_data->coupon_id ?? ''}}">
                                <input type="hidden" name="coupon_discount" value="{{$lims_sale_data->coupon_discount ?? 0}}"/>

                                <input type="hidden" name="pos" value="1" />
                                <input type="hidden" name="draft" value="0" />
                            </div>
                        </div>
                    </div>
                    <div class="col-12 totals" style="background-color:#f5f6f7;border-top: 2px solid #ebe9f1;padding-bottom: 7px;padding-top: 7px;">
                        <div class="row">
                            <div class="col-sm-3 col-3" style="font-size: 18px;">
                                <strong class="totals-title" style="width: 150px;">{{__('file.Items')}}</strong>
                                <strong id="item">{{$lims_sale_data->item ?? count($lims_product_sale_data)}} ({{$lims_sale_data->total_qty ?? array_sum(array_column($lims_product_sale_data->toArray(), 'qty'))}})</strong>
                            </div>
                            <div class="col-sm-3 col-3" style="font-size: 18px;">
                                <strong class="totals-title" style="width: 150px;">{{__('file.Total')}}</strong><strong id="subtotal">@if(isset($lims_sale_data)) {{number_format((float)$lims_sale_data->total_price, $general_setting->decimal, '.', '')}} @else {{number_format((float)array_sum(array_column($lims_product_sale_data->toArray(), 'total')), $general_setting->decimal, '.', '')}} @endif</strong>
                            </div>
                            <div class="col-sm-4 col-6" style="font-size: 18px;">
                                <div class="pos-discount-line">
                                    <strong class="totals-title">{{__('file.Discount')}} <button type="button" class="btn btn-link btn-sm" data-toggle="modal" data-target="#order-discount-modal"><i class="dripicons-document-edit"></i></button> <span id="discount-percent">@if(isset($lims_sale_data) && ($lims_sale_data->order_discount_type ?? null) == 'Percentage') ({{number_format((float)($lims_sale_data->order_discount_value ?? 0), $general_setting->decimal, '.', '')}}%) @endif</span><span id="discount" class="pos-discount-amount">@if(isset($lims_sale_data)) {{number_format((float)$lims_sale_data->order_discount, $general_setting->decimal, '.', '')}} @else {{number_format(0, $general_setting->decimal, '.', '')}} @endif</span></strong>
                                </div>
                            </div>
                            <!--<div class="col-sm-4 col-6" style="font-size: 18px;">-->
                            <!--    <strong class="totals-title" style="width: 150px;">{{__('file.Coupon')}} <button type="button" class="btn btn-link btn-sm" data-toggle="modal" data-target="#coupon-modal"><i class="dripicons-document-edit"></i></button></strong><strong id="coupon-text">@if(isset($lims_sale_data)) {{number_format((float)$lims_sale_data->coupon_discount, $general_setting->decimal, '.', '')}} @else {{number_format(0, $general_setting->decimal, '.', '')}} @endif</strong>-->
                            <!--</div>-->
                            <!--<div class="col-sm-4 col-6" style="font-size: 18px;">-->
                            <!--    <strong class="totals-title" style="width: 150px;">{{__('file.Tax')}} <button type="button" class="btn btn-link btn-sm" data-toggle="modal" data-target="#order-tax"><i class="dripicons-document-edit"></i></button></strong><strong id="tax">@if(isset($lims_sale_data)) {{number_format((float)$lims_sale_data->order_tax, $general_setting->decimal, '.', '')}} @else {{number_format(0, $general_setting->decimal, '.', '')}} @endif</strong>-->
                            <!--</div>-->
                            <!--<div class="col-sm-4 col-6" style="font-size: 18px;">-->
                            <!--    <strong class="totals-title" style="width: 150px;">{{__('file.Shipping')}} <button type="button" class="btn btn-link btn-sm" data-toggle="modal" data-target="#shipping-cost-modal"><i class="dripicons-document-edit"></i></button></strong><strong id="shipping-cost">@if(isset($lims_sale_data)) {{number_format((float)$lims_sale_data->shipping_cost, $general_setting->decimal, '.', '')}} @else {{number_format(0, $general_setting->decimal, '.', '')}} @endif</strong>-->
                            <!--</div>-->
                        </div>
                    </div>
                </div>
                <div class="payment-amount d-none d-md-block" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                    <h2 style="font-weight: bold;color: white;">{{__('file.grand total')}} <span id="grand-total">@if(isset($lims_sale_data)) {{number_format((float)$lims_sale_data->grand_total, $general_setting->decimal, '.', '')}} @else {{number_format((float)array_sum(array_column($lims_product_sale_data->toArray(), 'total')), $general_setting->decimal, '.', '')}} @endif</span></h2>
                </div>
                <div class="payment-options" style="justify-content: center; display: flex;">
                    <div class="column-5">
                        <button style="background-color: #205781;line-height: 30px;font-size:16px;padding: 10px 20px;text-transform: uppercase;" type="button" class="btn btn-sm btn-custom" data-toggle="modal" data-target="#recentTransaction">{{trans('file.Recent Transaction')}}</button>
                    </div>
                    <div class="column-5">
                        <button style="background-color: #FFB433;line-height: 30px;font-size:16px;padding: 10px 20px;text-transform: uppercase;" type="button" class="btn btn-sm btn-custom" id="draft-btn"><i class="dripicons-flag"></i> {{trans('file.Draft')}}</button>
                    </div>
                    <div class="column-5">
                        <button style="background-color: #D84040;line-height: 30px;font-size:16px;padding: 10px 20px;text-transform: uppercase;" type="button" class="btn btn-sm btn-custom" id="cancel-btn" onclick="return confirmCancel()"><i class="fa fa-close"></i> {{trans('file.Cancel')}}</button>
                    </div>
                    <div class="column-5 more-payment-options">
                        @if(in_array("cash",$options))
                        <div class="column-5 w-100">
                            <button style="background: #65B741; min-width: 182px;line-height: 30px;font-size:16px;padding: 10px 20px;text-transform: uppercase;" type="button" class="btn btn-sm btn-custom payment-btn" data-toggle="modal" data-target="#add-payment" id="cash-btn"><i class="fa fa-money"></i> {{trans('file.Cash')}}</button>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- payment modal -->
                <div id="add-payment" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 id="exampleModalLabel" class="modal-title">{{__('file.Finalize Sale')}}</h5>
                                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                            </div>
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-md-10" id="payment-select-row">
                                        <div class="row">
                                            <div class="col-md-3 col-6 mt-1 paying-amount-container">
                                                <label>{{__('file.Paying Amount')}} *</label>
                                                <input type="text" name="paid_amount[]" value="0" class="form-control paid_amount numkey" step="any">
                                            </div>
                                            <div class="col-md-3 col-6 mt-1">
                                                <input type="hidden" name="paid_by_id[]">
                                                <label>{{__('file.Paid By')}}</label>
                                                <select name="paid_by_id_select[]" class="form-control selectpicker">
                                                    @if(in_array("cash",$options))
                                                    <option value="1">Cash</option>
                                                    @endif
                                                    @if(in_array("gift_card",$options))
                                                    <option value="2">Gift Card</option>
                                                    @endif
                                                    @if(in_array("card",$options))
                                                    <option value="3">Credit Card</option>
                                                    @endif
                                                    @if(in_array("cheque",$options))
                                                    <option value="4">Cheque</option>
                                                    @endif
                                                    @if(in_array("deposit",$options))
                                                    <option value="6">Deposit</option>
                                                    @endif
                                                    @if($lims_reward_point_setting_data && $lims_reward_point_setting_data->is_active)
                                                    <option value="7">Points</option>
                                                    @endif
                                                </select>
                                            </div>
                                            <div class="col-md-3 col-6 mt-1 cash-received-container">
                                                <label id="received-paying">{{__('file.Cash Received')}} *</label>
                                                <input type="text" name="paying_amount[]" class="form-control paying_amount numkey" required step="any">
                                            </div>
                                        </div>
                                        <div class="row add-more-row mt-2">
                                            <div class="col-md-12 text-center"><button class="btn btn-info add-more">+ {{__('file.Add More Payment')}}</button></div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12 mt-1">
                                                <label>{{__('file.Payment Receiver')}}</label>
                                                <input type="text" name="payment_receiver" class="form-control">
                                            </div>
                                            <div class="form-group col-md-12">
                                                <label>{{__('file.Payment Note')}}</label>
                                                <textarea id="payment_note" rows="2" class="form-control" name="payment_note"></textarea>
                                            </div>
                                            <div class="col-md-6 form-group">
                                                <label>{{__('file.Sale Note')}}</label>
                                                <textarea rows="3" class="form-control" name="sale_note"></textarea>
                                            </div>
                                            <div class="col-md-6 form-group">
                                                <label>{{__('file.Staff Note')}}</label>
                                                <textarea rows="3" class="form-control" name="staff_note"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2 p-2 bg-info text-light pt-4 pb-4">
                                        <div class="mt-4">
                                            <h2>Total Payable</h2>
                                            <p class="total_payable text-light"></p>
                                        </div>
                                        <div class="mt-4">
                                            <h2>Total Paying</h2>
                                            <p class="total_paying text-light">0.00</p>
                                        </div>
                                        <div class="mt-4">
                                            <h2>Change</h2>
                                            <p class="change text-light">0.00</p>
                                        </div>
                                        <div class="mt-4">
                                            <h2>Due</h2>
                                            <p class="due text-light">0.00</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="mt-3">
                                            <button id="submit-btn" type="button" class="btn btn-primary">{{__('file.submit')}}</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- order_discount modal -->
                <div id="order-discount-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">{{__('file.Order Discount')}}</h5>
                                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                            </div>
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label>{{__('file.Order Discount Type')}}</label>
                                        <select id="order-discount-type" name="order_discount_type_select" class="form-control">
                                            <option value="Flat">{{__('file.Flat')}}</option>
                                            <option value="Percentage">{{__('file.Percentage')}}</option>
                                        </select>
                                        <input type="hidden" name="order_discount_type">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>{{__('file.Value')}}</label>
                                        <input type="text" name="order_discount_value" class="form-control numkey" id="order-discount-val" onkeyup='saveValue(this);'>
                                        <input type="hidden" name="order_discount" class="form-control" id="order-discount" onkeyup='saveValue(this);'>
                                    </div>
                                </div>
                                <button type="button" name="order_discount_btn" class="btn btn-primary" data-dismiss="modal">{{__('file.submit')}}</button>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- coupon modal -->
                <div id="coupon-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">{{__('file.Coupon Code')}}</h5>
                                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                            </div>
                            <div class="modal-body">
                                <div class="form-group">
                                    <input type="text" id="coupon-code" class="form-control" placeholder="Type Coupon Code...">
                                </div>
                                <button type="button" class="btn btn-primary coupon-check" data-dismiss="modal">{{__('file.submit')}}</button>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- order_tax modal -->
                <div id="order-tax" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">{{__('file.Order Tax')}}</h5>
                                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                            </div>
                            <div class="modal-body">
                                <div class="form-group">
                                    <input type="hidden" name="order_tax_rate">
                                    <select class="form-control" name="order_tax_rate_select" id="order-tax-rate-select">
                                        <option value="0">No Tax</option>
                                        @foreach($lims_tax_list as $tax)
                                        <option value="{{$tax->rate}}">{{$tax->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="button" name="order_tax_btn" class="btn btn-primary" data-dismiss="modal">{{__('file.submit')}}</button>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- shipping_cost modal -->
                <div id="shipping-cost-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">{{__('file.Shipping Cost')}}</h5>
                                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                            </div>
                            <div class="modal-body">
                                <div class="form-group">
                                    <input type="text" name="shipping_cost" class="form-control numkey" id="shipping-cost-val" step="any" onkeyup='saveValue(this);'>
                                </div>
                                <button type="button" name="shipping_cost_btn" class="btn btn-primary" data-dismiss="modal">{{__('file.submit')}}</button>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- custom product modal -->
                <div id="customProductModal" tabindex="-1" role="dialog" aria-labelledby="customProductModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                                <h5 id="customProductModalLabel" class="modal-title" style="color: white;"><i class="fa fa-plus-circle"></i> Add Custom Product</h5>
                                <button type="button" data-dismiss="modal" aria-label="Close" class="close" style="color: white; opacity: 1;"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                            </div>
                            <div class="modal-body">
                                <form id="customProductForm">
                                    <div class="form-group">
                                        <label for="custom_product_name"><strong>Product Name *</strong></label>
                                        <input type="text" id="custom_product_name" name="custom_product_name" class="form-control" placeholder="Enter product name" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="custom_product_price"><strong>Price *</strong></label>
                                        <input type="number" id="custom_product_price" name="custom_product_price" class="form-control numkey" step="any" min="0" placeholder="0.00" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="custom_product_brand"><strong>Brand (Optional)</strong></label>
                                        <input type="text" id="custom_product_brand" name="custom_product_brand" class="form-control" placeholder="Enter brand name">
                                    </div>
                                    <div class="form-group">
                                        <label for="custom_product_qty"><strong>Quantity *</strong></label>
                                        <input type="number" id="custom_product_qty" name="custom_product_qty" class="form-control numkey" step="any" min="0.01" value="1" required>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                <button type="button" class="btn btn-success" id="addCustomProductBtn" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none;">
                                    <i class="fa fa-check"></i> Add to Bill
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {!! Form::close() !!}

                {{-- invoice modal start --}}
                <div id="invoice-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                            </div>
                            <div id="invoice-modal-content" class="modal-body">
                            </div>
                        </div>
                    </div>
                </div>
                {{-- invoice modal end --}}

                <!-- product edit modal -->
                <div id="editModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 id="modal_header" class="modal-title"></h5>
                                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                            </div>
                            <div class="modal-body">
                                <form>
                                    <div class="row modal-element">
                                        <div class="col-md-4 form-group">
                                            <label>{{__('file.Quantity')}}</label>
                                            <input type="text" name="edit_qty" class="form-control numkey">
                                        </div>
                                        <div class="col-md-4 form-group">
                                            <label>{{__('file.Unit Discount')}}</label>
                                            <input type="text" name="edit_discount" class="form-control numkey">
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{__('file.Price Option')}}</strong> </label>
                                                <div class="input-group">
                                                    <select class="form-control selectpicker" name="price_option" class="price-option">
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 form-group">
                                            <label>{{__('file.Unit Price')}}</label>
                                            <input type="text" name="edit_unit_price" class="form-control numkey" step="any">
                                        </div>
                                        <?php
                                        $tax_name_all[] = 'No Tax';
                                        $tax_rate_all[] = 0;
                                        foreach ($lims_tax_list as $tax) {
                                            $tax_name_all[] = $tax->name;
                                            $tax_rate_all[] = $tax->rate;
                                        }
                                        ?>
                                        <div class="col-md-4 form-group">
                                            <label>{{__('file.Tax Rate')}}</label>
                                            <select name="edit_tax_rate" class="form-control selectpicker">
                                                @foreach($tax_name_all as $key => $name)
                                                <option value="{{$key}}">{{$name}}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div id="edit_unit" class="col-md-4 form-group">
                                            <label>{{__('file.Product Unit')}}</label>
                                            <select name="edit_unit" class="form-control selectpicker">
                                            </select>
                                        </div>
                                        <div class="col-md-4 form-group">
                                            <label>{{__('file.Cost')}}</label>
                                            <p id="product-cost"></p>
                                        </div>
                                    </div>
                                    <button type="button" name="update_btn" class="btn btn-primary">{{__('file.update')}}</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- add customer modal -->
                <div id="addCustomer" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                        <div class="modal-content">
                            {!! Form::open(['route' => 'customer.store', 'method' => 'post', 'files' => true, 'id' => 'customer-form']) !!}
                            <div class="modal-header">
                                <h5 id="exampleModalLabel" class="modal-title">{{__('file.Add Customer')}}</h5>
                                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                            </div>
                            <div class="modal-body">
                                <p class="italic"><small>{{__('file.The field labels marked with * are required input fields')}}.</small></p>
                                <div class="form-group">
                                    <label>{{__('file.Customer Group')}} *</strong> </label>
                                    <select required class="form-control selectpicker" name="customer_group_id">
                                        @foreach($lims_customer_group_all as $customer_group)
                                        <option value="{{$customer_group->id}}">{{$customer_group->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>{{__('file.name')}} *</strong> </label>
                                    <input type="text" name="customer_name" required class="form-control">
                                </div>
                                <div class="form-group">
                                    <label>{{__('file.Email')}}</label>
                                    <input type="text" name="email" placeholder="example@example.com" class="form-control">
                                </div>
                                <div class="form-group">
                                    <label>{{__('file.Phone Number')}} *</label>
                                    <input type="text" name="phone_number" required class="form-control">
                                </div>
                                <div class="form-group">
                                    <label>{{__('file.Address')}}</label>
                                    <input type="text" name="address" required class="form-control">
                                </div>
                                <div class="form-group">
                                    <label>{{__('file.City')}}</label>
                                    <input type="text" name="city" required class="form-control">
                                </div>
                                <div class="form-group">
                                    <label>{{__('file.Due Limit')}}</label>
                                    <input type="number" name="due_limit" step="any" value="0" class="form-control">
                                </div>
                                <div class="form-group">
                                    <input type="hidden" name="pos" value="1">
                                    <button type="button" class="btn btn-primary customer-submit-btn">{{__('file.submit')}}</button>

                                </div>
                            </div>
                            {{ Form::close() }}
                        </div>
                    </div>
                </div>
                <!-- recent transaction modal -->
                <div id="recentTransaction" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 id="exampleModalLabel" class="modal-title">{{__('file.Recent Transaction')}}
                                    <div class="badge badge-primary">{{__('file.latest')}} 10</div>
                                </h5>
                                <button type="button" class="btn btn-sm btn-info mr-2" onclick="refreshRecentTransactions()" title="Refresh">
                                    <i class="dripicons-refresh"></i>
                                </button>
                                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                            </div>
                            <div class="modal-body">
                                <ul class="nav nav-tabs" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active" href="#sale-latest" role="tab" data-toggle="tab">{{__('file.Sale')}}</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" href="#draft-latest" role="tab" data-toggle="tab">{{__('file.Draft')}}</a>
                                    </li>
                                </ul>
                                <div class="tab-content">
                                    <div role="tabpanel" class="tab-pane show active" id="sale-latest">
                                        <div class="table-responsive">
                                            <table class="table">
                                                <thead>
                                                    <tr>
                                                        <th>{{__('file.date')}}</th>
                                                        <th>{{__('file.reference')}}</th>
                                                        <th>{{__('file.customer')}}</th>
                                                        <th>{{__('file.grand total')}}</th>
                                                        <th>{{__('file.action')}}</th>
                                                    </tr>
                                                </thead>
                                                <tbody>

                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div role="tabpanel" class="tab-pane fade" id="draft-latest">
                                        <div class="table-responsive">
                                            <table class="table">
                                                <thead>
                                                    <tr>
                                                        <th>{{__('file.date')}}</th>
                                                        <th>{{__('file.reference')}}</th>
                                                        <th>{{__('file.customer')}}</th>
                                                        <th>{{__('file.grand total')}}</th>
                                                        <th>{{__('file.action')}}</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sale detaisl -->
                <div id="get-sale-details" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                        <div class="modal-content">
                            <div class="container mt-3 pb-2 border-bottom">
                                <div class="row">
                                    <div class="col-md-6 d-print-none">
                                        <button id="print-btn" type="button" class="btn btn-default btn-sm"><i class="dripicons-print"></i> {{__('file.Print')}}</button>

                                        {{ Form::open(['route' => 'sale.sendmail', 'method' => 'post', 'class' => 'sendmail-form'] ) }}
                                            <input type="hidden" name="sale_id">
                                            <button class="btn btn-default btn-sm d-print-none"><i class="dripicons-mail"></i> {{__('file.Email')}}</button>
                                        {{ Form::close() }}
                                    </div>
                                    <div class="col-md-6 d-print-none">
                                        <button type="button" id="close-btn" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                                    </div>
                                    <div class="col-md-4 text-left">
                                        <img src="{{url('logo', $general_setting->site_logo)}}" width="90px;">
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <h3 id="exampleModalLabel" class="modal-title container-fluid">{{$general_setting->site_title}}</h3>
                                    </div>
                                    <div class="col-md-4 text-right">
                                        <i style="font-size: 15px;">{{__('file.Sale Details')}}</i>
                                    </div>
                                </div>
                            </div>
                            <div id="sale-content" class="modal-body">
                            </div>
                            <br>
                            <table class="table table-bordered product-sale-list">
                                <thead>
                                    <th>#</th>
                                    <th>{{__('file.product')}}</th>
                                    <th>{{__('file.Batch No')}}</th>
                                    <th>{{__('file.Qty')}}</th>
                                    <th>{{__('file.Returned')}}</th>
                                    <th>{{__('file.Unit Price')}}</th>
                                    <th>{{__('file.Tax')}}</th>
                                    <th>{{__('file.Discount')}}</th>
                                    <th>{{__('file.Subtotal')}}</th>
                                    <th>{{__('file.Delivered')}}</th>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                            <div id="sale-footer" class="modal-body"></div>
                        </div>
                    </div>
                </div>
                <!-- add cash register modal -->
                <!--<div id="cash-register-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">-->
                <!--    <div role="document" class="modal-dialog">-->
                <!--        <div class="modal-content">-->
                <!--            {!! Form::open(['route' => 'cashRegister.store', 'method' => 'post']) !!}-->
                <!--            <div class="modal-header">-->
                <!--                <h5 id="exampleModalLabel" class="modal-title">{{__('file.Add Cash Register')}}</h5>-->
                <!--                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>-->
                <!--            </div>-->
                <!--            <div class="modal-body">-->
                <!--                <p class="italic"><small>{{__('file.The field labels marked with * are required input fields')}}.</small></p>-->
                <!--                <div class="row">-->
                <!--                    <div class="col-md-6 form-group warehouse-section">-->
                <!--                        <label>{{__('file.Warehouse')}} *</strong> </label>-->
                <!--                        <select required name="warehouse_id" class="selectpicker form-control" data-live-search="true" data-live-search-style="begins" title="Select warehouse...">-->
                <!--                            @foreach($lims_warehouse_list as $warehouse)-->
                <!--                            <option value="{{$warehouse->id}}">{{$warehouse->name}}</option>-->
                <!--                            @endforeach-->
                <!--                        </select>-->
                <!--                    </div>-->
                <!--                    <div class="col-md-6 form-group">-->
                <!--                        <label>{{__('file.Cash in Hand')}} *</strong> </label>-->
                <!--                        <input type="number" step="any" name="cash_in_hand" required class="form-control">-->
                <!--                    </div>-->
                <!--                    <div class="col-md-12 form-group">-->
                <!--                        <button type="submit" class="btn btn-primary">{{__('file.submit')}}</button>-->
                <!--                    </div>-->
                <!--                </div>-->
                <!--            </div>-->
                <!--            {{ Form::close() }}-->
                <!--        </div>-->
                <!--    </div>-->
                <!--</div>-->
                <!-- cash register details modal -->
                <div id="register-details-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 id="exampleModalLabel" class="modal-title">{{__('file.Cash Register Details')}}</h5>
                                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                            </div>
                            <div class="modal-body">
                                <p>{{__('file.Please review the transaction and payments.')}}</p>
                                <div class="row">
                                    <div class="col-md-12">
                                        <table class="table table-hover">
                                            <tbody>
                                                <tr>
                                                    <td>{{__('file.Cash in Hand')}}:</td>
                                                    <td id="cash_in_hand" class="text-right">0</td>
                                                </tr>
                                                <tr>
                                                    <td>{{__('file.Total Sale Amount')}}:</td>
                                                    <td id="total_sale_amount" class="text-right"></td>
                                                </tr>
                                                <tr>
                                                    <td>{{__('file.Total Payment')}}:</td>
                                                    <td id="total_payment" class="text-right"></td>
                                                </tr>
                                                @if(in_array("cash",$options))
                                                <tr>
                                                    <td>{{__('file.Cash Payment')}}:</td>
                                                    <td id="cash_payment" class="text-right"></td>
                                                </tr>
                                                @endif
                                                @if(in_array("card",$options))
                                                <tr>
                                                    <td>{{__('file.Credit Card Payment')}}:</td>
                                                    <td id="credit_card_payment" class="text-right"></td>
                                                </tr>
                                                @endif
                                                @if(in_array("cheque",$options))
                                                <tr>
                                                    <td>{{__('file.Cheque Payment')}}:</td>
                                                    <td id="cheque_payment" class="text-right"></td>
                                                </tr>
                                                @endif
                                                @if(in_array("gift_card",$options))
                                                <tr>
                                                    <td>{{__('file.Gift Card Payment')}}:</td>
                                                    <td id="gift_card_payment" class="text-right"></td>
                                                </tr>
                                                @endif
                                                @if(in_array("deposit",$options))
                                                <tr>
                                                    <td>{{__('file.Deposit Payment')}}:</td>
                                                    <td id="deposit_payment" class="text-right"></td>
                                                </tr>
                                                @endif
                                                @if(in_array("paypal",$options) && (strlen(env('PAYPAL_LIVE_API_USERNAME'))>0) && (strlen(env('PAYPAL_LIVE_API_PASSWORD'))>0) && (strlen(env('PAYPAL_LIVE_API_SECRET'))>0))
                                                <tr>
                                                    <td>{{__('file.Paypal Payment')}}:</td>
                                                    <td id="paypal_payment" class="text-right"></td>
                                                </tr>
                                                @endif
                                                <tr>
                                                    <td>{{__('file.Total Sale Return')}}:</td>
                                                    <td id="total_sale_return" class="text-right"></td>
                                                </tr>
                                                <tr>
                                                    <td>{{__('file.Total Expense')}}:</td>
                                                    <td id="total_expense" class="text-right"></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>{{__('file.Total Cash')}}:</strong></td>
                                                    <td id="total_cash" class="text-right"></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="col-md-6" id="closing-section">
                                        <form action="{{route('cashRegister.close')}}" method="POST">
                                            @csrf
                                            <input type="hidden" name="cash_register_id">
                                            <button type="submit" class="btn btn-primary">{{__('file.Close Register')}}</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- today sale modal -->
                <div id="today-sale-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 id="exampleModalLabel" class="modal-title">{{__('file.Today Sale')}}</h5>
                                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                            </div>
                            <div class="modal-body">
                                <p>{{__('file.Please review the transaction and payments.')}}</p>
                                <div class="row">
                                    <div class="col-md-12">
                                        <table class="table table-hover">
                                            <tbody>
                                                <tr>
                                                    <td>{{__('file.Total Sale Amount')}}:</td>
                                                    <td class="total_sale_amount text-right"></td>
                                                </tr>
                                                <tr>
                                                    <td>{{__('file.Cash Payment')}}:</td>
                                                    <td class="cash_payment text-right"></td>
                                                </tr>
                                                <tr>
                                                    <td>{{__('file.Credit Card Payment')}}:</td>
                                                    <td class="credit_card_payment text-right"></td>
                                                </tr>
                                                <tr>
                                                    <td>{{__('file.Cheque Payment')}}:</td>
                                                    <td class="cheque_payment text-right"></td>
                                                </tr>
                                                <tr>
                                                    <td>{{__('file.Gift Card Payment')}}:</td>
                                                    <td class="gift_card_payment text-right"></td>
                                                </tr>
                                                <tr>
                                                    <td>{{__('file.Deposit Payment')}}:</td>
                                                    <td class="deposit_payment text-right"></td>
                                                </tr>
                                                @if(in_array("paypal",$options) && (strlen(env('PAYPAL_LIVE_API_USERNAME'))>0) && (strlen(env('PAYPAL_LIVE_API_PASSWORD'))>0) && (strlen(env('PAYPAL_LIVE_API_SECRET'))>0))
                                                <tr>
                                                    <td>{{__('file.Paypal Payment')}}:</td>
                                                    <td class="paypal_payment text-right"></td>
                                                </tr>
                                                @endif
                                                <tr>
                                                    <td>{{__('file.Total Payment')}}:</td>
                                                    <td class="total_payment text-right"></td>
                                                </tr>
                                                <tr>
                                                    <td>{{__('file.Total Sale Return')}}:</td>
                                                    <td class="total_sale_return text-right"></td>
                                                </tr>
                                                <tr>
                                                    <td>{{__('file.Total Expense')}}:</td>
                                                    <td class="total_expense text-right"></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>{{__('file.Total Cash')}}:</strong></td>
                                                    <td class="total_cash text-right"></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- today profit modal -->
                <div id="today-profit-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 id="exampleModalLabel" class="modal-title">{{__('file.Today Profit')}}</h5>
                                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                            </div>
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <select required name="warehouseId" class="form-control">
                                            <option value="0">{{__('file.All Warehouse')}}</option>
                                            @foreach($lims_warehouse_list as $warehouse)
                                            <option value="{{$warehouse->id}}">{{$warehouse->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-12 mt-2">
                                        <table class="table table-hover">
                                            <tbody>
                                                <tr>
                                                    <td>{{__('file.Product Revenue')}}:</td>
                                                    <td class="product_revenue text-right"></td>
                                                </tr>
                                                <tr>
                                                    <td>{{__('file.Product Cost')}}:</td>
                                                    <td class="product_cost text-right"></td>
                                                </tr>
                                                <tr>
                                                    <td>{{__('file.Expense')}}:</td>
                                                    <td class="expense_amount text-right"></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>{{__('file.Profit')}}:</strong></td>
                                                    <td class="profit text-right"></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</section>

<section id="print-layout" class="">
    
</section>

<div style="width:100%;max-width:350px;position:fixed;top:5%;left:50%;transform:translateX(-50%);z-index:999">
    <button type="button" class="btn btn-danger" id="closeScannerBtn" style="display:none"><i class="fa fa-close"></i></button> 
    <div id="reader" style="width:100%;"></div>
</div>

@endsection


@push('scripts')
<script src="{{ asset('js/html-qr-code.js') }}"></script>
<script>
        var current_customer_due = 0;
        var current_customer_due_limit = 0;
        const closeScannerBtn = document.getElementById("closeScannerBtn");
        const scanner = document.getElementById("reader");
        const html5Qrcode = new Html5Qrcode('reader');
        
        
          function barcode() {
            const qrCodeSuccessCallback = (decodedText) => {
                if (decodedText) {
                    $('#lims_productcodeSearch').val(decodedText).trigger('change');
                    html5Qrcode.stop();
                    closeScannerBtn.style.display = "none";
                }
            };

            const config = {
                fps: 30,
                qrbox: { width: 300, height: 100 }
            };

            html5Qrcode.start({ facingMode: "environment" }, config, qrCodeSuccessCallback);
            closeScannerBtn.style.display = "inline-block";
        }

        closeScannerBtn.addEventListener("click", () => {
            closeScannerBtn.style.display = "none";
            html5Qrcode.stop();
        });

        var currentSearchTerm = '';
        $('#lims_productcodeSearch').select2({
            ajax: {
                url: '/products/get-search-library',
                dataType: 'json',
                delay: 200,
                data: params => {
                    currentSearchTerm = params.term || '';
                    return {
                        _token: "{{ csrf_token() }}",
                        search: params.term || ''
                    };
                },
                processResults: function (data) {
                    var results = data.map(item => ({
                        id: item.id,
                        text: `${item.name} | ${item.code}`,
                        name: item.name,
                        code: item.code,
                        price: item.price,
                        cost: item.cost,
                        quantity: item.quantity,
                        category: item.category,
                        brand: item.brand
                    }));
                    
                    // Add custom product option if no results found
                    if (results.length === 0 && currentSearchTerm.trim().length > 0) {
                        results.push({
                            id: 'custom_product',
                            text: 'Add Custom Product',
                            name: 'Add Custom Product',
                            code: '',
                            price: '',
                            cost: '',
                            quantity: '',
                            category: '',
                            brand: '',
                            isCustom: true,
                            searchTerm: currentSearchTerm
                        });
                    }
                    
                    return { results: results };
                },
                cache: true
            },
            placeholder: 'Scan/Search product by name/code',
            minimumInputLength: 1,
            templateResult: function(item) {
                if (item.isCustom) {
                    return '<div style="padding: 10px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-align: center; font-weight: bold; border-radius: 5px;"><i class="fa fa-plus-circle"></i> ' + item.text + '</div>';
                }
                return formatProductResult(item);
            },
            templateSelection: item => item.name || item.text,
            escapeMarkup: markup => markup
        });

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
            
            // Check if custom product option was selected
            if (item.isCustom || item.id === 'custom_product') {
                $('#customProductModal').modal('show');
                // Pre-fill product name if user typed something
                if (item.searchTerm && item.searchTerm.trim() !== 'Add Custom Product') {
                    $('#custom_product_name').val(item.searchTerm.trim());
                    $('#custom_product_price').focus();
                } else {
                    $('#custom_product_name').focus();
                }
                $(this).val(null).trigger('change');
                return;
            }
            
            const formatted = `${item.id}| ${item.name} | Qty: ${item.quantity} |0`;
            productSearch(formatted);
            $(this).val(null).trigger('change');
        });

        $('#lims_productcodeSearch').on('select2:close', function () {
            $('#product-search-header').remove();
        });

        // Custom Product Handler
        $('#addCustomProductBtn').on('click', function() {
            var productName = $('#custom_product_name').val().trim();
            var productPrice = parseFloat($('#custom_product_price').val());
            var productBrand = $('#custom_product_brand').val().trim() || '';
            var productQty = parseFloat($('#custom_product_qty').val()) || 1;

            // Validation
            if (!productName) {
                alert('Please enter product name');
                $('#custom_product_name').focus();
                return;
            }
            if (!productPrice || productPrice <= 0) {
                alert('Please enter a valid price');
                $('#custom_product_price').focus();
                return;
            }
            if (!productQty || productQty <= 0) {
                alert('Please enter a valid quantity');
                $('#custom_product_qty').focus();
                return;
            }

            // Generate a unique code for custom product (without CUSTOM- prefix)
            var customCode = Date.now().toString();

            // Create data array similar to regular product format
            // Format: [name, code, price, tax_rate, tax_name, tax_method, unit_name, unit_operator, unit_operation_value, product_id, warehouse_id, is_warehouse_price, batch_no, is_imei, is_variant, qty, wholesale_price, cost, imei_number, brand]
            var customProductData = [
                productName,                    // 0: name
                customCode,                     // 1: code
                productPrice,                   // 2: price
                0,                              // 3: tax_rate
                '',                             // 4: tax_name
                'Exclusive',                    // 5: tax_method
                'pcs',                          // 6: unit_name
                '*',                            // 7: unit_operator
                1,                              // 8: unit_operation_value
                0,                              // 9: product_id (0 for custom)
                0,                              // 10: warehouse_id
                false,                          // 11: is_warehouse_price
                '',                             // 12: batch_no
                false,                          // 13: is_imei
                false,                          // 14: is_variant
                productQty,                     // 15: qty
                0,                              // 16: wholesale_price
                productPrice,                   // 17: cost
                '',                             // 18: imei_number
                productBrand                    // 19: brand
            ];

            // Add custom product to cart
            try {
                var success = addCustomProductToCart(customProductData);
                
                // If successfully added, reset form and close modal
                if (success !== false) {
                    // Reset form
                    $('#custom_product_name').val('');
                    $('#custom_product_price').val('');
                    $('#custom_product_brand').val('');
                    $('#custom_product_qty').val(1);
                    
                    // Close modal
                    $('#customProductModal').modal('hide');
                }
            } catch (error) {
                console.error('Error adding custom product:', error);
                // Still close modal even if there's an error
                $('#customProductModal').modal('hide');
            }
        });

        // Function to add custom product to cart
        function addCustomProductToCart(data) {
            var newRow = $("<tr>");
            var cols = '';
            temp_unit_name = (data[6]).split(',');
            
            // Define product_warehouse_price if not defined
            if (typeof product_warehouse_price === 'undefined') {
                product_warehouse_price = [];
            }

            if(authUser > 2){
                cols += '<td class="col-sm-3 col-3 product-title"><strong>' + data[0] + '<br><span style="color: #667eea;">' + data[1] + '</span> | In Stock: <span class="in-stock">∞</span> <strong class="product-price d-md-none"></strong>';
            }else{
                cols += '<td class="col-sm-3 col-3 product-title"><strong class="edit-product btn btn-link" data-toggle="modal" data-target="#editModal">' + data[0] + ' <i class="fa fa-edit"></i></strong><br><span style="color: #667eea;">' + data[1] + '</span> | In Stock: <span class="in-stock">∞</span> <strong class="product-price d-md-none"></strong>';
            }

            cols += '<input type="text" class="form-control batch-no d-none" disabled/> <input type="hidden" class="product-batch-id" name="product_batch_id[]"/>';
            cols += '</td>';
            cols += '<td class="col-sm-2 product-category d-none d-md-block">'+ data[19] +'</td>';
            cols += '<td class="col-sm-2 product-price d-none d-md-block"></td>';
            cols += '<td class="col-sm-3"><div class="input-group"><span class="input-group-btn"><button type="button" class="ibtnDel btn btn-danger btn-sm mr-3"><i class="dripicons-cross"></i></button><button type="button" class="btn btn-default minus"><span class="dripicons-minus"></span></button></span><input type="text" name="qty[]" class="form-control qty numkey input-number" step="any" value="'+data[15]+'" required><span class="input-group-btn"><button type="button" class="btn btn-default plus"><span class="dripicons-plus"></span></button></span></div></td>';
            cols += '<td class="col-sm-2 sub-total"></td>';
            cols += '<input type="hidden" class="product-code" name="product_code[]" value="' + data[1] + '"/>';
            cols += '<input type="hidden" class="product-id" name="product_id[]" value="' + data[9] + '"/>';
            cols += '<input type="hidden" class="product-name" name="product_name[]" value="' + data[0] + '"/>';
            cols += '<input type="hidden" class="product-brand" name="product_brand[]" value="' + data[19] + '"/>';
            cols += '<input type="hidden" class="product_price" />';
            cols += '<input type="hidden" class="sale-unit" name="sale_unit[]" value="' + temp_unit_name[0] + '"/>';
            cols += '<input type="hidden" class="net_unit_price" name="net_unit_price[]" />';
            cols += '<input type="hidden" class="discount-value" name="discount[]" />';
            cols += '<input type="hidden" class="tax-rate" name="tax_rate[]" value="' + data[3] + '"/>';
            cols += '<input type="hidden" class="tax-value" name="tax[]" />';
            cols += '<input type="hidden" class="tax-name" value="'+data[4]+'" />';
            cols += '<input type="hidden" class="tax-method" value="'+data[5]+'" />';
            cols += '<input type="hidden" class="sale-unit-operator" value="'+data[7]+'" />';
            cols += '<input type="hidden" class="sale-unit-operation-value" value="'+data[8]+'" />';
            cols += '<input type="hidden" class="subtotal-value" name="subtotal[]" />';
            cols += '<input type="hidden" class="imei-number" name="imei_number[]" value="" />';
            cols += '<input type="hidden" class="topping_product" name="topping_product[]" value="" />';
            cols += '<input type="hidden" class="topping-price" name="topping-price" value="" />';

            newRow.append(cols);
            if(keyboard_active==1) {
                $("table.order-list tbody").prepend(newRow).find('.qty').keyboard({usePreview: false, layout: 'custom', display: { 'accept'  : '&#10004;', 'cancel'  : '&#10006;' }, customLayout : {
                'normal' : ['1 2 3', '4 5 6', '7 8 9','0 {dec} {bksp}','{clear} {cancel} {accept}']}, restrictInput : true, preventPaste : true, autoAccept : true, css: { container: 'center-block dropdown-menu', buttonDefault: 'btn btn-default', buttonHover: 'btn-primary',buttonAction: 'active', buttonDisabled: 'disabled'},});
            }
            else
                $("table.order-list tbody").prepend(newRow);

            rowindex = newRow.index();

            // Calculate the final price with currency and customer group rate
            // Ensure currency and customer_group_rate are defined
            var exchangeRate = (currency && currency['exchange_rate']) ? parseFloat(currency['exchange_rate']) : 1;
            var customerRate = (typeof customer_group_rate !== 'undefined' && customer_group_rate !== null) ? parseFloat(customer_group_rate) : 0;
            var basePrice = parseFloat(data[2]) || 0;
            
            if (isNaN(basePrice) || basePrice <= 0) {
                alert('Invalid price entered. Please enter a valid price.');
                newRow.remove();
                return false;
            }
            
            var finalPrice = (basePrice * exchangeRate) + (basePrice * exchangeRate * customerRate);
            
            // Validate finalPrice
            if (isNaN(finalPrice) || finalPrice <= 0) {
                finalPrice = basePrice * exchangeRate; // Fallback to simple calculation
            }

            // Add to product arrays - IMPORTANT: Add to product_code first to get correct pos
            product_code.splice(rowindex, 0, data[1]);
            
            // Find pos after adding to product_code
            pos = product_code.indexOf(data[1]);
            
            // Add to all necessary arrays
            product_price.splice(rowindex, 0, finalPrice);
            wholesale_price.splice(rowindex, 0, '{{number_format(0, $general_setting->decimal, '.', '')}}');
            var costValue = parseFloat(data[17]) || basePrice;
            var costWithExchange = costValue * exchangeRate;
            if (isNaN(costWithExchange)) costWithExchange = basePrice * exchangeRate;
            cost.splice(rowindex, 0, costWithExchange);
            product_discount.splice(rowindex, 0, '{{number_format(0, $general_setting->decimal, '.', '')}}');
            tax_rate.splice(rowindex, 0, parseFloat(data[3]));
            tax_name.splice(rowindex, 0, data[4]);
            tax_method.splice(rowindex, 0, data[5]);
            unit_name.splice(rowindex, 0, data[6]);
            unit_operator.splice(rowindex, 0, data[7]);
            unit_operation_value.splice(rowindex, 0, data[8]);
            is_imei.splice(rowindex, 0, data[13]);
            is_variant.splice(rowindex, 0, data[14]);
            
            // Add to product_qty and product_type arrays for custom products
            // Use a very large number for stock (999999) so it never runs out
            // These arrays are indexed by pos (position in product_code array)
            if (typeof product_qty === 'undefined') {
                product_qty = [];
            }
            if (typeof product_type === 'undefined') {
                product_type = [];
            }
            // Ensure arrays are long enough, then set values at pos
            while (product_qty.length <= pos) {
                product_qty.push(0);
            }
            while (product_type.length <= pos) {
                product_type.push('standard');
            }
            product_qty[pos] = 999999; // Large stock for custom products
            product_type[pos] = 'standard'; // Set as standard type
            
            // Set product price in hidden field
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product_price').val(finalPrice);
            
            // Set localStorage arrays
            localStorageQty.splice(rowindex, 0, data[15]);
            localStorageProductId.splice(rowindex, 0, data[9]);
            localStorageProductCode.splice(rowindex, 0, data[1]);
            localStorageSaleUnit.splice(rowindex, 0, temp_unit_name[0]);
            localStorageProductDiscount.splice(rowindex, 0, product_discount[rowindex]);
            localStorageTaxRate.splice(rowindex, 0, tax_rate[rowindex].toFixed({{$general_setting->decimal}}));
            localStorageTaxName.splice(rowindex, 0, data[4]);
            localStorageTaxMethod.splice(rowindex, 0, data[5]);
            localStorageTempUnitName.splice(rowindex, 0, data[6]);
            localStorageSaleUnitOperator.splice(rowindex, 0, data[7]);
            localStorageSaleUnitOperationValue.splice(rowindex, 0, data[8]);
            localStorageNetUnitPrice.splice(rowindex, 0, '{{number_format(0, $general_setting->decimal, '.', '')}}');
            localStorageTaxValue.splice(rowindex, 0, '{{number_format(0, $general_setting->decimal, '.', '')}}');
            localStorageSubTotalUnit.splice(rowindex, 0, '{{number_format(0, $general_setting->decimal, '.', '')}}');
            localStorageSubTotal.splice(rowindex, 0, '{{number_format(0, $general_setting->decimal, '.', '')}}');

            localStorage.setItem("localStorageProductId", localStorageProductId);
            localStorage.setItem("localStorageSaleUnit", localStorageSaleUnit);
            localStorage.setItem("localStorageProductCode", localStorageProductCode);
            localStorage.setItem("localStorageTaxName", localStorageTaxName);
            localStorage.setItem("localStorageTaxMethod", localStorageTaxMethod);
            localStorage.setItem("localStorageTempUnitName", localStorageTempUnitName);
            localStorage.setItem("localStorageSaleUnitOperator", localStorageSaleUnitOperator);
            localStorage.setItem("localStorageSaleUnitOperationValue", localStorageSaleUnitOperationValue);
            
            // Calculate and display price and subtotal immediately
            // Make sure pos is set correctly for calculateRowProductData
            var currentPos = product_code.indexOf(data[1]);
            if (currentPos !== -1) {
                pos = currentPos;
            }
            
            // Calculate price and subtotal directly for custom products
            var quantity = parseFloat(data[15]) || 1;
            if (isNaN(quantity) || quantity <= 0) {
                quantity = 1;
            }
            
            var unitPrice = parseFloat(finalPrice) || 0;
            if (isNaN(unitPrice) || unitPrice <= 0) {
                unitPrice = parseFloat(data[2]) || 0; // Fallback to original price
            }
            
            var discount = parseFloat(product_discount[rowindex]) || 0;
            if (isNaN(discount)) discount = 0;
            
            var taxRate = parseFloat(tax_rate[rowindex]) || 0;
            if (isNaN(taxRate)) taxRate = 0;
            
            var taxMethod = tax_method[rowindex] || 0;
            
            // Calculate subtotal based on tax method
            var subTotalUnit, subTotal, tax, netUnitPrice;
            
            if (taxMethod == 1) {
                // Inclusive tax
                netUnitPrice = unitPrice - discount;
                if (netUnitPrice < 0) netUnitPrice = 0;
                tax = netUnitPrice * quantity * (taxRate / 100);
                subTotal = (netUnitPrice * quantity) + tax;
                subTotalUnit = quantity > 0 ? subTotal / quantity : subTotal;
            } else {
                // Exclusive tax
                subTotalUnit = unitPrice - discount;
                if (subTotalUnit < 0) subTotalUnit = 0;
                netUnitPrice = taxRate > 0 ? (100 / (100 + taxRate)) * subTotalUnit : subTotalUnit;
                tax = (subTotalUnit - netUnitPrice) * quantity;
                subTotal = subTotalUnit * quantity;
            }
            
            // Validate all calculated values
            if (isNaN(subTotalUnit)) subTotalUnit = unitPrice;
            if (isNaN(subTotal)) subTotal = unitPrice * quantity;
            if (isNaN(tax)) tax = 0;
            if (isNaN(netUnitPrice)) netUnitPrice = unitPrice;
            
            // Update localStorage with calculated values
            localStorageNetUnitPrice.splice(rowindex, 1, netUnitPrice.toFixed({{$general_setting->decimal}}));
            localStorageTaxValue.splice(rowindex, 1, tax.toFixed({{$general_setting->decimal}}));
            localStorageSubTotalUnit.splice(rowindex, 1, subTotalUnit.toFixed({{$general_setting->decimal}}));
            localStorageSubTotal.splice(rowindex, 1, subTotal.toFixed({{$general_setting->decimal}}));
            
            // Display price and subtotal in the table immediately
            // Target the specific td cells, not the mobile version
            var priceCell = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('td.product-price');
            var subtotalCell = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('td.sub-total');
            var mobilePrice = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product-title .product-price');
            
            // Final validation before display - ensure no NaN values
            if (isNaN(subTotalUnit) || subTotalUnit <= 0) {
                subTotalUnit = unitPrice;
            }
            if (isNaN(subTotal) || subTotal <= 0) {
                subTotal = unitPrice * quantity;
            }
            
            // Format and display values
            var formattedPrice = parseFloat(subTotalUnit).toFixed({{$general_setting->decimal}});
            var formattedSubtotal = parseFloat(subTotal).toFixed({{$general_setting->decimal}});
            
            priceCell.text(formattedPrice);
            subtotalCell.text(formattedSubtotal);
            if (mobilePrice.length) {
                mobilePrice.text(formattedPrice);
            }
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.subtotal-value').val(subTotal.toFixed({{$general_setting->decimal}}));
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.net_unit_price').val(netUnitPrice.toFixed({{$general_setting->decimal}}));
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.tax-value').val(tax.toFixed({{$general_setting->decimal}}));
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.discount-value').val((discount * quantity).toFixed({{$general_setting->decimal}}));
            
            // Update localStorage
            localStorage.setItem("localStorageNetUnitPrice", localStorageNetUnitPrice);
            localStorage.setItem("localStorageTaxValue", localStorageTaxValue);
            localStorage.setItem("localStorageSubTotalUnit", localStorageSubTotalUnit);
            localStorage.setItem("localStorageSubTotal", localStorageSubTotal);
            
            // Calculate and update grand total
            calculateTotal();
            
            // Also call checkQuantity to ensure everything is set up correctly
            // This will also call calculateRowProductData, but we've already set the values
            // For custom products, we'll ensure values persist after checkQuantity
            checkQuantity(data[15], true);
            
            // Re-apply price and subtotal after checkQuantity in case it was reset
            // This ensures custom products always show their price
            setTimeout(function() {
                // Re-validate values before re-displaying
                var rePrice = parseFloat(subTotalUnit) || parseFloat(unitPrice) || 0;
                var reSubtotal = parseFloat(subTotal) || (parseFloat(unitPrice) * parseFloat(quantity)) || 0;
                
                if (!isNaN(rePrice) && rePrice > 0) {
                    priceCell.text(rePrice.toFixed({{$general_setting->decimal}}));
                    if (mobilePrice.length) {
                        mobilePrice.text(rePrice.toFixed({{$general_setting->decimal}}));
                    }
                }
                if (!isNaN(reSubtotal) && reSubtotal > 0) {
                    subtotalCell.text(reSubtotal.toFixed({{$general_setting->decimal}}));
                }
                calculateTotal();
            }, 100);
            
            // Skip checkDiscount for custom products as it makes AJAX call with product_id=0
            // checkDiscount(data[15], true);
            
            localStorage.setItem("tbody-id", $("table.order-list tbody").html());
            
            // Return true to indicate success
            return true;
        }

        // function barcode() {
        //     const qrCodeSuccessCallback = (decodedText, decodedResult) => {
        //         if (decodedText) {
        //             // document.getElementById('lims_productcodeSearch').value = decodedText;
        //             $('#lims_productcodeSearch').val(decodedText).trigger('change');
        //             html5Qrcode.stop();
        //             closeScannerBtn.style.display = "none";
        //         }
        //     }
        //     const config = {
        //         fps: 30,
        //         qrbox: {
        //             width: 300,
        //             height: 100
        //         }
        //     }
        //     html5Qrcode.start({
        //         facingMode: "environment"
        //     }, config, qrCodeSuccessCallback);
        //     closeScannerBtn.style.display = "inline-block";
        // }
        // closeScannerBtn.addEventListener("click", function() {
        //     closeScannerBtn.style.display = "none";
        //     html5Qrcode.stop();
        // });

        // $('#lims_productcodeSearch').select2({
        //     ajax: {
        //         url: '/products/get-search-library',
        //         dataType: 'json',
        //         delay: 100,
        //         data: function(params) {
        //             return {
        //                 term: params.term
        //             };
        //         },
        //         processResults: function(data) {
        //             // Wait until results are rendered
        //             setTimeout(() => {
        //                 const resultsContainer = $('.select2-results__options');

        //                 // Prevent duplicate headers
        //                 if ($('#product-search-header').length === 0) {
        //                     resultsContainer.prepend(`
        //                         <div id="product-search-header" style="display: flex; justify-content: space-between; font-weight: bold; padding: 5px 10px; background: #D9DFC6;">
        //                             <div style="width: 10%; text-align:center;">ID</div>
        //                             <div style="flex: 1; text-align:center;">Name</div>
        //                             <div style="flex: 1; text-align:center;">Brand</div>
        //                             <div style="width: 10%; text-align:center;">Cost</div>
        //                             <div style="width: 15%; text-align:center;">Category</div>
        //                             <div style="width: 10%; text-align:center;">Stock Qty</div>
        //                             <div style="width: 10%; text-align:center;">Price</div>
        //                         </div>
        //                     `);
        //                 }
        //             }, 0);

        //             return {
        //                 results: data.results
        //             };
        //         },
        //         error: function(response){
        //             console.log(response)
        //         }
        //     },
        //     placeholder: 'Scan/Search product by name/code',
        //     minimumInputLength: 0,
        //     tags: true,
        //     createTag: function () {
        //         return null; // disable new tag creation
        //     },
        //     templateResult: formatProductResult,
        //     templateSelection: formatProductSelection,
        // });

        // function formatProductResult(item) {
        //     if (item.loading) return item.text;

        //     return $(`
        //         <div style="display: flex; justify-content: space-between; padding: 3px 10px;">
        //             <div style="width: 10%; text-align:center;">${item.id}</div>
        //             <div style="flex: 1;text-align:center;">${item.name}</div>
        //             <div style="flex: 1;text-align:center;">${item.brand}</div>
        //             <div style="width: 10%;text-align:center;">৳${item.cost}</div>
        //             <div style="width: 15%;text-align:center;">${item.category}</div>
        //             <div style="width: 10%;text-align:center;">${item.quantity}</div>
        //             <div style="width: 10%;text-align:center;">৳${item.price}</div>
        //         </div>
        //     `);
        // }

        // $('#lims_productcodeSearch').on('select2:open', function () {
        //     setTimeout(() => {
        //         if (!$('#product-search-header').length) {
        //             $('.select2-results__options').prepend(`
        //                 <div id="product-search-header" style="display: flex; justify-content: space-between; font-weight: bold; padding: 5px 10px; background: #D9DFC6;">
        //                     <div style="width: 10%;">ID</div>
        //                     <div style="flex: 1;">Name</div>
        //                     <div style="flex: 1;">Brand</div>
        //                     <div style="width: 10%;">Cost</div>
        //                     <div style="width: 15%;">Category</div>
        //                     <div style="width: 10%;">Stock Qty</div>
        //                     <div style="width: 10%;">Price</div>
        //                 </div>
        //             `);
        //         }
        //     }, 0);
        // });

        // $('#lims_productcodeSearch').on('select2:select', function (e) {
        //     const selectedData = e.params.data;

        //     const formattedData = `${selectedData.id}| ${selectedData.name} | Qty: ${selectedData.quantity} |0`;
        //     productSearch(formattedData);
        //     $('#lims_productcodeSearch').val(null).trigger('change');
        // });

        // function formatProductSelection(item) {
        //     return item.name || item.text;
        // }

        // $('#lims_productcodeSearch').on('select2:close', function () {
        //     $('#product-search-header').remove();
        // });
    </script>

<script>

    $(window).on('load',function(){
        $.get('{{url("/sales/getfeatured")}}/', function(data) {
            populateProduct(data);
        });

        $.get('{{url("/sales/recent-sale")}}/', function(data) {
            populateRecentSale(data);
        });

        $.get('{{url("/sales/recent-draft")}}/', function(data) {
            populateRecentDraft(data);
        });
    })

    // Load more
    var quit = 0;
    var next_page_url = '{{url("/")}}/sales/getfeatured?page=2';

    $(document).on('click', '.load-more', function() {
        // console.log(next_page_url);
        if (quit < 1) {
            loadMoreData();
        }
    });

    function loadMoreData() {
        if (!next_page_url) {
            quit = 1; // If no more pages, stop loading
            $('.load-more').attr("disabled", true);
            return;
        }
        $.ajax({
            url: next_page_url,
            type: "get",
        }).done(function(response) {
            if (response.data['name'].length > 0) {
                appendProduct(response.data); // Append data to the div

                // Update next_page_url for the next request
                next_page_url = response.next_page_url;
            } else {
                quit = 1; // Stop requesting if no more data
            }
        }).fail(function(jqXHR, ajaxOptions, thrownError) {
            quit = 1;
            // console.log('Server not responding...');
        });
    }


    $("ul#sale").siblings('a').attr('aria-expanded','true');
    $("ul#sale").addClass("show");
    $("ul#sale #sale-pos-menu").addClass("active");

    var isMobile = false;
    if (($(window).width() < 767)) {
        isMobile = true;
    }

    if(isMobile ==  true){
        $('.table-container').hide();
        $('.more-payment-options > div > div').addClass('dropdown-menu');
        $('#collapseProducts').addClass('collapse');
        $('#grand-total-m').html($('input[name="grand_total"]').val());
    }

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    @if(config('database.connections.saleprosaas_landlord'))
        numberOfInvoice = <?php echo json_encode($numberOfInvoice)?>;
    $.ajax({
            type: 'GET',
            async: false,
            url: '{{route("package.fetchData", $general_setting->package_id)}}',
            success: function(data) {
                // console.log(data);
                if(data['number_of_invoice'] > 0 && data['number_of_invoice'] <= numberOfInvoice) {
                    localStorage.setItem("message", "You don't have permission to create another invoice as you already exceed the limit! Subscribe to another package if you wants more!");
                    location.href = "{{route('sales.index')}}";
                }
            }
        });
    @endif

    @if(session()->get('message') == 'Sale successfully added to draft')
        (function(){})();
    @endif

    @if($lims_pos_setting_data)
    var public_key = <?php echo json_encode($lims_pos_setting_data->stripe_public_key) ?>;
    @endif
    var without_stock = <?php echo json_encode($general_setting->without_stock) ?>;
    var alert_product = <?php echo json_encode($alert_product) ?>;
    var currency = <?php echo json_encode($currency) ?>;
    var valid;
    var authUser = <?php echo json_encode($authUser) ?>;
    // array data depend on warehouse
    var lims_product_array = [];
    var product_code = [];
    var product_name = [];
    var product_qty = [];
    var product_type = [];
    var product_id = [];
    var product_list = [];
    var qty_list = [];

    // array data with selection
    var product_price = [];
    var wholesale_price = [];
    var cost = [];
    var product_discount = [];
    var tax_rate = [];
    var tax_name = [];
    var tax_method = [];
    var product_warehouse_price = [];
    var unit_name = [];
    var unit_operator = [];
    var unit_operation_value = [];
    var is_imei = [];
    var is_variant = [];
    var gift_card_amount = [];
    var gift_card_expense = [];

    // temporary array
    var temp_unit_name = [];
    var temp_unit_operator = [];
    var temp_unit_operation_value = [];

    var deposit = <?php echo json_encode($deposit) ?>;
    var points = <?php echo json_encode($points) ?>;
    var reward_point_setting = <?php echo json_encode($lims_reward_point_setting_data) ?>;

    @if($lims_pos_setting_data)
    var product_row_number = <?php echo json_encode($lims_pos_setting_data->product_number) ?>;
    @endif
    var rowindex;
    var lastQtyFocusRowIndex = null;
    var lastQtyFocusAt = 0;
    var forceQtyFocusUntil = 0;
    var qtyReplaceNext = false;
    var posQtySeq = 0;
    var posLastQtyInputId = null;
    var customer_group_rate;
    var row_product_price;
    var pos;
    var deletingRow = false;
    var keyboard_active = <?php echo json_encode($keybord_active); ?>;
    var role_id = <?php echo json_encode(\Auth::user()->role_id) ?>;
    var warehouse_id = <?php echo json_encode(\Auth::user()->warehouse_id) ?>;
    //console.log(warehouse_id);
    var biller_id = <?php echo json_encode(\Auth::user()->biller_id) ?>;
    var coupon_list = <?php echo json_encode($lims_coupon_list) ?>;
    var currency = <?php echo json_encode($currency) ?>;
    var currencyChange = false;
    $('#currency').val(currency['id']);

    $('#currency').change(function(){
        var rate = $(this).find(':selected').data('rate');
        var currency_id = $(this).val();
        $('#exchange_rate').val(rate);
        //$('input[name="currency_id"]').val(currency_id);
        currency['exchange_rate'] = rate;
        $("table.order-list tbody .qty").each(function(index) {
            rowindex = index;
            currencyChange = true;
            checkDiscount($(this).val(), true);
            couponDiscount();
        });
    });

    var localStorageQty = [];
    var localStorageProductId = [];
    var localStorageProductDiscount = [];
    var localStorageTaxRate = [];
    var localStorageNetUnitPrice = [];
    var localStorageTaxValue = [];
    var localStorageTaxName = [];
    var localStorageTaxMethod = [];
    var localStorageSubTotalUnit = [];
    var localStorageSubTotal = [];
    var localStorageProductCode = [];
    var localStorageSaleUnit = [];
    var localStorageTempUnitName = [];
    var localStorageSaleUnitOperator = [];
    var localStorageSaleUnitOperationValue = [];

    $("#reference-no").val(getSavedValue("reference-no"));
    $("#order-discount").val(getSavedValue("order-discount"));
    $("#order-discount-val").val(getSavedValue("order-discount-val"));
    $("#order-discount-type").val(getSavedValue("order-discount-type"));
    $("#order-tax-rate-select").val(getSavedValue("order-tax-rate-select"));


    $("#shipping-cost-val").val(getSavedValue("shipping-cost-val"));

    @if(!isset($lims_sale_data))
    if(localStorage.getItem("tbody-id")) {
    $("#tbody-id").html(localStorage.getItem("tbody-id"));
    }
    @endif

    function saveValue(e) {
        var id = e.id; 
        var val = e.value;
        localStorage.setItem(id, val);
    }
    
    function getSavedValue  (v) {
        if (!localStorage.getItem(v)) {
            return "";
        }
        return localStorage.getItem(v);
    }

    function setActiveRow(rowIndex) {
        const idx = (typeof rowIndex === 'number' && rowIndex >= 0) ? rowIndex : 0;
        const $tbody = $("table.order-list tbody");
        $tbody.find("tr").removeClass("pos-selected-row");
        const $row = $tbody.find("tr").eq(idx);
        $row.addClass("pos-selected-row");
        $tbody.find(".qty").removeClass("pos-qty-focus");
        $row.find(".qty").addClass("pos-qty-focus");
    }

    function ensureQtyId($qty) {
        if (!$qty || !$qty.length) return null;
        const el = $qty.get(0);
        if (!el) return null;
        if (!el.id) {
            posQtySeq = (posQtySeq || 0) + 1;
            el.id = 'pos-qty-' + posQtySeq;
        }
        return el.id;
    }

    $(document).ready(function () {
        $("table.order-list tbody .qty").each(function () {
            const id = ensureQtyId($(this));
            if (!posLastQtyInputId && id) posLastQtyInputId = id;
        });
    });

    function focusProductSearch() {
        try { $('#lims_productcodeSearch').select2('open'); } catch (e) {}
        setTimeout(function () {
            const $field = $('.select2-container--open .select2-search__field');
            if ($field.length) {
                const el = $field.get(0);
                try { $field.val(''); } catch (e2) {}
                try { el.focus(); } catch (e3) {}
                try { el.select(); } catch (e4) {}
            } else {
                try {
                    const el2 = $('#lims_productcodeSearch').get(0);
                    if (el2 && typeof el2.focus === 'function') el2.focus();
                } catch (e5) {}
            }
        }, 0);
    }

    if(getSavedValue("localStorageQty")) {
        localStorageQty = getSavedValue("localStorageQty").split(",");
        localStorageProductDiscount = getSavedValue("localStorageProductDiscount").split(",");
        localStorageTaxRate = getSavedValue("localStorageTaxRate").split(",");
        localStorageNetUnitPrice = getSavedValue("localStorageNetUnitPrice").split(",");
        localStorageTaxValue = getSavedValue("localStorageTaxValue").split(",");
        localStorageTaxName = getSavedValue("localStorageTaxName").split(",");
        localStorageTaxMethod = getSavedValue("localStorageTaxMethod").split(",");
        localStorageSubTotalUnit = getSavedValue("localStorageSubTotalUnit").split(",");
        localStorageSubTotal = getSavedValue("localStorageSubTotal").split(",");
        localStorageProductId = getSavedValue("localStorageProductId").split(",");
        localStorageProductCode = getSavedValue("localStorageProductCode").split(",");
        localStorageSaleUnit = getSavedValue("localStorageSaleUnit").split(",");
        localStorageTempUnitName = getSavedValue("localStorageTempUnitName").split(",,");
        localStorageSaleUnitOperator = getSavedValue("localStorageSaleUnitOperator").split(",,");
        localStorageSaleUnitOperationValue = getSavedValue("localStorageSaleUnitOperationValue").split(",,");
        /*localStorageQty.pop();
        localStorage.setItem("localStorageQty", localStorageQty);*/
        for(var i = 0; i < localStorageQty.length; i++) {
            $('table.order-list tbody tr:nth-child(' + (i + 1) + ') .qty').val(localStorageQty[i]);
            $('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.discount-value').val(localStorageProductDiscount[i]);
            $('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.tax-rate').val(localStorageTaxRate[i]);
            $('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.net_unit_price').val(localStorageNetUnitPrice[i]);
            $('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.tax-value').val(localStorageTaxValue[i]);
            $('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.tax-name').val(localStorageTaxName[i]);
            $('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.tax-method').val(localStorageTaxMethod[i]);
            $('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.product-price').text(localStorageSubTotalUnit[i]);
            $('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.sub-total').text(localStorageSubTotal[i]);
            $('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.subtotal-value').val(localStorageSubTotal[i]);
            $('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.product-id').val(localStorageProductId[i]);
            $('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.product-code').val(localStorageProductCode[i]);
            $('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.sale-unit').val(localStorageSaleUnit[i]);
            if(i==0) {
                localStorageTempUnitName[i] += ',';
                localStorageSaleUnitOperator[i] += ',';
                localStorageSaleUnitOperationValue[i] += ',';
            }
            $('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.sale-unit-operator').val(localStorageSaleUnitOperator[i]);
            $('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.sale-unit-operation-value').val(localStorageSaleUnitOperationValue[i]);

            product_price.push(parseFloat($('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.product_price').val()));
            var quantity = parseFloat($('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.qty').val());
            product_discount.push(parseFloat(localStorageProductDiscount[i] / localStorageQty[i]).toFixed({{$general_setting->decimal}}));
            tax_rate.push(parseFloat($('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.tax-rate').val()));
            tax_name.push($('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.tax-name').val());
            tax_method.push($('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.tax-method').val());
            temp_unit_name = $('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.sale-unit').val().split(',');
            unit_name.push(localStorageTempUnitName[i]);
            unit_operator.push($('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.sale-unit-operator').val());
            unit_operation_value.push($('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.sale-unit-operation-value').val());
            $('table.order-list tbody tr:nth-child(' + (i + 1) + ')').find('.sale-unit').val(temp_unit_name[0]);
            calculateTotal();
            //calculateRowProductData(localStorageQty[i]);
        }
    }


    $('.selectpicker').selectpicker({
    style: 'btn-link',
    });

    if(keyboard_active==1){

        $("input.numkey:text").keyboard({
            usePreview: false,
            layout: 'custom',
            display: {
            'accept'  : '&#10004;',
            'cancel'  : '&#10006;'
            },
            customLayout : {
            'normal' : ['1 2 3', '4 5 6', '7 8 9','0 {dec} {bksp}','{clear} {cancel} {accept}']
            },
            restrictInput : true, // Prevent keys not in the displayed keyboard from being typed in
            preventPaste : true,  // prevent ctrl-v and right click
            autoAccept : true,
            css: {
                // input & preview
                // keyboard container
                container: 'center-block dropdown-menu', // jumbotron
                // default state
                buttonDefault: 'btn btn-default',
                // hovered button
                buttonHover: 'btn-primary',
                // Action keys (e.g. Accept, Cancel, Tab, etc);
                // this replaces "actionClass" option
                buttonAction: 'active'
            },
        });

        $('input[type="text"]').keyboard({
            usePreview: false,
            autoAccept: true,
            autoAcceptOnEsc: true,
            css: {
                // input & preview
                // keyboard container
                container: 'center-block dropdown-menu', // jumbotron
                // default state
                buttonDefault: 'btn btn-default',
                // hovered button
                buttonHover: 'btn-primary',
                // Action keys (e.g. Accept, Cancel, Tab, etc);
                // this replaces "actionClass" option
                buttonAction: 'active',
                // used when disabling the decimal button {dec}
                // when a decimal exists in the input area
                buttonDisabled: 'disabled'
            },
            change: function(e, keyboard) {
                    keyboard.$el.val(keyboard.$preview.val())
                    keyboard.$el.trigger('propertychange')
                }
        });

        $('textarea').keyboard({
            usePreview: false,
            autoAccept: true,
            autoAcceptOnEsc: true,
            css: {
                // input & preview
                // keyboard container
                container: 'center-block dropdown-menu', // jumbotron
                // default state
                buttonDefault: 'btn btn-default',
                // hovered button
                buttonHover: 'btn-primary',
                // Action keys (e.g. Accept, Cancel, Tab, etc);
                // this replaces "actionClass" option
                buttonAction: 'active',
                // used when disabling the decimal button {dec}
                // when a decimal exists in the input area
                buttonDisabled: 'disabled'
            },
            change: function(e, keyboard) {
                    keyboard.$el.val(keyboard.$preview.val())
                    keyboard.$el.trigger('propertychange')
                }
        });

        $('#lims_productcodeSearch').keyboard().autocomplete().addAutocomplete({
            // add autocomplete window positioning
            // options here (using position utility)
            position: {
            of: '#lims_productcodeSearch',
            my: 'top+18px',
            at: 'center',
            collision: 'flip'
            }
        });
    }
    // Add More Button of Multiple Payment Modal
    $('.add-more').on("click", function(e) {
        e.preventDefault();

        var htmlText = `<div class="row new-row">
                            <div class="col-md-3 col-6 mt-2 paying-amount-container">
                                <label>{{__('file.Paying Amount')}} *</label>
                                <input type="text" name="paid_amount[]" value="0" class="form-control paid_amount numkey" step="any">
                            </div>
                            <div class="col-md-3 col-6 mt-2">
                                <input type="hidden" name="paid_by_id[]">
                                <label>{{__('file.Paid By')}}</label>
                                <select name="paid_by_id_select[]" class="form-control selectpicker">
                                    @if(in_array("cash",$options))
                                    <option value="1">Cash</option>
                                    @endif
                                    @if(in_array("gift_card",$options))
                                    <option value="2">Gift Card</option>
                                    @endif
                                    @if(in_array("card",$options))
                                    <option value="3">Credit Card</option>
                                    @endif
                                    @if(in_array("cheque",$options))
                                    <option value="4">Cheque</option>
                                    @endif
                                    @if(in_array("paypal",$options) && (strlen(env('PAYPAL_LIVE_API_USERNAME'))>0) && (strlen(env('PAYPAL_LIVE_API_PASSWORD'))>0) && (strlen(env('PAYPAL_LIVE_API_SECRET'))>0))
                                    <option value="5">Paypal</option>
                                    @endif
                                    @if(in_array("deposit",$options))
                                    <option value="6">Deposit</option>
                                    @endif
                                    @if($lims_reward_point_setting_data && $lims_reward_point_setting_data->is_active)
                                    <option value="7">Points</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-md-3 col-5 mt-2 cash-received-container">
                                <label>{{__('file.Cash Received')}} *</label>
                                <input type="text" name="paying_amount[]" class="form-control paying_amount numkey" required step="any">
                            </div>
                            <div class="col-1 mt-2">
                                <button class="btn btn-danger remove-row mt-4">X</button>
                            </div></div>`;
        $('.add-more-row').before(htmlText);
        var total_paid_amount = 0;
        $('.paid_amount').each(function(){
            var value = parseFloat($(this).val()) || 0;
            total_paid_amount += value;

        });
        var more_to_pay = ($("#grand-total").text() - total_paid_amount).toFixed({{$general_setting->decimal}});
        $('.paid_amount:last').val(more_to_pay);
        $('.paying_amount:last').val(more_to_pay);
        $('.selectpicker').selectpicker('refresh');
        if ($('.qc').length) {
            $('.qc').data('initial', 1); // Update the data attribute
        }
        calculatePayingAmount();
    });

    $(document).on("click", ".remove-row", function() {
        $(this).parent().parent().remove();
        calculatePayingAmount();
        updateChange();
    });

    $('.customer-submit-btn').on("click", function() {
        $.ajax({
            type:'POST',
            url:'{{route('customer.store')}}',
            data: $("#customer-form").serialize(),
            success:function(response) {
                key = response['id'];
                value = response['name']+' ['+response['phone_number']+']';
                $('select[name="customer_id"]').append('<option value="'+ key +'">'+ value +'</option>');
                $('select[name="customer_id"]').val(key);
                $('.selectpicker').selectpicker('refresh');
                $("#addCustomer").modal('hide');
                
                // Fetch due limit for newly added customer
                $.get('{{url("customer/due-limit")}}/' + key, function(data) {
                    current_customer_due = parseFloat(data.total_due);
                    current_customer_due_limit = parseFloat(data.due_limit);
                });
            },
            error:function(response) {
                var errors = response.responseJSON.errors;
                var error_message = '';
                $.each(errors, function(key, value) {
                    error_message += value + '\n';
                });
                alert(error_message);
            }
        });
    });

    $("li#notification-icon").on("click", function (argument) {
        $.get('notifications/mark-as-read', function(data) {
            $("span.notification-number").text(alert_product);
        });
    });

    $("#register-details-btn").on("click", function (e) {
        e.preventDefault();
        $.ajax({
            url: '{{url("/cash-register/showDetails/")}}/'+warehouse_id,
            type: "GET",
            success: function(data) {
                // console.log(data, '/cash-register/showDetails/')
                $('#register-details-modal #cash_in_hand').text(parseFloat(data['cash_in_hand']).toFixed(2));
                $('#register-details-modal #total_sale_amount').text(parseFloat(data['total_sale_amount']).toFixed(2));
                $('#register-details-modal #total_payment').text(parseFloat(data['total_payment']).toFixed(2));
                $('#register-details-modal #cash_payment').text(parseFloat(data['cash_payment']).toFixed(2));
                $('#register-details-modal #credit_card_payment').text(parseFloat(data['credit_card_payment']).toFixed(2));
                $('#register-details-modal #cheque_payment').text(parseFloat(data['cheque_payment']).toFixed(2));
                $('#register-details-modal #gift_card_payment').text(parseFloat(data['gift_card_payment']).toFixed(2));
                $('#register-details-modal #deposit_payment').text(parseFloat(data['deposit_payment']).toFixed(2));
                $('#register-details-modal #paypal_payment').text(parseFloat(data['paypal_payment']).toFixed(2));
                $('#register-details-modal #total_sale_return').text(parseFloat(data['total_sale_return']).toFixed(2));
                $('#register-details-modal #total_expense').text(parseFloat(data['total_expense']).toFixed(2));
                $('#register-details-modal #total_cash').text(parseFloat(data['total_cash']).toFixed(2));
                $('#register-details-modal input[name=cash_register_id]').val(data['id']);
            }
        });
        $('#register-details-modal').modal('show');
    });

    $("#today-sale-btn").on("click", function (e) {
        e.preventDefault();
        $.ajax({
            url: 'sales/today-sale/',
            type: "GET",
            success: function(data) {
                $('#today-sale-modal .total_sale_amount').text(parseFloat(data['total_sale_amount']).toFixed(2));
                $('#today-sale-modal .total_payment').text(parseFloat(data['total_payment']).toFixed(2));
                $('#today-sale-modal .cash_payment').text(parseFloat(data['cash_payment']).toFixed(2));
                $('#today-sale-modal .credit_card_payment').text(parseFloat(data['credit_card_payment']).toFixed(2));
                $('#today-sale-modal .cheque_payment').text(parseFloat(data['cheque_payment']).toFixed(2));
                $('#today-sale-modal .gift_card_payment').text(parseFloat(data['gift_card_payment']).toFixed(2));
                $('#today-sale-modal .deposit_payment').text(parseFloat(data['deposit_payment']).toFixed(2));
                $('#today-sale-modal .paypal_payment').text(parseFloat(data['paypal_payment']).toFixed(2));
                $('#today-sale-modal .total_sale_return').text(parseFloat(data['total_sale_return']).toFixed(2));
                $('#today-sale-modal .total_expense').text(parseFloat(data['total_expense']).toFixed(2));
                $('#today-sale-modal .total_cash').text(parseFloat(data['total_cash']).toFixed(2));
            }
        });
        $('#today-sale-modal').modal('show');
    });

    $("#today-profit-btn").on("click", function (e) {
        e.preventDefault();
        calculateTodayProfit(0);
    });

    $("#today-profit-modal select[name=warehouseId]").on("change", function() {
        calculateTodayProfit($(this).val());
    });

    function calculateTodayProfit(warehouse_id) {
        $.ajax({
            url: 'sales/today-profit/' + warehouse_id,
            type: "GET",
            success: function(data) {
                $('#today-profit-modal .product_revenue').text(parseFloat(data['product_revenue']).toFixed(2));
                $('#today-profit-modal .product_cost').text(parseFloat(data['product_cost']).toFixed(2));
                $('#today-profit-modal .expense_amount').text(parseFloat(data['expense_amount']).toFixed(2));
                $('#today-profit-modal .profit').text(parseFloat(data['profit']).toFixed(2));
            }
        });
        $('#today-profit-modal').modal('show');
    }

    if(role_id > 2){
        //$('#biller_id').parent().parent().parent().addClass('d-none');
        //$('#warehouse_id').parent().parent().parent().addClass('d-none');
        $('select[name=warehouse_id]').val(warehouse_id);
        $('select[name=biller_id]').val(biller_id);
        $('.selectpicker').selectpicker('refresh');
        // console.log(warehouse_id + '|' +biller_id);
        isCashRegisterAvailable(warehouse_id);
    }
    else {
        if(getSavedValue("warehouse_id")){
            warehouse_id = getSavedValue("warehouse_id");
            biller_id = getSavedValue("biller_id");
        }
        else {
            warehouse_id = $("input[name='warehouse_id_hidden']").val();
            biller_id = $("input[name='biller_id_hidden']").val();
        }
        //console.log(biller_id);
        $('select[name=warehouse_id]').val(warehouse_id);
        $('select[name=biller_id]').val(biller_id);
    }

    if(getSavedValue("biller_id")) {
        $('select[name=customer_id]').val(getSavedValue("customer_id"));
    }
    else {
        $('select[name=customer_id]').val($("input[name='customer_id_hidden']").val());
    }

    $('.selectpicker').selectpicker('refresh');

    var id = $("#customer_id").val();
    $.get('sales/getcustomergroup/' + id, function(data) {
        customer_group_rate = (data / 100);
    });

    var id = $("#warehouse_id").val();
    getProduct(warehouse_id);

    isCashRegisterAvailable(id);

    function isCashRegisterAvailable(warehouse_id) {
        $.ajax({
            url: 'cash-register/check-availability/'+warehouse_id,
            type: "GET",
            success:function(data) {
                if(data == 'false') {
                $("#register-details-btn").addClass('d-none');
                $('#cash-register-modal select[name=warehouse_id]').val(warehouse_id);

                if(role_id <= 2)
                    $("#cash-register-modal .warehouse-section").removeClass('d-none');
                else
                    $("#cash-register-modal .warehouse-section").addClass('d-none');

                $('.selectpicker').selectpicker('refresh');
                $("#cash-register-modal").modal('show');
                }
                else
                $("#register-details-btn").removeClass('d-none');
            }
        });
    }

    if(getSavedValue("biller_id")) {
        $('select[name=customer_id]').val(getSavedValue("customer_id"));
    }
    else {
        $('select[name=customer_id]').val($("input[name='customer_id_hidden']").val());
    }

    $('.selectpicker').selectpicker('refresh');

    var id = $("#customer_id").val();
    $.get('{{url("/")}}/sales/getcustomergroup/' + id, function(data) {
        customer_group_rate = (data / 100);
    });
    
    $.get('{{url("customer/due-limit")}}/' + id, function(data) {
        current_customer_due = parseFloat(data.total_due);
        current_customer_due_limit = parseFloat(data.due_limit);
    });

    isCashRegisterAvailable(id);

    function isCashRegisterAvailable(warehouse_id) {
        $.ajax({
            url: '{{url("/cash-register/check-availability")}}/'+warehouse_id,
            type: "GET",
            success:function(data) {
                if(data == 'false') {
                $("#register-details-btn").addClass('d-none');
                $('#cash-register-modal select[name=warehouse_id]').val(warehouse_id);

                if(role_id <= 2)
                    $("#cash-register-modal .warehouse-section").removeClass('d-none');
                else
                    $("#cash-register-modal .warehouse-section").addClass('d-none');

                $('.selectpicker').selectpicker('refresh');
                $("#cash-register-modal").modal('show');
                }
                else
                $("#register-details-btn").removeClass('d-none');
            }
        });
    }


    $('#lims_productcodeSearch').bind(keyboard_active ? 'keyboardChange' : 'input', function (e, keyboard, el) {
        var customer_id = $('#customer_id').val();
        var warehouse_id = $('#warehouse_id').val();
        var biller_id = $('#biller_id').val();
        temp_data = $('#lims_productcodeSearch').val();
        
        if(!customer_id){
            $('#lims_productcodeSearch').val(temp_data.substring(0, temp_data.length - 1));
            alert('Please select Customer!');
        }
        else if(!warehouse_id){
            $('#lims_productcodeSearch').val(temp_data.substring(0, temp_data.length - 1));
            alert('Please select Warehouse!');
        }
        else if(!biller_id){
            $('#lims_productcodeSearch').val(temp_data.substring(0, temp_data.length - 1));
            alert('Please select Biller!');
        }
        @if(in_array('restaurant',explode(',',$general_setting->modules)))
        else if(!table_id){
            $('#lims_productcodeSearch').val(temp_data.substring(0, temp_data.length - 1));
            alert('Please select Table!');
        }
        else if(!waiter_id){
            $('#lims_productcodeSearch').val(temp_data.substring(0, temp_data.length - 1));
            alert('Please select Waiter!');
        }
        @endif
    });
    
    // if(keyboard_active==1){
        
    // }
    // else{
    //     $('#lims_productcodeSearch').on('input', function(){
    //         var customer_id = $('#customer_id').val();
    //         var warehouse_id = $('#warehouse_id').val();
    //         var biller_id = $('#biller_id').val();
    //         temp_data = $('#lims_productcodeSearch').val();
            
    //         if (temp_data.length < 4) {
    //             console.log('Waiting for at least 4 characters, current length:', temp_data.length);
    //             return;
    //         }
            
    //         if(!customer_id){
    //             $('#lims_productcodeSearch').val(temp_data.substring(0, temp_data.length - 1));
    //             alert('Please select Customer!');
    //         }
    //         else if(!warehouse_id){
    //             $('#lims_productcodeSearch').val(temp_data.substring(0, temp_data.length - 1));
    //             alert('Please select Warehouse!');
    //         }
    //         else if(!biller_id){
    //             $('#lims_productcodeSearch').val(temp_data.substring(0, temp_data.length - 1));
    //             alert('Please select Warehouse!');
    //         }
    //         @if(in_array('restaurant',explode(',',$general_setting->modules)))
    //         else if(!table_id){
    //             $('#lims_productcodeSearch').val(temp_data.substring(0, temp_data.length - 1));
    //             alert('Please select Table!');
    //         }
    //         else if(!waiter_id){
    //             $('#lims_productcodeSearch').val(temp_data.substring(0, temp_data.length - 1));
    //             alert('Please select Waiter!');
    //         }
    //         @endif
    //     });
    // }

    $("#print-btn").on("click", function(){
        var divToPrint=document.getElementById('sale-details');
        var newWin=window.open('','Print-Window');
        newWin.document.open();
        newWin.document.write('<link rel="stylesheet" href="<?php echo asset('vendor/bootstrap/css/bootstrap.min.css') ?>" type="text/css"><style type="text/css">@media print {.modal-dialog { max-width: 1000px;} }</style><body onload="window.print()">'+divToPrint.innerHTML+'</body>');
        //   newWin.document.close();
        //   setTimeout(function(){newWin.close();},10);
    });

    $(document).on('click','.btn-close', function(e){
        $('.filter-window').hide('slide', {direction: 'right'}, 'fast');
        if(isMobile == true){
            $(".table-container").hide();
        }
    });

    $('#category-filter').on('click', function(e){
        quit = 0;
        e.stopPropagation();
        $('.filter-window').show('slide', {direction: 'right'}, 'fast');
        $('.category').show();
        $('.brand').hide();
        $('.products-m').hide();
        $(".table-container").removeClass('brand').removeClass('featured').addClass('category');
    });

    $(document).on('click','.category-img', function(){
        var category_id = $(this).data('category');
        var brand_id = 0;
        $('.filter-window').hide('slide', {direction: 'right'}, 'fast');
        $(".table-container").children().remove();
        next_page_url = '{{url("/")}}/sales/getproduct/'+category_id+'/0?page=2';
        $.get('{{url("/sales/getproduct")}}/' + category_id + '/' + brand_id, function(response) {
            populateProduct(response);
        });
        if(isMobile == true){
            $('.filter-window').show('slide', {direction: 'right'}, 'fast');
        }
    });

    $('#brand-filter').on('click', function(e){
        quit = 0;
        e.stopPropagation();
        $('.filter-window').show('slide', {direction: 'right'}, 'fast');
        $('.brand').show();
        $('.category').hide();
        $('.products-m').hide();
        $(".table-container").removeClass('category').removeClass('featured').addClass('brand');
    });

    $(document).on('click','.brand-img', function(){
        var brand_id = $(this).data('brand');
        var category_id = 0;
        $('.filter-window').hide('slide', {direction: 'right'}, 'fast');
        $(".table-container").children().remove();
        next_page_url = '{{url("/")}}/sales/getproduct/0/'+brand_id+'?page=2';
        $.get('{{url("/sales/getproduct")}}/' + category_id + '/' + brand_id, function(data) {
            populateProduct(data);
        });
        if(isMobile == true){
            $('.filter-window').show('slide', {direction: 'right'}, 'fast');
        }
    });

    $('#featured-filter').on('click', function(e){
        quit = 0;

        next_page_url = '{{url("/")}}/sales/getfeatured?page=2';

        $(".table-container").removeClass('category').removeClass('brand').addClass('featured');

        $.get('{{url("/sales/getfeatured")}}/', function(data) {
            if (Object.keys(data).length != 0) {
                populateProduct(data);
            }
        });

        if(isMobile == true){
            e.stopPropagation();
            $(".product_list_mobile.table-container").show();
            $('.product_list_mobile').html('');
            var featured_products = $(".table-container .product-grid").clone();
            $('.product_list_mobile').html(featured_products);
            $('.filter-window').show('slide', {direction: 'right'}, 'fast');
            $('.brand').hide();
            $('.category').hide();
        }
      isCashRegisterAvailable(warehouse_id);
});

function getProduct(warehouse_id){
    $.get('sales/getproduct/' + warehouse_id, function(data) {
        lims_product_array = [];
        product_code = data[0];
        product_name = data[1];
        product_qty = data[2];
        product_type = data[3];
        product_id = data[4];
        product_list = data[5];
        qty_list = data[6];
        product_warehouse_price = data[7];
        batch_no = data[8];
        expired_date = data[10];
        product_batch_id = data[9];
        is_embeded = data[11];
        imei_number = data[12];

        // is_variant = [];
        $.each(product_code, function(index) {
            lims_product_array.push(product_code[index]+'| '+product_name[index]+' | Qty: '+product_qty[index]+' |'+is_embeded[index]);
        });

        //updating in stock
        var rownumber = $('table.order-list tbody tr:last').index();
        for(rowindex  = 0; rowindex <= rownumber; rowindex++) {
            var row_product_code = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product-code').val();
            pos = product_code.indexOf(row_product_code);
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.in-stock').text(product_qty[pos]);
        }
    });
}



    function populateProduct(response) {
        var tableData = '<div class="product-grid">';

        $.each(response.data['name'], function(index) {
            var product_info = response.data['code'][index]+'|' + response.data['name'][index] + '|null|0';
            if(response.data['image'][index])
                image = response.data['image'][index];
            else
                image = 'zummXD2dvAtI.png';
            tableData += '<div class="product-img sound-btn" title="'+response.data['name'][index]+'" data-product = "'+product_info+'"><img  src="{{url("/images/product")}}/'+image+'" width="100%" /><p>'+response.data['name'][index]+'</p><span>'+response.data['code'][index]+'</span></div>';
        });
        tableData += '</div><button class="btn btn-primary btn-block load-more"><i class="dripicons-arrow-thin-down"</button>';
        $(".table-container").html(tableData);

        if(isMobile){
            $('.brand').hide();
            $('.category').hide();
            $('.products-m').show();
            $(".product_list_mobile.table-container").show();
        }else{
            $(".table-container").show();
        }
    }

    function appendProduct(data) {
        var tableData = '';
        $.each(data['name'], function(index) {
            var product_info = data['code'][index]+'|' + data['name'][index] + '|null|0';
            if(data['image'][index])
                image = data['image'][index];
            else
                image = 'zummXD2dvAtI.png';
            tableData += '<div class="product-img sound-btn" title="'+data['name'][index]+'" data-product = "'+product_info+'"><img  src="{{url("/images/product")}}/'+image+'" width="100%" /><p>'+data['name'][index]+'</p><span>'+data['code'][index]+'</span></div>';
        });
        $(".table-container .product-grid").append(tableData);
    }

    function convertDate(isoDate) {
        var date = new Date(isoDate);
        var day = String(date.getDate()).padStart(2, '0');
        var month = String(date.getMonth() + 1).padStart(2, '0'); // Months are zero-based
        var year = date.getFullYear();

        if('{{$general_setting->date_format}}' == 'd-m-Y') {
            return day + '-' + month + '-' + year;
        } else if('{{$general_setting->date_format}}' == 'd/m/Y') {
            return day + '/' + month + '/' + year;
        } else if('{{$general_setting->date_format}}' == 'd.m.Y') {
            return day + '.' + month + '.' + year;
        } else if('{{$general_setting->date_format}}' == 'm-d-Y') {
            return month + '-' + day + '-' + year;
        } else if('{{$general_setting->date_format}}' == 'm/d/Y') {
            return month + '/' + day + '/' + year;
        } else if('{{$general_setting->date_format}}' == 'm.d.Y') {
            return month + '.' + day + '.' + year;
        } else if('{{$general_setting->date_format}}' == 'Y-m-d') {
            return year + '-' + month + '-' + day;
        } else if('{{$general_setting->date_format}}' == 'Y/m/d') {
            return year + '/' + month + '/' + day;
        } else if('{{$general_setting->date_format}}' == 'Y.m.d') {
            return year + '.' + month + '.' + day;
        }

    }

    var all_permission = <?php echo json_encode($all_permission) ?>;

    
   
    $(document).on('click', '.view-sale', function() {
        sale_id = $(this).val();

        $.ajax({
            url: 'sales/get-sale/' + sale_id,
            type: 'GET',
            success: function(sale) {
                // console.log(sale, 'sale details from pos');
                saleDetails(sale);
            },
            error: function(xhr, status, error) {
                alert('Error: ' + error);
            }
        });
        $('#recentTransaction').modal('hide')
    });

    $(document).on('click', '#close-btn', function () {
        $('#recentTransaction').modal('show')
    });

    function saleDetails(sale){

        var htmltext = '<strong>{{trans("file.date")}}: </strong>'+sale[0]+
            '<br><strong>{{trans("file.reference")}}: </strong>'+sale[1]+
            '<br><strong>{{trans("file.Warehouse")}}: </strong>'+sale[27]+
            '<br><strong>{{trans("file.Sale Status")}}: </strong>'+sale[2]+
            '<br><strong>{{trans("file.Currency")}}: </strong>'+sale[31];

        if(sale[32])
            htmltext += '<br><strong>{{trans("file.Exchange Rate")}}: </strong>'+sale[32]+'<br>';
        else
            htmltext += '<br><strong>{{trans("file.Exchange Rate")}}: </strong>N/A<br>';
        if(sale[33])
            htmltext += '<strong>{{trans("file.Table")}}: </strong>'+sale[33]+'<br>';
        if(sale[30])
            htmltext += '<strong>{{trans("file.Attach Document")}}: </strong><a href="documents/sale/'+sale[30]+'">Download</a><br>';

        htmltext += '<br><div class="row"><div class="col-md-6"><strong>{{trans("file.From")}}:</strong><br>'+sale[3]+'<br>'+sale[4]+'<br>'+sale[5]+'<br>'+sale[6]+'<br>'+sale[7]+'<br>'+sale[8]+
        '</div><div class="col-md-6"><div class="float-right"><strong>{{trans("file.To")}}:</strong><br>'+sale[9]+'<br>'+sale[10]+'<br>'+sale[11]+'<br>'+sale[12]+'</div></div></div>';

        $.get('sales/product_sale/' + sale[13], function(data){
            console.log('Product Sale Data:', data);
            $(".product-sale-list tbody").remove();
            var name_code = data[0] || [];
            var qty = data[1] || [];
            var unit_code = data[2] || [];
            var tax = data[3] || [];
            var tax_rate = data[4] || [];
            var discount = data[5] || [];
            var subtotal = data[6] || [];
            var batch_no = data[7] || [];
            var return_qty = data[8] || [];
            var is_delivered = data[9] || [];
            
            console.log('Name Code Array:', name_code);
            console.log('Name Code Length:', name_code ? Object.keys(name_code).length : 0);
            // Check if data[10] exists
            var toppings = data[10] ? data[10] : []; 
            var total_qty = 0;
            var newBody = $("<tbody>");

            // Check if name_code is an object (associative array from PHP)
            // Convert to array if it's an object
            var nameCodeArray = [];
            if (name_code && typeof name_code === 'object') {
                if (Array.isArray(name_code)) {
                    nameCodeArray = name_code;
                } else {
                    // Convert object to array preserving numeric keys
                    var maxKey = Math.max.apply(null, Object.keys(name_code).map(Number));
                    for (var i = 0; i <= maxKey; i++) {
                        if (name_code[i] !== undefined) {
                            nameCodeArray[i] = name_code[i];
                        }
                    }
                }
            }
            
            console.log('Name Code Array (converted):', nameCodeArray);
            
            // Iterate through all products (both regular and custom)
            $.each(nameCodeArray, function(index, value){
                if (value === undefined) return true; // Skip undefined values
                
                var newRow = $("<tr>");
                var cols = '';
                cols += '<td><strong>' + (parseInt(index) + 1) + '</strong></td>';
                
                // Check if this is a custom product (format: product_name ||| brand ||| code)
                var productDisplay = value || '';
                if (productDisplay && productDisplay.indexOf(' ||| ') !== -1) {
                    // This is a custom product - parse the format
                    var parts = productDisplay.split(' ||| ');
                    var productName = parts[0] || '';
                    var brand = parts[1] || '';
                    var code = parts[2] || '';
                    
                    // Build HTML for custom product
                    cols += '<td><strong>' + productName + '</strong>';
                    if (brand && brand.trim() != '') {
                        cols += '<br><small style="color:#666;">Brand: ' + brand + '</small>';
                    }
                    cols += '<br><small style="color:#999;">Code: ' + code + '</small></td>';
                } else {
                    // Regular product - use as is
                    cols += '<td>' + productDisplay;
                    
                    // Append topping names if toppings[index] exists
                    if (toppings[index]) {
                        try {
                            // Parse and extract topping names
                            var toppingData = JSON.parse(toppings[index]);
                            var toppingNames = toppingData.map(topping => topping.name).join(', ');
                            cols += ' (' + toppingNames + ')';
                        } catch (error) {
                            console.error('Error parsing toppings for index', index, toppings[index], error);
                        }
                    }
                    
                    cols += '</td>';
                }
                cols += '<td>' + (batch_no[index] || 'N/A') + '</td>';
                cols += '<td>' + (qty[index] || 0) + ' ' + (unit_code[index] || 'Pc') + '</td>';
                cols += '<td>' + (return_qty[index] || 0) + '</td>';
                // Calculate unit price
                var qtyValue = parseFloat(qty[index]) || 1;
                var subtotalValue = parseFloat(subtotal[index]) || 0;
                var unitPrice = (subtotalValue / qtyValue).toFixed({{$general_setting->decimal}});

                // Calculate topping prices if toppings[index] exists
                var toppingPrices = '';
                if (toppings[index]) {
                    try {
                        var toppingData = JSON.parse(toppings[index]); // Parse topping data
                        toppingPrices = toppingData
                            .map(topping => parseFloat(topping.price).toFixed({{$general_setting->decimal}})) // Extract and format each topping price
                            .join(' + '); // Join prices with '+'
                    } catch (error) {
                        console.error('Error calculating topping prices for index', index, toppings[index], error);
                    }
                }

                cols += '<td>' + unitPrice + (toppingPrices ? ' (' + toppingPrices + ')' : '') + '</td>';
                cols += '<td>' + (tax[index] || 0) + '(' + (tax_rate[index] || 0) + '%)' + '</td>';
                cols += '<td>' + (discount[index] || 0) + '</td>';
                // Update subtotal to include topping prices
                var toppingPricesRowTotal = 0;
                if (toppings[index]) {
                    try {
                        var toppingData = JSON.parse(toppings[index]);
                        toppingPricesRowTotal = toppingData.reduce((sum, topping) => sum + parseFloat(topping.price), 0);
                    } catch (error) {
                        console.error('Error calculating topping prices for index', index, toppings[index], error);
                    }
                }
                var finalSubtotal = parseFloat(subtotal[index] || 0) + toppingPricesRowTotal;
                cols += '<td>' + finalSubtotal.toFixed({{$general_setting->decimal}}) + '</td>';
                cols += '<td>' + (is_delivered[index] || 'No') + '</td>';
                total_qty += parseFloat(qty[index] || 0);
                newRow.append(cols);
                newBody.append(newRow);
            });

            var newRow = $("<tr>");
            cols = '';
            cols += '<td colspan=3><strong>{{trans("file.Total")}}:</strong></td>';
            cols += '<td>' + total_qty + '</td>';
            cols += '<td colspan=2></td>';
            cols += '<td>' + sale[14] + '</td>';
            cols += '<td>' + sale[15] + '</td>';
            cols += '<td>' + sale[16] + '</td>';
            cols += '<td></td>';
            newRow.append(cols);
            newBody.append(newRow);

            var newRow = $("<tr>");
            cols = '';
            cols += '<td colspan=9><strong>{{trans("file.Order Tax")}}:</strong></td>';
            cols += '<td>' + sale[17] + '(' + sale[18] + '%)' + '</td>';
            newRow.append(cols);
            newBody.append(newRow);

            var newRow = $("<tr>");
            cols = '';
            cols += '<td colspan=9><strong>{{trans("file.Order Discount")}}:</strong></td>';
            cols += '<td>' + sale[19] + '</td>';
            newRow.append(cols);
            newBody.append(newRow);
            if(sale[28]) {
                var newRow = $("<tr>");
                cols = '';
                cols += '<td colspan=9><strong>{{trans("file.Coupon Discount")}} ['+sale[28]+']:</strong></td>';
                cols += '<td>' + sale[29] + '</td>';
                newRow.append(cols);
                newBody.append(newRow);
            }

            var newRow = $("<tr>");
            cols = '';
            cols += '<td colspan=9><strong>{{trans("file.Shipping Cost")}}:</strong></td>';
            cols += '<td>' + sale[20] + '</td>';
            newRow.append(cols);
            newBody.append(newRow);

            var newRow = $("<tr>");
            cols = '';
            cols += '<td colspan=9><strong>{{trans("file.grand total")}}:</strong></td>';
            cols += '<td>' + sale[21] + '</td>';
            newRow.append(cols);
            newBody.append(newRow);

            var newRow = $("<tr>");
            cols = '';
            cols += '<td colspan=9><strong>{{trans("file.Paid Amount")}}:</strong></td>';
            cols += '<td>' + sale[22] + '</td>';
            newRow.append(cols);
            newBody.append(newRow);

            var newRow = $("<tr>");
            cols = '';
            cols += '<td colspan=9><strong>{{trans("file.Due")}}:</strong></td>';
            cols += '<td>' + parseFloat(sale[21] - sale[22]).toFixed({{$general_setting->decimal}}) + '</td>';
            newRow.append(cols);
            newBody.append(newRow);

            $("table.product-sale-list").append(newBody);
        });
        var htmlfooter = '<p><strong>{{trans("file.Sale Note")}}:</strong> '+sale[23]+'</p><p><strong>{{trans("file.Staff Note")}}:</strong> '+sale[24]+'</p><strong>{{trans("file.Created By")}}:</strong><br>'+sale[25]+'<br>'+sale[26];
        $('#sale-content').html(htmltext);
        $('#sale-footer').html(htmlfooter);
        $('#sale-details').modal('show');
    }


    function populateRecentSale(data) {
        // console.log(data, '2521');
        var tableData = '';
        $.each(data, function(index,sale) {
            tableData += '<tr>';
            tableData += '<td>' + convertDate(sale.created_at) + '</td>';
            tableData += '<td>' + sale.reference_no + '</td>';
            tableData += '<td>' + sale.name + '</td>';
            tableData += '<td>' + sale.grand_total + '</td>';
            
            tableData += '<td>'
            
            // Always show view button
            tableData += '<button type="button" class="btn btn-success btn-sm view-sale" title="View" data-toggle="modal" data-target="#get-sale-details" value="' + sale.id + '"><i class="dripicons-preview"></i></button>&nbsp';
            
            // Always show edit button for POS
            tableData += '<a href="sales/' + sale.id + '/edit" class="btn btn-warning btn-sm" title="Edit"><i class="dripicons-document-edit"></i></a>&nbsp';
            
            // Always show delete button for POS
            tableData += '<form class="d-inline" action="{{ url("/sales")}}/'+ sale.id +'" method ="POST"><input name="_method" type="hidden" value="DELETE">@csrf';
            tableData += '<button type="submit" class="btn btn-danger btn-sm" onclick="return confirmDelete()" title="Delete"><i class="dripicons-trash"></i></button>';
            tableData += '</form>';
            
            tableData += '</td>'

            tableData += '</tr>';
        });

        $("#sale-latest tbody").html(tableData);
    }

    function populateRecentDraft(data) {
        var tableData = '';

        $.each(data, function(index,draft) {
            tableData += '<tr>';
            tableData += '<td>' + convertDate(draft.created_at) + '</td>';
            tableData += '<td>' + draft.reference_no + '</td>';
            tableData += '<td>' + draft.name + '</td>';
            tableData += '<td>' + draft.grand_total + '</td>';

            tableData += '<td>'

            // Always show edit button for draft (redirects to POS for editing)
            tableData += '<a href="sales/' + draft.id + '/create" class="btn btn-warning btn-sm" title="Edit Draft"><i class="dripicons-document-edit"></i></a>&nbsp';
            
            // Always show delete button for draft
            tableData += '<form class="d-inline" action="{{ url("/sales")}}/'+ draft.id +'" method ="POST"><input name="_method" type="hidden" value="DELETE">@csrf';
            tableData += '<button type="submit" class="btn btn-danger btn-sm" onclick="return confirmDelete()" title="Delete"><i class="dripicons-trash"></i></button>';
            tableData += '</form>';
            
            tableData += '</td>'

            tableData += '</tr>';
        });

        $("#draft-latest tbody").html(tableData);
    }

    // Function to refresh recent transactions
    function refreshRecentTransactions() {
        console.log('Manual refresh of recent transactions...');
        
        $.get('{{url("/sales/recent-sale")}}/', function(data) {
            console.log('Manual refresh - Recent sales data:', data);
            populateRecentSale(data);
        });
        
        $.get('{{url("/sales/recent-draft")}}/', function(data) {
            console.log('Manual refresh - Recent drafts data:', data);
            populateRecentDraft(data);
        });
        
        toastr.success('Recent transactions refreshed!', 'Success');
    }

    // Function to confirm delete action
    function confirmDelete() {
        return confirm('Are you sure you want to delete this transaction?');
    }

    $('select[name="customer_id"]').on('change', function() {
        saveValue(this);
        var id = $(this).val();
        $.get('{{url("/sales/getcustomergroup")}}/' + id, function(data) {
            customer_group_rate = (data / 100);
        });
        
        $.get('{{url("customer/due-limit")}}/' + id, function(data) {
            current_customer_due = parseFloat(data.total_due);
            current_customer_due_limit = parseFloat(data.due_limit);
        });
    });

    $('select[name="biller_id"]').on('change', function() {
        saveValue(this);
    });

    $('#warehouse_id').on('change', function() {
        saveValue(this);
        warehouse_id = $(this).val();
        getProduct(warehouse_id);

        isCashRegisterAvailable(warehouse_id);
    });

    var lims_productcodeSearch = $('#lims_productcodeSearch');

    lims_productcodeSearch.autocomplete({
        source: function(request, response) {
            var matcher = new RegExp(".?" + $.ui.autocomplete.escapeRegex(request.term), "i");
            response($.grep(lims_product_array, function(item) {
                return matcher.test(item);
            }));
        },
        response: function(event, ui) {
            var searchVal = $('#lims_productcodeSearch').val();
            if (ui.content && ui.content.length == 1) {
                var data = ui.content[0].value;
                $(this).autocomplete("close");
                productSearch(data);
            } else if ((!ui.content || ui.content.length == 0) && searchVal && searchVal.length == 13) {
                productSearch(searchVal + '|' + 1);
            }
        },
        select: function(event, ui) {
            var data = ui.item.value;
            ui.item.value = '';
            productSearch(data);
        },
    });

    $('#myTable').keyboard({
        accepted : function(event, keyboard, el) {
        checkQuantity(el.value, true);
    }
    });

    $("#myTable").on('click', '.plus', function() {
        rowindex = $(this).closest('tr').index();
        var qty = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val();
        if(!qty)
        qty = 1;
        else
        qty = parseFloat(qty) + 1;
        
        // Update quantity in input field
        $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val(qty);
        
        // Update subtotal when quantity changes
        updateSubtotal(rowindex);
        
        if(is_variant[rowindex])
            checkQuantity(String(qty), true);
        else
            checkDiscount(qty, true);
    });

    $("#myTable").on('click', '.minus', function() {
        rowindex = $(this).closest('tr').index();
        var qty = parseFloat($('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val()) - 1;
        if (qty > 0) {
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val(qty);
            
            // Update subtotal when quantity changes
            updateSubtotal(rowindex);

            if(is_variant[rowindex])
                checkQuantity(String(qty), true);
            else
                checkDiscount(qty, '3');
        }
        else {
            qty = 1;
        }

    });

    $("select[name=price_option]").on("change", function () {
        $("#editModal input[name=edit_unit_price]").val($(this).val());
    });

    $("#myTable").on("change", ".batch-no", function () {
        rowindex = $(this).closest('tr').index();
        var product_id = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product-id').val();
        var warehouse_id = $('#warehouse_id').val();
        $.get('check-batch-availability/' + product_id + '/' + $(this).val() + '/' + warehouse_id, function(data) {
            if(data['message'] != 'ok') {
                alert(data['message']);
                $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.batch-no').val('');
                $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product-batch-id').val('');
            }
            else {
                $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product-batch-id').val(data['product_batch_id']);
                code = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product-code').val();
                pos = product_code.indexOf(code);
                product_qty[pos] = data['qty'];
            }
        });
    });

    let previousqty = '';

    $("#myTable").on('focus', '.qty', function() {
        previousqty = $(this).val();
        const $qty = $(this);
        rowindex = $qty.closest('tr').index();
        setActiveRow(rowindex);
        const id = ensureQtyId($qty);
        if (id) posLastQtyInputId = id;
        qtyReplaceNext = true;
        const el = this;
        setTimeout(function () {
            try { el.select(); } catch (e) {}
        }, 0);
    });

    //Change quantity
    $("#myTable").on('input', '.qty', function() {
        rowindex = $(this).closest('tr').index();
        if($(this).val() < 0 && $(this).val() != '') {
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val(1);
            alert("Quantity can't be less than 0");
        }
        
        // Update subtotal when quantity changes
        updateSubtotal(rowindex);
        
        if(is_variant[rowindex]){
            checkQuantity($(this).val(), true);
        }else{
            checkDiscount($(this).val(), 'input');
        }
    });

    $("#myTable").on('click', '.qty', function() {
        const $qty = $(this);
        rowindex = $qty.closest('tr').index();
        setActiveRow(rowindex);
        const id = ensureQtyId($qty);
        if (id) posLastQtyInputId = id;
    });

    $(document).on('click', '.sound-btn', function() {
        var audio = $("#mysoundclip1")[0];
        audio.play();
    });

    $(document).on('click', '.product-img', function() {
        var customer_id = $('#customer_id').val();
        var warehouse_id = $('#warehouse_id').val();
        if(isMobile){
            $('.filter-window').hide('slide', {direction: 'right'}, 'fast');
        }
        if(!customer_id)
            alert('Please select Customer!');
        else if(!warehouse_id)
            alert('Please select Warehouse!');
        else{
            var data = $(this).data('product');
            product_info = data.split("|");
            pos = product_code.indexOf(product_info[0]);
            if(pos < 0)
                alert('Product is not avaialable in the selected warehouse');
            else{
                productSearch(data);
            }
        }
    });
    //Delete product
    $("table.order-list tbody").on("click", ".ibtnDel", function(event) {
        var audio = $("#mysoundclip2")[0];
        audio.play();
        rowindex = $(this).closest('tr').index();
        deletingRow = true;
        var $row = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')');
        var qty = $row.find('.qty').val();
        product_price.splice(rowindex, 1);
        wholesale_price.splice(rowindex, 1);
        product_discount.splice(rowindex, 1);
        tax_rate.splice(rowindex, 1);
        tax_name.splice(rowindex, 1);
        tax_method.splice(rowindex, 1);
        unit_name.splice(rowindex, 1);
        unit_operator.splice(rowindex, 1);
        unit_operation_value.splice(rowindex, 1);

        localStorageProductId.splice(rowindex, 1);
        localStorageQty.splice(rowindex, 1);
        localStorageSaleUnit.splice(rowindex, 1);
        localStorageProductDiscount.splice(rowindex, 1);
        localStorageTaxRate.splice(rowindex, 1);
        localStorageNetUnitPrice.splice(rowindex, 1);
        localStorageTaxValue.splice(rowindex, 1);
        localStorageSubTotalUnit.splice(rowindex, 1);
        localStorageSubTotal.splice(rowindex, 1);
        localStorageProductCode.splice(rowindex, 1);

        localStorageTaxName.splice(rowindex, 1);
        localStorageTaxMethod.splice(rowindex, 1);
        localStorageTempUnitName.splice(rowindex, 1);
        localStorageSaleUnitOperator.splice(rowindex, 1);
        localStorageSaleUnitOperationValue.splice(rowindex, 1);

        localStorage.setItem("localStorageProductId", localStorageProductId);
        localStorage.setItem("localStorageQty", localStorageQty);
        localStorage.setItem("localStorageSaleUnit", localStorageSaleUnit);
        localStorage.setItem("localStorageProductCode", localStorageProductCode);
        localStorage.setItem("localStorageProductDiscount", localStorageProductDiscount);
        localStorage.setItem("localStorageTaxRate", localStorageTaxRate);
        localStorage.setItem("localStorageTaxName", localStorageTaxName);
        localStorage.setItem("localStorageTaxMethod", localStorageTaxMethod);
        localStorage.setItem("localStorageTempUnitName", localStorageTempUnitName);
        localStorage.setItem("localStorageSaleUnitOperator", localStorageSaleUnitOperator);
        localStorage.setItem("localStorageSaleUnitOperationValue", localStorageSaleUnitOperationValue);
        localStorage.setItem("localStorageNetUnitPrice", localStorageNetUnitPrice);
        localStorage.setItem("localStorageTaxValue", localStorageTaxValue);
        localStorage.setItem("localStorageSubTotalUnit", localStorageSubTotalUnit);
        localStorage.setItem("localStorageSubTotal", localStorageSubTotal);

        $(this).closest("tr").remove();
        localStorage.setItem("tbody-id", $("table.order-list tbody").html());
        calculateTotal();
        deletingRow = false;
    });

    //Edit product
    $("table.order-list").on("click", ".edit-product", function() {
        rowindex = $(this).closest('tr').index();
        edit();
    });

    //Update product
    $('button[name="update_btn"]').on("click", function() {
        // console.log('hi');
        if(is_imei[rowindex]) {
            var imeiNumbers = '';
            $("#editModal .imei-numbers").each(function(i) {
                if (i)
                    imeiNumbers += ','+ $(this).val();
                else
                    imeiNumbers = $(this).val();
            });
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.imei-number').val(imeiNumbers);
        }

        var edit_discount = $('input[name="edit_discount"]').val();
        var edit_qty = $('input[name="edit_qty"]').val();
        var edit_unit_price = $('input[name="edit_unit_price"]').val();

        if (parseFloat(edit_discount) > parseFloat(edit_unit_price)) {
            alert('Invalid Discount Input!');
            return;
        }

        if(edit_qty < 0) {
            $('input[name="edit_qty"]').val(1);
            edit_qty = 1;
            alert("Quantity can't be less than 0");
        }

        var tax_rate_all = <?php echo json_encode($tax_rate_all) ?>;

        tax_rate[rowindex] = localStorageTaxRate[rowindex] = parseFloat(tax_rate_all[$('select[name="edit_tax_rate"]').val()]);
        tax_name[rowindex] = localStorageTaxName[rowindex] = $('select[name="edit_tax_rate"] option:selected').text();

        product_discount[rowindex] = $('input[name="edit_discount"]').val();
        if(product_type[pos] == 'standard'){
            var row_unit_operator = unit_operator[rowindex].slice(0, unit_operator[rowindex].indexOf(","));
            var row_unit_operation_value = unit_operation_value[rowindex].slice(0, unit_operation_value[rowindex].indexOf(","));
            if (row_unit_operator == '*') {
                product_price[rowindex] = $('input[name="edit_unit_price"]').val() / row_unit_operation_value;
            } else {
                product_price[rowindex] = $('input[name="edit_unit_price"]').val() * row_unit_operation_value;
            }
            var position = $('select[name="edit_unit"]').val();
            var temp_operator = temp_unit_operator[position];
            var temp_operation_value = temp_unit_operation_value[position];
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.sale-unit').val(temp_unit_name[position]);
            temp_unit_name.splice(position, 1);
            temp_unit_operator.splice(position, 1);
            temp_unit_operation_value.splice(position, 1);

            temp_unit_name.unshift($('select[name="edit_unit"] option:selected').text());
            temp_unit_operator.unshift(temp_operator);
            temp_unit_operation_value.unshift(temp_operation_value);

            unit_name[rowindex] = localStorageTempUnitName[rowindex] = temp_unit_name.toString() + ',';
            unit_operator[rowindex] = localStorageSaleUnitOperator[rowindex] = temp_unit_operator.toString() + ',';
            unit_operation_value[rowindex] = localStorageSaleUnitOperationValue[rowindex] = temp_unit_operation_value.toString() + ',';

            localStorage.setItem("localStorageTaxRate", localStorageTaxRate);
            localStorage.setItem("localStorageTaxName", localStorageTaxName);
            localStorage.setItem("localStorageTempUnitName", localStorageTempUnitName);
            localStorage.setItem("localStorageSaleUnitOperator", localStorageSaleUnitOperator);
            localStorage.setItem("localStorageSaleUnitOperationValue", localStorageSaleUnitOperationValue);
        }
        else {
            product_price[rowindex] = $('input[name="edit_unit_price"]').val();
        }
        checkDiscount(edit_qty, false);

        $('#editModal').modal('hide');
    });

    $('button[name="order_discount_btn"]').on("click", function() {
        calculateGrandTotal();
    });

    $('button[name="shipping_cost_btn"]').on("click", function() {
        calculateGrandTotal();
    });

    $('button[name="order_tax_btn"]').on("click", function() {
        calculateGrandTotal();
    });

    $(".coupon-check").on("click",function() {
        couponDiscount();
    });

    $(".payment-btn").on("click", function() {
        var audio = $("#mysoundclip2")[0];
        audio.play();
        $('.paid_amount').val($("#grand-total").text());
        $('.paying_amount').val($("#grand-total").text());
        $('.qc').data('initial', 1);
    });

    $("#draft-btn").on("click",function(){
        var audio = $("#mysoundclip2")[0];
        audio.play();
        $('input[name="sale_status"]').val(3);
        $('input[name="paying_amount"]').prop('required',false);
        $('input[name="paid_amount"]').prop('required',false);
        var rownumber = $('table.order-list tbody tr:last').index();
        if (rownumber < 0) {
            alert("Please insert product to order table!")
        }
        else
            $('.payment-form').submit();
    });

    $("#submit-btn").on("click", function() {
        var grand_total = parseFloat($("#grand-total").text()) || 0;
        var paid_amount = 0;
        $('.paid_amount').each(function() {
            paid_amount += parseFloat($(this).val()) || 0;
        });
        
        var new_due = grand_total - paid_amount;
        var total_future_due = current_customer_due + new_due;
        
        if (current_customer_due_limit > 0 && total_future_due > current_customer_due_limit) {
            alert('Customer due limit exceeded! Current Due: ' + current_customer_due.toFixed(2) + ', New Due: ' + new_due.toFixed(2) + ', Limit: ' + current_customer_due_limit.toFixed(2));
        } else {
            $('.payment-form').submit();
        }
    });

    $("#gift-card-btn").on("click",function() {
        appendRemoveElement('gift-card');
    });

    $("#credit-card-btn").on("click",function() {
        appendRemoveElement('credit-card');
    });

    $("#cheque-btn").on("click",function() {
        appendRemoveElement('cheque');
    });

    $("#cash-btn").on("click",function() {
        appendRemoveElement('cash');
    });

    $("#moneipoint-btn").on("click",function() {
        appendRemoveElement('moneipoint');
    });

    $("#multiple-payment-btn").on("click",function() {
        appendRemoveElement('multiplepay');
    });

    $("#deposit-btn").on("click",function() {
        appendRemoveElement('deposit');
    });

    $("#point-btn").on("click",function() {
        appendRemoveElement('points');
    });

    $(".pay-options").on("click", function () {
        appendRemoveElement($(this).val(), true);
    });

    function changeLabelText(labelText) {
        $("#received-paying").text(labelText);
    }

    function appendRemoveElement(className, payOption = false){
        ismultiplepayment = 0;
        $('.remove-element').remove();
        $('.selectpicker').selectpicker('refresh');
        $('select[name="paid_by_id_select[]"]').parent().parent().addClass('d-none');
        $('.paid_amount').parent().addClass('d-none');
        $('.paying_amount').parent().addClass('d-none');
        $('.add-more').parent().addClass('d-none');
        $('.total_payable').text($('#grand-total').text());
        $('.total_paying').text($('#grand-total').text());
        $('.due').text(0);
        $('.new-row').remove();
        $('#submit-btn').prop('disabled',false);
        updateChange();

        $("#received-paying").text("Cash Received");
        if (payOption) {
            $("#received-paying").text("Paying Amount");

            let $select = $('select[name="paid_by_id_select[]"]');
            if ($select.find(`option[value="${className}"]`).length === 0) {
                $select.append(`<option value="${className}">${className}</option>`);
            }
            $select.val(className);

            $('.paying_amount').parent().addClass('col-md-12').removeClass('col-md-3 d-none');
            $('.paying_amount').addClass('cash_paying_amount');
        }

        var appendElement = '';
        if (className == 'cash') {
            $('select[name="paid_by_id_select[]"]').val(1);
            $('.paying_amount').parent().addClass('col-md-12').removeClass('col-md-3 d-none');
            $('.paying_amount').addClass('cash_paying_amount');
        }
        else if (className == 'gift-card') {
            $('select[name="paid_by_id_select[]"]').val(2);
            appendElement = `<div class="form-group col-md-12 gift-card remove-element">
                                <label> {{__('file.Gift Card')}} *</label>
                                <input type="hidden" name="gift_card_id">
                                <select id="gift_card_id_select" name="gift_card_id_select" class="selectpicker form-control" data-live-search="true" data-live-search-style="begins" title="Select Gift Card..."></select>
                            </div>`;
            $.ajax({
                url: '{{url("/sales/get_gift_card")}}/',
                type: "GET",
                dataType: "json",
                success:function(data) {
                    $('#add-payment select[name="gift_card_id_select"]').empty();
                    $.each(data, function(index) {
                        gift_card_amount[data[index]['id']] = data[index]['amount'];
                        gift_card_expense[data[index]['id']] = data[index]['expense'];
                        $('#add-payment select[name="gift_card_id_select"]').append('<option value="'+ data[index]['id'] +'">'+ data[index]['card_no'] +'</option>');
                    });
                    $('.selectpicker').selectpicker('refresh');
                    $('.selectpicker').selectpicker();
                }
            });
        }
        else if (className == 'credit-card') {
            $('select[name="paid_by_id_select[]"]').val(3);
            appendElement = `<div class="form-group col-md-12 credit-card remove-element">
                                <div class="row">
                                    <div class="col-md-5">
                                        <label>Card Number</label>
                                        <input class="form-control" name="card_number" class="card_name">
                                    </div>
                                    <div class="col-md-5">
                                        <label>Card Holder Name</label>
                                        <input class="form-control" name="card_holder_name">
                                    </div>
                                    <div class="col-md-2">
                                        <label>Card Type</label>
                                        <select class="form-control" name="card_type">
                                            <option>Visa</option>
                                            <option>Master Card</option>
                                        </select>
                                    </div>
                                </div>
                            </div>`;
        }
        else if (className == 'cheque') {
            $('select[name="paid_by_id_select[]"]').val(4);
            appendElement = `<div class="form-group col-md-12 cheque remove-element">
                            <label>{{__('file.Cheque Number')}} *</label>
                            <input type="text" name="cheque_no" class="form-control" value="" required>
                        </div>`;

        }
        else if (className == 'deposit') {
            $('select[name="paid_by_id_select[]"]').val(6);
            if($('input[name="paid_amount[]"]').val() > deposit[$('#customer_id').val()]){
                alert('Amount exceeds customer deposit! Customer deposit : '+ deposit[$('#customer_id').val()]);

            }
            else {
                $('#add-payment').modal('show');
            }
        }
        else if (className == 'points') {
            $('select[name="paid_by_id_select[]"]').val(7);
            pointCalculation();
        }
        else if (className == 'multiplepay') {
            ismultiplepayment = 1;
            $('select[name="paid_by_id_select[]"]').val(1);
            $('select[name="paid_by_id_select[]"]').parent().parent().removeClass('d-none');
            $('.paid_amount').parent().removeClass('d-none');
            $('.paying_amount').parent().removeClass('col-md-12 d-none').addClass('col-md-3');
            $('.paying_amount').removeClass('cash_paying_amount')
            $('.add-more').parent().removeClass('d-none');
        }
        $("#payment-select-row .row:eq(0)").append(appendElement);

    }

    function pointCalculation() {
        paid_amount = $('input[name=paid_amount]').val();
        required_point = Math.ceil(paid_amount / reward_point_setting['per_point_amount']);
        if(required_point > points[$('#customer_id').val()]) {
        alert('Customer does not have sufficient points. Available points: '+points[$('#customer_id').val()]);
        }
        else {
        $("input[name=used_points]").val(required_point);
        }
    }

    $(document).on("change", 'select[name="paid_by_id_select[]"]', function() {
        updateChange();
        var id = $(this).val();
        var appendElement = '';
        $(".payment-form").off("submit");
        $(this).parent().parent().siblings('.cash-received-container').addClass('d-none');
        $(this).parent().parent().siblings('.gift-card').remove();
        $(this).parent().parent().siblings('.credit-card').remove();
        $(this).parent().parent().siblings('.cheque').remove();
        //cash
        if(id == 1){
            $(this).parent().parent().siblings('.cash-received-container').removeClass('d-none');
        }
        //gift
        else if(id == 2) {
            appendElement = `<div class="form-group col-md-10 gift-card remove-element">
                                <label> {{__('file.Gift Card')}} *</label>
                                <input type="hidden" name="gift_card_id">
                                <select id="gift_card_id_select" name="gift_card_id_select" class="selectpicker form-control" data-live-search="true" data-live-search-style="begins" title="Select Gift Card..."></select>
                            </div>`;
            $(this).closest('.col-md-3').after(appendElement);

            $.ajax({
                url: '{{url("/sales/get_gift_card")}}/',
                type: "GET",
                dataType: "json",
                success:function(data) {
                    $('#add-payment select[name="gift_card_id_select"]').empty();
                    $.each(data, function(index) {
                        gift_card_amount[data[index]['id']] = data[index]['amount'];
                        gift_card_expense[data[index]['id']] = data[index]['expense'];
                        $('#add-payment select[name="gift_card_id_select"]').append('<option value="'+ data[index]['id'] +'">'+ data[index]['card_no'] +'</option>');
                    });
                    $('.selectpicker').selectpicker('refresh');
                    $('.selectpicker').selectpicker();
                }
            });
        }
        //credit
        else if (id == 3) {
            appendElement = `<div class="form-group col-md-10 credit-card remove-element">
                                <div class="row">
                                    <div class="col-md-5">
                                        <label>Card Number</label>
                                        <input class="form-control" name="card_number" class="card_name">
                                    </div>
                                    <div class="col-md-5">
                                        <label>Card Holder Name</label>
                                        <input class="form-control" name="card_holder_name">
                                    </div>
                                    <div class="col-md-2">
                                        <label>Card Type</label>
                                        <select class="form-control" name="card_type">
                                            <option>Visa</option>
                                            <option>Master Card</option>
                                        </select>
                                    </div>
                                </div>
                            </div>`;
            $(this).closest('.col-md-3').after(appendElement);
        }
        //cheque
        else if (id == 4) {
            appendElement = `<div class="form-group col-md-10 cheque remove-element">
                            <label>{{__('file.Cheque Number')}} *</label>
                            <input type="text" name="cheque_no" class="form-control" value="" required>
                        </div>`;
            $(this).closest('.col-md-3').after(appendElement);
        }
        //deposit
        else if(id == 6) {

        }
        //point
        else if(id == 7) {
            pointCalculation();
        }
    });

    $(document).on("change", '#add-payment select[name="gift_card_id_select"]', function() {
        var balance = gift_card_amount[$(this).val()] - gift_card_expense[$(this).val()];
        $('#add-payment input[name="gift_card_id"]').val($(this).val());
        if (ismultiplepayment == 0) {
            if($('input[name="paid_amount[]"]').val() > balance){
                $('#submit-btn').prop('disabled',true);
                alert('Amount exceeds card balance! Gift Card balance: '+ balance);
            }else{
                $('#submit-btn').prop('disabled',false);
            }
        }else{
            // $(this).parent().parent().siblings('.paying-amount-container').children('.paid_amount').val(balance);
            updateChange();
        }

    });

    function change(paying_amount, paid_amount) {
        $("#change").text( parseFloat(paying_amount - paid_amount).toFixed({{$general_setting->decimal}}));
    }

    // Event listener for changes to paid_amount
    $(document).on("keyup", '.paid_amount', function() {
        let paid_amount = parseFloat($(this).val()) || 0;
        if(paid_amount < 0){
            $(this).val(0);
        }
        // Call the change function to update the change amount for this specific row
        calculatePayingAmount();
        updateChange();
    });
    // Event listener for changes to paid_amount
    $(document).on("keyup", '.paying_amount', function() {
        let paying_amount = parseFloat($(this).val()) || 0;
        if(paying_amount < 0){
            $(this).val(0);
        }
        updateChange();
    });

    $(document).on("keyup", '.cash_paying_amount', function() {
        let paying_amount = parseFloat($(this).val()) || 0;
        let grandTotal = parseFloat($("#grand-total").text()) || 0;
        let paid_amount = 0;
        if(paying_amount < grandTotal){
            // console.log(1);
            $('.paid_amount').val(paying_amount);
            $('.total_paying').text(paying_amount);
            $('.due').text(grandTotal - paying_amount);

            paid_amount = $('.paid_amount').val();
        }else if(paying_amount > grandTotal){
            // console.log(2);
            $('.paid_amount').val(grandTotal);
            $('.total_paying').text(grandTotal);
            $('.due').text(0);

            paid_amount = $('.paid_amount').val();
        }else if(paying_amount == grandTotal){
            // console.log(3);
            $('.paid_amount').val(grandTotal);
            $('.total_paying').text(grandTotal);
            $('.due').text(0);
            paid_amount = $('.paid_amount').val();
        }

        if(paying_amount < 0){
            $(this).val(0);
        }
        updateChange();
    });

    // Update the change text for the specific row
    function updateChange() {
        let change = 0;
        $('select[name="paid_by_id_select[]"]').each(function() {
            if ($(this).val() == '1') {
                let $row = $(this).closest('.row');
                let paying_amount = parseFloat($row.find('.paying_amount').val()) || 0;
                let paid_amount = parseFloat($row.find('.paid_amount').val()) || 0;
                change += paying_amount - paid_amount;
            }
        });
        $('.change').text((change).toFixed({{$general_setting->decimal}}));
    }

    // Function to calculate the total and update the total_payable
    function calculatePayingAmount() {

        let total = 0;
        let due = 0;
        let grandTotal = parseFloat($("#grand-total").text()) || 0;

        // Loop through each paying_amount field and sum their values
        $('.paid_amount').each(function() {
            let value = $(this).val();

            // Check if the value is a valid number
            if ($.isNumeric(value)) {
                total += parseFloat(value);
                due = grandTotal - total;
            }
        });
        // Update the total_payable with the total
        $('.total_paying').text(total);
        $('.due').text(due);
    }

    function confirmDelete() {
        if (confirm("Are you sure want to delete?")) {
            return true;
        }
        return false;
    }

    $('.transaction-btn-plus').on("click", function() {
        $(this).addClass('d-none');
        $('.transaction-btn-close').removeClass('d-none');
    });

    $('.transaction-btn-close').on("click", function() {
        $(this).addClass('d-none');
        $('.transaction-btn-plus').removeClass('d-none');
    });

    $('.coupon-btn-plus').on("click", function() {
        $(this).addClass('d-none');
        $('.coupon-btn-close').removeClass('d-none');
    });

    $('.coupon-btn-close').on("click", function() {
        $(this).addClass('d-none');
        $('.coupon-btn-plus').removeClass('d-none');
    });

    $(document).on('click', '.qc-btn', function(e) {
        if($(this).data('amount')) {
            if($('.qc').data('initial')) {
                $('input[name="paying_amount"]').val($(this).data('amount').toFixed({{ $general_setting->decimal }}));
                $('.qc').data('initial', 0);
            }else {
                $('input[name="paying_amount"]').val( (parseFloat($('input[name="paying_amount"]').val()) + $(this).data('amount')).toFixed({{$general_setting->decimal}}));
            }
        }
        else
            $('input[name="paying_amount"]').val('{{number_format(0, $general_setting->decimal, '.','')}}');
        change( $('input[name="paying_amount"]').val(), $('input[name="paid_amount"]').val() );
    });

    // function change(paying_amount, paid_amount) {
    //     $("#change").text( parseFloat(paying_amount - paid_amount).toFixed({{$general_setting->decimal}}));
    // }

    function confirmDelete() {
        if (confirm("Are you sure want to delete?")) {
            return true;
        }
        return false;
    }

    function productSearch(data) {
        var product_info = data.split("|");
        // ['61170981', 'Hello', 'bello1', '0']
        var item_code = product_info[0];
        var pre_qty = 0;
        
        var flag = true;

        $(".product-code").each(function(i) {
            if ($(this).val() == item_code) {
                rowindex = i;
                if(product_info[2] != 'null') {
                    imeiNumbers = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .imei-number').val();
                    imeiNumbersArray = imeiNumbers.split(",");
                    // console.log('arra '+ rowindex);


                    if(imeiNumbersArray.includes(product_info[2])) {
                        alert('Same imei or serial number is not allowed!');
                        flag = false;
                        $('#lims_productcodeSearch').val('');
                    }
                }
                pre_qty = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val();
            }
        });
        if(flag)
        {
            @if(in_array('restaurant',explode(',',$general_setting->modules)))
            data += '?'+$('#customer_id').val()+'?'+1;
            @else
            data += '?'+$('#customer_id').val()+'?'+(parseFloat(pre_qty) + 1);
            @endif
            
            $.ajax({
                type: 'GET',
                async: false,
                url: '{{url("sales/lims_product_search")}}',
                data: {
                    data: data
                },
                success: function(data) {
                    // Define product_warehouse_price globally
                    if (typeof product_warehouse_price === 'undefined') {
                        product_warehouse_price = [];
                    }
                    product_warehouse_price = data[21];
                    var flag = 1;;
                    // console.log($general_setting->modules);
                    @if(!in_array('restaurant',explode(',',$general_setting->modules)))
                    //  alert('sss222');
                        if (pre_qty > 0) {
                            var qty = data[15];
                            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val(qty);
                            pos = product_code.indexOf(data[1]);
                            if(!data[11] && product_warehouse_price[pos]) {
                                product_price[rowindex] = parseFloat(product_warehouse_price[pos] * currency['exchange_rate']) + parseFloat(product_warehouse_price[pos] * currency['exchange_rate'] * customer_group_rate);
                            }
                            else{
                                product_price[rowindex] = parseFloat(data[2] * currency['exchange_rate']) + parseFloat(data[2] * currency['exchange_rate'] * customer_group_rate);
                            }
                            checkDiscount(String(qty), true);
                            flag = 0;
                            checkQuantity(String(qty), true);
                            flag = 0;

                            localStorage.setItem("tbody-id", $("table.order-list tbody").html());
                        }
                    @endif

                    $("input[name='product_code_name']").val('');
                    
                    var pre_qty_text = product_info[2];
                    let preQty = pre_qty_text.match(/\d+/);
                    // console.log(preQty, "preQty");

                    if(flag){
                        // console.log(data,"data");
                        if(preQty > 0){
                             addNewProduct(data); 
                        }else{
                            alert('This product is Out of Stock!');
                        }
                        
                        // monir
                        
                    }
                    else if(data[18]) {
                        var imeiNumbers = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.imei-number').val();
                        if(imeiNumbers)
                            imeiNumbers += ','+data[18];
                        else
                            imeiNumbers = data[18];
                        $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.imei-number').val(imeiNumbers);
                    }
                }
            });
        }

    }

    function addNewProduct(data){
        var newRow = $("<tr>");
        var cols = '';
        temp_unit_name = (data[6]).split(',');
        pos = product_code.indexOf(data[1]);
        var qtyInputId = 'pos-qty-' + ((posQtySeq = (posQtySeq || 0) + 1));
        
        // Define product_warehouse_price if not defined
        if (typeof product_warehouse_price === 'undefined') {
            product_warehouse_price = [];
        }
        if(authUser > 2){
            cols += '<td class="col-sm-3 col-3 product-title"><strong>' + data[0] + '<br><span>' + data[1] + '</span> | In Stock: <span class="in-stock"></span> <strong class="product-price d-md-none"></strong>';
        }else{
            cols += '<td class="col-sm-3 col-3 product-title"><strong class="edit-product btn btn-link" data-toggle="modal" data-target="#editModal">' + data[0] + ' <i class="fa fa-edit"></i></strong><br><span>' + data[1] + '</span> | In Stock: <span class="in-stock"></span> <strong class="product-price d-md-none"></strong>';
        }

        if(data[12]) {
            cols += '<br><input style="font-size:13px;padding:3px 25px 3px 10px;height:30px !important" type="text" class="form-control batch-no" value="'+batch_no[pos]+'" required/> <input type="hidden" class="product-batch-id" name="product_batch_id[]" value="'+product_batch_id[pos]+'"/>';
        }
        else {
            cols += '<input type="text" class="form-control batch-no d-none" disabled/> <input type="hidden" class="product-batch-id" name="product_batch_id[]"/>';
        }
        cols += '</td>';
        cols += '<td class="col-sm-2 product-category d-none d-md-block">'+ data[19] +'</td>';
        cols += '<td class="col-sm-2 product-price d-none d-md-block"></td>';
        cols += '<td class="col-sm-3"><div class="input-group"><span class="input-group-btn"><button type="button" class="ibtnDel btn btn-danger btn-sm mr-3"><i class="dripicons-cross"></i></button><button type="button" class="btn btn-default minus"><span class="dripicons-minus"></span></button></span><input type="text" id="'+qtyInputId+'" name="qty[]" class="form-control qty numkey input-number" step="any" value="'+data[15]+'" required><span class="input-group-btn"><button type="button" class="btn btn-default plus"><span class="dripicons-plus"></span></button></span></div></td>';
        cols += '<td class="col-sm-2 sub-total"></td>';
        cols += '<input type="hidden" class="product-code" name="product_code[]" value="' + data[1] + '"/>';
        cols += '<input type="hidden" class="product-id" name="product_id[]" value="' + data[9] + '"/>';
        cols += '<input type="hidden" class="product-name" name="product_name[]" value="' + data[0] + '"/>';
        cols += '<input type="hidden" class="product_price" />';
        cols += '<input type="hidden" class="sale-unit" name="sale_unit[]" value="' + temp_unit_name[0] + '"/>';
        cols += '<input type="hidden" class="net_unit_price" name="net_unit_price[]" />';
        cols += '<input type="hidden" class="discount-value" name="discount[]" />';
        cols += '<input type="hidden" class="tax-rate" name="tax_rate[]" value="' + data[3] + '"/>';
        cols += '<input type="hidden" class="tax-value" name="tax[]" />';
        cols += '<input type="hidden" class="tax-name" value="'+data[4]+'" />';
        cols += '<input type="hidden" class="tax-method" value="'+data[5]+'" />';
        cols += '<input type="hidden" class="sale-unit-operator" value="'+data[7]+'" />';
        cols += '<input type="hidden" class="sale-unit-operation-value" value="'+data[8]+'" />';
        cols += '<input type="hidden" class="subtotal-value" name="subtotal[]" />';
        if(data[18])
            cols += '<input type="hidden" class="imei-number" name="imei_number[]" value="'+data[18]+'" />';
        else
            cols += '<input type="hidden" class="imei-number" name="imei_number[]" value="" />';
        if(data[19])
            cols += '<input type="hidden" class="topping_product" name="topping_product[]" value="" />';
            cols += '<input type="hidden" class="topping-price" name="topping-price" value="" />';

        newRow.append(cols);
        if(keyboard_active==1) {
            $("table.order-list tbody").prepend(newRow).find('.qty').keyboard({usePreview: false, layout: 'custom', display: { 'accept'  : '&#10004;', 'cancel'  : '&#10006;' }, customLayout : {
            'normal' : ['1 2 3', '4 5 6', '7 8 9','0 {dec} {bksp}','{clear} {cancel} {accept}']}, restrictInput : true, preventPaste : true, autoAccept : true, css: { container: 'center-block dropdown-menu', buttonDefault: 'btn btn-default', buttonHover: 'btn-primary',buttonAction: 'active', buttonDisabled: 'disabled'},});
        }
        else
            $("table.order-list tbody").prepend(newRow);

        rowindex = newRow.index();
        posLastQtyInputId = qtyInputId;

        if(!data[11] && product_warehouse_price[pos]) {
            product_price.splice(rowindex, 0, parseFloat(product_warehouse_price[pos] * currency['exchange_rate']) + parseFloat(product_warehouse_price[pos] * currency['exchange_rate'] * customer_group_rate));
        }
        else {
            product_price.splice(rowindex, 0, parseFloat(data[2] * currency['exchange_rate']) + parseFloat(data[2] * currency['exchange_rate'] * customer_group_rate));
        }
        if(data[16])
            wholesale_price.splice(rowindex, 0, parseFloat(data[16] * currency['exchange_rate']) + parseFloat(data[16] * currency['exchange_rate'] * customer_group_rate));
        else
            wholesale_price.splice(rowindex, 0, '{{number_format(0, $general_setting->decimal, '.', '')}}');
        cost.splice(rowindex, 0, parseFloat(data[17] * currency['exchange_rate']));
        product_discount.splice(rowindex, 0, '{{number_format(0, $general_setting->decimal, '.', '')}}');
        tax_rate.splice(rowindex, 0, parseFloat(data[3]));
        tax_name.splice(rowindex, 0, data[4]);
        tax_method.splice(rowindex, 0, data[5]);
        unit_name.splice(rowindex, 0, data[6]);
        unit_operator.splice(rowindex, 0, data[7]);
        unit_operation_value.splice(rowindex, 0, data[8]);
        is_imei.splice(rowindex, 0, data[13]);
        is_variant.splice(rowindex, 0, data[14]);
        $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product_price').val(product_price[rowindex]);
        localStorageQty.splice(rowindex, 0, data[15]);
        localStorageProductId.splice(rowindex, 0, data[9]);
        localStorageProductCode.splice(rowindex, 0, data[1]);
        localStorageSaleUnit.splice(rowindex, 0, temp_unit_name[0]);
        localStorageProductDiscount.splice(rowindex, 0, product_discount[rowindex]);
        localStorageTaxRate.splice(rowindex, 0, tax_rate[rowindex].toFixed({{$general_setting->decimal}}));
        localStorageTaxName.splice(rowindex, 0, data[4]);
        localStorageTaxMethod.splice(rowindex, 0, data[5]);
        localStorageTempUnitName.splice(rowindex, 0, data[6]);
        localStorageSaleUnitOperator.splice(rowindex, 0, data[7]);
        localStorageSaleUnitOperationValue.splice(rowindex, 0, data[8]);
        //put some dummy value
        localStorageNetUnitPrice.splice(rowindex, 0, '{{number_format(0, $general_setting->decimal, '.', '')}}');
        localStorageTaxValue.splice(rowindex, 0, '{{number_format(0, $general_setting->decimal, '.', '')}}');
        localStorageSubTotalUnit.splice(rowindex, 0, '{{number_format(0, $general_setting->decimal, '.', '')}}');
        localStorageSubTotal.splice(rowindex, 0, '{{number_format(0, $general_setting->decimal, '.', '')}}');

        localStorage.setItem("localStorageProductId", localStorageProductId);
        localStorage.setItem("localStorageSaleUnit", localStorageSaleUnit);
        localStorage.setItem("localStorageProductCode", localStorageProductCode);
        localStorage.setItem("localStorageTaxName", localStorageTaxName);
        localStorage.setItem("localStorageTaxMethod", localStorageTaxMethod);
        localStorage.setItem("localStorageTempUnitName", localStorageTempUnitName);
        localStorage.setItem("localStorageSaleUnitOperator", localStorageSaleUnitOperator);
        localStorage.setItem("localStorageSaleUnitOperationValue", localStorageSaleUnitOperationValue);
        checkQuantity(data[15], true);
        checkDiscount(data[15], true);

        localStorage.setItem("tbody-id", $("table.order-list tbody").html());
        if(data[16]) {
            populatePriceOption();
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.edit-product').click();
        }

        if(data[18]) {
            var imeiNumbers = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.imei-number').val();
            if(imeiNumbers)
                imeiNumbers += ','+data[18];
            else
                imeiNumbers = data[18];
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.imei-number').val(imeiNumbers);
        }

        if (data[19] && Array.isArray(data[19]) && data[19].length > 0) {
            // Create modal content
            let modalContent = '<form id="product-selection-form">';
            data[19].forEach(product => {
                modalContent += `
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="productOption" id="product_${product.id}" value="${product.id}" data-name="${product.name}" data-price="${product.price}">
                        <label class="form-check-label" for="product_${product.id}">
                            ${product.name} (${product.code}) - ${product.price}
                        </label>
                    </div>`;
            });
            modalContent += '</form>';

            // Show modal
            const modalHTML = `
                <div class="modal fade" id="productSelectionModal" tabindex="-1" role="dialog" aria-labelledby="productSelectionModalLabel" aria-hidden="true">
                    <div class="modal-dialog" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="productSelectionModalLabel">Select Additional Products</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                ${modalContent}
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                <button type="button" class="btn btn-primary" id="confirmSelection">Confirm</button>
                            </div>
                        </div>
                    </div>
                </div>`;

            // Append modal to the body and show it
            $("body").append(modalHTML);
            $("#productSelectionModal").modal('show');

            // Handle selection confirmation
            $("#confirmSelection").on('click', function () {
                let selectedToppings = [];
                let totalAdditionalPrice = 0;

                $("input[name='productOption']:checked").each(function () {
                    const topping = {
                        id: $(this).val(),
                        name: $(this).data('name'),
                        price: parseFloat($(this).data('price'))
                    };

                    selectedToppings.push(topping);
                    totalAdditionalPrice += topping.price;
                });

                if (selectedToppings.length > 0) {
                    // Convert the selected toppings array to JSON
                    const selectedToppingsJson = JSON.stringify(selectedToppings);

                    // Append toppings to the main product row
                    const selectedProductNames = selectedToppings.map(t => t.name).join(', ');
                    newRow.find('.product-title').append(`<br><small>Includes: ${selectedProductNames}</small>`);
                    
                    newRow.find('.topping_product').val(selectedToppingsJson); // Store JSON in hidden field

                    // Update the total price
                    const currentPrice = parseFloat(newRow.find('.product-price').text()) || 0;
                    const newPrice = currentPrice + totalAdditionalPrice;
                    newRow.find('.product-price').text(newPrice.toFixed({{$general_setting->decimal}}));
                    newRow.find('.sub-total').text(newPrice.toFixed({{$general_setting->decimal}}));
                    newRow.find('.product_price').val(newPrice.toFixed({{$general_setting->decimal}}));
                    newRow.find('.topping-price').val(totalAdditionalPrice.toFixed({{$general_setting->decimal}}));
                }

                $("#productSelectionModal").modal('hide');
                $(".modal-backdrop").remove();
                $("#productSelectionModal").remove();
                calculateTotal();
            });

            // Stop further processing until the modal is resolved
            return;
        }
    }

    function populatePriceOption() {
        $('#editModal select[name=price_option]').empty();
        $('#editModal select[name=price_option]').append('<option value="'+ product_price[rowindex] +'">'+ product_price[rowindex] +'</option>');
        if(wholesale_price[rowindex] > 0)
            $('#editModal select[name=price_option]').append('<option value="'+ wholesale_price[rowindex] +'">'+ wholesale_price[rowindex] +'</option>');
        $('.selectpicker').selectpicker('refresh');
    }

    function edit(){
        $(".imei-section").remove();
        if(is_imei[rowindex]) {

            var imeiNumbers = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.imei-number').val();

            if(imeiNumbers.length) {
                imeiArrays = [...new Set(imeiNumbers.split(","))];
                // imeiArrays = imeiNumbers.split(",");
                htmlText = `<div class="col-md-8 form-group imei-section">
                            <label>IMEI or Serial Numbers</label>
                            <div class="table-responsive ml-2">
                                <table id="imei-table" class="table table-hover">
                                    <tbody>`;
                for (var i = 0; i < imeiArrays.length; i++) {
                    htmlText += `<tr>
                                    <td>
                                        <input type="text" class="form-control imei-numbers" name="imei_numbers[]" value="`+imeiArrays[i]+`" />
                                    </td>
                                    <td>
                                        <button type="button" class="imei-del btn btn-sm btn-danger">X</button>
                                    </td>
                                </tr>`;
                }
                htmlText += `</tbody>
                                </table>
                            </div>
                        </div>`;
                $("#editModal .modal-element").append(htmlText);
            }
        }
        populatePriceOption();
        $("#product-cost").text(cost[rowindex]);
        var row_product_name_code = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('td:nth-child(1) > strong:nth-child(1)').text();
        $('#modal_header').text(row_product_name_code);

        var qty = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.qty').val();
        $('input[name="edit_qty"]').val(qty);

        $('input[name="edit_discount"]').val(parseFloat(product_discount[rowindex]).toFixed({{$general_setting->decimal}}));

        var tax_name_all = <?php echo json_encode($tax_name_all) ?>;
        pos = tax_name_all.indexOf(tax_name[rowindex]);
        $('select[name="edit_tax_rate"]').val(pos);

        var row_product_code = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product-code').val();
        pos = product_code.indexOf(row_product_code);
        if(product_type[pos] == 'standard'){
            unitConversion();
            temp_unit_name = (unit_name[rowindex]).split(',');
            temp_unit_name.pop();
            temp_unit_operator = (unit_operator[rowindex]).split(',');
            temp_unit_operator.pop();
            temp_unit_operation_value = (unit_operation_value[rowindex]).split(',');
            temp_unit_operation_value.pop();
            $('select[name="edit_unit"]').empty();
            $.each(temp_unit_name, function(key, value) {
                $('select[name="edit_unit"]').append('<option value="' + key + '">' + value + '</option>');
            });
            $("#edit_unit").show();
        }
        else{
            row_product_price = product_price[rowindex];
            $("#edit_unit").hide();
        }
        $('input[name="edit_unit_price"]').val(row_product_price.toFixed({{$general_setting->decimal}}));
        $('.selectpicker').selectpicker('refresh');
    }

    //Delete imei
    $(document).on("click", "table#imei-table tbody .imei-del", function() {
        $(this).closest("tr").remove();
        //decreaing qty
        var edit_qty = parseFloat($('input[name="edit_qty"]').val());
        $('input[name="edit_qty"]').val(edit_qty-1);
    });

    function couponDiscount() {
        var rownumber = $('table.order-list tbody tr:last').index();
        if (rownumber < 0) {
            alert("Please insert product to order table!")
        }
        else if($("#coupon-code").val() != ''){
            valid = 0;
            $.each(coupon_list, function(key, value) {
                if($("#coupon-code").val() == value['code']){
                    valid = 1;
                    todyDate = <?php echo json_encode(date('Y-m-d'))?>;
                    if(parseFloat(value['quantity']) <= parseFloat(value['used']))
                        alert('This Coupon is no longer available');
                    else if(todyDate > value['expired_date'])
                        alert('This Coupon has expired!');
                    else if(value['type'] == 'fixed'){
                        if(parseFloat($('input[name="grand_total"]').val()) >= value['minimum_amount']) {
                            $('input[name="grand_total"]').val($('input[name="grand_total"]').val() - (value['amount'] * currency['exchange_rate']));
                            $('#grand-total').text(parseFloat($('input[name="grand_total"]').val()).toFixed({{$general_setting->decimal}}));
                            $('#grand-total-m').text(parseFloat($('input[name="grand_total"]').val()).toFixed({{$general_setting->decimal}}));
                            if(!$('input[name="coupon_active"]').val())
                                alert('Congratulation! You got '+(value['amount'] * currency['exchange_rate'])+' '+currency['code']+' discount');
                            $(".coupon-check").prop("disabled",true);
                            $("#coupon-code").prop("disabled",true);
                            $('input[name="coupon_active"]').val(1);
                            $("#coupon-modal").modal('hide');
                            $('input[name="coupon_id"]').val(value['id']);
                            $('input[name="coupon_discount"]').val(value['amount'] * currency['exchange_rate']);
                            $('#coupon-text').text(parseFloat(value['amount'] * currency['exchange_rate']).toFixed({{$general_setting->decimal}}));
                        }
                        else
                            alert('Grand Total is not sufficient for discount! Required '+value['minimum_amount']+' '+currency['code']);
                    }
                    else{
                        var grand_total = $('input[name="grand_total"]').val();
                        var coupon_discount = grand_total * (value['amount'] / 100);
                        grand_total = grand_total - coupon_discount;
                        $('input[name="grand_total"]').val(grand_total);
                        $('#grand-total').text(parseFloat(grand_total).toFixed({{$general_setting->decimal}}));
                        $('#grand-total-m').text(parseFloat(grand_total).toFixed({{$general_setting->decimal}}));
                        if(!$('input[name="coupon_active"]').val())
                                alert('Congratulation! You got '+value['amount']+'% discount');
                        $(".coupon-check").prop("disabled",true);
                        $("#coupon-code").prop("disabled",true);
                        $('input[name="coupon_active"]').val(1);
                        $("#coupon-modal").modal('hide');
                        $('input[name="coupon_id"]').val(value['id']);
                        $('input[name="coupon_discount"]').val(coupon_discount);
                        $('#coupon-text').text(parseFloat(coupon_discount).toFixed({{$general_setting->decimal}}));
                    }
                }
            });
            if(!valid)
                alert('Invalid coupon code!');
        }
    }

    // Function to update subtotal when quantity changes
    function updateSubtotal(rowindex) {
        var qty = parseFloat($('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val()) || 0;
        var price = parseFloat($('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .product-price').text().replace(/,/g, '')) || 0;
        var discount = parseFloat($('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .discount-value').val()) || 0;
        var tax = parseFloat($('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .tax-value').val()) || 0;
        
        var subtotal = (qty * price) - discount + tax;
        
        // Update subtotal display
        $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .sub-total').text(subtotal.toFixed(2));
        
        // Update hidden input
        $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .subtotal-value').val(subtotal.toFixed(2));
        
        // Recalculate grand total
        calculateGrandTotal();
    }

    function checkDiscount(qty, flag) {
        var customer_id = $('#customer_id').val();
        var warehouse_id = $('#warehouse_id').val();
        var product_id = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .product-id').val();

        if (deletingRow === true) {
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val(qty);
            localStorage.setItem("tbody-id", $("table.order-list tbody").html());
            return;
        }

        if (!product_id || product_id == '0' || product_id == 0) {
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val(qty);
            flag = true;
            checkQuantity(String(qty), flag);
            localStorage.setItem("tbody-id", $("table.order-list tbody").html());
            return;
        }

        $.ajax({
            type: 'GET',
            async: false,
            url: '{{url("/")}}/sales/check-discount?qty='+qty+'&customer_id='+customer_id+'&product_id='+product_id+'&warehouse_id='+warehouse_id,
            success: function(data) {
                pos = product_code.indexOf($('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .product-code').val());
                product_price[rowindex] = parseFloat(product_price[rowindex] * currency['exchange_rate']) + parseFloat(product_price[rowindex] * currency['exchange_rate'] * customer_group_rate);
            }
        });

        $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val(qty);
        flag = true;
        checkQuantity(String(qty), flag);
        localStorage.setItem("tbody-id", $("table.order-list tbody").html());
    }

    function checkQuantity(sale_qty, flag) {
        var $row = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')');
        var row_product_code = $row.find('.product-code').val();
        pos = product_code.indexOf(row_product_code);

        if (pos < 0) {
            $row.find('.in-stock').text('');
            $row.find('.qty').val(sale_qty);
            localStorageQty[rowindex] = sale_qty;
            localStorage.setItem("localStorageQty", localStorageQty);
            calculateRowProductData(sale_qty);
            return;
        }

        var stockQty = (typeof product_qty !== 'undefined' && pos < product_qty.length) ? product_qty[pos] : '∞';
        $row.find('.in-stock').text(stockQty);
        localStorageQty[rowindex] = sale_qty;
        localStorage.setItem("localStorageQty", localStorageQty);

        if(without_stock == 'no') {
            var currentProductType = (typeof product_type !== 'undefined' && pos < product_type.length) ? product_type[pos] : 'standard';
            if(currentProductType == 'standard' || currentProductType == 'combo' || currentProductType == undefined) {
                var opRaw = unit_operator[rowindex];
                var opValRaw = unit_operation_value[rowindex];
                if(opRaw === undefined || opRaw === null || opRaw === '') { opRaw = $row.find('.sale-unit-operator').val(); }
                if(opValRaw === undefined || opValRaw === null || opValRaw === '') { opValRaw = $row.find('.sale-unit-operation-value').val(); }
                if(opRaw == undefined || opRaw === null) { opRaw = '*'; }
                if(opValRaw == undefined || opValRaw === null) { opValRaw = '1'; }
                if(typeof opRaw !== 'string') { opRaw = String(opRaw); }
                if(typeof opValRaw !== 'string') { opValRaw = String(opValRaw); }
                if(opRaw.indexOf(',') === -1) { opRaw = opRaw + ','; }
                if(opValRaw.indexOf(',') === -1) { opValRaw = opValRaw + ','; }
                var operator, operation_value;
                try {
                    operator = opRaw.split(',');
                    operation_value = opValRaw.split(',');
                } catch(e) {
                    operator = ['*'];
                    operation_value = ['1'];
                }
                if(operator[0] !== '*' && operator[0] !== '/') { operator[0] = '*'; }
                operation_value[0] = parseFloat(operation_value[0]) || 1;
                unit_operator[rowindex] = opRaw;
                unit_operation_value[rowindex] = opValRaw;

                if(operator[0] == '*') total_qty = sale_qty * operation_value[0];
                else if(operator[0] == '/') total_qty = sale_qty / operation_value[0];

                var availableQty = (typeof product_qty !== 'undefined' && pos < product_qty.length) ? parseFloat(product_qty[pos]) || 999999 : 999999;
                if (total_qty > availableQty) {
                    alert('This product is Out of Stock!');
                    if (flag) {
                        sale_qty = sale_qty.substring(0, sale_qty.length - 1);
                        localStorageQty[rowindex] = sale_qty;
                        localStorage.setItem("localStorageQty", localStorageQty);
                        checkQuantity(sale_qty, true);
                    }
                    else {
                        localStorageQty[rowindex] = sale_qty;
                        localStorage.setItem("localStorageQty", localStorageQty);
                        edit();
                        return;
                    }
                }
                $row.find('.qty').val(sale_qty);
            } else {
                flag = false;
                alert('This product is Out of Stock!');
                sale_qty = 0;
                localStorageQty[rowindex] = sale_qty;
                localStorage.setItem("localStorageQty", localStorageQty);
            }
        } else {
            $row.find('.qty').val(sale_qty);
        }
        if(!flag) {
            $('#editModal').modal('hide');
            $row.find('.qty').val(sale_qty);
        }
        calculateRowProductData(sale_qty);
    }

    function unitConversion() {
        var row_unit_operator = unit_operator[rowindex].slice(0, unit_operator[rowindex].indexOf(","));
        var row_unit_operation_value = unit_operation_value[rowindex].slice(0, unit_operation_value[rowindex].indexOf(","));

        if (row_unit_operator == '*') {
            row_product_price = product_price[rowindex] * row_unit_operation_value;
        } else {
            row_product_price = product_price[rowindex] / row_unit_operation_value;
        }
    }

    function calculateRowProductData(quantity) {
        // Ensure pos is set correctly
        if (typeof pos === 'undefined' || pos === -1) {
            var productCode = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product-code').val();
            if (productCode) {
                pos = product_code.indexOf(productCode);
            }
        }
        
        // Ensure row_product_price is set
        if (typeof row_product_price === 'undefined' || isNaN(row_product_price)) {
            row_product_price = product_price[rowindex];
        }
        
        // Validate row_product_price
        if (isNaN(row_product_price) || row_product_price <= 0) {
            row_product_price = parseFloat(product_price[rowindex]) || 0;
        }
        
        // Check product type safely
        var isStandard = false;
        if (typeof product_type !== 'undefined' && pos !== -1 && pos < product_type.length && product_type[pos] == 'standard') {
            isStandard = true;
        }
        
        if (isStandard) {
            unitConversion();
            // Validate after unit conversion
            if (isNaN(row_product_price) || row_product_price <= 0) {
                row_product_price = parseFloat(product_price[rowindex]) || 0;
            }
        } else {
            row_product_price = parseFloat(product_price[rowindex]) || 0;
        }
        
        // Validate quantity
        quantity = parseFloat(quantity) || 1;
        if (isNaN(quantity) || quantity <= 0) {
            quantity = 1;
        }
        
        // Validate discount and tax rate
        var discount = parseFloat(product_discount[rowindex]) || 0;
        if (isNaN(discount)) discount = 0;
        
        var taxRate = parseFloat(tax_rate[rowindex]) || 0;
        if (isNaN(taxRate)) taxRate = 0;
        
        var taxMethod = tax_method[rowindex] || 0;
        
        var net_unit_price, tax, sub_total, sub_total_unit;
        
        if (taxMethod == 1) {
            // Inclusive tax
            net_unit_price = row_product_price - discount;
            if (net_unit_price < 0) net_unit_price = 0;
            tax = net_unit_price * quantity * (taxRate / 100);
            sub_total = (net_unit_price * quantity) + tax;

            if(parseFloat(quantity) > 0)
                sub_total_unit = sub_total / quantity;
            else
                sub_total_unit = sub_total;
        }
        else {
            // Exclusive tax
            sub_total_unit = row_product_price - discount;
            if (sub_total_unit < 0) sub_total_unit = 0;
            net_unit_price = taxRate > 0 ? (100 / (100 + taxRate)) * sub_total_unit : sub_total_unit;
            tax = (sub_total_unit - net_unit_price) * quantity;
            sub_total = sub_total_unit * quantity;
        }
        
        // Final validation - ensure no NaN values
        if (isNaN(sub_total_unit)) sub_total_unit = row_product_price;
        if (isNaN(sub_total)) sub_total = row_product_price * quantity;
        if (isNaN(tax)) tax = 0;
        if (isNaN(net_unit_price)) net_unit_price = row_product_price;

        var topping_price = parseFloat($('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.topping-price').val()) || 0;
        if (isNaN(topping_price)) topping_price = 0;
        topping_price = topping_price * quantity;

        // Validate all values before displaying
        var discountVal = parseFloat(product_discount[rowindex]) || 0;
        if (isNaN(discountVal)) discountVal = 0;
        
        var taxRateVal = parseFloat(tax_rate[rowindex]) || 0;
        if (isNaN(taxRateVal)) taxRateVal = 0;
        
        // Ensure all calculated values are valid numbers
        if (isNaN(net_unit_price) || net_unit_price < 0) net_unit_price = row_product_price;
        if (isNaN(tax) || tax < 0) tax = 0;
        if (isNaN(sub_total_unit) || sub_total_unit < 0) sub_total_unit = row_product_price;
        if (isNaN(sub_total) || sub_total < 0) sub_total = row_product_price * quantity;
        
        var finalSubtotal = sub_total + topping_price;
        if (isNaN(finalSubtotal)) finalSubtotal = sub_total;

        $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.discount-value').val((discountVal * quantity).toFixed({{$general_setting->decimal}}));
        $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.tax-rate').val(taxRateVal.toFixed({{$general_setting->decimal}}));
        $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.net_unit_price').val(net_unit_price.toFixed({{$general_setting->decimal}}));
        $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.tax-value').val(tax.toFixed({{$general_setting->decimal}}));
        
        // Display price and subtotal - ensure no NaN
        var displayPrice = parseFloat(sub_total_unit).toFixed({{$general_setting->decimal}});
        var displaySubtotal = parseFloat(finalSubtotal).toFixed({{$general_setting->decimal}});
        
        if (displayPrice === 'NaN' || displayPrice === 'NaN.00') {
            displayPrice = parseFloat(row_product_price).toFixed({{$general_setting->decimal}});
        }
        if (displaySubtotal === 'NaN' || displaySubtotal === 'NaN.00') {
            displaySubtotal = (parseFloat(row_product_price) * quantity).toFixed({{$general_setting->decimal}});
        }
        
        $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product-price').text(displayPrice);
        $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.sub-total').text(displaySubtotal);
        $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.subtotal-value').val(displaySubtotal);


        localStorageProductDiscount.splice(rowindex, 1, (product_discount[rowindex] * quantity).toFixed({{$general_setting->decimal}}));
        localStorageTaxRate.splice(rowindex, 1, tax_rate[rowindex].toFixed({{$general_setting->decimal}}));
        localStorageNetUnitPrice.splice(rowindex, 1, net_unit_price.toFixed({{$general_setting->decimal}}));
        localStorageTaxValue.splice(rowindex, 1, tax.toFixed({{$general_setting->decimal}}));
        localStorageSubTotalUnit.splice(rowindex, 1, sub_total_unit.toFixed({{$general_setting->decimal}}));
        localStorageSubTotal.splice(rowindex, 1, sub_total.toFixed({{$general_setting->decimal}}));
        localStorage.setItem("localStorageProductDiscount", localStorageProductDiscount);
        localStorage.setItem("localStorageTaxRate", localStorageTaxRate);
        localStorage.setItem("localStorageNetUnitPrice", localStorageNetUnitPrice);
        localStorage.setItem("localStorageTaxValue", localStorageTaxValue);
        localStorage.setItem("localStorageSubTotalUnit", localStorageSubTotalUnit);
        localStorage.setItem("localStorageSubTotal", localStorageSubTotal);

        calculateTotal();
    }

    function calculateTotal() {
        //Sum of quantity
        var total_qty = 0;
        $("table.order-list tbody .qty").each(function(index) {
            if ($(this).val() == '') {
                total_qty += 0;
            } else {
                total_qty += parseFloat($(this).val());
            }
        });
        $('input[name="total_qty"]').val(total_qty);

        var total_discount = 0;
        $("table.order-list tbody .discount-value").each(function() {
            var v = parseFloat($(this).val());
            if (isNaN(v)) v = 0;
            total_discount += v;
        });
        $('input[name="total_discount"]').val(Number(total_discount || 0).toFixed({{$general_setting->decimal}}));

        var total_tax = 0;
        $(".tax-value").each(function() {
            var v = parseFloat($(this).val());
            if (isNaN(v)) v = 0;
            total_tax += v;
        });
        $('input[name="total_tax"]').val(Number(total_tax || 0).toFixed({{$general_setting->decimal}}));

        var total = 0;
        $(".sub-total").each(function() {
            var v = parseFloat($(this).text());
            if (isNaN(v)) v = 0;
            total += v;
        });
        $('input[name="total_price"]').val(Number(total || 0).toFixed({{$general_setting->decimal}}));

        calculateGrandTotal();
    }

    function calculateGrandTotal() {
        var item = $('table.order-list tbody tr:last').index();
        var total_qty = 0;
        var subtotal = 0;
        
        // Calculate total quantity and subtotal from table
        $('table.order-list tbody tr').each(function() {
            var qty = parseFloat($(this).find('.qty').val()) || 0;
            var price = parseFloat($(this).find('.product-price').text().replace(/,/g, '')) || 0;
            var discount = parseFloat($(this).find('.discount-value').val()) || 0;
            var tax = parseFloat($(this).find('.tax-value').val()) || 0;
            
            total_qty += qty;
            subtotal += (qty * price) - discount + tax;
        });
        
        // Update total quantity and price inputs
        $('input[name="total_qty"]').val(total_qty);
        $('input[name="total_price"]').val(subtotal);
        
        var order_tax = parseFloat($('select[name="order_tax_rate_select"]').val());
        var order_discount_type = $('select[name="order_discount_type_select"]').val();
        var order_discount_value = parseFloat($('input[name="order_discount_value"]').val());

        if (!order_discount_value)
            order_discount_value = {{number_format(0, $general_setting->decimal, '.', '')}};

        if(order_discount_type == 'Flat') {
            if(!currencyChange) {
                var order_discount = parseFloat(order_discount_value);
            }
            else
                var order_discount = parseFloat(order_discount_value*currency['exchange_rate']);
        }
        else
            var order_discount = parseFloat(subtotal * (order_discount_value / 100));

        localStorage.setItem("order-tax-rate-select", order_tax);
        localStorage.setItem("order-discount-type", order_discount_type);
        if(order_discount_type == "Percentage") {
            $("#discount-percent").text('(' + order_discount_value.toFixed({{$general_setting->decimal}}) + '%)');
        }
        else {
            $("#discount-percent").text('');
        }
        $("#discount").text(order_discount.toFixed({{$general_setting->decimal}}));
        $('input[name="order_discount"]').val(order_discount);
        $('input[name="order_discount_type"]').val(order_discount_type);
        
        if(!currencyChange)
            var shipping_cost = parseFloat($('input[name="shipping_cost"]').val());
        else
            var shipping_cost = parseFloat($('input[name="shipping_cost"]').val() * currency['exchange_rate']);
        if (!shipping_cost)
            shipping_cost = {{number_format(0, $general_setting->decimal, '.', '')}};

        item = ++item + '(' + total_qty + ')';
        order_tax = (subtotal - order_discount) * (order_tax / 100);
        var grand_total = (subtotal + order_tax + shipping_cost) - order_discount;
        $('input[name="grand_total"]').val(grand_total.toFixed({{$general_setting->decimal}}));

        if($("#coupon-code").val() != '')
            couponDiscount();
        if(!currencyChange)
            var coupon_discount = parseFloat($('input[name="coupon_discount"]').val());
        else
            var coupon_discount = parseFloat($('input[name="coupon_discount"]').val() * currency['exchange_rate']);
        if (!coupon_discount)
            coupon_discount = {{number_format(0, $general_setting->decimal, '.', '')}};
        grand_total -= coupon_discount;

        $('#item').text(item);
        $('input[name="item"]').val($('table.order-list tbody tr:last').index() + 1);
        $('#subtotal').text(subtotal.toFixed({{$general_setting->decimal}}));
        $('#tax').text(order_tax.toFixed({{$general_setting->decimal}}));
        $('input[name="order_tax"]').val(order_tax.toFixed({{$general_setting->decimal}}));
        $('#shipping-cost').text(shipping_cost.toFixed({{$general_setting->decimal}}));
        $('input[name="shipping_cost"]').val(shipping_cost);
        $('#grand-total').text(grand_total.toFixed({{$general_setting->decimal}}));
        $('#grand-total-m').text(grand_total.toFixed({{$general_setting->decimal}}));
        $('input[name="grand_total"]').val(grand_total.toFixed({{$general_setting->decimal}}));
        currencyChange = false;
    }



    function cancel(rownumber) {
        while(rownumber >= 0) {
            product_price.pop();
            wholesale_price.pop();
            product_discount.pop();
            tax_rate.pop();
            tax_name.pop();
            tax_method.pop();
            unit_name.pop();
            unit_operator.pop();
            unit_operation_value.pop();
            $('table.order-list tbody tr:last').remove();
            rownumber--;
        }
        $('input[name="shipping_cost"]').val('');
        $('input[name="order_discount_value"]').val('');
        $('select[name="order_tax_rate_select"]').val(0);
        localStorage.clear();
        calculateTotal();
    }

    function confirmCancel() {
        var audio = $("#mysoundclip2")[0];
        audio.play();
        if (confirm("Are you sure want to cancel?")) {
            cancel($('table.order-list tbody tr:last').index());
        }
        return false;
    }

    $(document).on('submit', '.payment-form', function(e) {
        $("table.order-list tbody .qty").each(function(index) {
            if ($(this).val() == '') {
                alert('One of products has no quantity!');
                e.preventDefault();
            }
        });
        var rownumber = $('table.order-list tbody tr:last').index();
        if (rownumber < 0) {
            alert("Please insert product to order table!")
            e.preventDefault();
        }
        else if(parseFloat($('input[name="total_qty"]').val()) <= 0) {
            alert('Product quantity is 0');
            e.preventDefault();
        }
        else if( parseFloat( $('input[name="paying_amount[]"]').val() ) < parseFloat( $('input[name="paid_amount[]"]').val() ) ){
            alert('Paying amount cannot be bigger than recieved amount');
            e.preventDefault();
        }
        else {
            // Due Limit and Walk-in Customer check
            var customer_id = $('#customer_id').val();
            var grand_total = parseFloat($('input[name="grand_total"]').val());
            var paid_amount = 0;
            $('.paid_amount').each(function() {
                paid_amount += parseFloat($(this).val()) || 0;
            });
            var current_due = grand_total - paid_amount;

            if(current_due > 0.01) {
                if(customer_id == 1) {
                    alert('Walk-in Customer cannot have due!');
                    e.preventDefault();
                    return false;
                }
                
                if(!isNaN(current_customer_due_limit) && current_customer_due_limit !== null && current_customer_due_limit > 0) {
                    if((current_customer_due + current_due) > current_customer_due_limit) {
                        alert('Customer due limit exceeded! Current Total Due: ' + (current_customer_due + current_due).toFixed(2));
                        e.preventDefault();
                        return false;
                    }
                }
            }

            if ($('input[name="sale_status"]').val() == 1) {
                $("#submit-btn").prop('disabled', true).html('<span class="spinner-border text-light" role="status"></span>');
            }
            $('input[name="paid_by_id"]').val($('select[name="paid_by_id_select"]').val());
            $('select[name="paid_by_id_select[]"]').each(function(index) {
                $('input[name="paid_by_id[]"]').eq(index).val($(this).val());
            });
            $('input[name="order_tax_rate"]').val($('select[name="order_tax_rate_select"]').val());

            e.preventDefault(); // Prevents the default form submission behavior

            $.ajax({
                url: $('.payment-form').attr('action'), // The form's action URL
                type: $('.payment-form').attr('method'), // The form's method (GET or POST)
                data: $('.payment-form').serialize(), // Serialize the form data
                success: function(response) {
                    console.log(response);
                    
                    // Refresh recent transactions after successful submission
                    console.log('Refreshing recent transactions...');
                    
                    $.get('{{url("/sales/recent-sale")}}/', function(data) {
                        console.log('Recent sales data:', data);
                        populateRecentSale(data);
                    });
                    
                    $.get('{{url("/sales/recent-draft")}}/', function(data) {
                        console.log('Recent drafts data:', data);
                        populateRecentDraft(data);
                    });
                    
                    // Debug: Check sale status after conversion
                    console.log('Checking sale status for ID:', response);
                    $.get('{{url("/sales/check-status/")}}' + response, function(statusData) {
                        console.log('Sale status after conversion:', statusData);
                        
                        // Force refresh Recent Transaction modal if it's open
                        if($('#recentTransaction').hasClass('show') || $('#recentTransaction').is(':visible')) {
                            console.log('Recent Transaction modal is open, refreshing...');
                            setTimeout(function() {
                                $.get('{{url("/sales/recent-sale")}}/', function(data) {
                                    populateRecentSale(data);
                                });
                                $.get('{{url("/sales/recent-draft")}}/', function(data) {
                                    populateRecentDraft(data);
                                });
                            }, 1000);
                        }
                    });

                    @if(in_array('restaurant',explode(',',$general_setting->modules)))
                    if ($('input[name="sale_status"]').val() == 1 || $('input[name="sale_status"]').val() == 5) {
                    @else
                    if ($('input[name="sale_status"]').val() == 1) {
                    @endif

                        getProduct($("#warehouse_id").val());

                        let link = "{{url('sales/gen_invoice/')}}" +'/'+ response;

                        $('#pos-layout').css('display','none');
                        var head = $('head').html();
                        $('head').html('');

                        console.log(link)
                        $('#print-layout').load(link, function() {
                            setTimeout(function() {
                                window.print();
                            }, 50);
                        });https: //redpharma.techrajshahi.com/sales/gen_invoice/43

                        $("#submit-btn").prop('disabled', false).html("{{__('file.submit')}}");
                        $('#add-payment').modal('hide');
                        cancel($('table.order-list tbody tr:last').index());

                        setTimeout(function() {
                            window.onafterprint = (event) => {
                                if(isMobile == false){
                                    $('#pos-layout').css('display','block');
                                    $('#print-layout').html('');
                                    $('head').html(head);
                                    location.reload();
                                }
                            };
                        }, 100);

                        $.get('{{url("/sales/recent-sale")}}/', function(data) {
                            populateRecentSale(data);
                        });
                    }
                    else if ($('input[name="sale_status"]').val() == 3) {
                        $('#pos-layout').prepend('<div class="alert alert-success alert-dismissible text-center"><button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>{{trans("file.Sale successfully added to draft")}}</div>');
                        $('input[name="sale_status"]').val(1);
                        cancel($('table.order-list tbody tr:last').index());
                        $.get('{{url("/sales/recent-draft")}}/', function(data) {
                            populateRecentDraft(data);
                        });
                    }
                    else {
                        localStorage.clear();
                        location.href = response;
                    }

                },
                error: function(xhr) {
                    console.log('Form submission failed.');
                    console.log(xhr)
                }
            });
        }
    });

    @if(in_array('restaurant',explode(',',$general_setting->modules)))
    $('#service_id').change(function() {
        if($(this).val() == 1) {
            $('#table_id').prop('disabled', false);
            $('#table_id').selectpicker('refresh');


            $('#waiter_id').prop('disabled', false);
            $('#waiter_id').selectpicker('refresh');

            $('#table_id').prop('required', true);
            $('#waiter_id').prop('required', true);
        }
        else {
            $('#table_id').prop('disabled', true);
            $('#table_id').selectpicker('refresh');

            $('#waiter_id').prop('disabled', true);
            $('#waiter_id').selectpicker('refresh');

            $('#table_id').prop('required', false);
            $('#waiter_id').prop('required', false);
        }
    });

    @endif

    // Calculate totals on page load for draft edit
    @if(isset($lims_product_sale_data) && count($lims_product_sale_data) > 0)
    $(document).ready(function() {
        calculateTotalsOnLoad();
        loadDraftDataToPOS();
    });
    
    function calculateTotalsOnLoad() {
        var subtotal = 0;
        var totalQty = 0;
        
        $(".sub-total").each(function() {
            var value = parseFloat($(this).text()) || 0;
            subtotal += value;
        });
        
        $(".qty").each(function() {
            var qty = parseFloat($(this).val()) || 0;
            totalQty += qty;
        });
        
        // Update totals
        $('#subtotal').text(subtotal.toFixed({{$general_setting->decimal}}));
        $('#item').text('{{count($lims_product_sale_data)}} (' + totalQty + ')');
        $('#grand-total').text(subtotal.toFixed({{$general_setting->decimal}}));
        $('#grand-total-m').text(subtotal.toFixed({{$general_setting->decimal}}));
        
        // Update hidden inputs
        $('input[name="total_price"]').val(subtotal.toFixed({{$general_setting->decimal}}));
        $('input[name="grand_total"]').val(subtotal.toFixed({{$general_setting->decimal}}));
        $('input[name="total_qty"]').val(totalQty);
        $('input[name="item"]').val('{{count($lims_product_sale_data)}}');
    }
    
    // Function to load draft data into POS interface
    function loadDraftDataToPOS() {
        @if(isset($lims_product_sale_data) && count($lims_product_sale_data) > 0)
        // Clear existing table rows
        $('table.order-list tbody').empty();
        
        // Set customer, warehouse, and biller information from draft
        @if(isset($lims_sale_data))
        // Set customer
        $('#customer_id').val('{{ $lims_sale_data->customer_id }}').trigger('change');
        
        // Set warehouse
        $('#warehouse_id').val('{{ $lims_sale_data->warehouse_id }}').trigger('change');
        
        // Set biller
        $('#biller_id').val('{{ $lims_sale_data->biller_id }}').trigger('change');
        
        // Set date
        $('#date').val('{{ date("d-m-Y", strtotime($lims_sale_data->created_at)) }}');
        @endif
        
        // Load each product from draft
        @foreach($lims_product_sale_data as $key => $product_sale)
        var productData = {
            id: {{ $product_sale->product_id }},
            code: '{{ $product_sale->product_code }}',
            name: '{{ $product_sale->product->name ?? "N/A" }}',
            brand: '{{ $product_sale->product->brand->title ?? "N/A" }}',
            stock: {{ $product_sale->product->in_stock ?? 0 }},
            qty: {{ $product_sale->qty }},
            unit: '{{ $product_sale->sale_unit_id }}',
            unit_name: '{{ $product_sale->saleUnit->unit_name ?? "Pc" }}',
            price: {{ $product_sale->net_unit_price }},
            discount: {{ $product_sale->discount ?? 0 }},
            tax_rate: {{ $product_sale->tax_rate ?? 0 }},
            tax: {{ $product_sale->tax ?? 0 }},
            total: {{ $product_sale->total }}
        };
        
        // Add product to POS table
        addDraftProductToPOSTable(productData);
        @endforeach

        // Load custom products from draft
        @if(isset($lims_custom_product_sale_data) && count($lims_custom_product_sale_data) > 0)
            @foreach($lims_custom_product_sale_data as $key => $custom_product)
            var customProductData = {
                name: '{{ addslashes($custom_product->product_name) }}',
                code: '{{ $custom_product->product_code }}',
                price: {{ $custom_product->net_unit_price }},
                brand: '{{ addslashes($custom_product->brand ?? "Custom Product") }}',
                qty: {{ $custom_product->qty }},
                discount: {{ $custom_product->discount ?? 0 }},
                tax_rate: {{ $custom_product->tax_rate ?? 0 }},
                tax: {{ $custom_product->tax ?? 0 }},
                total: {{ $custom_product->total }}
            };
            
            // Format data array for addCustomProductToCart function
            var customDataArray = [
                customProductData.name,           // [0] product name
                customProductData.code,           // [1] product code
                customProductData.price,          // [2] price
                '0',                              // [3] tax rate (as string)
                '0',                              // [4] tax method
                '0',                              // [5] tax
                'pcs',                            // [6] unit
                '0',                              // [7] product id
                '0',                              // [8] variant id
                '0',                              // [9] batch id
                '0',                              // [10] is_imei
                'standard',                       // [11] type
                '0',                              // [12] is_batch
                '999999',                         // [13] stock
                customProductData.qty,            // [14] quantity
                customProductData.qty,            // [15] quantity (duplicate)
                customProductData.discount,       // [16] discount
                customProductData.tax,            // [17] tax
                '',                               // [18] imei
                customProductData.brand           // [19] brand
            ];
            
            // Add custom product to cart
            addCustomProductToCart(customDataArray);
            @endforeach
        @endif
        
        // Update totals
        calculateGrandTotal();
        
        // Ensure delete button functionality works
        ensureDeleteButtonFunctionality();
        
        // Show success message
        toastr.success('Draft data loaded successfully!', 'Success');
        @endif
    }
    
    // Function to ensure delete button functionality works after draft load
    function ensureDeleteButtonFunctionality() {
        // Re-bind delete button event handlers
        $("table.order-list tbody").off("click", ".ibtnDel").on("click", ".ibtnDel", function(event) {
            var audio = $("#mysoundclip2")[0];
            if(audio) audio.play();
            
            rowindex = $(this).closest('tr').index();
            var qty = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.qty').val();
            
            // Remove from local storage arrays if they exist
            if(typeof product_price !== 'undefined') product_price.splice(rowindex, 1);
            if(typeof wholesale_price !== 'undefined') wholesale_price.splice(rowindex, 1);
            if(typeof product_discount !== 'undefined') product_discount.splice(rowindex, 1);
            if(typeof tax_rate !== 'undefined') tax_rate.splice(rowindex, 1);
            if(typeof tax_name !== 'undefined') tax_name.splice(rowindex, 1);
            if(typeof tax_method !== 'undefined') tax_method.splice(rowindex, 1);
            if(typeof unit_name !== 'undefined') unit_name.splice(rowindex, 1);
            if(typeof unit_operator !== 'undefined') unit_operator.splice(rowindex, 1);
            if(typeof unit_operation_value !== 'undefined') unit_operation_value.splice(rowindex, 1);
            
            // Remove from localStorage arrays if they exist
            if(typeof localStorageProductId !== 'undefined') localStorageProductId.splice(rowindex, 1);
            if(typeof localStorageQty !== 'undefined') localStorageQty.splice(rowindex, 1);
            if(typeof localStorageSaleUnit !== 'undefined') localStorageSaleUnit.splice(rowindex, 1);
            if(typeof localStorageProductDiscount !== 'undefined') localStorageProductDiscount.splice(rowindex, 1);
            if(typeof localStorageTaxRate !== 'undefined') localStorageTaxRate.splice(rowindex, 1);
            if(typeof localStorageNetUnitPrice !== 'undefined') localStorageNetUnitPrice.splice(rowindex, 1);
            if(typeof localStorageTaxValue !== 'undefined') localStorageTaxValue.splice(rowindex, 1);
            if(typeof localStorageSubTotalUnit !== 'undefined') localStorageSubTotalUnit.splice(rowindex, 1);
            if(typeof localStorageSubTotal !== 'undefined') localStorageSubTotal.splice(rowindex, 1);
            if(typeof localStorageProductCode !== 'undefined') localStorageProductCode.splice(rowindex, 1);
            if(typeof localStorageTaxName !== 'undefined') localStorageTaxName.splice(rowindex, 1);
            if(typeof localStorageTaxMethod !== 'undefined') localStorageTaxMethod.splice(rowindex, 1);
            if(typeof localStorageTempUnitName !== 'undefined') localStorageTempUnitName.splice(rowindex, 1);
            if(typeof localStorageSaleUnitOperator !== 'undefined') localStorageSaleUnitOperator.splice(rowindex, 1);
            if(typeof localStorageSaleUnitOperationValue !== 'undefined') localStorageSaleUnitOperationValue.splice(rowindex, 1);
            
            // Update localStorage
            if(typeof localStorageProductId !== 'undefined') localStorage.setItem("localStorageProductId", localStorageProductId);
            if(typeof localStorageQty !== 'undefined') localStorage.setItem("localStorageQty", localStorageQty);
            if(typeof localStorageSaleUnit !== 'undefined') localStorage.setItem("localStorageSaleUnit", localStorageSaleUnit);
            if(typeof localStorageProductCode !== 'undefined') localStorage.setItem("localStorageProductCode", localStorageProductCode);
            if(typeof localStorageProductDiscount !== 'undefined') localStorage.setItem("localStorageProductDiscount", localStorageProductDiscount);
            if(typeof localStorageTaxRate !== 'undefined') localStorage.setItem("localStorageTaxRate", localStorageTaxRate);
            if(typeof localStorageTaxName !== 'undefined') localStorage.setItem("localStorageTaxName", localStorageTaxName);
            if(typeof localStorageTaxMethod !== 'undefined') localStorage.setItem("localStorageTaxMethod", localStorageTaxMethod);
            if(typeof localStorageTempUnitName !== 'undefined') localStorage.setItem("localStorageTempUnitName", localStorageTempUnitName);
            if(typeof localStorageSaleUnitOperator !== 'undefined') localStorage.setItem("localStorageSaleUnitOperator", localStorageSaleUnitOperator);
            if(typeof localStorageSaleUnitOperationValue !== 'undefined') localStorage.setItem("localStorageSaleUnitOperationValue", localStorageSaleUnitOperationValue);
            if(typeof localStorageNetUnitPrice !== 'undefined') localStorage.setItem("localStorageNetUnitPrice", localStorageNetUnitPrice);
            if(typeof localStorageTaxValue !== 'undefined') localStorage.setItem("localStorageTaxValue", localStorageTaxValue);
            if(typeof localStorageSubTotalUnit !== 'undefined') localStorage.setItem("localStorageSubTotalUnit", localStorageSubTotalUnit);
            if(typeof localStorageSubTotal !== 'undefined') localStorage.setItem("localStorageSubTotal", localStorageSubTotal);
            
            // Remove the row
            $(this).closest("tr").remove();
            
            // Update localStorage with new table content
            localStorage.setItem("tbody-id", $("table.order-list tbody").html());
            
            // Recalculate totals
            calculateGrandTotal();
            
            console.log('Product deleted successfully');
        });
        
        console.log('Delete button functionality ensured');
    }
    
    // Function to add draft product to POS table
    function addDraftProductToPOSTable(productData) {
        var newRow = '<tr>' +
            '<td class="col-sm-3 col-3 product-title">' +
                '<strong class="edit-product btn btn-link" data-toggle="modal" data-target="#editModal">' + productData.name + ' <i class="fa fa-edit"></i></strong><br>' +
                '<span>' + productData.code + '</span> | In Stock: <span class="in-stock">' + (productData.stock || 0) + '</span>' +
            '</td>' +
            '<td class="col-sm-2 product-category">' + (productData.brand || 'N/A') + '</td>' +
            '<td class="col-sm-2 product-price">' + productData.price.toFixed(2) + '</td>' +
            '<td class="col-sm-3">' +
                '<div class="input-group">' +
                    '<span class="input-group-btn">' +
                        '<button type="button" class="ibtnDel btn btn-danger btn-sm mr-3"><i class="dripicons-cross"></i></button>' +
                        '<button type="button" class="btn btn-default minus"><span class="dripicons-minus"></span></button>' +
                    '</span>' +
                    '<input type="text" name="qty[]" class="form-control qty numkey input-number" value="' + productData.qty + '" step="any" required>' +
                    '<span class="input-group-btn">' +
                        '<button type="button" class="btn btn-default plus"><span class="dripicons-plus"></span></button>' +
                    '</span>' +
                '</div>' +
            '</td>' +
            '<td class="col-sm-2 sub-total">' + productData.total.toFixed(2) + '</td>' +
            '<input type="hidden" class="product-code" name="product_code[]" value="' + productData.code + '"/>' +
            '<input type="hidden" class="product-id" name="product_id[]" value="' + productData.id + '"/>' +
            '<input type="hidden" class="product-name" name="product_name[]" value="' + productData.name.replace(/"/g, '&quot;') + '"/>' +
            '<input type="hidden" class="product_price" name="product_price[]" value="' + productData.price + '"/>' +
            '<input type="hidden" class="net_unit_price" name="net_unit_price[]" value="' + productData.price + '" />' +
            '<input type="hidden" class="discount-value" name="discount[]" value="' + productData.discount + '" />' +
            '<input type="hidden" class="tax-rate" name="tax_rate[]" value="' + productData.tax_rate + '"/>' +
            '<input type="hidden" class="tax-name" value="No Tax" />' +
            '<input type="hidden" class="tax-method" value="1"/>' +
            '<input type="hidden" class="tax-value" name="tax[]" value="' + productData.tax + '" />' +
            '<input type="hidden" class="total-discount" value="' + productData.discount + '">' +
            '<input type="hidden" class="subtotal-value" name="subtotal[]" value="' + productData.total + '" />' +
            '<input type="hidden" class="sale-unit" name="sale_unit[]" value="' + productData.unit_name + '"/>' +
            '<input type="hidden" class="sale-unit-operator" value="*"/>' +
            '<input type="hidden" class="sale-unit-operation-value" value="1"/>' +
            '<input type="hidden" class="product-batch-id" name="product_batch_id[]"/>' +
            '<input type="hidden" class="imei-number" name="imei_number[]"/>' +
        '</tr>';
        
        $('table.order-list tbody').append(newRow);
        
        // Store in local storage for persistence
        storeDraftProductInLocalStorage(productData);
        
        // Ensure delete button functionality works for new row
        ensureDeleteButtonFunctionality();
    }
    
    // Function to store draft product data in local storage
    function storeDraftProductInLocalStorage(productData) {
        var existingProducts = JSON.parse(localStorage.getItem('draftProducts') || '[]');
        existingProducts.push(productData);
        localStorage.setItem('draftProducts', JSON.stringify(existingProducts));
    }
    
    // Clear local storage after successful payment
    function clearDraftLocalStorage() {
        localStorage.removeItem("draftProducts");
        localStorage.removeItem("localStorageProductId");
        localStorage.removeItem("localStorageSaleUnit");
        localStorage.removeItem("localStorageProductCode");
        localStorage.removeItem("localStorageTaxName");
        localStorage.removeItem("localStorageTaxMethod");
        localStorage.removeItem("localStorageTempUnitName");
        localStorage.removeItem("localStorageSaleUnitOperator");
        localStorage.removeItem("localStorageSaleUnitOperationValue");
        localStorage.removeItem("localStorageNetUnitPrice");
        localStorage.removeItem("localStorageTaxValue");
        localStorage.removeItem("localStorageSubTotalUnit");
        localStorage.removeItem("localStorageSubTotal");
        localStorage.removeItem("tbody-id");
        localStorage.removeItem("order-tax-rate-select");
        localStorage.removeItem("order-discount-type");
        localStorage.removeItem("order-discount-value");
        
        console.log('Draft local storage cleared after payment');
    }
    
    // Payment modal hidden handler - clear local storage after payment
    $('#add-payment').on('hidden.bs.modal', function() {
        clearDraftLocalStorage();
    });
    @endif


</script>

@endpush
<script>
    (function(){
        var persistCartSnapshot=function(){try{localStorage.setItem("tbody-id", $("table.order-list tbody").html());}catch(e){}};
        document.addEventListener("visibilitychange",function(){if(document.visibilityState==="hidden"){persistCartSnapshot();}});
        window.addEventListener("pagehide",function(){persistCartSnapshot();});
        try{var t=document.querySelector("table.order-list tbody");if(t){var o=new MutationObserver(function(){persistCartSnapshot();});o.observe(t,{childList:true,subtree:false,attributes:true});}}catch(e){}
    })();
</script>
