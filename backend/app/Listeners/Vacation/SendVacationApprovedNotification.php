<?php

namespace App\Listeners\Vacation;

use App\Events\Vacation\VacationApproved;
use App\Notifications\VacationStatusNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendVacationApprovedNotification implements ShouldQueue
{
    public function handle(VacationApproved $event): void
    {
        $vacation = $event->vacation->load('employee.user');
        $user     = $vacation->employee?->user;

        if ($user) {
            $user->notify(new VacationStatusNotification(
                $vacation,
                $event->approvedBy === 'hr' ? 'approved_hr' : 'approved_manager'
            ));
        }
    }
}
