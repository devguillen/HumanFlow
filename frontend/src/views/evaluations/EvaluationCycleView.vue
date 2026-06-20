<script setup lang="ts">
import { ref, onMounted } from 'vue'
import http from '@/api/http'
import { useToast } from 'vue-toastification'

interface Cycle {
  id: number
  name: string
  status: string
  start_date: string
  end_date: string
  evaluations_count: number
}

const cycles = ref<Cycle[]>([])
const loading = ref(true)
const showModal = ref(false)
const saving = ref(false)
const toast = useToast()
const form = ref({ name: '', start_date: '', end_date: '' })

async function fetchCycles() {
  loading.value = true
  try {
    const { data } = await http.get('/evaluations/cycles')
    cycles.value = data.data ?? data
  } finally {
    loading.value = false
  }
}

async function save() {
  saving.value = true
  try {
    await http.post('/evaluations/cycles', form.value)
    toast.success('Ciclo criado.')
    showModal.value = false
    form.value = { name: '', start_date: '', end_date: '' }
    fetchCycles()
  } catch {
    toast.error('Erro ao criar ciclo.')
  } finally {
    saving.value = false
  }
}

function formatDate(d: string) {
  return new Date(d + 'T00:00:00').toLocaleDateString('pt-BR')
}

onMounted(fetchCycles)
</script>

<template>
  <div class="p-6 space-y-6">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">Ciclos de Avaliação</h1>
      <button @click="showModal = true" class="btn btn-primary">+ Novo Ciclo</button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <div v-if="loading" class="col-span-3 text-center py-12 text-gray-400">Carregando...</div>
      <div v-else-if="!cycles.length" class="col-span-3 text-center py-12 text-gray-400">Nenhum ciclo encontrado.</div>
      <div v-for="cycle in cycles" :key="cycle.id" class="card">
        <div class="card-body">
          <div class="flex items-start justify-between">
            <p class="font-semibold text-gray-900">{{ cycle.name }}</p>
            <span :class="cycle.status === 'active' ? 'badge-green' : cycle.status === 'closed' ? 'badge-gray' : 'badge-blue'">
              {{ cycle.status === 'active' ? 'Ativo' : cycle.status === 'closed' ? 'Encerrado' : 'Rascunho' }}
            </span>
          </div>
          <p class="text-sm text-gray-500 mt-2">{{ formatDate(cycle.start_date) }} → {{ formatDate(cycle.end_date) }}</p>
          <p class="text-sm text-gray-500 mt-1">{{ cycle.evaluations_count ?? 0 }} avaliações</p>
        </div>
      </div>
    </div>

    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="bg-white rounded-xl shadow-2xl w-full max-w-md p-6 space-y-4">
        <h2 class="text-lg font-bold">Novo Ciclo</h2>
        <div>
          <label class="form-label">Nome *</label>
          <input v-model="form.name" class="form-input" placeholder="Ex: Avaliação 1º Semestre 2026" />
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="form-label">Início *</label>
            <input v-model="form.start_date" type="date" class="form-input" />
          </div>
          <div>
            <label class="form-label">Fim *</label>
            <input v-model="form.end_date" type="date" class="form-input" />
          </div>
        </div>
        <div class="flex justify-end gap-3">
          <button @click="showModal = false" class="btn btn-ghost">Cancelar</button>
          <button @click="save" :disabled="saving" class="btn btn-primary">
            {{ saving ? 'Criando...' : 'Criar' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
