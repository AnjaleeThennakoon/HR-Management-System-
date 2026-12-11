<?php

namespace App\Leave\IO\Http\Controllers;

use App\Employee\Entities\Models\Employee;
use App\Http\Controllers\Controller;
use App\Leave\Entities\Models\Leave;
use App\Leave\Entities\Models\SystemConfiguration;
use App\Leave\UseCases\DeleteLeaveInteractor;
use App\Leave\UseCases\LeaveAuthorizedInteractor;
use App\Leave\UseCases\LeaveBalanceInteractor;
use App\Leave\UseCases\ListLeaveInteractor;
use App\Leave\UseCases\Request\LeaveRequest;
use App\Leave\UseCases\StoreLeaveInteractor;
use App\Leave\UseCases\UpdateLeaveInteractor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeaveController extends Controller
{
    public function index(ListLeaveInteractor $listLeaveInteractions): JsonResponse
    {
        $leaves = $listLeaveInteractions->execute(
            request('search'),
            request('per_page')
        );
        $user = request()->user();
        $employees = ($user && $user->hasApplicationRole('admin'))
            ? Employee::select('id', 'employee_id', 'first_name', 'last_name')->get()
            : Employee::query()->whereKey($user?->employee?->id ?? 0)
                ->select('id', 'employee_id', 'first_name', 'last_name')
                ->get();

        $leaves->each(fn (Leave $leave) => $leave->user?->append('name'));

        return response()->json([
            'leaves' => $leaves,
            'employees' => $employees,
            'leaveCounts' => [
                'Annual' => SystemConfiguration::getLeaveCount('Annual'),
                'Medical' => SystemConfiguration::getLeaveCount('Medical'),
                'casual' => SystemConfiguration::getLeaveCount('casual'),
            ],
        ]);
    }

    public function store(LeaveRequest $leaveRequest, StoreLeaveInteractor $storeLeaveInteractor): JsonResponse
    {
        $leave = $storeLeaveInteractor->execute($leaveRequest);

        return response()->json([
            'message' => 'Leave has been successfully created.',
            'data' => $leave,
        ], 201);
    }

    public function update(string $leave, LeaveRequest $leaveRequest, UpdateLeaveInteractor $updateLeaveInteractor): JsonResponse
    {
        $user = request()->user();
        $leaveQuery = Leave::query();
        if ($user && ! $user->hasApplicationRole('admin')) {
            $leaveQuery->where('employee_id', $user->employee?->id ?? 0);
        }
        $leaveModel = $leaveQuery->findOrFail($leave);

        $updatedLeave = $updateLeaveInteractor->execute($leaveRequest, $leaveModel);

        return response()->json([
            'message' => 'Leave has been successfully updated.',
            'data' => $updatedLeave,
        ]);
    }

    public function LeaveAuthorizer(Request $request, LeaveAuthorizedInteractor $leaveAuthorizedInteractor): JsonResponse
    {
        abort_unless($request->user()?->hasApplicationRole('admin'), 403);

        $validated = $request->validate([
            'leave_id' => ['required', 'integer', 'exists:leaves,id'],
            'status' => ['required', 'string', Rule::in(['pending', 'approved', 'rejected'])],
            'remarks' => ['nullable', 'string'],
        ]);

        $leaveAuthorizedInteractor->execute($validated, $request->user()?->id);

        return response()->json([
            'message' => 'Leave approval has been successfully updated.',
        ]);
    }

    public function destroy(string $leave, DeleteLeaveInteractor $deleteLeaveInteractor): JsonResponse
    {
        $user = request()->user();
        $leaveQuery = Leave::query();
        if ($user && ! $user->hasApplicationRole('admin')) {
            $leaveQuery->where('employee_id', $user->employee?->id ?? 0);
        }
        $leaveModel = $leaveQuery->findOrFail($leave);
        $deleteLeaveInteractor->execute((string) $leaveModel->id);

        return response()->json([
            'message' => 'Leave has been successfully deleted.',
        ]);
    }

    public function LeaveBalance(Request $request, LeaveBalanceInteractor $leaveBalanceInteractor): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'leave_type' => ['nullable', 'string', Rule::in(['Annual', 'Medical', 'casual'])],
            'exclude_leave_id' => ['nullable', 'integer', 'exists:leaves,id'],
        ]);

        $user = $request->user();
        if ($user && ! $user->hasApplicationRole('admin')) {
            abort_unless($user->employee?->id === (int) $validated['employee_id'], 403);
        }

        $result = $leaveBalanceInteractor->execute($validated);

        return response()->json($result);
    }
}
