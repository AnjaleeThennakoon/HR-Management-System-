<?php


namespace App\Leave\UseCases\Data;

readonly class LeaveAuthorizationDTO
{
    public function __construct(
        public int     $leaveId,
        public string  $status,
        public ?string $remarks = null,
        public ?int    $approvedByUserId = null,
    )
    {
    }

    public static function fromArray(array $validated, ?int $userId): self
    {
        return new self(
            leaveId: (int)$validated['leave_id'],
            status: (string)$validated['status'],
            remarks: isset($validated['remarks']) ? (string)$validated['remarks'] : null,
            approvedByUserId: $userId,
        );
    }
}
