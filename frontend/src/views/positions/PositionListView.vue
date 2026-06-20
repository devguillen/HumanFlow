<script setup lang="ts">
import { ref, onMounted } from 'vue'
import http from '@/api/http'
import type { Position } from '@/types'

const positions = ref<Position[]>([])
const loading = ref(true)
const search = ref('')

const levelColors: Record<string, string> = {
  junior: 'badge-gray',
  pleno: 'badge-blue',
  senior: 'badge-green',
  lead: 'badge-yellow',
  manager: 'badge-orange',
  director: 'badge-red',
  c_level: 'badge-red',
}

async function fetchPositions() {
  loading.value = true
  try {
    const { data } = await http.get('/positions', { params: { search: search.value } })
    positions.value = data.data ?? data
  } finally {
    loading.value = false
  }
}

function formatCurrency(value: number | null) {
  if (!value) return '—'
  return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value)
}

onMounted(fetchPositions)
</script>

<template>
  <div class="p-6 space-y-6">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">Cargos</h1>
    </div>

    <div class="card">
      <div class="card-body">
        <input v-model="search" @input="fetchPositions" placeholder="Buscar cargo..." class="form-input max-w-xs" />
      </div>
      <div class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>Cargo</th>
              <th>Nível</th>
              <th>Departamento</th>
              <th>Salário Base</th>
              <th>Faixa Salarial</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="6" class="text-center py-8 text-gray-400">Carregando...</td></tr>
            <tr v-else-if="!positions.length"><td colspan="6" class="text-center py-8 text-gray-400">Nenhum cargo encontrado.</td></tr>
            <tr v-for="pos in positions" :key="pos.id" v-else>
              <td>
                <p class="font-medium text-gray-900">{{ pos.title }}</p>
                <p v-if="pos.code" class="text-xs text-gray-400 font-mono">{{ pos.code }}</p>
              </td>
              <td><span :class="levelColors[pos.level] ?? 'badge-gray'">{{ pos.level_label }}</span></td>
              <td class="text-sm text-gray-600">{{ pos.department?.name ?? '—' }}</td>
              <td class="text-sm font-medium text-gray-900">{{ formatCurrency(pos.base_salary) }}</td>
              <td class="text-sm text-gray-500">
                {{ formatCurrency(pos.salary_min) }} — {{ formatCurrency(pos.salary_max) }}
              </td>
              <td>
                <span :class="pos.is_active ? 'badge-green' : 'badge-gray'">
                  {{ pos.is_active ? 'Ativo' : 'Inativo' }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
