<script setup lang="ts">
import { ref, onMounted } from 'vue'
import http from '@/api/http'
import { useToast } from 'vue-toastification'
import type { Department } from '@/types'

const toast = useToast()
const departments = ref<Department[]>([])
const loading = ref(true)
const showModal = ref(false)
const saving = ref(false)
const form = ref({ name: '', code: '', cost_center: '', description: '' })
const errors = ref<Record<string, string[]>>({})

async function fetchDepartments() {
  loading.value = true
  try {
    const { data } = await http.get('/departments')
    departments.value = data.data ?? data
  } finally {
    loading.value = false
  }
}

async function save() {
  saving.value = true
  errors.value = {}
  try {
    await http.post('/departments', form.value)
    toast.success('Departamento criado.')
    showModal.value = false
    form.value = { name: '', code: '', cost_center: '', description: '' }
    fetchDepartments()
  } catch (e: any) {
    errors.value = e.response?.data?.errors ?? {}
    toast.error('Verifique os campos.')
  } finally {
    saving.value = false
  }
}

onMounted(fetchDepartments)
</script>

<template>
  <div class="p-6 space-y-6">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">Departamentos</h1>
      <button @click="showModal = true" class="btn btn-primary">+ Novo Departamento</button>
    </div>

    <div class="card">
      <div class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>Nome</th>
              <th>Código</th>
              <th>Centro de Custo</th>
              <th>Responsável</th>
              <th>Funcionários</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="6" class="text-center py-8 text-gray-400">Carregando...</td></tr>
            <tr v-else-if="!departments.length"><td colspan="6" class="text-center py-8 text-gray-400">Nenhum departamento encontrado.</td></tr>
            <tr v-for="dept in departments" :key="dept.id" v-else>
              <td>
                <p class="font-medium text-gray-900">{{ dept.name }}</p>
                <p v-if="dept.parent" class="text-xs text-gray-400">↳ {{ dept.parent.name }}</p>
              </td>
              <td class="font-mono text-sm text-gray-600">{{ dept.code ?? '—' }}</td>
              <td class="text-sm text-gray-600">{{ dept.cost_center ?? '—' }}</td>
              <td class="text-sm text-gray-600">{{ dept.manager?.name ?? '—' }}</td>
              <td class="text-sm text-gray-600">{{ dept.employees_count }}</td>
              <td>
                <span :class="dept.is_active ? 'badge-green' : 'badge-gray'">
                  {{ dept.is_active ? 'Ativo' : 'Inativo' }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="bg-white rounded-xl shadow-2xl w-full max-w-md p-6 space-y-4">
        <h2 class="text-lg font-bold text-gray-900">Novo Departamento</h2>
        <div>
          <label class="form-label">Nome *</label>
          <input v-model="form.name" class="form-input" :class="errors.name ? 'border-red-500' : ''" />
          <p v-if="errors.name" class="form-error">{{ errors.name[0] }}</p>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="form-label">Código</label>
            <input v-model="form.code" class="form-input" />
          </div>
          <div>
            <label class="form-label">Centro de Custo</label>
            <input v-model="form.cost_center" class="form-input" />
          </div>
        </div>
        <div>
          <label class="form-label">Descrição</label>
          <textarea v-model="form.description" class="form-input" rows="3"></textarea>
        </div>
        <div class="flex justify-end gap-3">
          <button @click="showModal = false" class="btn btn-ghost">Cancelar</button>
          <button @click="save" :disabled="saving" class="btn btn-primary">
            {{ saving ? 'Salvando...' : 'Criar' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
