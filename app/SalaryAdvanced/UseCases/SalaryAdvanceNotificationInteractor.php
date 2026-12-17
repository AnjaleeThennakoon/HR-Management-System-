<?php

namespace App\SalaryAdvanced\UseCases;

use App\Notifications\UseCases\SystemNotification;
use App\SalaryAdvanced\Entities\Models\SalaryAdvanced;
use App\User\Entities\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;

class SalaryAdvanceNotificationInteractor
{
    public function notifyAdminsOnRequest(SalaryAdvanced $advanceRequest): void
    {
        $admins = $this->findAdminUsers();

        if ($admins->isEmpty()) {
            return;
        }

        $employeeName = $this->formatEmployeeName($advanceRequest);
        $formattedAmount = number_format((float) $advanceRequest->amount, 2);

        Notification::send(
            $admins,
            new SystemNotification(
                type: 'salary_advance_requested',
                title: 'New Salary Advance Request',
                message: "{$employeeName} requested a salary advance of {$formattedAmount}.",
                url: '/salaryAdvanced',
                data: [
                    'salary_advance_id' => $advanceRequest->id,
                    'employee_id' => $advanceRequest->employee_id,
                    'month' => $advanceRequest->month,
                    'year' => $advanceRequest->year,
                    'amount' => $advanceRequest->amount,
                    'reason' => $advanceRequest->reason,
                    'status' => $advanceRequest->status,
                ],
            )
        );
    }

    public function notifyEmployeeOnDecision(SalaryAdvanced $advanceRequest): void
    {
        $recipientUser = $this->resolveEmployeeUser($advanceRequest);

        if (! $recipientUser) {
            return;
        }

        $isApproved = $advanceRequest->status === 'Approved';
        $formattedAmount = number_format((float) $advanceRequest->amount, 2);

        $title = $isApproved
            ? 'Salary Advance Approved'
            : 'Salary Advance Rejected';

        $message = $isApproved
            ? "Your salary advance request of {$formattedAmount} has been approved."
            : "Your salary advance request of {$formattedAmount} was rejected"
            . ($advanceRequest->rejectReason ? ": {$advanceRequest->rejectReason}" : '.');

        Notification::send(
            $recipientUser,
            new SystemNotification(
                type: $isApproved ? 'salary_advance_approved' : 'salary_advance_rejected',
                title: $title,
                message: $message,
                url: '/salaryAdvanced',
                data: [
                    'salary_advance_id' => $advanceRequest->id,
                    'employee_id' => $advanceRequest->employee_id,
                    'amount' => $advanceRequest->amount,
                    'status' => $advanceRequest->status,
                    'rejectReason' => $advanceRequest->rejectReason,
                    'approved_user' => $advanceRequest->approved_user,
                    'approved_at' => $advanceRequest->approved_at,
                ],
            )
        );
    }

    /**
     * @return Collection<int, User>
     */
    private function findAdminUsers(): Collection
    {
        return User::query()
            ->where(function ($query) {
                if (method_exists(User::class, 'role')) {
                    $query->orWhereHas('roles', fn ($roleQuery) => $roleQuery->where('name', 'admin'));
                }

                if (Schema::hasColumn('users', 'role')) {
                    $query->orWhere('role', 'admin');
                }
            })
            ->get();
    }

    private function resolveEmployeeUser(SalaryAdvanced $advanceRequest): ?User
    {
        $employee = $advanceRequest->employee;

        if ($employee?->user instanceof User) {
            return $employee->user;
        }

        if ($employee?->user_id) {
            return User::query()->find($employee->user_id);
        }

        return null;
    }

    private function formatEmployeeName(SalaryAdvanced $advanceRequest): string
    {
        $employee = $advanceRequest->employee;

        if ($employee) {
            $fullName = trim("{$employee->first_name} {$employee->last_name}");
            if ($fullName !== '') {
                return $fullName;
            }
        }

        return "Employee #{$advanceRequest->employee_id}";
    }
}
