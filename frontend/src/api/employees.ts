import http from './http'
import type { Employee, EmployeeFilters, PaginatedResponse, CreateEmployeeData } from '@/types'

export const employeeApi = {
  list(filters: EmployeeFilters = {}) {
    return http.get<PaginatedResponse<Employee>>('/employees', { params: filters })
  },

  get(uuid: string) {
    return http.get<{ employee: Employee }>(`/employees/${uuid}`)
  },

  create(data: CreateEmployeeData) {
    return http.post<{ message: string; employee: Employee }>('/employees', data)
  },

  update(uuid: string, data: Partial<CreateEmployeeData>) {
    return http.put<{ message: string; employee: Employee }>(`/employees/${uuid}`, data)
  },

  terminate(uuid: string, data: { termination_date: string; reason: string }) {
    return http.post<{ message: string; employee: Employee }>(`/employees/${uuid}/terminate`, data)
  },

  getHistory(uuid: string) {
    return http.get(`/employees/${uuid}/history`)
  },

  getOrgChart() {
    return http.get('/employees/org-chart')
  },

  getDashboard() {
    return http.get('/employees/dashboard')
  },
}
