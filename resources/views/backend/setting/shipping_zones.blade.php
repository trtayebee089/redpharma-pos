@extends('backend.layout.main') @section('content')

<section class="forms">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex align-items-center">
                        <h4>Shipping Zones</h4>
                    </div>
                    <div class="card-body">
                        <form id="zoneForm">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Division *</label>
                                        <input type="text" name="division" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>District *</label>
                                        <input type="text" name="district" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Thana</label>
                                        <input type="text" name="thana" class="form-control">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Default Rate</label>
                                        <input type="number" step="0.01" name="default_rate" class="form-control">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Estimated Delivery</label>
                                        <input type="text" name="estimated_delivery" class="form-control">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Delivery Partner</label>
                                        <select name="delivery_partner" class="form-control">
                                            <option value="">Select</option>
                                            <option value="rider">Rider</option>
                                            <option value="pathao">Pathao</option>
                                            <option value="steadfast">Steadfast</option>
                                            <option value="sundarban">Sundarban</option>
                                            <option value="redx">RedX</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mt-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="apply_default_rate" name="apply_default_rate">
                                            <label class="form-check-label" for="apply_default_rate">Apply default rate to all thanas</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mt-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" checked>
                                            <label class="form-check-label" for="is_active">Active</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label>Notes</label>
                                        <textarea name="notes" class="form-control" rows="2"></textarea>
                                    </div>
                                </div>
                                <div class="col-md-12 form-group">
                                    <button type="submit" class="btn btn-primary">Save Zone</button>
                                </div>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table id="zonesTable" class="table">
                                <thead>
                                    <tr>
                                        <th>Division</th>
                                        <th>District</th>
                                        <th>Thana</th>
                                        <th>Rate</th>
                                        <th>Estimated Delivery</th>
                                        <th>Partner</th>
                                        <th>Status</th>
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

@endsection

@push('scripts')
<script>
$(function(){
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    var table = $('#zonesTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ url("/shipping-zones/load") }}',
            type: 'POST'
        },
        columns: [
            { data: 'division' },
            { data: 'district' },
            { data: 'thana' },
            { data: 'rate' },
            { data: 'estimated_delivery' },
            { data: 'delivery_partner' },
            { data: 'is_active' },
            { data: 'actions', orderable: false }
        ],
        order: [[0, 'asc']]
    });

    $('#zoneForm').on('submit', function(e){
        e.preventDefault();
        var formData = $(this).serialize();
        $.post('{{ url("/shipping-zones/store") }}', formData)
            .done(function(){ table.ajax.reload(); $('#zoneForm')[0].reset(); })
            .fail(function(xhr){ console.log(xhr.responseJSON); });
    });

    $(document).on('click', '.deleteZone', function(){
        var id = $(this).data('id');
        $.post('{{ url("/shipping-zones/delete") }}', { id: id })
            .done(function(){ table.ajax.reload(); })
            .fail(function(xhr){ console.log(xhr.responseJSON); });
    });
});
</script>
@endpush