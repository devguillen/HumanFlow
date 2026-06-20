<?php

namespace App\Events\Employee;

use App\Models\Employee;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EmployeeTerminated
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Employee $employee) {}
}
