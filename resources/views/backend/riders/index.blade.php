@extends('backend.layout.main') @section('content')

<section>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex align-items-center">
                        <h4>Riders</h4>
                        <button class="btn btn-primary ml-auto" data-toggle="modal" data-target="#riderModal">Add Rider</button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="ridersTable" class="table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Phone</th>
                                        <th>NID</th>
                                        <th>Address</th>
                                        <th>Emergency Contact</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="riderModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Rider</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="riderForm">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Phone *</label>
                        <input type="text" name="phone" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>NID</label>
                        <input type="text" name="nid" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <input type="text" name="address" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Emergency Contact</label>
                        <input type="text" name="emergency_contact" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary">Save</button>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
$(function(){
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    var table = $('#ridersTable').DataTable({
        processing: true,
        serverSide: false,
        ajax: {
            url: '{{ url("/riders/table-loader") }}',
            dataSrc: 'data'
        },
        columns: [
            { data: 'full_name' },
            { data: 'phone' },
            { data: 'nid' },
            { data: 'address' },
            { data: 'emergency_contact' },
            { data: null, render: function(row){ return '<button class="btn btn-sm btn-danger delete" data-id="'+row.id+'"><i class="dripicons-trash"></i></button>'; }, orderable: false }
        ],
        order: [[0, 'asc']]
    });

    $('#riderForm').on('submit', function(e){
        e.preventDefault();
        $.post('{{ url("/riders/store") }}', $(this).serialize())
            .done(function(){ table.ajax.reload(); $('#riderModal').modal('hide'); $('#riderForm')[0].reset(); })
            .fail(function(xhr){ console.log(xhr.responseJSON); });
    });

    $(document).on('click', '.delete', function(){
        var id = $(this).data('id');
        $.ajax({ url: '{{ url("/riders/destroy") }}/'+id, type: 'DELETE' })
            .done(function(){ table.ajax.reload(); })
            .fail(function(xhr){ console.log(xhr.responseJSON); });
    });
});
</script>
@endpush