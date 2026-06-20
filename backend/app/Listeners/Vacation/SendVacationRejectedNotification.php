<?php

namespace App\Listeners\Vacation;

use App\Events\Vacation\VacationRejected;
use App\Notifications\VacationStatusNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendVacationRejectedNotification implements ShouldQueue
{
    public function handle(VacationRejected $event): void
    {
        $vacation = $event->vacation->load('employee.user');
        $user     = $vacation->employee?->user;

        if ($user) {
            $user->notify(new VacationStatusNotification($vacation, 'rejected', $event->reason));
        }
    }
}
