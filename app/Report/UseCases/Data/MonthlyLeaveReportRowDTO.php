<?php


namespace App\Report\UseCases\Data;

readonly class MonthlyLeaveReportRowDTO
{
    /**
     * @param array<int, array{start_date: string, end_date: string, reason: ?string, status: string}> $leaves
     */
    public function __construct(
        public string    $employeeId,
        public string    $firstName,
        public string    $lastName,
        public int|float $noPayDays,
        public array     $leaves,
    )
    {
    }

    public function toArray(): array
    {
        return [
            'employee_id' => $this->employeeId,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'no_pay_days' => $this->noPayDays,
            'leaves' => $this->leaves,
        ];
    }
}
