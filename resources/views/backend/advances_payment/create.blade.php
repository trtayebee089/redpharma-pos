@extends('backend.layout.main')
@section('content')
<section class="forms">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex align-items-center">
                        <h4>{{__('Add Advances Payment')}}</h4>
                    </div>
                    <div class="card-body">
                        <p class="italic"><small>{{__('The field labels marked with * are required input fields')}}.</small></p>
                        {!! Form::open(['route' => 'advances-payments.store', 'method' => 'post']) !!}
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{__('Employee')}} *</label>
                                <select required class="form-control selectpicker" name="employee_id" data-live-search="true" data-live-search-style="begins" title="Select Employee...">
                                    @foreach($lims_employee_list as $employee)
                                    <option value="{{$employee->id}}">{{$employee->name}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{__('Amount')}} *</label>
                                <input type="number" name="amount" required class="form-control" step="0.01" min="0">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{__('Payment Date')}} *</label>
                                <input type="text" name="payment_date" required class="form-control date">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{__('Payment Method')}}</label>
                                <select name="payment_method" class="form-control selectpicker" title="Select Payment Method...">
                                    <option value="Cash">Cash</option>
                                    <option value="Bank Transfer">Bank Transfer</option>
                                    <option value="Cheque">Cheque</option>
                                    <option value="Mobile Banking">Mobile Banking</option>
                                    <option value="Card">Card</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-12 form-group">
                                <label>{{__('Note')}}</label>
                                <textarea name="note" class="form-control" rows="3"></textarea>
                            </div>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">{{__('Submit')}}</button>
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

    $('.date').datepicker({
        format: "dd-mm-yyyy",
        autoclose: true,
        todayHighlight: true
    });
</script>
@endsection