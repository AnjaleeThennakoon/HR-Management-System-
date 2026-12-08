<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\UseCases\Attendance\DeleteAttendanceInteractor;
use App\UseCases\Attendance\ListAttendanceInteractor;
use App\UseCases\Attendance\MonthlyAttendanceFinalizedInteractor;
use App\UseCases\Attendance\MonthlyReportInteractor;
use App\UseCases\Attendance\Request\AttendanceCsvRequest;
use App\UseCases\Attendance\Request\AttendanceRequest;
use App\UseCases\Attendance\Request\MonthlyReportRequest;
use App\UseCases\Attendance\StoreAttendanceInteractor;
use App\UseCases\Attendance\UpdateAttendanceInteractor;
use App\UseCases\Attendance\UploadAttendanceInteractor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(ListAttendanceInteractor $listAttendanceInteractor): JsonResponse
    {
        $importId = request()->integer('import') ?: 0;
        $user = auth()->user();

        $userEmployeeId = ($user && $user->hasApplicationRole('admin'))
            ? null
            : ($user?->employee?->id ?? 0);

        $attendances = $listAttendanceInteractor->execute(
            search: request('search'),
            perPage: request('per_page'),
            importId: $importId,
            userEmployeeId: $userEmployeeId,
            date: request('date')
        );

        $attendanceImport = $listAttendanceInteractor->getImportStatus($importId, $userEmployeeId);

        return response()->json([
            'attendances' => $attendances,
            'employees' => ($user && $user->hasApplicationRole('admin'))
                ? Employee::select('id', 'employee_id', 'first_name', 'last_name')->get()
                : Employee::query()->whereKey($userEmployeeId)->select('id', 'employee_id', 'first_name', 'last_name')->get(),
            'attendanceImport' => $attendanceImport,
        ]);
    }

    public function importStatus(Request $request, $id, ListAttendanceInteractor $interactor): JsonResponse
    {
        $user = auth()->user();
        $userEmployeeId = ($user && $user->hasApplicationRole('admin'))
            ? null
            : ($user?->employee?->id ?? 0);

        $status = $interactor->getImportStatus((int) $id, $userEmployeeId);

        return response()->json($status);
    }

    public function store(AttendanceRequest $attendanceRequest, StoreAttendanceInteractor $storeAttendanceInteractor): JsonResponse
    {
        $this->authorizeAdmin();

        $attendance = $storeAttendanceInteractor->execute($attendanceRequest->validated());

        return response()->json([
            'message' => 'Attendance has been successfully created.',
            'data' => $attendance,
        ], 201);
    }

    public function update(string $attendance, AttendanceRequest $attendanceRequest, UpdateAttendanceInteractor $updateAttendanceInteractor): JsonResponse
    {
        $this->authorizeAdmin();

        $attendanceModel = Attendance::findOrFail($attendance);
        $updatedAttendance = $updateAttendanceInteractor->execute($attendanceRequest, $attendanceModel);

        return response()->json([
            'message' => 'Attendance has been successfully updated.',
            'data' => $updatedAttendance,
        ]);
    }

    public function destroy(DeleteAttendanceInteractor $deleteAttendanceInteractor, string $attendance): JsonResponse
    {
        $this->authorizeAdmin();

        $deleteAttendanceInteractor->execute($attendance);

        return response()->json([
            'message' => 'Attendance has been successfully deleted.',
        ]);
    }

    public function upload(AttendanceCsvRequest $attendanceCsvRequest, UploadAttendanceInteractor $uploadAttendanceInteractor): JsonResponse
    {
        $this->authorizeAdmin();

        $attendanceImport = $uploadAttendanceInteractor->upload(
            $attendanceCsvRequest->file('csv_file'),
            auth()->user()?->employee?->id
        );

        return response()->json([
            'message' => 'CSV is being processed in the background.',
            'attendance_import_id' => $attendanceImport->id,
        ], 202);
    }

    public function monthlyReport(MonthlyReportRequest $monthlyReportRequest, MonthlyReportInteractor $monthlyReportInteractor): JsonResponse
    {
        $this->authorizeAdmin();

        $data = $monthlyReportInteractor->execute($monthlyReportRequest);

        return response()->json($data);
    }

    public function finalizedMonth(MonthlyReportRequest $monthlyReportRequest, MonthlyAttendanceFinalizedInteractor $finalizedMonthInteractor): JsonResponse
    {
        $this->authorizeAdmin();

        $finalizedMonthInteractor->execute($monthlyReportRequest);

        return response()->json([
            'message' => 'Month finalized successfully!',
        ]);
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->hasApplicationRole('admin'), 403);
    }
}
