<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VacationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'uuid'         => $this->uuid,
            'status'       => $this->status,
            'start_date'   => $this->start_date?->format('d/m/Y'),
            'end_date'     => $this->end_date?->format('d/m/Y'),
            'working_days' => $this->working_days,
            'days_sold'    => $this->days_sold,
            'total_days'   => $this->total_days,
            'is_split'     => $this->is_split,
            'split_part'   => $this->split_part,
            'notes'        => $this->notes,
            'employee'     => $this->whenLoaded('employee', fn() => [
                'id'         => $this->employee->id,
                'uuid'       => $this->employee->uuid,
                'name'       => $this->employee->display_name,
                'department' => $this->employee->department?->name,
                'position'   => $this->employee->position?->title,
            ]),
            'entitlement'  => $this->whenLoaded('entitlement', fn() => [
                'acquisition_start'   => $this->entitlement->acquisition_start?->format('d/m/Y'),
                'acquisition_end'     => $this->entitlement->acquisition_end?->format('d/m/Y'),
                'concession_deadline' => $this->entitlement->concession_deadline?->format('d/m/Y'),
                'days_entitled'       => $this->entitlement->days_entitled,
                'days_balance'        => $this->entitlement->days_balance,
            ]),
            'workflow'     => $this->whenLoaded('approvalRequest', fn() => $this->approvalRequest ? [
                'id'           => $this->approvalRequest->id,
                'status'       => $this->approvalRequest->status,
                'current_step' => $this->approvalRequest->current_step,
                'steps'        => $this->approvalRequest->steps_data,
                'actions'      => $this->approvalRequest->actions->map(fn($a) => [
                    'step'     => $a->step,
                    'role'     => $a->role_required,
                    'action'   => $a->action,
                    'comments' => $a->comments,
                    'actor'    => $a->actor?->name,
                    'acted_at' => $a->acted_at?->format('d/m/Y H:i'),
                    'status'   => $a->status,
                ]),
            ] : null),
            'created_at'   => $this->created_at?->format('d/m/Y H:i'),
        ];
    }
}
