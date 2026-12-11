<?php

namespace App\Leave\UseCases\Request\Validators;

use App\Leave\Entities\Models\Leave;
use App\Leave\Entities\Models\LeaveSupport;
use App\Leave\UseCases\Request\LeaveRequest;
use Carbon\Carbon;
use Illuminate\Validation\Validator;

class LeaveValidator
{
    public function __construct(
        protected LeaveRequest $request
    ) {}

    public function __invoke(Validator $validator): void
    {
        if ($validator->errors()->hasAny([
            'employee_id',
            'leave_type',
            'start_date',
            'end_date',
        ])) {
            return;
        }

        $this->validateOverlap($validator);
        $this->validateBalance($validator);
    }

    protected function resolveLeaveId(): ?int
    {
        $routeParam = $this->request->route('leave')
            ?? $this->request->route('leaf')
            ?? $this->request->route('id');

        if (is_object($routeParam)) {
            return $routeParam->id;
        }

        return $routeParam !== null ? (int) $routeParam : null;
    }

    protected function validateOverlap(Validator $validator): void
    {
        $employeeId = (int) $this->request->input('employee_id');
        $startDate = Carbon::parse($this->request->input('start_date'));
        $endDate = Carbon::parse($this->request->input('end_date') ?: $this->request->input('start_date'));
        $leaveId = $this->resolveLeaveId();

        $overlapQuery = Leave::query()
            ->where('employee_id', $employeeId)
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString());

        if ($leaveId !== null) {
            $overlapQuery->where('id', '!=', $leaveId);
        }

        if ($overlapQuery->exists()) {
            $validator->errors()->add(
                'leave_type',
                'The employee already has a leave request that overlaps these dates.'
            );
        }
    }

    protected function validateBalance(Validator $validator): void
    {
        $employeeId = (int) $this->request->input('employee_id');
        $leaveType = $this->request->input('leave_type');
        $startDate = Carbon::parse($this->request->input('start_date'));
        $endDate = Carbon::parse($this->request->input('end_date') ?: $this->request->input('start_date'));
        $leaveId = $this->resolveLeaveId();

        $requestedDays = $startDate->diffInDays($endDate) + 1;
        $remainingDays = LeaveSupport::getRemainingDays(
            $employeeId,
            $leaveType,
            excludeLeaveId: $leaveId
        );

        if ($requestedDays > $remainingDays) {
            $validator->errors()->add(
                'leave_type',
                "Insufficient leave balance. You have {$remainingDays} day(s) remaining, but requested {$requestedDays} day(s)."
            );
        }
    }
}
