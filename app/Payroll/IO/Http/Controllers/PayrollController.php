<?php

namespace App\Payroll\IO\Http\Controllers;

use App\Employee\Entities\Models\Employee;
use App\Http\Controllers\Controller;
use App\Payroll\UseCases\Data\PayrollGenerateDTO;
use App\Payroll\UseCases\GeneratePayrollInteractor;
use App\Payroll\UseCases\ListPayrollInteractor;
use App\Payroll\UseCases\Request\PayrollRequest;
use App\Payroll\UseCases\StorePayrollInteractor;
use Illuminate\Http\JsonResponse;

class PayrollController extends Controller
{
    public function index(ListPayrollInteractor $listPayrollInteractor): JsonResponse
    {
        $user = auth()->user();

        $userEmployeeId = ($user && $user->hasApplicationRole('admin'))
            ? null
            : ($user?->employee?->id ?? 0);

        $payrolls = $listPayrollInteractor->execute(
            search: request('search'),
            perPage: request('per_page') ?? 10,
            userEmployeeId: $userEmployeeId,
            month: request()->integer('month') ?: null,
            year: request()->integer('year') ?: null
        );

        return response()->json([
            'payrolls' => $payrolls,
            'employees' => ($user && $user->hasApplicationRole('admin'))
                ? Employee::select('id', 'employee_id', 'first_name', 'last_name')->orderBy('first_name')->get()
                : Employee::query()->whereKey($userEmployeeId)->select('id', 'employee_id', 'first_name', 'last_name')->get(),
        ]);
    }

    public function store(PayrollRequest $payrollRequest, StorePayrollInteractor $storePayrollInteractor): JsonResponse
    {
        $this->authorizeAdmin();

        $dto = PayrollGenerateDTO::fromRequest($payrollRequest);
        $createdPayroll = $storePayrollInteractor->execute($dto);

        return response()->json([
            'message' => 'Monthly payroll has been generated.',
            'data' => $createdPayroll->toArray(),
        ], 201);
    }

    public function generatePayroll(PayrollRequest $payrollRequest, GeneratePayrollInteractor $generatePayrollInteractor): JsonResponse
    {
        $this->authorizeAdmin();

        $dto = PayrollGenerateDTO::fromRequest($payrollRequest);
        $result = $generatePayrollInteractor->execute($dto);

        return response()->json([
            'message' => 'Payroll generated successfully.',
            'data' => $result->toArray(),
        ], 201);
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->hasApplicationRole('admin'), 403);
    }
}
