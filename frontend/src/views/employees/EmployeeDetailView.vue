<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import http from '@/api/http'
import { useToast } from 'vue-toastification'
import { useAuthStore } from '@/stores/auth'
import type { Employee } from '@/types'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const auth = useAuthStore()
const employee = ref<Employee | null>(null)
const history = ref<any[]>([])
const loading = ref(true)
const activeTab = ref<'info' | 'history' | 'documents'>('info')
const showTerminateModal = ref(false)
const terminating = ref(false)
const terminateForm = ref({ termination_date: '', reason: '' })

async function fetchEmployee() {
  try {
    const [empResp, histResp] = await Promise.all([
      http.get(`/employees/${route.params.uuid}`),
      http.get(`/employees/${route.params.uuid}/history`),
    ])
    employee.value = empResp.data.employee ?? empResp.data
    history.value = histResp.data.data ?? histResp.data
  } finally {
    loading.value = false
  }
}

async function terminate() {
  if (!terminateForm.value.termination_date) { toast.error('Informe a data de desligamento.'); return }
  terminating.value = true
  try {
    await http.post(`/employees/${route.params.uuid}/terminate`, terminateForm.value)
    toast.success('Funcionário desligado.')
    showTerminateModal.value = false
    fetchEmployee()
  } catch (e: any) {
    toast.error(e.response?.data?.message ?? 'Erro ao desligar.')
  } finally {
    terminating.value = false
  }
}

function formatDate(d: string | null) {
  if (!d) return '—'
  return new Date(d + 'T00:00:00').toLocaleDateString('pt-BR')
}

function formatCurrency(v: number | null) {
  if (!v) return '—'
  return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(v)
}

const contractLabels: Record<string, string> = { clt: 'CLT', pj: 'PJ', intern: 'Estágio', temporary: 'Temporário', trainee: 'Trainee' }
const regimeLabels: Record<string, string> = { on_site: 'Presencial', remote: 'Remoto', hybrid: 'Híbrido' }
const statusColors: Record<string, string> = { active: 'badge-green', inactive: 'badge-gray', on_vacation: 'badge-blue', terminated: 'badge-red', on_leave: 'badge-yellow' }
const statusLabels: Record<string, string> = { active: 'Ativo', inactive: 'Inativo', on_vacation: 'De Férias', terminated: 'Desligado', on_leave: 'Afastado' }

onMounted(fetchEmployee)
</script>

