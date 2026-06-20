<script setup lang="ts">
import { ref, onMounted } from 'vue'
import http from '@/api/http'
import type { AuditLog } from '@/types'

const logs = ref<AuditLog[]>([])
const loading = ref(true)
const filters = ref({ user: '', entity_type: '', date_from: '', date_to: '', page: 1 })
const meta = ref({ total: 0, last_page: 1, current_page: 1 })

async function fetchLogs() {
  loading.value = true
  try {
    const { data } = await http.get('/audit', { params: filters.value })
    logs.value = data.data
    meta.value = data.meta
  } finally {
    loading.value = false
  }
}

function formatDate(date: string) {
  return new Date(date).toLocaleString('pt-BR')
}

function actionBadge(action: string) {
  const map: Record<string, string> = {
    created: 'badge-green',
    updated: 'badge-blue',
    deleted: 'badge-red',
    login: 'badge-yellow',
    logout: 'badge-gray',
  }
  return map[action] ?? 'badge-gray'
}

onMounted(fetchLogs)
</script>

<template>
  <div class="p-6 space-y-6">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">Log de Auditoria</h1>
    </div>

    <div class="card">
      <div class="card-body">
        <div class="grid grid-cols-4 gap-4">
          <input v-model="filters.user" @input="fetchLogs" placeholder="Usuário" class="form-input" />
          <input v-model="filters.entity_type" @input="fetchLogs" placeholder="Entidade" class="form-input" />
          <input v-model="filters.date_from" @input="fetchLogs" type="date" class="form-input" />
          <input v-model="filters.date_to" @input="fetchLogs" type="date" class="form-input" />
        </div>
      </div>
    </div>

    <div class="card">
      <div class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>Data/Hora</th>
              <th>Usuário</th>
              <th>Ação</th>
              <th>Entidade</th>
              <th>IP</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="5" class="text-center py-8 text-gray-400">Carregando...</td></tr>
            <tr v-else-if="!logs.length"><td colspan="5" class="text-center py-8 text-gray-400">Nenhum registro encontrado.</td></tr>
            <tr v-for="log in logs" :key="log.id" v-else>
              <td class="text-sm text-gray-600 whitespace-nowrap">{{ formatDate(log.occurred_at) }}</td>
              <td>
                <p class="font-medium text-gray-900">{{ log.user ?? '—' }}</p>
                <p class="text-xs text-gray-400">{{ log.email }}</p>
              </td>
              <td><span :class="actionBadge(log.action)">{{ log.action }}</span></td>
              <td>
                <p class="text-sm font-medium text-gray-900">{{ log.entity_type }}</p>
                <p class="text-xs text-gray-400">{{ log.entity_label }}</p>
              </td>
              <td class="text-sm text-gray-500 font-mono">{{ log.ip_address ?? '—' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between text-sm text-gray-500" v-if="meta.total > 0">
        <span>{{ meta.total }} registros</span>
        <div class="flex gap-2">
          <button @click="filters.page--; fetchLogs()" :disabled="filters.page <= 1" class="btn btn-ghost text-xs">← Anterior</button>
          <span>Página {{ meta.current_page }} de {{ meta.last_page }}</span>
          <button @click="filters.page++; fetchLogs()" :disabled="filters.page >= meta.last_page" class="btn btn-ghost text-xs">Próxima →</button>
        </div>
      </div>
    </div>
  </div>
</template>
