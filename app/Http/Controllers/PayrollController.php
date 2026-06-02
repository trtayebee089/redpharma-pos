<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Account;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\AdvancesPayment;
use Auth;
use DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Mail\PayrollDetails;
use Mail;
use App\Models\MailSetting;

use App\Models\Warehouse;
use App\Models\Holiday;
use App\Models\Attendance;
use Illuminate\Support\Facades\Log;

use Carbon\Carbon;

class PayrollController extends Controller
{
    use \App\Traits\MailInfo;

    public function index()
    {
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('payroll')){
            $lims_account_list = Account::where('is_active', true)->get();
            $lims_employee_list = Employee::where('is_active', true)->get();
            $general_setting = DB::table('general_settings')->latest()->first();
            if(Auth::user()->role_id > 2 && $general_setting->staff_access == 'own')
                $lims_payroll_all = Payroll::orderBy('id', 'desc')->where('user_id', Auth::id())->get();
            else
                $lims_payroll_all = Payroll::orderBy('id', 'desc')->get();

            return view('backend.payroll.index', compact('lims_account_list', 'lims_employee_list', 'lims_payroll_all'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function create()
    {
        //
    }

    public function store(Request $request)
    {
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('payroll-add')){
            $data = $request->all();
            
            if(isset($data['created_at']))
                $data['created_at'] = date("Y-m-d", strtotime(str_replace("/", "-", $data['created_at'])));
            else
                $data['created_at'] = date("Y-m-d");

            $salaryMonth = $data['salary_month'] ?? null;
            if($salaryMonth) {
                $salaryMonth = str_replace("/", "-", $salaryMonth);
                if (preg_match('/^\d{4}-\d{2}$/', $salaryMonth)) {
                    $salaryMonth = $salaryMonth . '-01';
                }
                $salaryMonth = date("Y-m-01", strtotime($salaryMonth));
            }
            else {
                $salaryMonth = date("Y-m-01", strtotime($data['created_at']));
            }
            $data['salary_month'] = $salaryMonth;

            $month_start = date("Y-m-01", strtotime($salaryMonth));
            $month_end = date("Y-m-t", strtotime($salaryMonth));

            $exists = Payroll::where('employee_id', $data['employee_id'])
                ->where('total_salary', '>', 0)
                ->where(function ($q) use ($month_start, $month_end) {
                    $q->whereDate('salary_month', $month_start)
                        ->orWhere(function ($q2) use ($month_start, $month_end) {
                            $q2->whereNull('salary_month')
                                ->whereBetween('created_at', [$month_start . ' 00:00:00', $month_end . ' 23:59:59']);
                        });
                })
                ->exists();
                            
            if($exists) {
                return redirect('payroll')->with('not_permitted', 'Monthly Payroll already created for this employee in this month.');
            }

            $employee = Employee::find($data['employee_id']);
            $total_advance = AdvancesPayment::where('employee_id', $data['employee_id'])
                                            ->where('status', 'approved')
                                            ->sum('amount');

            $data['salary'] = $employee->salary;
            $data['advance'] = $total_advance;
            $data['total_salary'] = $employee->salary + ($data['addition'] ?? 0);
            $data['amount'] = $data['total_salary'] - ($data['deduction'] ?? 0) - $total_advance;
            $data['total_payment'] = $data['amount'];

            if(empty($data['note'])) {
                $salaryMonthLabel = date('F Y', strtotime($salaryMonth));
                $payDateLabel = date('d-m-Y', strtotime($data['created_at']));
                $data['note'] = "Monthly salary for {$salaryMonthLabel} paid on {$payDateLabel}.";
            }

            $data['reference_no'] = 'payroll-' . date("Ymd") . '-'. date("his");
            $data['user_id'] = Auth::id();
            Payroll::create($data);
            $message = 'Payroll creared succesfully';
            //collecting mail data
            $lims_employee_data = Employee::find($data['employee_id']);
            $mail_data['reference_no'] = $data['reference_no'];
            $mail_data['amount'] = $data['amount'];
            $mail_data['name'] = $lims_employee_data->name;
            $mail_data['email'] = $lims_employee_data->email;
            $mail_data['currency'] = config('currency');
            $mail_setting = MailSetting::latest()->first();
            if($mail_setting) {
                $this->setMailInfo($mail_setting);
                try{
                    Mail::to($mail_data['email'])->send(new PayrollDetails($mail_data));
                }
                catch(\Exception $e){
                    $message = ' Payroll created successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
                }
            }
            return redirect('payroll')->with('message', $message);
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function edit($id)
    {
        //
    }

    public function update(Request $request, $id)
    {
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('payroll-edit')){
            $data = $request->all();
            if(isset($data['created_at']))
                $data['created_at'] = date("Y-m-d", strtotime(str_replace("/", "-", $data['created_at'])));
            else
                $data['created_at'] = date("Y-m-d");

            $salaryMonth = $data['salary_month'] ?? null;
            if($salaryMonth) {
                $salaryMonth = str_replace("/", "-", $salaryMonth);
                if (preg_match('/^\d{4}-\d{2}$/', $salaryMonth)) {
                    $salaryMonth = $salaryMonth . '-01';
                }
                $salaryMonth = date("Y-m-01", strtotime($salaryMonth));
            }
            else {
                $salaryMonth = date("Y-m-01", strtotime($data['created_at']));
            }
            $data['salary_month'] = $salaryMonth;

            $employee = Employee::find($data['employee_id']);
            $total_advance = AdvancesPayment::where('employee_id', $data['employee_id'])
                ->where('status', 'approved')
                ->sum('amount');
            $data['salary'] = $employee ? ($employee->salary ?? 0) : 0;
            $data['advance'] = $total_advance;
            $data['total_salary'] = $data['salary'] + ($data['addition'] ?? 0);
            $data['amount'] = $data['total_salary'] - ($data['deduction'] ?? 0) - $total_advance;
            $data['total_payment'] = $data['amount'];

            if(empty($data['note'])) {
                $salaryMonthLabel = date('F Y', strtotime($salaryMonth));
                $payDateLabel = date('d-m-Y', strtotime($data['created_at']));
                $data['note'] = "Monthly salary for {$salaryMonthLabel} paid on {$payDateLabel}.";
            }

            $lims_payroll_data = Payroll::find($data['payroll_id']);
            $lims_payroll_data->update($data);
            return redirect('payroll')->with('message', 'Payroll updated succesfully');
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function deleteBySelection(Request $request)
    {
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('payroll-delete')){
            $payroll_id = $request['payrollIdArray'];
            foreach ($payroll_id as $id) {
                $lims_payroll_data = Payroll::find($id);
                $lims_payroll_data->delete();
            }
            return 'Payroll deleted successfully!';
        }
        else
            return 'Sorry! You are not allowed to access this module';
    }

    public function destroy($id)
    {
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('payroll-delete')){
            $lims_payroll_data = Payroll::find($id);
            $lims_payroll_data->delete();
            return redirect('payroll')->with('not_permitted', 'Payroll deleted succesfully');
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function monthlyPayroll()
    {
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('monthly-payroll')){
            $lims_warehouse_list = Warehouse::where('is_active', true)->get();
            $lims_account_list = Account::where('is_active', true)->get();
            return view('backend.payroll.monthly', compact('lims_warehouse_list', 'lims_account_list'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function getMonthlyPayrollData(Request $request)
    {
        $role = Role::find(Auth::user()->role_id);
        if(!$role->hasPermissionTo('monthly-payroll')){
             return response()->json(['error' => 'Sorry! You are not allowed to access this module'], 403);
        }

        try {
            $warehouse_id = (int) $request->input('warehouse_id', 0);
            $from_date = $request->input('from_date');
            $to_date = $request->input('to_date');
            $salary_month = $request->input('salary_month');

            if (!$from_date || !$to_date) {
                return response()->json(['error' => 'From date and To date are required'], 400);
            }

            $start = Carbon::parse($from_date)->startOfDay();
            $end = Carbon::parse($to_date)->endOfDay();

            if ($salary_month) {
                $salary_month = str_replace("/", "-", $salary_month);
                if (preg_match('/^\d{4}-\d{2}$/', $salary_month)) {
                    $salary_month = $salary_month . '-01';
                }
                $salary_month = date("Y-m-01", strtotime($salary_month));
            }
            else {
                $salary_month = date("Y-m-01", strtotime($to_date));
            }

            $salaryMonthStart = Carbon::parse($salary_month)->startOfDay();
            $salaryMonthEnd = Carbon::parse($salary_month)->endOfMonth()->endOfDay();
            
            Log::info('Monthly payroll request', [
                'warehouse_id' => $warehouse_id,
                'from_date' => $from_date,
                'to_date' => $to_date,
                'salary_month' => $salary_month,
                'user_id' => Auth::id(),
            ]);

            $employeesQuery = Employee::query()->from('employees')->where('employees.is_active', true);
            if ($warehouse_id !== 0) {
                $employeesQuery = $employeesQuery
                    ->leftJoin('users', 'employees.user_id', '=', 'users.id')
                    ->where('employees.is_active', true)
                    ->where('users.warehouse_id', $warehouse_id)
                    ->select('employees.*');
            }
            
            $employees = $employeesQuery->with('department')->get();

            Log::info('Employees found initially: ' . $employees->count());

            if ($employees->isEmpty() && $warehouse_id !== 0) {
                Log::info('No employees found with join, trying fallback');
                // Fallback logic from previous turn - do we apply exclusion here too?
                // Probably yes.
                $employees = Employee::query()
                    ->where('is_active', true)
                    ->with('department')
                    ->get();
                Log::info('Employees found via fallback: ' . $employees->count());
            }

            if ($employees->isEmpty()) {
                Log::debug('Monthly payroll: no employees matched', ['warehouse_id' => $warehouse_id]);
                return response()->json([]);
            }

            $startDate = date_create($from_date);
            $endDate = date_create($to_date);
            if (!$startDate || !$endDate) {
                return response()->json(['error' => 'Invalid date format'], 400);
            }
            if ($startDate > $endDate) {
                return response()->json(['error' => 'From date must be before To date'], 400);
            }

            $total_days = date_diff($startDate, $endDate)->days + 1;

            $holidayDays = 0;
            $holidays = Holiday::query()
                ->where('is_approved', true)
                ->where(function ($query) use ($from_date, $to_date) {
                    $query->whereBetween('from_date', [$from_date, $to_date])
                        ->orWhereBetween('to_date', [$from_date, $to_date])
                        ->orWhere(function ($q) use ($from_date, $to_date) {
                            $q->where('from_date', '<=', $from_date)
                                ->where('to_date', '>=', $to_date);
                        });
                })
                ->get(['from_date', 'to_date']);

            foreach ($holidays as $holiday) {
                $holidayStart = date_create($holiday->from_date);
                $holidayEnd = date_create($holiday->to_date);
                if (!$holidayStart || !$holidayEnd) {
                    continue;
                }

                $overlapStart = $holidayStart > $startDate ? $holidayStart : $startDate;
                $overlapEnd = $holidayEnd < $endDate ? $holidayEnd : $endDate;
                if ($overlapStart > $overlapEnd) {
                    continue;
                }

                $holidayDays += date_diff($overlapStart, $overlapEnd)->days + 1;
            }

            $data = [];
            $errors = 0;
            $excludedEmployeeIds = Payroll::query()
                ->where('total_salary', '>', 0)
                ->where(function ($q) use ($salaryMonthStart, $salaryMonthEnd) {
                    $q->whereDate('salary_month', $salaryMonthStart->toDateString())
                        ->orWhere(function ($q2) use ($salaryMonthStart, $salaryMonthEnd) {
                            $q2->whereNull('salary_month')
                                ->whereBetween('created_at', [$salaryMonthStart, $salaryMonthEnd]);
                        });
                })
                ->pluck('employee_id')
                ->unique()
                ->toArray();
            $excludedEmployeeMap = array_fill_keys($excludedEmployeeIds, true);

            foreach ($employees as $employee) {
                try {
                if (isset($excludedEmployeeMap[$employee->id])) {
                    continue;
                }

                $present = Attendance::where('employee_id', $employee->id)
                    ->whereBetween('date', [$from_date, $to_date])
                    ->where('status', 'present')
                    ->count();

                $absent = Attendance::where('employee_id', $employee->id)
                    ->whereBetween('date', [$from_date, $to_date])
                    ->where('status', 'absent')
                    ->count();
                
                $working_days = $present + $absent;
                $weekend = max(0, $total_days - $working_days - $holidayDays);
                $total_off_day = $absent + $holidayDays + $weekend;
                $total_pay_day = max(0, $total_days - $total_off_day);

                $advance = AdvancesPayment::where('employee_id', $employee->id)
                    ->whereBetween('created_at', [$from_date, $to_date])
                    ->where('status', 'approved')
                    ->sum('amount');
                
                $payroll_paid = Payroll::where('employee_id', $employee->id)
                    ->whereBetween('created_at', [$start, $end])
                    ->whereNull('total_salary') // Only sum up non-monthly entries (manual/advances)
                    ->sum('amount');
                
                $advance += $payroll_paid;

                // REMOVED: strict check that hid employees with 0 balance
                // if (($employee->salary ?? 0) - $advance <= 0) {
                //    continue;
                // }

                $data[] = [
                    'id' => $employee->id,
                    'employee_name' => $employee->name,
                    'designation' => $employee->department->name ?? '',
                    'present' => $present,
                    'absent' => $absent,
                    'holiday' => $holidayDays,
                    'weekend' => $weekend,
                    'total_off_day' => $total_off_day,
                    'total_pay_day' => $total_pay_day,
                    'salary' => (float) ($employee->salary ?? 0),
                    'advance' => $advance,
                ];
                } catch (\Exception $e) {
                    $errors++;
                    Log::error('Monthly payroll employee processing failed', [
                        'employee_id' => $employee->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            if (empty($data) && $errors > 0) {
                return response()->json(['error' => 'Failed to process monthly payroll data'], 500);
            }

            Log::debug('Monthly payroll response', ['count' => count($data)]);
            return response()->json($data);
        
        } catch (\Exception $e) {
            Log::error('Monthly payroll error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'An error occurred: ' . $e->getMessage()], 500);
        }
    }

    public function bulkSaveMonthlyPayroll(Request $request)
    {
        $role = Role::find(Auth::user()->role_id);
        if(!$role->hasPermissionTo('monthly-payroll')){
             return response()->json(['success' => false, 'message' => 'Sorry! You are not allowed to access this module'], 403);
        }

        $payroll_data = $request->payroll_data;
        if (!is_array($payroll_data) || empty($payroll_data)) {
            return response()->json(['success' => false, 'message' => 'No data provided'], 400);
        }

        $saved_count = 0;
        $skipped_count = 0;
        $errors = [];

        $salaryMonthInput = $request->input('salary_month');
        $paymentDateInput = $request->input('payment_date');

        if ($salaryMonthInput) {
            $salaryMonthInput = str_replace("/", "-", $salaryMonthInput);
            if (preg_match('/^\d{4}-\d{2}$/', $salaryMonthInput)) {
                $salaryMonthInput = $salaryMonthInput . '-01';
            }
            $salaryMonthInput = date("Y-m-01", strtotime($salaryMonthInput));
        }

        if ($paymentDateInput) {
            $paymentDateInput = str_replace("/", "-", $paymentDateInput);
            $paymentDateInput = date("Y-m-d", strtotime($paymentDateInput));
        }

        DB::beginTransaction();
        try {
            foreach ($payroll_data as $row) {
                if (empty($row['employee_id']) || empty($row['total_payment'])) {
                    continue;
                }

                $salaryMonth = $salaryMonthInput ?: date("Y-m-01", strtotime($row['to_date']));
                $paymentDate = $paymentDateInput ?: date('Y-m-d', strtotime($row['to_date']));

                $month_start = date("Y-m-01", strtotime($salaryMonth));
                $month_end = date("Y-m-t", strtotime($salaryMonth));
                $exists = Payroll::where('employee_id', $row['employee_id'])
                    ->where('total_salary', '>', 0) // Only check for existing Monthly/Final Payrolls
                    ->where(function ($q) use ($month_start, $month_end) {
                        $q->whereDate('salary_month', $month_start)
                            ->orWhere(function ($q2) use ($month_start, $month_end) {
                                $q2->whereNull('salary_month')
                                    ->whereBetween('created_at', [$month_start . ' 00:00:00', $month_end . ' 23:59:59']);
                            });
                    })
                    ->exists();

                if ($exists) {
                    $skipped_count++;
                    continue;
                }

                $payroll = new Payroll();
                $payroll->reference_no = 'payroll-' . date("Ymd") . '-'. uniqid();
                $payroll->employee_id = $row['employee_id'];
                $payroll->account_id = $row['payment_account'];
                $payroll->user_id = Auth::id();
                $payroll->amount = $row['total_payment'];
                $payroll->paying_method = $row['payment_method']; // 1=Cash, 2=Cheque
                $payroll->salary_month = $salaryMonth;
                $salaryMonthLabel = date('F Y', strtotime($salaryMonth));
                $payDateLabel = date('d-m-Y', strtotime($paymentDate));
                $payroll->note = "Monthly salary for {$salaryMonthLabel} paid on {$payDateLabel}.";
                
                // Add new columns
                $payroll->designation = $row['designation'] ?? null;
                $payroll->present = $row['present'] ?? 0;
                $payroll->absent = $row['absent'] ?? 0;
                $payroll->holiday = $row['holiday'] ?? 0;
                $payroll->weekend = $row['weekend'] ?? 0;
                $payroll->total_off_day = $row['total_off_day'] ?? 0;
                $payroll->total_pay_day = $row['total_pay_day'] ?? 0;
                $payroll->salary = $row['salary'] ?? 0;
                $payroll->addition = $row['addition'] ?? 0;
                $payroll->total_salary = $row['total_salary'] ?? 0; // Important for duplicate check
                $payroll->advance = $row['advance'] ?? 0;
                $payroll->deduction = $row['deduction'] ?? 0;
                $payroll->total_payment = $row['total_payment'] ?? 0;

                $payroll->created_at = $paymentDate;
                $payroll->save();
                
                $saved_count++;
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error saving payroll: ' . $e->getMessage()], 500);
        }

        return response()->json([
            'success' => true, 
            'message' => "Saved: $saved_count, Skipped: $skipped_count"
        ]);
    }
}
