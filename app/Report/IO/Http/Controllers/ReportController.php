<?php

namespace App\Report\IO\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Report\UseCases\LeveMonthlyReportInteractor;
use App\Report\UseCases\Request\DateReportRequest;
use App\Report\UseCases\Request\LateHoursReportRequest;
use App\Report\UseCases\Request\ReportRequest;
use App\Report\UseCases\ShowDailyReportInteractor;
use App\Report\UseCases\ShowLateHoursReportInteractor;
use App\Report\UseCases\ShowMonthlyReportInteractor;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    public function show(ReportRequest $reportRequest, ShowDailyReportInteractor $showDailyReportInteractor): JsonResponse
    {
        $date = $reportRequest->query('date') ?: $reportRequest->route('date');
        $reportDate = $date ?: now()->toDateString();

        $attendances = $showDailyReportInteractor->execute($reportDate);

        return response()->json([
            'reportDate' => $reportDate,
            'attendances' => $attendances,
        ]);
    }

    public function monthlyReport(DateReportRequest $dateReportRequest, ShowMonthlyReportInteractor $showMonthlyReportInteractor): JsonResponse
    {
        $selectedMonth = $dateReportRequest->query('month') ?: $dateReportRequest->route('month');
        $selectedMonth = $selectedMonth ?: now()->format('Y-m');

        $monthlyReport = $showMonthlyReportInteractor->execute($selectedMonth);

        return response()->json([
            'report' => $monthlyReport['employees'],
            'totals' => $monthlyReport['totals'],
            'month' => $selectedMonth,
        ]);
    }

    public function leaveMonthlyReport(DateReportRequest $dateReportRequest, LeveMonthlyReportInteractor $leaveMonthlyReportInteractor): JsonResponse
    {
        $selectedMonth = $dateReportRequest->query('month') ?: $dateReportRequest->route('month');
        $selectedMonth = $selectedMonth ?: now()->format('Y-m');

        $leaveReport = $leaveMonthlyReportInteractor->execute($selectedMonth);

        return response()->json([
            'report' => $leaveReport,
            'month' => $selectedMonth,
        ]);
    }

    public function lateHoursReport(LateHoursReportRequest $request, ShowLateHoursReportInteractor $interactor): JsonResponse
    {
        $data = $request->validated();

        $start = $data['start'] ?? now()->subDays(30)->toDateString();
        $end = $data['end'] ?? now()->toDateString();

        $result = $interactor->execute(['start' => $start, 'end' => $end]);

        return response()->json([
            'report' => $result['lateHours'],
            'dateRange' => $result['dateRange'],
        ]);
    }
}
