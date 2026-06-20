<script setup lang="ts">
import { ref, onMounted } from 'vue'
import http from '@/api/http'
import { useToast } from 'vue-toastification'
import type { Vacation } from '@/types'

const toast = useToast()
const vacations = ref<Vacation[]>([])
const loading = ref(true)
const filters = ref({ status: '', page: 1 })
const meta = ref({ total: 0, last_page: 1, current_page: 1 })
const showModal = ref(false)
const saving = ref(false)
const form = ref({ start_date: '', end_date: '', days_sold: 0, notes: '' })

const statusColors: Record<string, string> = {
  pending: 'badge-yellow',
  approved_manager: 'badge-blue',
  approved: 'badge-green',
  rejected: 'badge-red',
  cancelled: 'badge-gray',
}

const statusLabels: Record<string, string> = {
  pending: 'Aguardando',
  approved_manager: 'Aprovado Gestor',
  approved: 'Aprovado',
  rejected: 'Reprovado',
  cancelled: 'Cancelado',
}

async function fetchVacations() {
  loading.value = true
  try {
    const { data } = await http.get('/vacations', { params: filters.value })
    vacations.value = data.data
    meta.value = data.meta
  } finally {
    loading.value = false
  }
}

async function submit() {
  saving.value = true
  try {
    await http.post('/vacations', form.value)
    toast.success('Solicitação de férias enviada.')
    showModal.value = false
    form.value = { start_date: '', end_date: '', days_sold: 0, notes: '' }
    fetchVacations()
  } catch (e: any) {
    const msg = e.response?.data?.message ?? 'Erro ao solicitar férias.'
    toast.error(msg)
  } finally {
    saving.value = false
  }
}

function formatDate(d: string) {
  return new Date(d + 'T00:00:00').toLocaleDateString('pt-BR')
}

onMounted(fetchVacations)
</script>

<template>
  <div class="p-6 space-y-6">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">Férias</h1>
      <div class="flex gap-3">
        <RouterLink to="/vacations/calendar" class="btn btn-ghost">📅 Calendário</RouterLink>
        <button @click="showModal = true" class="btn btn-primary">+ Solicitar Férias</button>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <select v-model="filters.status" @change="fetchVacations" class="form-select w-48">
          <option value="">Todos os status</option>
          <option value="pending">Aguardando</option>
          <option value="approved">Aprovado</option>
          <option value="rejected">Reprovado</option>
        </select>
      </div>
      <div class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>Funcionário</th>
              <th>Período</th>
              <th>Dias</th>
              <th>Status</th>
              <th>Solicitado em</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="6" class="text-center py-8 text-gray-400">Carregando...</td></tr>
            <tr v-else-if="!vacations.length"><td colspan="6" class="text-center py-8 text-gray-400">Nenhuma solicitação encontrada.</td></tr>
            <tr v-for="v in vacations" :key="v.id" v-else>
              <td>
                <p class="font-medium text-gray-900">{{ v.employee.display_name }}</p>
                <p class="text-xs text-gray-400">{{ v.employee.department }}</p>
              </td>
              <td class="text-sm text-gray-700">{{ formatDate(v.start_date) }} → {{ formatDate(v.end_date) }}</td>
              <td class="text-sm font-medium text-gray-900">{{ v.working_days }} dias</td>
              <td><span :class="statusColors[v.status]">{{ statusLabels[v.status] ?? v.status }}</span></td>
              <td class="text-sm text-gray-500">{{ formatDate(v.created_at) }}</td>
              <td>
                <RouterLink :to="`/vacations/${v.uuid}`" class="text-indigo-600 hover:underline text-sm">Ver</RouterLink>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between text-sm text-gray-500" v-if="meta.total > 0">
        <span>{{ meta.total }} solicitações</span>
        <div class="flex gap-2 items-center">
          <button @click="filters.page--; fetchVacations()" :disabled="filters.page <= 1" class="btn btn-ghost text-xs">← Anterior</button>
          <span>{{ meta.current_page }} / {{ meta.last_page }}</span>
          <button @click="filters.page++; fetchVacations()" :disabled="filters.page >= meta.last_page" class="btn btn-ghost text-xs">Próxima →</button>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="bg-white rounded-xl shadow-2xl w-full max-w-md p-6 space-y-4">
        <h2 class="text-lg font-bold text-gray-900">Solicitar Férias</h2>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="form-label">Data de Início *</label>
            <input v-model="form.start_date" type="date" class="form-input" />
          </div>
          <div>
            <label class="form-label">Data de Fim *</label>
            <input v-model="form.end_date" type="date" class="form-input" />
          </div>
        </div>
        <div>
          <label class="form-label">Dias a Vender (até 10)</label>
          <input v-model.number="form.days_sold" type="number" min="0" max="10" class="form-input" />
        </div>
        <div>
          <label class="form-label">Observações</label>
          <textarea v-model="form.notes" class="form-input" rows="3"></textarea>
        </div>
        <div class="flex justify-end gap-3">
          <button @click="showModal = false" class="btn btn-ghost">Cancelar</button>
          <button @click="submit" :disabled="saving" class="btn btn-primary">
            {{ saving ? 'Enviando...' : 'Solicitar' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
