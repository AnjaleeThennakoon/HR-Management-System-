<?php

namespace App\Notifications\Use Cases;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class LeaveRequestedNotification extends Notification implements ShouldBroadcast
{
    use Queueable;

    public function __construct(
        public readonly int $leaveId,
        public readonly int $employeeId,
        public readonly string $reason,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->payload();
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->payload());
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'leave_id' => $this->leaveId,
            'employee_id' => $this->employeeId,
            'reason' => $this->reason,
        ];
    }
}
