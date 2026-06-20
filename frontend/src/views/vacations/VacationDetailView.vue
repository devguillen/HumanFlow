<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import http from '@/api/http'
import { useToast } from 'vue-toastification'
import { useAuthStore } from '@/stores/auth'
import type { Vacation } from '@/types'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const auth = useAuthStore()
const vacation = ref<Vacation | null>(null)
const loading = ref(true)
const processing = ref(false)
const comments = ref('')

async function fetchVacation() {
  try {
    const { data } = await http.get(`/vacations/${route.params.uuid}`)
    vacation.value = data.vacation ?? data
  } finally {
    loading.value = false
  }
}

async function approve(type: 'manager' | 'hr') {
  processing.value = true
  try {
    await http.post(`/vacations/${route.params.uuid}/approve/${type}`, { comments: comments.value })
    toast.success('Férias aprovadas.')
    fetchVacation()
  } catch (e: any) {
    toast.error(e.response?.data?.message ?? 'Erro ao aprovar.')
  } finally {
    processing.value = false
  }
}

async function reject() {
  if (!comments.value) { toast.error('Informe o motivo da recusa.'); return }
  processing.value = true
  try {
    await http.post(`/vacations/${route.params.uuid}/reject`, { comments: comments.value })
    toast.success('Férias recusadas.')
    fetchVacation()
  } catch (e: any) {
    toast.error(e.response?.data?.message ?? 'Erro ao recusar.')
  } finally {
    processing.value = false
  }
}

function formatDate(d: string) {
  return new Date(d + 'T00:00:00').toLocaleDateString('pt-BR')
}

onMounted(fetchVacation)
</script>

<template>
  <div class="p-6 max-w-3xl mx-auto space-y-6">
    <div class="flex items-center gap-4">
      <button @click="router.back()" class="text-gray-400 hover:text-gray-600">←</button>
      <h1 class="text-2xl font-bold text-gray-900">Solicitação de Férias</h1>
    </div>

    <div v-if="loading" class="text-center py-12 text-gray-400">Carregando...</div>

    <template v-else-if="vacation">
      <div class="card">
        <div class="card-body grid grid-cols-2 gap-4">
          <div><p class="text-sm text-gray-500">Funcionário</p><p class="font-semibold">{{ vacation.employee.display_name }}</p></div>
          <div><p class="text-sm text-gray-500">Departamento</p><p class="font-semibold">{{ vacation.employee.department ?? '—' }}</p></div>
          <div><p class="text-sm text-gray-500">Início</p><p class="font-semibold">{{ formatDate(vacation.start_date) }}</p></div>
          <div><p class="text-sm text-gray-500">Fim</p><p class="font-semibold">{{ formatDate(vacation.end_date) }}</p></div>
          <div><p class="text-sm text-gray-500">Dias de Férias</p><p class="font-semibold">{{ vacation.working_days }}</p></div>
          <div><p class="text-sm text-gray-500">Dias a Vender</p><p class="font-semibold">{{ vacation.days_sold }}</p></div>
        </div>
      </div>

      <!-- Workflow timeline -->
      <div class="card" v-if="vacation.workflow">
        <div class="card-header"><h2 class="font-semibold">Fluxo de Aprovação</h2></div>
        <div class="card-body space-y-4">
          <div v-for="action in vacation.workflow.actions" :key="action.step" class="flex items-start gap-4">
            <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold flex-shrink-0"
              :class="action.action === 'approved' ? 'bg-green-100 text-green-700' : action.action === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-500'">
              {{ action.step }}
            </div>
            <div class="flex-1">
              <p class="font-medium text-gray-900">{{ action.label ?? action.role }}</p>
              <p v-if="action.actor" class="text-sm text-gray-500">{{ action.actor }} — {{ action.acted_at }}</p>
              <p v-if="action.comments" class="text-sm italic text-gray-500 mt-1">"{{ action.comments }}"</p>
              <span v-if="!action.action" class="badge-yellow mt-1">Pendente</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Actions -->
      <div class="card" v-if="vacation.status === 'pending' || vacation.status === 'approved_manager'">
        <div class="card-header"><h2 class="font-semibold">Ação</h2></div>
        <div class="card-body space-y-4">
          <div>
            <label class="form-label">Comentário</label>
            <textarea v-model="comments" class="form-input" rows="3" placeholder="Opcional para aprovação, obrigatório para recusa"></textarea>
          </div>
          <div class="flex gap-3">
            <button
              v-if="vacation.status === 'pending' && auth.hasAnyRole(['manager', 'admin', 'hr'])"
              @click="approve('manager')" :disabled="processing" class="btn btn-primary">
              Aprovar (Gestor)
            </button>
            <button
              v-if="vacation.status === 'approved_manager' && auth.hasAnyRole(['hr', 'admin'])"
              @click="approve('hr')" :disabled="processing" class="btn btn-primary">
              Aprovar (RH)
            </button>
            <button
              v-if="auth.hasAnyRole(['manager', 'hr', 'admin'])"
              @click="reject" :disabled="processing" class="btn btn-danger">
              Recusar
            </button>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>
