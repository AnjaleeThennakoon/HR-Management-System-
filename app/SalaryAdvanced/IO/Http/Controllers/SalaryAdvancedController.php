<?php

namespace App\SalaryAdvanced\IO\Http\Controllers;

use App\Employee\Entities\Models\Employee;
use App\Http\Controllers\Controller;
use App\SalaryAdvanced\Entities\Models\SalaryAdvanced;
use App\SalaryAdvanced\UseCases\Data\SalaryAdvancedDTO;
use App\SalaryAdvanced\UseCases\DeleteSalaryAdvancedInteractor;
use App\SalaryAdvanced\UseCases\ListSalaryAdvancedInteractor;
use App\SalaryAdvanced\UseCases\Request\SalaryAdvancedRequest;
use App\SalaryAdvanced\UseCases\StoreSalaryAdvancedInteractor;
use App\SalaryAdvanced\UseCases\UpdateSalaryAdvancedInteractor;
use Illuminate\Http\JsonResponse;

class SalaryAdvancedController extends Controller
{
    public function List(SalaryAdvancedRequest $SalaryAdvancedRequest, ListSalaryAdvancedInteractor $ListSalaryAdvancedInteractor): JsonResponse
    {
        $user = request()->user();
        $salaryAdvanced = $ListSalaryAdvancedInteractor->execute(
            request('search'),
            request('per_page'),
            $user && ! $user->hasApplicationRole('admin')
                ? ($user->employee?->id ?? 0)
                : null
        );
        $employees = ($user && $user->hasApplicationRole('admin'))
            ? Employee::select('id', 'employee_id', 'first_name', 'last_name')->get()
            : Employee::query()->whereKey($user?->employee?->id ?? 0)
                ->select('id', 'employee_id', 'first_name', 'last_name')
                ->get();

        return response()->json([
            'salary' => $salaryAdvanced->through(
                fn (SalaryAdvanced $request): array => SalaryAdvancedDTO::fromModel($request)->toArray()
            ),
            'employees' => $employees,
        ]);

    }

    public function store(SalaryAdvancedRequest $salaryAdvancedRequest, StoreSalaryAdvancedInteractor $storeSalaryAdvancedInterctor): JsonResponse
    {
        $dto = SalaryAdvancedDTO::fromRequest($salaryAdvancedRequest);
        $createDto = $storeSalaryAdvancedInterctor->execute($dto, $salaryAdvancedRequest->User());

        return response()->json([
            'message' => ' SalaryAdvanced has been successfully created',
            'data' => $createDto->toArray(),
        ], 201);

    }

    public function update(string $salaryAdvanced, SalaryAdvancedRequest $salaryAdvancedRequest, UpdateSalaryAdvancedInteractor $updateSalaryAdvancedInteractor): JsonResponse
    {
        $user = $salaryAdvancedRequest->user();
        $query = SalaryAdvanced::query();

        if ($user && ! $user->hasApplicationRole('admin')) {
            $query->where('employee_id', $user->employee?->id ?? 0);
        }

        $model = $query->findOrFail($salaryAdvanced);

        $dto = SalaryAdvancedDTO::fromRequest($salaryAdvancedRequest, (int) $model->id);
        $updatedDto = $updateSalaryAdvancedInteractor->execute($dto, $model, $user);

        return response()->json([
            'message' => 'SalaryAdvanced has been successfully updated.',
            'data' => $updatedDto->toArray(),
        ]);
    }

    public function destroy(
        string $salaryAdvanced,
        DeleteSalaryAdvancedInteractor $deleteSalaryAdvancedInteractor): JsonResponse
    {
        $employee = request()->user()?->employee;

        abort_unless($employee !== null, 403, 'Employee profile is not linked to this account.');

        $deleteSalaryAdvancedInteractor->execute($salaryAdvanced, $employee);

        return response()->json([
            'message' => 'SalaryAdvanced has been successfully deleted.',
        ]);
    }
}
