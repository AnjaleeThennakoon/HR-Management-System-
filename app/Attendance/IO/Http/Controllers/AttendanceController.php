<?php

namespace App\Attendance\IO\Http\Controllers;

use App\Attendance\Entities\Models\Attendance;
use App\Attendance\UseCases\Data\AttendanceDTO;
use App\Attendance\UseCases\Data\MonthlyReportInputDTO;
use App\Attendance\UseCases\DeleteAttendanceInteractor;
use App\Attendance\UseCases\ListAttendanceInteractor;
use App\Attendance\UseCases\MonthlyAttendanceFinalizedInteractor;
use App\Attendance\UseCases\MonthlyReportInteractor;
use App\Attendance\UseCases\Request\AttendanceCsvRequest;
use App\Attendance\UseCases\Request\AttendanceRequest;
use App\Attendance\UseCases\Request\MonthlyReportRequest;
use App\Attendance\UseCases\StoreAttendanceInteractor;
use App\Attendance\UseCases\UpdateAttendanceInteractor;
use App\Attendance\UseCases\UploadAttendanceInteractor;
use App\Employee\Entities\Models\Employee;
use App\Http\Controllers\Controller;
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

        $dto = AttendanceDTO::fromRequest($attendanceRequest);
        $createdAttendance = $storeAttendanceInteractor->execute($dto);

        return response()->json([
            'message' => 'Attendance has been successfully created.',
            'data' => $createdAttendance->toArray(),
        ], 201);
    }

    public function update(string $attendance, AttendanceRequest $attendanceRequest, UpdateAttendanceInteractor $updateAttendanceInteractor): JsonResponse
    {
        $this->authorizeAdmin();

        $attendanceModel = Attendance::findOrFail($attendance);
        $dto = AttendanceDTO::fromRequest($attendanceRequest, (int) $attendanceModel->id);
        $updatedAttendance = $updateAttendanceInteractor->execute($dto, $attendanceModel);

        return response()->json([
            'message' => 'Attendance has been successfully updated.',
            'data' => $updatedAttendance->toArray(),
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

        $dto = MonthlyReportInputDTO::fromRequest($monthlyReportRequest);
        $data = $monthlyReportInteractor->execute($dto);

        return response()->json($data);
    }

    public function finalizedMonth(MonthlyReportRequest $monthlyReportRequest, MonthlyAttendanceFinalizedInteractor $finalizedMonthInteractor): JsonResponse
    {
        $this->authorizeAdmin();

        $dto = MonthlyReportInputDTO::fromRequest($monthlyReportRequest);
        $finalizedMonthInteractor->execute($dto);

        return response()->json([
            'message' => 'Month finalized successfully!',
        ]);
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->hasApplicationRole('admin'), 403);
    }
}
