import { defineStore } from 'pinia'
import { ref } from 'vue'
import { employeeApi } from '@/api/employees'
import type { Employee, EmployeeFilters, PaginatedResponse } from '@/types'

export const useEmployeeStore = defineStore('employees', () => {
  const employees = ref<Employee[]>([])
  const current   = ref<Employee | null>(null)
  const loading   = ref(false)
  const meta      = ref({ current_page: 1, last_page: 1, per_page: 15, total: 0, from: 0, to: 0 })
  const filters   = ref<EmployeeFilters>({ sort_by: 'full_name', sort_dir: 'asc', per_page: 15 })

  async function fetchAll(overrides: EmployeeFilters = {}) {
    loading.value = true
    try {
      const params = { ...filters.value, ...overrides }
      const { data } = await employeeApi.list(params)
      employees.value = data.data
      meta.value      = data.meta
    } finally {
      loading.value = false
    }
  }

  async function fetchOne(uuid: string) {
    loading.value = true
    try {
      const { data } = await employeeApi.get(uuid)
      current.value = data.employee
      return data.employee
    } finally {
      loading.value = false
    }
  }

  async function create(data: Parameters<typeof employeeApi.create>[0]) {
    const response = await employeeApi.create(data)
    return response.data.employee
  }

  async function update(uuid: string, data: object) {
    const response = await employeeApi.update(uuid, data)
    if (current.value?.uuid === uuid) {
      current.value = response.data.employee
    }
    return response.data.employee
  }

  function setFilter(key: keyof EmployeeFilters, value: unknown) {
    filters.value = { ...filters.value, [key]: value, page: 1 }
  }

  function resetFilters() {
    filters.value = { sort_by: 'full_name', sort_dir: 'asc', per_page: 15 }
  }

  return {
    employees, current, loading, meta, filters,
    fetchAll, fetchOne, create, update, setFilter, resetFilters,
  }
})
