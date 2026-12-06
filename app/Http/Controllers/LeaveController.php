<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Leave;
use App\Models\SystemConfiguration;
use App\UseCases\Leave\DeleteLeaveInteractor;
use App\UseCases\Leave\LeaveAuthorizedInteractor;
use App\UseCases\Leave\LeaveBalanceInteractor;
use App\UseCases\Leave\ListLeaveInteractor;
use App\UseCases\Leave\Request\LeaveRequest;
use App\UseCases\Leave\StoreLeaveInteractor;
use App\UseCases\Leave\UpdateLeaveInteractor;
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

        $leaves->each(fn (Leave $leave) => $leave->user?->append('name'));

        return response()->json([
            'leaves' => $leaves,
            'employees' => Employee::select('id', 'employee_id', 'first_name', 'last_name')->get(),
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
        $leaveModel = Leave::findOrFail($leave);

        $updatedLeave = $updateLeaveInteractor->execute($leaveRequest, $leaveModel);

        return response()->json([
            'message' => 'Leave has been successfully updated.',
            'data' => $updatedLeave,
        ]);
    }

    public function LeaveAuthorizer(Request $request, LeaveAuthorizedInteractor $leaveAuthorizedInteractor): JsonResponse
    {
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
        $deleteLeaveInteractor->execute($leave);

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

        $result = $leaveBalanceInteractor->execute($validated);

        return response()->json($result);
    }
}