<template>
  <div class="p-6 max-w-5xl mx-auto space-y-6">
    <div class="flex items-center gap-4">
      <button @click="router.back()" class="text-gray-400 hover:text-gray-600 text-xl">←</button>
      <h1 class="text-2xl font-bold text-gray-900">Perfil do Funcionário</h1>
    </div>

    <div v-if="loading" class="text-center py-12 text-gray-400">Carregando...</div>

    <template v-else-if="employee">
      <!-- Header card -->
      <div class="card">
        <div class="card-body flex items-center gap-6">
          <div class="w-20 h-20 rounded-full bg-indigo-600 flex items-center justify-center text-white text-2xl font-bold flex-shrink-0">
            {{ employee.display_name.split(' ').map(n => n[0]).slice(0,2).join('').toUpperCase() }}
          </div>
          <div class="flex-1">
            <div class="flex items-center gap-3">
              <h2 class="text-xl font-bold text-gray-900">{{ employee.display_name }}</h2>
              <span :class="statusColors[employee.status]">{{ statusLabels[employee.status] }}</span>
            </div>
            <p class="text-gray-500">{{ employee.position?.title ?? '—' }} · {{ employee.department?.name ?? '—' }}</p>
            <p class="text-sm text-gray-400 mt-1">{{ employee.registration ? `#${employee.registration}` : '' }} · {{ employee.years_of_service }} {{ employee.years_of_service === 1 ? 'ano' : 'anos' }} de empresa</p>
          </div>
          <div class="flex gap-2" v-if="auth.hasAnyRole(['admin', 'hr'])">
            <RouterLink :to="`/employees/${employee.uuid}/edit`" class="btn btn-secondary">Editar</RouterLink>
            <button v-if="employee.status === 'active'" @click="showTerminateModal = true" class="btn btn-danger">Desligar</button>
          </div>
        </div>
      </div>

      <!-- Tabs -->
      <div class="border-b border-gray-200">
        <nav class="flex gap-6">
          <button v-for="tab in [['info','Informações'],['history','Histórico'],['documents','Documentos']]" :key="tab[0]"
            @click="activeTab = tab[0] as any"
            class="pb-3 text-sm font-medium border-b-2 transition-colors"
            :class="activeTab === tab[0] ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700'">
            {{ tab[1] }}
          </button>
        </nav>
      </div>

      <!-- Info tab -->
      <div v-if="activeTab === 'info'" class="grid grid-cols-2 gap-6">
        <div class="card">
          <div class="card-header"><h3 class="font-semibold">Informações Pessoais</h3></div>
          <div class="card-body space-y-3">
            <div class="flex justify-between"><span class="text-gray-500 text-sm">Nome Completo</span><span class="font-medium text-sm">{{ employee.full_name }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500 text-sm">Data de Nascimento</span><span class="font-medium text-sm">{{ formatDate(employee.birth_date) }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500 text-sm">Gênero</span><span class="font-medium text-sm capitalize">{{ employee.gender }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500 text-sm">Nacionalidade</span><span class="font-medium text-sm">{{ employee.nationality }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500 text-sm">E-mail Corporativo</span><span class="font-medium text-sm">{{ employee.corporate_email ?? '—' }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500 text-sm">Telefone</span><span class="font-medium text-sm">{{ employee.mobile ?? employee.phone ?? '—' }}</span></div>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><h3 class="font-semibold">Vínculo Empregatício</h3></div>
          <div class="card-body space-y-3">
            <div class="flex justify-between"><span class="text-gray-500 text-sm">Data de Admissão</span><span class="font-medium text-sm">{{ formatDate(employee.hire_date) }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500 text-sm">Contrato</span><span class="font-medium text-sm">{{ contractLabels[employee.contract_type] }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500 text-sm">Regime</span><span class="font-medium text-sm">{{ regimeLabels[employee.work_regime] }}</span></div>
            <div class="flex justify-between" v-if="employee.salary"><span class="text-gray-500 text-sm">Salário</span><span class="font-medium text-sm">{{ formatCurrency(employee.salary) }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500 text-sm">Gestor</span><span class="font-medium text-sm">{{ employee.manager?.full_name ?? '—' }}</span></div>
          </div>
        </div>
      </div>

      <!-- History tab -->
      <div v-if="activeTab === 'history'" class="card">
        <div class="card-body">
          <div v-if="!history.length" class="text-center py-8 text-gray-400">Nenhum evento registrado.</div>
          <div v-for="(event, i) in history" :key="i" class="flex gap-4 py-3 border-b border-gray-100 last:border-0">
            <div class="w-2 h-2 rounded-full bg-indigo-400 mt-2 flex-shrink-0"></div>
            <div>
              <p class="font-medium text-gray-900">{{ event.event_type }}</p>
              <p class="text-sm text-gray-500">{{ event.description }}</p>
              <p class="text-xs text-gray-400 mt-1">{{ event.created_at }}</p>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- Terminate modal -->
    <div v-if="showTerminateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="bg-white rounded-xl shadow-2xl w-full max-w-md p-6 space-y-4">
        <h2 class="text-lg font-bold text-red-700">Desligar Funcionário</h2>
        <p class="text-sm text-gray-600">Esta ação não pode ser desfeita facilmente. Confirme os dados abaixo.</p>
        <div>
          <label class="form-label">Data de Desligamento *</label>
          <input v-model="terminateForm.termination_date" type="date" class="form-input" />
        </div>
        <div>
          <label class="form-label">Motivo</label>
          <textarea v-model="terminateForm.reason" class="form-input" rows="3"></textarea>
        </div>
        <div class="flex justify-end gap-3">
          <button @click="showTerminateModal = false" class="btn btn-ghost">Cancelar</button>
          <button @click="terminate" :disabled="terminating" class="btn btn-danger">
            {{ terminating ? 'Processando...' : 'Confirmar Desligamento' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
