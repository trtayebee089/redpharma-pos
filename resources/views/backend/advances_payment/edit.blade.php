@extends('backend.layout.main')
@section('content')
<section class="forms">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex align-items-center">
                        <h4>{{trans('file.Edit Advances Payment')}}</h4>
                    </div>
                    <div class="card-body">
                        <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                        {!! Form::open(['route' => ['advances-payments.update', $lims_advances_payment_data->id], 'method' => 'put']) !!}
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{trans('file.Employee')}} *</label>
                                <select required class="form-control selectpicker" name="employee_id" data-live-search="true" data-live-search-style="begins" title="Select Employee...">
                                    @foreach($lims_employee_list as $employee)
                                    <option value="{{$employee->id}}" @if($employee->id == $lims_advances_payment_data->employee_id) selected @endif>{{$employee->name}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{trans('file.Amount')}} *</label>
                                <input type="number" name="amount" required class="form-control" value="{{$lims_advances_payment_data->amount}}" step="0.01" min="0">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{trans('file.Payment Date')}} *</label>
                                <input type="date" name="payment_date" required class="form-control" value="{{$lims_advances_payment_data->payment_date}}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{trans('file.Payment Method')}}</label>
                                <input type="text" name="payment_method" class="form-control" value="{{$lims_advances_payment_data->payment_method}}">
                            </div>
                            <div class="col-md-12 form-group">
                                <label>{{trans('file.Note')}}</label>
                                <textarea name="note" class="form-control" rows="3">{{$lims_advances_payment_data->note}}</textarea>
                            </div>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">{{trans('file.update')}}</button>
                        </div>
                        {!! Form::close() !!}
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script type="text/javascript">
    $("ul#hrm").siblings('a').attr('aria-expanded','true');
    $("ul#hrm").addClass("show");
    $("ul#hrm #advances-payment-menu").addClass("active");

    $('.selectpicker').selectpicker({
        style: 'btn-link',
    });
</script>
@endsection