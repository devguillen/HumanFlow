<script setup lang="ts">
import { ref, onMounted } from 'vue'
import http from '@/api/http'
import { useToast } from 'vue-toastification'

interface Document {
  id: number
  uuid: string
  title: string
  status: string
  mime_type: string
  file_size_human: string
  expiry_date: string | null
  is_confidential: boolean
  category: { name: string }
  employee: { display_name: string } | null
  created_at: string
}

const toast = useToast()
const documents = ref<Document[]>([])
const loading = ref(true)
const showModal = ref(false)
const uploading = ref(false)
const fileInput = ref<HTMLInputElement>()
const form = ref({ title: '', category_id: '', employee_id: '' })
const selectedFile = ref<File | null>(null)

async function fetchDocuments() {
  loading.value = true
  try {
    const { data } = await http.get('/documents')
    documents.value = data.data ?? data
  } finally {
    loading.value = false
  }
}

function onFileChange(e: Event) {
  const target = e.target as HTMLInputElement
  selectedFile.value = target.files?.[0] ?? null
}

async function upload() {
  if (!selectedFile.value || !form.value.title) {
    toast.error('Preencha o título e selecione um arquivo.')
    return
  }
  uploading.value = true
  try {
    const fd = new FormData()
    fd.append('file', selectedFile.value)
    fd.append('title', form.value.title)
    fd.append('category_id', form.value.category_id)
    if (form.value.employee_id) fd.append('employee_id', form.value.employee_id)
    await http.post('/documents', fd, { headers: { 'Content-Type': 'multipart/form-data' } })
    toast.success('Documento enviado.')
    showModal.value = false
    form.value = { title: '', category_id: '', employee_id: '' }
    selectedFile.value = null
    fetchDocuments()
  } catch {
    toast.error('Erro ao enviar documento.')
  } finally {
    uploading.value = false
  }
}

async function download(uuid: string, title: string) {
  try {
    const { data } = await http.get(`/documents/${uuid}/download`, { responseType: 'blob' })
    const url = URL.createObjectURL(new Blob([data]))
    const a = document.createElement('a')
    a.href = url
    a.download = title
    a.click()
    URL.revokeObjectURL(url)
  } catch {
    toast.error('Erro ao baixar documento.')
  }
}

function formatDate(d: string) {
  return new Date(d).toLocaleDateString('pt-BR')
}

onMounted(fetchDocuments)
</script>

<template>
  <div class="p-6 space-y-6">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">Documentos</h1>
      <button @click="showModal = true" class="btn btn-primary">+ Enviar Documento</button>
    </div>

    <div class="card">
      <div class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>Título</th>
              <th>Categoria</th>
              <th>Funcionário</th>
              <th>Tamanho</th>
              <th>Vencimento</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="7" class="text-center py-8 text-gray-400">Carregando...</td></tr>
            <tr v-else-if="!documents.length"><td colspan="7" class="text-center py-8 text-gray-400">Nenhum documento encontrado.</td></tr>
            <tr v-for="doc in documents" :key="doc.id" v-else>
              <td>
                <p class="font-medium text-gray-900">{{ doc.title }}</p>
                <p class="text-xs text-gray-400">{{ doc.mime_type }}</p>
              </td>
              <td class="text-sm text-gray-600">{{ doc.category?.name }}</td>
              <td class="text-sm text-gray-600">{{ doc.employee?.display_name ?? '—' }}</td>
              <td class="text-sm text-gray-500">{{ doc.file_size_human }}</td>
              <td class="text-sm" :class="doc.expiry_date && new Date(doc.expiry_date) < new Date() ? 'text-red-600 font-medium' : 'text-gray-500'">
                {{ doc.expiry_date ? formatDate(doc.expiry_date) : '—' }}
              </td>
              <td>
                <span :class="doc.status === 'active' ? 'badge-green' : doc.status === 'expired' ? 'badge-red' : 'badge-gray'">
                  {{ doc.status === 'active' ? 'Ativo' : doc.status === 'expired' ? 'Vencido' : doc.status }}
                </span>
              </td>
              <td>
                <button @click="download(doc.uuid, doc.title)" class="text-indigo-600 hover:underline text-sm">⬇ Baixar</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="bg-white rounded-xl shadow-2xl w-full max-w-md p-6 space-y-4">
        <h2 class="text-lg font-bold">Enviar Documento</h2>
        <div>
          <label class="form-label">Título *</label>
          <input v-model="form.title" class="form-input" />
        </div>
        <div>
          <label class="form-label">Arquivo *</label>
          <input ref="fileInput" type="file" @change="onFileChange" class="form-input" />
        </div>
        <div class="flex justify-end gap-3">
          <button @click="showModal = false" class="btn btn-ghost">Cancelar</button>
          <button @click="upload" :disabled="uploading" class="btn btn-primary">
            {{ uploading ? 'Enviando...' : 'Enviar' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
