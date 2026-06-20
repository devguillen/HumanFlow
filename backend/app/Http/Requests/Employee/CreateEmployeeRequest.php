<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

class CreateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'full_name'        => 'required|string|max:200',
            'hire_date'        => 'required|date',
            'registration'     => 'nullable|string|max:30',
            'social_name'      => 'nullable|string|max:200',
            'cpf'              => ['nullable', 'string', 'size:14', new \App\Rules\ValidCpf()],
            'rg'               => 'nullable|string|max:20',
            'rg_issuer'        => 'nullable|string|max:10',
            'rg_state'         => 'nullable|string|size:2',
            'birth_date'       => 'nullable|date|before:today',
            'gender'           => 'nullable|in:male,female,non_binary,not_informed',
            'marital_status'   => 'nullable|in:single,married,divorced,widowed,stable_union',
            'nationality'      => 'nullable|string|max:50',
            'pis_pasep'        => 'nullable|string|max:14',
            'ctps_number'      => 'nullable|string|max:15',
            'ctps_series'      => 'nullable|string|max:10',
            'ctps_state'       => 'nullable|string|size:2',
            'personal_email'   => 'nullable|email|max:150',
            'corporate_email'  => 'nullable|email|max:150',
            'phone'            => 'nullable|string|max:20',
            'mobile'           => 'nullable|string|max:20',
            'address_street'   => 'nullable|string|max:200',
            'address_number'   => 'nullable|string|max:20',
            'address_complement' => 'nullable|string|max:100',
            'address_neighborhood' => 'nullable|string|max:100',
            'address_city'     => 'nullable|string|max:100',
            'address_state'    => 'nullable|string|size:2',
            'address_zip'      => 'nullable|string|max:10',
            'department_id'    => 'nullable|integer|exists:departments,id',
            'position_id'      => 'nullable|integer|exists:positions,id',
            'manager_id'       => 'nullable|integer|exists:employees,id',
            'contract_type'    => 'nullable|in:clt,pj,intern,temporary,trainee',
            'work_regime'      => 'nullable|in:on_site,remote,hybrid',
            'work_schedule'    => 'nullable|string|max:50',
            'salary'           => 'nullable|numeric|min:0',
            'salary_type'      => 'nullable|in:monthly,hourly,daily',
            'bank_name'        => 'nullable|string|max:50',
            'bank_agency'      => 'nullable|string|max:10',
            'bank_account'     => 'nullable|string|max:20',
            'bank_account_type'=> 'nullable|in:checking,savings',
            'notes'            => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'full_name.required' => 'O nome completo é obrigatório.',
            'hire_date.required' => 'A data de admissão é obrigatória.',
            'cpf.size'           => 'CPF deve ter 14 caracteres (ex: 000.000.000-00).',
        ];
    }
}
