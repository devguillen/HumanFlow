<template>
  <div class="space-y-5">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Funcionários</h1>
        <p class="text-sm text-gray-500">{{ store.meta.total }} funcionários encontrados</p>
      </div>
      <div class="flex items-center gap-3">
        <button @click="exportExcel" class="btn-secondary btn-sm">
          <ArrowDownTrayIcon class="w-4 h-4" />
          Exportar
        </button>
        <router-link
          v-if="auth.hasPermission('employees.create')"
          to="/employees/new"
          class="btn-primary btn-sm"
        >
          <PlusIcon class="w-4 h-4" />
          Novo Funcionário
        </router-link>
      </div>
    </div>

    <!-- Filters -->
    <div class="card p-4">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <!-- Search -->
        <div class="relative sm:col-span-2">
          <MagnifyingGlassIcon class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
          <input
            v-model="searchTerm"
            @input="debouncedSearch"
            type="text"
            placeholder="Buscar por nome, matrícula, CPF..."
            class="form-input pl-9"
          />
        </div>

        <!-- Department filter -->
        <select v-model="departmentFilter" @change="applyFilters" class="form-select">
          <option value="">Todos os departamentos</option>
          <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
        </select>

        <!-- Status filter -->
        <select v-model="statusFilter" @change="applyFilters" class="form-select">
          <option value="">Todos os status</option>
          <option value="active">Ativo</option>
          <option value="on_vacation">Em férias</option>
          <option value="on_leave">Afastado</option>
          <option value="terminated">Desligado</option>
        </select>
      </div>

      <!-- Active filters -->
      <div v-if="hasActiveFilters" class="flex items-center gap-2 mt-3 flex-wrap">
        <span class="text-xs text-gray-500">Filtros ativos:</span>
        <button
          v-if="searchTerm"
          @click="clearFilter('search')"
          class="badge badge-info gap-1 cursor-pointer hover:opacity-80"
        >
          Busca: "{{ searchTerm }}"
          <XMarkIcon class="w-3 h-3" />
        </button>
        <button
          @click="clearAllFilters"
          class="text-xs text-primary-600 hover:underline"
        >
          Limpar todos
        </button>
      </div>
    </div>

    <!-- Table -->
    <div class="card">
      <div class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>
                <button @click="toggleSort('full_name')" class="flex items-center gap-1">
                  Funcionário
                  <ChevronUpDownIcon class="w-3 h-3" />
                </button>
              </th>
              <th>Departamento</th>
              <th>Cargo</th>
              <th>
                <button @click="toggleSort('hire_date')" class="flex items-center gap-1">
                  Admissão
                  <ChevronUpDownIcon class="w-3 h-3" />
                </button>
              </th>
              <th>Regime</th>
              <th>Status</th>
              <th class="w-20">Ações</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="store.loading">
              <td colspan="7" class="text-center py-16">
                <div class="inline-block w-8 h-8 border-4 border-primary-200 border-t-primary-600 rounded-full animate-spin" />
              </td>
            </tr>
            <tr v-else-if="!store.employees.length">
              <td colspan="7">
                <EmptyState
                  title="Nenhum funcionário encontrado"
                  description="Tente ajustar os filtros ou cadastre um novo funcionário."
                  icon="UsersIcon"
                />
              </td>
            </tr>
            <tr v-for="employee in store.employees" :key="employee.id" v-else>
              <!-- Name + photo -->
              <td>
                <router-link
                  :to="`/employees/${employee.uuid}`"
                  class="flex items-center gap-3 hover:text-primary-600"
                >
                  <EmployeeAvatar :employee="employee" size="sm" />
                  <div>
                    <p class="font-medium text-gray-900 dark:text-gray-100">
                      {{ employee.display_name }}
                    </p>
                    <p class="text-xs text-gray-500">{{ employee.registration }}</p>
                  </div>
                </router-link>
              </td>
              <td>
                <span class="text-gray-700 dark:text-gray-300">
                  {{ employee.department?.name ?? '—' }}
                </span>
              </td>
              <td>
                <div v-if="employee.position">
                  <p class="text-gray-700 dark:text-gray-300">{{ employee.position.title }}</p>
                  <LevelBadge :level="employee.position.level" />
                </div>
                <span v-else class="text-gray-400">—</span>
              </td>
              <td class="text-gray-600 dark:text-gray-400">{{ employee.hire_date }}</td>
              <td>
                <RegimeBadge :regime="employee.work_regime" />
              </td>
              <td>
                <StatusBadge :status="employee.status" />
              </td>
              <td>
                <div class="flex items-center gap-1">
                  <router-link
                    :to="`/employees/${employee.uuid}`"
                    class="p-1.5 rounded text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800"
                    title="Ver detalhes"
                  >
                    <EyeIcon class="w-4 h-4" />
                  </router-link>
                  <router-link
                    v-if="auth.hasPermission('employees.update')"
                    :to="`/employees/${employee.uuid}/edit`"
                    class="p-1.5 rounded text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800"
                    title="Editar"
                  >
                    <PencilIcon class="w-4 h-4" />
                  </router-link>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <Pagination
        v-if="store.meta.last_page > 1"
        :meta="store.meta"
        @page-change="goToPage"
        class="border-t border-gray-100 dark:border-gray-800 px-6 py-4"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useDebounceFn } from '@vueuse/core'
