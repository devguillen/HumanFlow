<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import http from '@/api/http'
import { useToast } from 'vue-toastification'
import type { Employee } from '@/types'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const isEdit = computed(() => !!route.params.uuid)
const saving = ref(false)
const loading = ref(false)
const errors = ref<Record<string, string[]>>({})
const departments = ref<{ id: number; name: string }[]>([])
const positions = ref<{ id: number; title: string }[]>([])

const form = ref({
  full_name: '',
  social_name: '',
  cpf: '',
  birth_date: '',
  gender: 'not_informed',
  marital_status: '',
  personal_email: '',
  corporate_email: '',
  phone: '',
  mobile: '',
  hire_date: '',
  registration: '',
  contract_type: 'clt',
  work_regime: 'on_site',
  salary: '',
  department_id: '',
  position_id: '',
  notes: '',
})

async function fetchLookups() {
  const [deptResp, posResp] = await Promise.all([
    http.get('/departments'),
    http.get('/positions'),
  ])
  departments.value = deptResp.data.data ?? deptResp.data
  positions.value = posResp.data.data ?? posResp.data
}

async function fetchEmployee() {
  loading.value = true
  try {
    const { data } = await http.get(`/employees/${route.params.uuid}`)
    const emp: Employee = data.employee ?? data
    Object.assign(form.value, {
      full_name: emp.full_name,
      social_name: emp.social_name ?? '',
      birth_date: emp.birth_date ?? '',
      gender: emp.gender,
      corporate_email: emp.corporate_email ?? '',
      personal_email: emp.personal_email ?? '',
      phone: emp.phone ?? '',
      mobile: emp.mobile ?? '',
      hire_date: emp.hire_date,
      registration: emp.registration ?? '',
      contract_type: emp.contract_type,
      work_regime: emp.work_regime,
      salary: emp.salary ? String(emp.salary) : '',
      department_id: String(emp.department?.id ?? ''),
      position_id: String(emp.position?.id ?? ''),
      notes: emp.notes ?? '',
    })
  } finally {
    loading.value = false
  }
}

async function save() {
  saving.value = true
  errors.value = {}
  try {
    const payload = { ...form.value, salary: form.value.salary ? Number(form.value.salary) : undefined }
    if (isEdit.value) {
      await http.put(`/employees/${route.params.uuid}`, payload)
      toast.success('Funcionário atualizado.')
    } else {
      await http.post('/employees', payload)
      toast.success('Funcionário criado.')
    }
    router.push('/employees')
  } catch (e: any) {
    errors.value = e.response?.data?.errors ?? {}
    toast.error('Verifique os campos.')
  } finally {
    saving.value = false
  }
}

onMounted(async () => {
  await fetchLookups()
  if (isEdit.value) await fetchEmployee()
})
</script>

<template>
  <div class="p-6 max-w-4xl mx-auto space-y-6">
    <div class="flex items-center gap-4">
      <button @click="router.back()" class="text-gray-400 hover:text-gray-600 text-xl">←</button>
      <h1 class="text-2xl font-bold text-gray-900">{{ isEdit ? 'Editar Funcionário' : 'Novo Funcionário' }}</h1>
    </div>

    <div v-if="loading" class="text-center py-12 text-gray-400">Carregando...</div>

    <template v-else>
      <div class="card">
        <div class="card-header"><h2 class="font-semibold">Informações Pessoais</h2></div>
        <div class="card-body grid grid-cols-2 gap-4">
          <div class="col-span-2">
            <label class="form-label">Nome Completo *</label>
            <input v-model="form.full_name" class="form-input" :class="errors.full_name ? 'border-red-500' : ''" />
            <p v-if="errors.full_name" class="form-error">{{ errors.full_name[0] }}</p>
          </div>
          <div>
            <label class="form-label">Nome Social</label>
            <input v-model="form.social_name" class="form-input" />
          </div>
          <div>
            <label class="form-label">CPF</label>
            <input v-model="form.cpf" class="form-input" placeholder="000.000.000-00" />
            <p v-if="errors.cpf" class="form-error">{{ errors.cpf[0] }}</p>
          </div>
          <div>
            <label class="form-label">Data de Nascimento</label>
            <input v-model="form.birth_date" type="date" class="form-input" />
          </div>
          <div>
            <label class="form-label">Gênero</label>
            <select v-model="form.gender" class="form-select">
              <option value="not_informed">Não informado</option>
              <option value="male">Masculino</option>
              <option value="female">Feminino</option>
              <option value="non_binary">Não-binário</option>
            </select>
          </div>
          <div>
            <label class="form-label">E-mail Pessoal</label>
            <input v-model="form.personal_email" type="email" class="form-input" />
          </div>
          <div>
            <label class="form-label">E-mail Corporativo</label>
            <input v-model="form.corporate_email" type="email" class="form-input" />
          </div>
          <div>
            <label class="form-label">Telefone</label>
            <input v-model="form.phone" class="form-input" />
          </div>
          <div>
            <label class="form-label">Celular</label>
            <input v-model="form.mobile" class="form-input" />
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h2 class="font-semibold">Vínculo Empregatício</h2></div>
        <div class="card-body grid grid-cols-2 gap-4">
          <div>
            <label class="form-label">Data de Admissão *</label>
            <input v-model="form.hire_date" type="date" class="form-input" :class="errors.hire_date ? 'border-red-500' : ''" />
            <p v-if="errors.hire_date" class="form-error">{{ errors.hire_date[0] }}</p>
          </div>
          <div>
            <label class="form-label">Matrícula</label>
            <input v-model="form.registration" class="form-input" />
          </div>
          <div>
            <label class="form-label">Tipo de Contrato</label>
            <select v-model="form.contract_type" class="form-select">
              <option value="clt">CLT</option>
              <option value="pj">PJ</option>
              <option value="intern">Estágio</option>
              <option value="temporary">Temporário</option>
              <option value="trainee">Trainee</option>
            </select>
          </div>
          <div>
            <label class="form-label">Regime de Trabalho</label>
            <select v-model="form.work_regime" class="form-select">
              <option value="on_site">Presencial</option>
              <option value="remote">Remoto</option>
              <option value="hybrid">Híbrido</option>
            </select>
          </div>
          <div>
            <label class="form-label">Departamento</label>
            <select v-model="form.department_id" class="form-select">
              <option value="">Selecione...</option>
              <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
            </select>
          </div>
          <div>
            <label class="form-label">Cargo</label>
            <select v-model="form.position_id" class="form-select">
              <option value="">Selecione...</option>
              <option v-for="p in positions" :key="p.id" :value="p.id">{{ p.title }}</option>
            </select>
          </div>
          <div>
            <label class="form-label">Salário (R$)</label>
            <input v-model="form.salary" type="number" min="0" step="0.01" class="form-input" />
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-body">
          <label class="form-label">Observações</label>
          <textarea v-model="form.notes" class="form-input" rows="4"></textarea>
        </div>
      </div>

      <div class="flex justify-end gap-3">
        <button @click="router.back()" class="btn btn-ghost">Cancelar</button>
        <button @click="save" :disabled="saving" class="btn btn-primary">
          {{ saving ? 'Salvando...' : (isEdit ? 'Salvar Alterações' : 'Criar Funcionário') }}
        </button>
      </div>
    </template>
  </div>
</template>
