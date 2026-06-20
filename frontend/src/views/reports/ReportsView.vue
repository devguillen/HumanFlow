<script setup lang="ts">
import { ref } from 'vue'
import http from '@/api/http'
import { useToast } from 'vue-toastification'

const toast = useToast()
const generating = ref<string | null>(null)

const reports = [
  { id: 'headcount', label: 'Headcount por Departamento', description: 'Distribuição de funcionários por departamento e nível', icon: '👥' },
  { id: 'turnover', label: 'Relatório de Turnover', description: 'Taxa de rotatividade por período', icon: '📊' },
  { id: 'vacations', label: 'Férias do Período', description: 'Funcionários de férias e saldo de dias', icon: '🏖️' },
  { id: 'salary', label: 'Folha Salarial', description: 'Resumo de salários por departamento', icon: '💰' },
  { id: 'evaluations', label: 'Avaliações de Desempenho', description: 'Resultado dos ciclos de avaliação', icon: '⭐' },
  { id: 'documents', label: 'Documentos a Vencer', description: 'Documentos com validade próxima', icon: '📄' },
]

const dateRange = ref({ from: '', to: '' })

async function generate(reportId: string, format: 'excel' | 'pdf') {
  generating.value = `${reportId}-${format}`
  try {
    const resp = await http.get(`/reports/${reportId}`, {
      params: { format, ...dateRange.value },
      responseType: 'blob',
    })
    const ext = format === 'excel' ? 'xlsx' : 'pdf'
    const url = URL.createObjectURL(new Blob([resp.data]))
    const a = document.createElement('a')
    a.href = url
    a.download = `${reportId}.${ext}`
    a.click()
    URL.revokeObjectURL(url)
  } catch {
    toast.error('Erro ao gerar relatório.')
  } finally {
    generating.value = null
  }
}
</script>

<template>
  <div class="p-6 space-y-6">
    <h1 class="text-2xl font-bold text-gray-900">Relatórios</h1>

    <div class="card">
      <div class="card-header"><h2 class="font-semibold">Período de Referência</h2></div>
      <div class="card-body">
        <div class="flex gap-4 items-center">
          <div>
            <label class="form-label">De</label>
            <input v-model="dateRange.from" type="date" class="form-input" />
          </div>
          <div>
            <label class="form-label">Até</label>
            <input v-model="dateRange.to" type="date" class="form-input" />
          </div>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <div v-for="report in reports" :key="report.id" class="card hover:shadow-md transition-shadow">
        <div class="card-body">
          <div class="flex items-start gap-4">
            <span class="text-3xl">{{ report.icon }}</span>
            <div class="flex-1">
              <p class="font-semibold text-gray-900">{{ report.label }}</p>
              <p class="text-sm text-gray-500 mt-1">{{ report.description }}</p>
              <div class="flex gap-2 mt-4">
                <button
                  @click="generate(report.id, 'excel')"
                  :disabled="!!generating"
                  class="btn btn-secondary text-xs"
                >
                  {{ generating === `${report.id}-excel` ? '...' : 'Excel' }}
                </button>
                <button
                  @click="generate(report.id, 'pdf')"
                  :disabled="!!generating"
                  class="btn btn-ghost text-xs"
                >
                  {{ generating === `${report.id}-pdf` ? '...' : 'PDF' }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
