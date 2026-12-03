<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\UseCases\Payroll\GeneratePayrollInteractor;
use App\UseCases\Payroll\ListPayrollInteractor;
use App\UseCases\Payroll\Request\PayrollRequest;
use App\UseCases\Payroll\StorePayrollInteractor;
use Illuminate\Http\JsonResponse;

class PayrollController extends Controller
{
    public function index(ListPayrollInteractor $listPayrollInteractor): JsonResponse
    {
        $user = auth()->user();

        $userEmployeeId = ($user && $user->hasApplicationRole('admin')) ? null : $user?->id;

        $payrolls = $listPayrollInteractor->execute(
            search: request('search'),
            perPage: request('per_page') ?? 10,
            userEmployeeId: $userEmployeeId,
            month: request()->integer('month') ?: null,
            year: request()->integer('year') ?: null
        );

        return response()->json([
            'payrolls' => $payrolls,
            'employees' => Employee::select('id', 'employee_id', 'first_name', 'last_name')->orderBy('first_name')->get(),
        ]);
    }

    public function store(PayrollRequest $payrollRequest, StorePayrollInteractor $storePayrollInteractor): JsonResponse
    {
        $payroll = $storePayrollInteractor->execute($payrollRequest);

        return response()->json([
            'message' => 'Monthly payroll has been generated.',
            'data' => $payroll,
        ], 201);
    }

    public function generate(PayrollRequest $payrollRequest, GeneratePayrollInteractor $generatePayrollInteractor): JsonResponse
    {
        $result = $generatePayrollInteractor->execute($payrollRequest);

        return response()->json([
            'message' => 'Payroll generated successfully.',
            'data' => $result,
        ], 201);
    }
}
