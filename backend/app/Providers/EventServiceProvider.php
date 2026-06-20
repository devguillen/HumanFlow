<?php

namespace App\Providers;

use App\Events\Employee\EmployeeCreated;
use App\Events\Employee\EmployeeTerminated;
use App\Events\Vacation\VacationApproved;
use App\Events\Vacation\VacationRejected;
use App\Events\Vacation\VacationRequested;
use App\Listeners\Vacation\SendVacationApprovedNotification;
use App\Listeners\Vacation\SendVacationRejectedNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        VacationRequested::class => [],
        VacationApproved::class  => [SendVacationApprovedNotification::class],
        VacationRejected::class  => [SendVacationRejectedNotification::class],
        EmployeeCreated::class   => [],
        EmployeeTerminated::class => [],
    ];

    public function boot(): void {}
}
