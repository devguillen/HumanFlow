<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $canViewSalary = $user?->can('employees.view_salary');

        return [
            'id'                => $this->id,
            'uuid'              => $this->uuid,
            'registration'      => $this->registration,
            'full_name'         => $this->full_name,
            'social_name'       => $this->social_name,
            'display_name'      => $this->display_name,
            'photo_url'         => $this->photo_url,
            'status'            => $this->status,
            'gender'            => $this->gender,
            'marital_status'    => $this->marital_status,
            'birth_date'        => $this->birth_date?->format('d/m/Y'),
            'age'               => $this->age,
            'nationality'       => $this->nationality,

            // Contact
            'corporate_email'   => $this->corporate_email,
            'personal_email'    => $this->personal_email,
            'phone'             => $this->phone,
            'mobile'            => $this->mobile,

            // Address
            'address'           => $this->buildAddress(),

            // Employment
            'hire_date'         => $this->hire_date?->format('d/m/Y'),
            'termination_date'  => $this->termination_date?->format('d/m/Y'),
            'years_of_service'  => $this->years_of_service,
            'contract_type'     => $this->contract_type,
            'work_regime'       => $this->work_regime,
            'work_schedule'     => $this->work_schedule,

            // Sensitive (permission gated)
            'salary'            => $canViewSalary ? $this->salary : null,
            'cpf'               => $canViewSalary ? $this->cpf : null,
            'rg'                => $canViewSalary ? $this->rg : null,
            'pis_pasep'         => $canViewSalary ? $this->pis_pasep : null,

            // Relations
            'department'        => $this->whenLoaded('department', fn() => [
                'id'   => $this->department->id,
                'name' => $this->department->name,
            ]),
            'position'          => $this->whenLoaded('position', fn() => [
                'id'    => $this->position->id,
                'title' => $this->position->title,
                'level' => $this->position->level,
                'level_label' => $this->position->level_label,
            ]),
            'manager'           => $this->whenLoaded('manager', fn() => $this->manager ? [
                'id'          => $this->manager->id,
                'uuid'        => $this->manager->uuid,
                'full_name'   => $this->manager->display_name,
                'photo_url'   => $this->manager->photo_url,
            ] : null),
            'user'              => $this->whenLoaded('user', fn() => $this->user ? [
                'id'     => $this->user->id,
                'email'  => $this->user->email,
                'status' => $this->user->status,
            ] : null),
            'history_count'     => $this->whenCounted('history'),
            'documents_count'   => $this->whenCounted('documents'),
            'notes'             => $this->notes,
            'created_at'        => $this->created_at?->format('d/m/Y'),
        ];
    }

    private function buildAddress(): ?array
    {
        if (!$this->address_street) return null;

        return [
            'street'       => $this->address_street,
            'number'       => $this->address_number,
            'complement'   => $this->address_complement,
            'neighborhood' => $this->address_neighborhood,
            'city'         => $this->address_city,
            'state'        => $this->address_state,
            'zip'          => $this->address_zip,
        ];
    }
}
