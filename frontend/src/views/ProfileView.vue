<script setup lang="ts">
import { ref, computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useToast } from 'vue-toastification'
import http from '@/api/http'

const auth = useAuthStore()
const toast = useToast()
const saving = ref(false)

const form = ref({
  name: auth.user?.name ?? '',
  email: auth.user?.email ?? '',
  current_password: '',
  password: '',
  password_confirmation: '',
})

const initials = computed(() => {
  return (auth.user?.name ?? 'U').split(' ').map(n => n[0]).slice(0, 2).join('').toUpperCase()
})

async function saveProfile() {
  saving.value = true
  try {
    await http.put('/profile', { name: form.value.name })
    toast.success('Perfil atualizado.')
  } catch {
    toast.error('Erro ao atualizar perfil.')
  } finally {
    saving.value = false
  }
}

async function changePassword() {
  if (form.value.password !== form.value.password_confirmation) {
    toast.error('As senhas não conferem.')
    return
  }
  saving.value = true
  try {
    await http.put('/profile/password', {
      current_password: form.value.current_password,
      password: form.value.password,
      password_confirmation: form.value.password_confirmation,
    })
    toast.success('Senha alterada com sucesso.')
    form.value.current_password = ''
    form.value.password = ''
    form.value.password_confirmation = ''
  } catch {
    toast.error('Erro ao alterar senha.')
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="p-6 max-w-3xl mx-auto space-y-6">
    <h1 class="text-2xl font-bold text-gray-900">Meu Perfil</h1>

    <div class="card">
      <div class="card-body flex items-center gap-6">
        <div class="w-20 h-20 rounded-full bg-indigo-600 flex items-center justify-center text-white text-2xl font-bold">
          {{ initials }}
        </div>
        <div>
          <p class="text-xl font-semibold text-gray-900">{{ auth.user?.name }}</p>
          <p class="text-gray-500">{{ auth.user?.email }}</p>
          <div class="flex gap-2 mt-2">
            <span v-for="role in auth.user?.roles" :key="role" class="badge-blue">{{ role }}</span>
          </div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><h2 class="font-semibold">Informações Pessoais</h2></div>
      <div class="card-body space-y-4">
        <div>
          <label class="form-label">Nome</label>
          <input v-model="form.name" class="form-input" type="text" />
        </div>
        <div>
          <label class="form-label">E-mail</label>
          <input :value="form.email" class="form-input bg-gray-50" type="email" disabled />
        </div>
        <div class="flex justify-end">
          <button @click="saveProfile" :disabled="saving" class="btn btn-primary">
            {{ saving ? 'Salvando...' : 'Salvar' }}
          </button>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><h2 class="font-semibold">Alterar Senha</h2></div>
      <div class="card-body space-y-4">
        <div>
          <label class="form-label">Senha Atual</label>
          <input v-model="form.current_password" class="form-input" type="password" />
        </div>
        <div>
          <label class="form-label">Nova Senha</label>
          <input v-model="form.password" class="form-input" type="password" />
        </div>
        <div>
          <label class="form-label">Confirmar Nova Senha</label>
          <input v-model="form.password_confirmation" class="form-input" type="password" />
        </div>
        <div class="flex justify-end">
          <button @click="changePassword" :disabled="saving" class="btn btn-primary">
            {{ saving ? 'Salvando...' : 'Alterar Senha' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
