export interface User {
  id: number
  uuid: string
  name: string
  email: string
  avatar_url: string | null
  status: 'active' | 'inactive' | 'suspended' | 'pending'
  locale: string
  timezone: string
  last_login_at: string | null
  preferences: Record<string, unknown> | null
  company: { id: number; name: string; logo_url: string | null } | null
  roles: string[]
  permissions: string[]
  employee: EmployeeSummary | null
}

export interface EmployeeSummary {
  id: number
  uuid: string
  display_name: string
  photo_url: string | null
  department: string | null
  position: string | null
}

export interface Employee {
  id: number
  uuid: string
  registration: string | null
  full_name: string
  social_name: string | null
  display_name: string
  photo_url: string | null
  status: 'active' | 'inactive' | 'on_vacation' | 'on_leave' | 'terminated'
  gender: string
  marital_status: string | null
  birth_date: string | null
  age: number | null
  nationality: string
  corporate_email: string | null
  personal_email: string | null
  phone: string | null
  mobile: string | null
  address: EmployeeAddress | null
  hire_date: string
  termination_date: string | null
  years_of_service: number
  contract_type: 'clt' | 'pj' | 'intern' | 'temporary' | 'trainee'
  work_regime: 'on_site' | 'remote' | 'hybrid'
  salary: number | null
  department: { id: number; name: string } | null
  position: { id: number; title: string; level: string; level_label: string } | null
  manager: { id: number; uuid: string; full_name: string; photo_url: string | null } | null
  notes: string | null
  created_at: string
}

export interface EmployeeAddress {
  street: string
  number: string
  complement: string | null
  neighborhood: string | null
  city: string
  state: string
  zip: string
}

export interface EmployeeFilters {
  search?: string
  department_id?: number
  position_id?: number
  manager_id?: number
  status?: string
  contract_type?: string
  work_regime?: string
  hire_date_from?: string
  hire_date_to?: string
  sort_by?: string
  sort_dir?: 'asc' | 'desc'
  per_page?: number
  page?: number
}

export interface CreateEmployeeData {
  full_name: string
  hire_date: string
  registration?: string
  cpf?: string
  rg?: string
  birth_date?: string
  gender?: string
  personal_email?: string
  corporate_email?: string
  phone?: string
  mobile?: string
  department_id?: number
  position_id?: number
  manager_id?: number
  contract_type?: string
  work_regime?: string
  salary?: number
  [key: string]: unknown
}

export interface PaginatedResponse<T> {
  data: T[]
  meta: {
    current_page: number
    from: number
    last_page: number
    per_page: number
    to: number
    total: number
  }
}

export interface Vacation {
  id: number
  uuid: string
  status: string
  start_date: string
  end_date: string
  working_days: number
  days_sold: number
  total_days: number
  notes: string | null
  employee: EmployeeSummary & { department: string | null; position: string | null }
  entitlement: {
    acquisition_start: string
    acquisition_end: string
    concession_deadline: string
    days_entitled: number
    days_balance: number
  } | null
  workflow: VacationWorkflow | null
  created_at: string
}

export interface VacationWorkflow {
  id: number
  status: string
  current_step: number
  steps: Array<{ role: string; label: string; order: number }>
  actions: Array<{
    step: number
    role: string
    action: string | null
    comments: string | null
    actor: string | null
    acted_at: string | null
    status: string
  }>
}

export interface Department {
  id: number
  uuid: string
  name: string
  code: string | null
  description: string | null
  cost_center: string | null
  is_active: boolean
  parent: { id: number; name: string } | null
  manager: { id: number; name: string } | null
  employees_count: number
}

export interface Position {
  id: number
  uuid: string
  title: string
  code: string | null
  level: string
  level_label: string
  base_salary: number
  salary_min: number | null
  salary_max: number | null
  is_active: boolean
  department: { id: number; name: string } | null
}

export interface DashboardKpis {
  total_employees: number
  hired_this_month: number
  terminated_this_month: number
  turnover_rate: number
  pending_vacations: number
  pending_evaluations: number
  expiring_documents: number
}

export interface AuditLog {
  id: number
  user: string | null
  email: string | null
  action: string
  entity_type: string
  entity_id: string | null
  entity_label: string | null
  ip_address: string | null
  occurred_at: string
  old_values: Record<string, unknown> | null
  new_values: Record<string, unknown> | null
}