import {
  MagnifyingGlassIcon, PlusIcon, ArrowDownTrayIcon, EyeIcon, PencilIcon,
  ChevronUpDownIcon, XMarkIcon,
} from '@heroicons/vue/24/outline'
import { useEmployeeStore } from '@/stores/employees'
import { useAuthStore } from '@/stores/auth'
import http from '@/api/http'
import EmployeeAvatar from '@/components/employees/EmployeeAvatar.vue'
import StatusBadge from '@/components/employees/StatusBadge.vue'
import LevelBadge from '@/components/employees/LevelBadge.vue'
import RegimeBadge from '@/components/employees/RegimeBadge.vue'
import Pagination from '@/components/ui/Pagination.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import type { Department } from '@/types'

const store  = useEmployeeStore()
const auth   = useAuthStore()
const route  = useRoute()
const router = useRouter()

const searchTerm       = ref((route.query.search as string) ?? '')
const departmentFilter = ref<number | ''>('')
const statusFilter     = ref('')
const departments      = ref<Department[]>([])

const hasActiveFilters = computed(() =>
  !!searchTerm.value || !!departmentFilter.value || !!statusFilter.value
)

const debouncedSearch = useDebounceFn(() => {
  store.setFilter('search', searchTerm.value || undefined)
  store.fetchAll()
}, 400)

function applyFilters() {
  store.setFilter('department_id', departmentFilter.value || undefined)
  store.setFilter('status', statusFilter.value || undefined)
  store.fetchAll()
}

function toggleSort(column: string) {
  const current = store.filters.sort_by
  store.setFilter('sort_by', column)
  store.setFilter('sort_dir', current === column && store.filters.sort_dir === 'asc' ? 'desc' : 'asc')
  store.fetchAll()
}

function goToPage(page: number) {
  store.setFilter('page', page)
  store.fetchAll()
}

function clearFilter(type: string) {
  if (type === 'search') searchTerm.value = ''
  store.setFilter(type as 'search', undefined)
  store.fetchAll()
}

function clearAllFilters() {
  searchTerm.value       = ''
  departmentFilter.value = ''
  statusFilter.value     = ''
  store.resetFilters()
  store.fetchAll()
}

async function exportExcel() {
  const { data } = await http.get('/employees/export', {
    params: store.filters,
    responseType: 'blob',
  })
  const url  = window.URL.createObjectURL(new Blob([data]))
  const link = document.createElement('a')
  link.href  = url
  link.setAttribute('download', 'funcionarios.xlsx')
  link.click()
}

async function fetchDepartments() {
  const { data } = await http.get('/departments?per_page=100&active_only=1')
  departments.value = data.data
}

onMounted(() => {
  store.fetchAll()
  fetchDepartments()
})
</script>
