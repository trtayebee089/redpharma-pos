@extends('backend.layout.main')
@section('content')
<section class="forms">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header mt-2">
                <h3 class="text-center">{{trans('file.Advances Payment List')}}</h3>
            </div>
            @if(in_array("advances-add", $all_permission))
                <div class="card-header">
                    <a href="{{route('advances-payments.create')}}" class="btn btn-info"><i class="dripicons-plus"></i> {{trans('file.Add Advances Payment')}}</a>
                </div>
            @endif
            <div class="table-responsive">
                <table id="advances-payment-table" class="table table-hover">
                    <thead>
                        <tr>
                            <th class="not-exported"></th>
                            <th>{{trans('file.Employee')}}</th>
                            <th>{{trans('file.Amount')}}</th>
                            <th>{{trans('file.Payment Date')}}</th>
                            <th>{{trans('file.Payment Method')}}</th>
                            <th>{{trans('file.Status')}}</th>
                            <th>{{trans('file.Note')}}</th>
                            <th class="not-exported">{{trans('file.action')}}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($lims_advances_payment_all as $key=>$advances_payment)
                        <tr>
                            <td>{{$key+1}}</td>
                            <td>{{$advances_payment->employee->name}}</td>
                            <td>{{$advances_payment->amount}}</td>
                            <td>{{$advances_payment->payment_date}}</td>
                            <td>{{$advances_payment->payment_method}}</td>
                            <td>
                                @if($advances_payment->status == 'pending')
                                    <span class="badge badge-warning">Pending</span>
                                @elseif($advances_payment->status == 'approved')
                                    <span class="badge badge-success">Approved</span>
                                @else
                                    <span class="badge badge-danger">Rejected</span>
                                @endif
                            </td>
                            <td>{{$advances_payment->note}}</td>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">{{
                                        trans('file.action')}}
                                        <span class="caret"></span>
                                        <span class="sr-only">Toggle Dropdown</span>
                                    </button>
                                    <ul class="dropdown-menu edit-options dropdown-menu-right dropdown-default" user="menu" style="z-index: 9999;">
                                        @if(in_array("advances-edit", $all_permission))
                                        <li>
                                            <a href="{{route('advances-payments.edit', $advances_payment->id)}}" class="btn btn-link"><i class="dripicons-document-edit"></i> {{trans('file.edit')}}</a>
                                        </li>
                                        @endif
                                        @if($advances_payment->status == 'pending' && in_array("advances-edit", $all_permission))
                                        <li>
                                            <a href="{{route('advances-payments.approve', $advances_payment->id)}}" class="btn btn-link" onclick="return confirm('Are you sure you want to approve this payment?')"><i class="dripicons-checkmark"></i> {{trans('file.Approve')}}</a>
                                        </li>
                                        <li>
                                            <a href="{{route('advances-payments.reject', $advances_payment->id)}}" class="btn btn-link" onclick="return confirm('Are you sure you want to reject this payment?')"><i class="dripicons-cross"></i> {{trans('file.Reject')}}</a>
                                        </li>
                                        @endif
                                        <li class="divider"></li>
                                        @if(in_array("advances-delete", $all_permission))
                                        {{ Form::open(['route' => ['advances-payments.destroy', $advances_payment->id], 'method' => 'DELETE'] ) }}
                                        <li>
                                            <button type="submit" class="btn btn-link" onclick="return confirmDelete()"><i class="dripicons-trash"></i> {{trans('file.delete')}}</button>
                                        </li>
                                        {{ Form::close() }}
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<script type="text/javascript">
    $("ul#hrm").siblings('a').attr('aria-expanded','true');
    $("ul#hrm").addClass("show");
    $("ul#hrm #advances-payment-menu").addClass("active");

    function confirmDelete() {
        if (confirm("Are you sure want to delete?")) {
            return true;
        }
        return false;
    }

    $('#advances-payment-table').DataTable( {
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
                'targets': [0, 7]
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
    });
</script>
@endsection