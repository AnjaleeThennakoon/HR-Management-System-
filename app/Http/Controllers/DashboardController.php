<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Leave;
use App\Models\Payroll;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403, 'Unauthorized access');

        $isAdmin = $user->hasApplicationRole('admin');
        abort_unless($isAdmin || $user->hasApplicationRole('employee'), 403, 'Unauthorized access');

        $employee = $isAdmin ? null : $user->employee;
        $employeeId = $employee?->id ?? 0;

        $attendanceQuery = Attendance::query()->whereDate('date', today());
        $leaveQuery = Leave::query();
        $payrollQuery = Payroll::query();

        if (! $isAdmin) {
            $attendanceQuery->where('employee_id', $employeeId);
            $leaveQuery->where('employee_id', $employeeId);
            $payrollQuery->where('employee_id', $employeeId);
        }

        $pendingLeaveQuery = (clone $leaveQuery)->where('status', 'pending');

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'roles' => $user->getRoleNames()->values(),
            ],
            'stats' => [
                'employees' => $isAdmin ? Employee::query()->count() : 0,
                'presentToday' => (clone $attendanceQuery)->whereNotNull('in_time')->count(),
                'pendingLeaves' => $pendingLeaveQuery->count(),
                'holidays' => Holiday::query()->count(),
                'payrolls' => $payrollQuery->count(),
            ],
            'recentLeaves' => $leaveQuery->with('employee')->latest()->limit(5)->get(),
            'upcomingHolidays' => Holiday::query()
                ->whereDate('date', '>=', today())
                ->orderBy('date')
                ->limit(5)
                ->get(),
        ]);
    }
}
