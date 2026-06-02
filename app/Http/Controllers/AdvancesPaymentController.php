<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AdvancesPayment;
use App\Models\Employee;
use App\Models\User;
use App\Models\Payroll;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Warehouse;
use App\Models\Account;
use Spatie\Permission\Models\Role;
use Auth;
use Illuminate\Validation\Rule;

class AdvancesPaymentController extends Controller
{
    public function index()
    {
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('advances-index')){
            $permissions = Role::findByName($role->name)->permissions;
            foreach ($permissions as $permission)
                $all_permission[] = $permission->name;
            if(empty($all_permission))
                $all_permission[] = 'dummy text';
            
            $lims_advances_payment_all = AdvancesPayment::with(['employee', 'createdBy', 'approvedBy'])->get();
            $lims_employee_list = Employee::where('is_active', true)->get();
            
            return view('backend.advances_payment.index', compact('lims_advances_payment_all', 'lims_employee_list', 'all_permission'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function create()
    {
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('advances-add')){
            $lims_employee_list = Employee::where('is_active', true)->get();
            return view('backend.advances_payment.create', compact('lims_employee_list'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function store(Request $request)
    {
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('advances-add')){
            $this->validate($request, [
                'employee_id' => 'required|integer',
                'amount' => 'required|numeric|min:0',
                'payment_date' => 'required|date',
                'payment_method' => 'nullable|string|max:255',
                'note' => 'nullable|string'
            ]);

            $data = $request->all();
            $data['created_by'] = Auth::id();
            $data['status'] = 'pending';
            
            AdvancesPayment::create($data);
            
            return redirect('advances-payments')->with('message', 'Advances payment created successfully');
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function edit($id)
    {
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('advances-edit')){
            $lims_advances_payment_data = AdvancesPayment::find($id);
            $lims_employee_list = Employee::where('is_active', true)->get();
            return view('backend.advances_payment.edit', compact('lims_advances_payment_data', 'lims_employee_list'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function update(Request $request, $id)
    {
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('advances-edit')){
            $this->validate($request, [
                'employee_id' => 'required|integer',
                'amount' => 'required|numeric|min:0',
                'payment_date' => 'required|date',
                'payment_method' => 'nullable|string|max:255',
                'note' => 'nullable|string'
            ]);

            $data = $request->all();
            $lims_advances_payment_data = AdvancesPayment::find($id);
            $lims_advances_payment_data->update($data);
            
            return redirect('advances-payments')->with('message', 'Advances payment updated successfully');
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function approve(Request $request, $id)
    {
        $lims_advances_payment_data = AdvancesPayment::find($id);
        $lims_advances_payment_data->status = 'approved';
        $lims_advances_payment_data->approved_by = Auth::id();
        $lims_advances_payment_data->save();

        $defaultAccount = Account::where('is_active', true)->first();
        if (!$defaultAccount) {
            $defaultAccount = Account::create([
                'name' => 'Cash Account',
                'account_no' => '1000',
                'initial_balance' => 0,
                'total_balance' => 0,
                'is_active' => true
            ]);
        }

        $payroll = new Payroll();
        $payroll->reference_no = 'payroll-' . date("Ymd") . '-'. date("his");
        $payroll->employee_id = $lims_advances_payment_data->employee_id;
        $payroll->account_id = $defaultAccount->id;
        $payroll->user_id = Auth::id();
        $payroll->amount = $lims_advances_payment_data->amount;
        $payroll->paying_method = 'Cash';
        $payroll->note = 'Advances payment for ' . $lims_advances_payment_data->employee->name;
        $payroll->save();
        
        return redirect('advances-payments')->with('message', 'Advances payment approved successfully and payroll created');
    }

    public function reject(Request $request, $id)
    {
        $lims_advances_payment_data = AdvancesPayment::find($id);
        $lims_advances_payment_data->status = 'rejected';
        $lims_advances_payment_data->approved_by = Auth::id();
        $lims_advances_payment_data->save();
        
        return redirect('advances-payments')->with('message', 'Advances payment rejected successfully');
    }

    public function destroy($id)
    {
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('advances-delete')){
            $lims_advances_payment_data = AdvancesPayment::find($id);
            $lims_advances_payment_data->delete();
            
            return redirect('advances-payments')->with('not_permitted', 'Advances payment deleted successfully');
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }
}