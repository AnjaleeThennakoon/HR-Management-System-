<?php

namespace App\Dashboard\IO\Http\Controllers;

use App\Attendance\Entities\Models\Attendance;
use App\Employee\Entities\Models\Employee;
use App\Holiday\Entities\Models\Holiday;
use App\Http\Controllers\Controller;
use App\Leave\Entities\Models\Leave;
use App\Payroll\Entities\Models\Payroll;
use App\User\Entities\Models\User;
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
