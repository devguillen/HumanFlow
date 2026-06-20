<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'uuid'          => $this->uuid,
            'name'          => $this->name,
            'email'         => $this->email,
            'avatar_url'    => $this->avatar_url,
            'status'        => $this->status,
            'locale'        => $this->locale,
            'timezone'      => $this->timezone,
            'last_login_at' => $this->last_login_at?->format('d/m/Y H:i'),
            'preferences'   => $this->preferences,
            'company'       => $this->whenLoaded('company', fn() => [
                'id'       => $this->company->id,
                'name'     => $this->company->name,
                'logo_url' => $this->company->logo_url,
            ]),
            'roles'         => $this->whenLoaded('roles', fn() => $this->roles->pluck('name')),
            'permissions'   => $this->whenLoaded('permissions', fn() =>
                $this->getAllPermissions()->pluck('name')
            ),
            'employee'      => $this->whenLoaded('employee', fn() => $this->employee ? [
                'id'           => $this->employee->id,
                'uuid'         => $this->employee->uuid,
                'display_name' => $this->employee->display_name,
                'photo_url'    => $this->employee->photo_url,
                'department'   => $this->employee->department?->name,
                'position'     => $this->employee->position?->title,
            ] : null),
        ];
    }
}
