<script setup lang="ts">
import { ref, onMounted } from 'vue'
import http from '@/api/http'

interface Evaluation {
  id: number
  uuid: string
  type: string
  status: string
  score: number | null
  evaluated: { display_name: string }
  evaluator: { display_name: string }
  cycle: { name: string }
  submitted_at: string | null
}

const evaluations = ref<Evaluation[]>([])
const loading = ref(true)

const typeLabels: Record<string, string> = {
  self: 'Autoavaliação',
  manager: 'Gestor → Colaborador',
  peer: 'Par',
  subordinate: 'Subordinado',
}

async function fetchEvaluations() {
  loading.value = true
  try {
    const { data } = await http.get('/evaluations')
    evaluations.value = data.data ?? data
  } finally {
    loading.value = false
  }
}

onMounted(fetchEvaluations)
</script>

<template>
  <div class="p-6 space-y-6">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">Avaliações</h1>
      <RouterLink to="/evaluations/cycles" class="btn btn-ghost">Ciclos</RouterLink>
    </div>

    <div class="card">
      <div class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>Avaliado</th>
              <th>Avaliador</th>
              <th>Tipo</th>
              <th>Ciclo</th>
              <th>Nota</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="6" class="text-center py-8 text-gray-400">Carregando...</td></tr>
            <tr v-else-if="!evaluations.length"><td colspan="6" class="text-center py-8 text-gray-400">Nenhuma avaliação encontrada.</td></tr>
            <tr v-for="ev in evaluations" :key="ev.id" v-else>
              <td class="font-medium text-gray-900">{{ ev.evaluated?.display_name }}</td>
              <td class="text-sm text-gray-600">{{ ev.evaluator?.display_name }}</td>
              <td class="text-sm text-gray-600">{{ typeLabels[ev.type] ?? ev.type }}</td>
              <td class="text-sm text-gray-600">{{ ev.cycle?.name }}</td>
              <td>
                <span v-if="ev.score !== null" class="font-bold text-lg" :class="ev.score >= 4 ? 'text-green-600' : ev.score >= 3 ? 'text-yellow-600' : 'text-red-600'">
                  {{ ev.score.toFixed(1) }}
                </span>
                <span v-else class="text-gray-400">—</span>
              </td>
              <td>
                <span :class="ev.status === 'completed' ? 'badge-green' : ev.status === 'in_progress' ? 'badge-blue' : 'badge-gray'">
                  {{ ev.status === 'completed' ? 'Concluído' : ev.status === 'in_progress' ? 'Em andamento' : 'Pendente' }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
