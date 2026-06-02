@extends('backend.layout.main')
@section('content')
<section>
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <div class="row align-items-end">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Warehouse</label>
                            <select class="form-control" id="warehouse_id">
                                <option value="0">All Warehouses</option>
                                @foreach($lims_warehouse_list as $warehouse)
                                <option value="{{$warehouse->id}}">{{$warehouse->name}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>From Date</label>
                            <input type="date" class="form-control" id="from_date">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>To Date</label>
                            <input type="date" class="form-control" id="to_date">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button class="btn btn-primary btn-block" id="filter-btn">Submit</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <div class="card mt-3">
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-4">
                    <div class="form-group mb-0">
                        <label>Salary Month</label>
                        <input type="month" class="form-control" id="salary_month">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group mb-0">
                        <label>Payment Date</label>
                        <input type="date" class="form-control" id="payment_date">
                    </div>
                </div>
                <div class="col-md-4 text-right">
                    <label class="d-block">&nbsp;</label>
                    <button class="btn btn-success" id="submit-payroll-btn"><i class="fa fa-save"></i> Submit Payroll</button>
                </div>
            </div>
            <div class="table-responsive">
                <table id="monthly-payroll-table" class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Action</th>
                            <th>Employee</th>
                            <th>Designation</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Holiday</th>
                            <th>Weekend</th>
                            <th>Total Off Day</th>
                            <th>Total Pay Day</th>
                            <th>Salary</th>
                            <th>Addition</th>
                            <th>Total Salary</th>
                            <th>Advance</th>
                            <th>Deduction</th>
                            <th>Total Payment</th>
                            <th>Payment Account</th>
                            <th>Payment Method</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="14" class="text-right"><strong>Total:</strong></td>
                            <td id="grand-total-payment" class="text-right font-weight-bold">0.00</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    </div>
</section>
@endsection
@push('scripts')
<script>
    $(document).ready(function() {
        function swalConfirm(options) {
            try {
                if (typeof window.swal === 'function') {
                    return Promise.resolve(window.swal(options));
                }
            } catch (e) {}

            if (window.Swal && typeof window.Swal.fire === 'function') {
                return window.Swal.fire({
                    title: options.title || '',
                    text: options.text || '',
                    icon: options.icon || undefined,
                    showCancelButton: !!options.buttons,
                    confirmButtonText: 'OK',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: options.dangerMode ? '#d33' : undefined,
                }).then(function(result) {
                    return !!result.isConfirmed;
                });
            }

            return Promise.resolve(window.confirm((options.title ? (options.title + "\n\n") : '') + (options.text || '')));
        }

        function swalAlert(title, text, icon) {
            try {
                if (typeof window.swal === 'function') {
                    return Promise.resolve(window.swal(title, text, icon));
                }
            } catch (e) {}

            if (window.Swal && typeof window.Swal.fire === 'function') {
                return window.Swal.fire({
                    title: title || '',
                    text: text || '',
                    icon: icon || undefined,
                });
            }

            window.alert((title ? (title + "\n\n") : '') + (text || ''));
            return Promise.resolve();
        }

        var today = new Date();
        var firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
        var lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
        
        $('#from_date').val(firstDay.toISOString().split('T')[0]);
        $('#to_date').val(lastDay.toISOString().split('T')[0]);
        $('#salary_month').val(today.toISOString().slice(0, 7));
        $('#payment_date').val(today.toISOString().split('T')[0]);

        var accountOptions = '';
        @foreach($lims_account_list as $account)
            accountOptions += '<option value="{{$account->id}}">{{$account->name}}</option>';
        @endforeach

        // Calculate grand total function
        function calculateGrandTotal() {
            var grandTotal = 0;
            $('.total-payment').each(function() {
                grandTotal += parseFloat($(this).text()) || 0;
            });
            $('#grand-total-payment').text(grandTotal.toFixed(2));
        }

        // Delete row event
        $(document).on('click', '.delete-row', function() {
            $(this).closest('tr').remove();
            calculateGrandTotal();
        });

        // Submit Payroll Event
        $('#submit-payroll-btn').on('click', function() {
            var payrollData = [];
            var salaryMonth = $('#salary_month').val();
            var paymentDate = $('#payment_date').val();

            if (!salaryMonth) {
                alert('Please select Salary Month');
                return;
            }
            if (!paymentDate) {
                alert('Please select Payment Date');
                return;
            }
            
            $('#monthly-payroll-table tbody tr').each(function() {
                var row = $(this);
                // Collect data from each row
                var rowData = {
                    employee_id: row.data('employee-id'),
                    designation: row.find('td:eq(2)').text(),
                    present: row.find('td:eq(3)').text(),
                    absent: row.find('td:eq(4)').text(),
                    holiday: row.find('td:eq(5)').text(),
                    weekend: row.find('td:eq(6)').text(),
                    total_off_day: row.find('td:eq(7)').text(),
                    total_pay_day: row.find('td:eq(8)').text(),
                    salary: row.find('td:eq(9)').text(),
                    addition: row.find('.addition').val(),
                    total_salary: row.find('.total-salary').text(),
                    advance: row.find('td:eq(12)').text(),
                    deduction: row.find('.deduction').val(),
                    total_payment: row.find('.total-payment').text(),
                    payment_account: row.find('.payment-account').val(),
                    payment_method: row.find('.payment-method').val(),
                    from_date: $('#from_date').val(),
                    to_date: $('#to_date').val()
                };
                payrollData.push(rowData);
            });

            if (payrollData.length === 0) {
                alert('No data to submit');
                return;
            }

            swalConfirm({
                title: "Are you sure?",
                text: "You are about to submit payroll for " + payrollData.length + " employees.",
                icon: "warning",
                buttons: true,
                dangerMode: true,
            })
            .then((willSubmit) => {
                if (willSubmit) {
                    $.ajax({
                        url: '{{ route("monthly-payroll.store") }}',
                        type: 'POST',
                        data: {
                            payroll_data: payrollData,
                            salary_month: salaryMonth,
                            payment_date: paymentDate,
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            if (response.success) {
                                swalAlert("Success! Payroll submitted successfully!", "", "success").then(() => {
                                    window.location.href = '{{ route("payroll.index") }}';
                                });
                            } else {
                                swalAlert("Error", response.message, "error");
                            }
                        },
                        error: function(xhr) {
                            var errorMsg = 'Error submitting payroll';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMsg += ': ' + xhr.responseJSON.message;
                            }
                            swalAlert("Error", errorMsg, "error");
                        }
                    });
                }
            });
        });

        $('#filter-btn').on('click', function(e) {
            e.preventDefault();
            var warehouse_id = $('#warehouse_id').val();
            var from_date = $('#from_date').val();
            var to_date = $('#to_date').val();

            if (!from_date || !to_date) {
                alert('Please select both From Date and To Date');
                return;
            }

            if (new Date(from_date) > new Date(to_date)) {
                alert('From Date must be before To Date');
                return;
            }
            if (to_date) {
                $('#salary_month').val(String(to_date).slice(0, 7));
            }

            var tbody = $('#monthly-payroll-table tbody');
            tbody.empty();
            tbody.append('<tr><td colspan="16" class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading data...</td></tr>');

            $.ajax({
                        url: '{{ route("monthly-payroll.get-data") }}',
                        type: 'GET',
                        data: {
                            warehouse_id: warehouse_id,
                            from_date: from_date,
                            to_date: to_date,
                            salary_month: $('#salary_month').val(),
                            _token: '{{ csrf_token() }}'
                        },
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                success: function(response) {
                    tbody.empty();

                    if (typeof response === 'string') {
                        var looksLikeHtml = response.indexOf('<html') !== -1 || response.indexOf('<!DOCTYPE') !== -1;
                        if (looksLikeHtml) {
                            tbody.append('<tr><td colspan="16" class="text-center text-danger">Session expired. Please refresh and login again.</td></tr>');
                            return;
                        }
                        tbody.append('<tr><td colspan="16" class="text-center text-danger">Unexpected response from server.</td></tr>');
                        return;
                    }

                    if (response && response.error) {
                        tbody.append('<tr><td colspan="16" class="text-center text-danger">Error: ' + response.error + '</td></tr>');
                        return;
                    }
                    
                    if (!Array.isArray(response) || response.length === 0) {
                        tbody.append('<tr><td colspan="17" class="text-center text-muted">No data found for the selected criteria</td></tr>');
                        return;
                    }

                    response.forEach(function(row) {
                        var addition = 0;
                        var deduction = 0;
                        var total_salary = parseFloat(row.salary) + addition;
                        var total_payment = total_salary - parseFloat(row.advance) - deduction;

                        var rowHtml = '<tr data-employee-id="' + row.id + '">' +
                            '<td><button class="btn btn-danger btn-sm delete-row"><i class="fa fa-trash"></i></button></td>' +
                            '<td>' + (row.employee_name || '') + '</td>' +
                            '<td>' + (row.designation || '') + '</td>' +
                            '<td class="text-center">' + (row.present || 0) + '</td>' +
                            '<td class="text-center">' + (row.absent || 0) + '</td>' +
                            '<td class="text-center">' + (row.holiday || 0) + '</td>' +
                            '<td class="text-center">' + (row.weekend || 0) + '</td>' +
                            '<td class="text-center">' + (row.total_off_day || 0) + '</td>' +
                            '<td class="text-center">' + (row.total_pay_day || 0) + '</td>' +
                            '<td class="text-right">' + parseFloat(row.salary || 0).toFixed(2) + '</td>' +
                            '<td><input type="number" class="form-control addition" value="' + addition + '" step="0.01"></td>' +
                            '<td class="text-right total-salary">' + total_salary.toFixed(2) + '</td>' +
                            '<td class="text-right">' + parseFloat(row.advance || 0).toFixed(2) + '</td>' +
                            '<td><input type="number" class="form-control deduction" value="' + deduction + '" step="0.01"></td>' +
                            '<td class="text-right total-payment">' + total_payment.toFixed(2) + '</td>' +
                            '<td><select class="form-control payment-account">' + accountOptions + '</select></td>' +
                            '<td><select class="form-control payment-method"><option value="0">Cash</option><option value="1">Cheque</option><option value="2">Credit Card</option></select></td>' +
                        '</tr>';
                        
                        tbody.append(rowHtml);
                    });

                    // Calculate initial grand total
                    calculateGrandTotal();

                    // Add event listeners for addition/deduction inputs
                    $('.addition, .deduction').on('input', function() {
                        var row = $(this).closest('tr');
                        var salary = parseFloat(row.find('td:eq(9)').text());
                        var addition = parseFloat(row.find('.addition').val()) || 0;
                        var deduction = parseFloat(row.find('.deduction').val()) || 0;
                        var advance = parseFloat(row.find('td:eq(12)').text());
                        
                        var total_salary = salary + addition;
                        var total_payment = total_salary - advance - deduction;
                        
                        row.find('.total-salary').text(total_salary.toFixed(2));
                        row.find('.total-payment').text(total_payment.toFixed(2));
                        
                        calculateGrandTotal();
                    });
                },
                error: function(xhr, status, error) {
                    tbody.empty();
                    var errorMsg = 'Error loading data: ';
                    if (xhr.responseJSON && xhr.responseJSON.error) {
                        errorMsg += xhr.responseJSON.error;
                    } else if (xhr.status === 500) {
                        errorMsg += 'Server error. Please check the logs.';
                    } else {
                        errorMsg += error;
                    }
                    tbody.append('<tr><td colspan="17" class="text-center text-danger">' + errorMsg + '</td></tr>');
                }
            });
        });
    });
</script>
@endpush
