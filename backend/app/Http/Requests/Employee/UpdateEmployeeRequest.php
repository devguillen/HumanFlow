<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'full_name'        => 'sometimes|string|max:200',
            'social_name'      => 'nullable|string|max:200',
            'cpf'              => ['nullable', 'string', 'size:14', new \App\Rules\ValidCpf()],
            'rg'               => 'nullable|string|max:20',
            'birth_date'       => 'nullable|date|before:today',
            'gender'           => 'nullable|in:male,female,non_binary,not_informed',
            'marital_status'   => 'nullable|in:single,married,divorced,widowed,stable_union',
            'personal_email'   => 'nullable|email|max:150',
            'corporate_email'  => 'nullable|email|max:150',
            'phone'            => 'nullable|string|max:20',
            'mobile'           => 'nullable|string|max:20',
            'address_street'   => 'nullable|string|max:200',
            'address_number'   => 'nullable|string|max:20',
            'address_city'     => 'nullable|string|max:100',
            'address_state'    => 'nullable|string|size:2',
            'address_zip'      => 'nullable|string|max:10',
            'department_id'    => 'nullable|integer|exists:departments,id',
            'position_id'      => 'nullable|integer|exists:positions,id',
            'manager_id'       => 'nullable|integer|exists:employees,id',
            'contract_type'    => 'nullable|in:clt,pj,intern,temporary,trainee',
            'work_regime'      => 'nullable|in:on_site,remote,hybrid',
            'salary'           => 'nullable|numeric|min:0',
            'status'           => 'nullable|in:active,inactive,on_vacation,on_leave',
            'notes'            => 'nullable|string|max:1000',
        ];
    }
}
