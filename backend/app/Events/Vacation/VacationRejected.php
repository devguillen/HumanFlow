<?php

namespace App\Events\Vacation;

use App\Models\Vacation;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class VacationRejected
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Vacation $vacation,
        public readonly string $reason,
    ) {}
}
