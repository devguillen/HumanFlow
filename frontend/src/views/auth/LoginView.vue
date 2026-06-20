<template>
  <div class="min-h-screen bg-gradient-to-br from-primary-900 via-primary-800 to-primary-700 flex items-center justify-center p-4">
    <!-- Background pattern -->
    <div class="absolute inset-0 opacity-10 login-bg-pattern"></div>

    <div class="relative w-full max-w-md">
      <!-- Card -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl p-8">
        <!-- Logo -->
        <div class="text-center mb-8">
          <div class="inline-flex items-center justify-center w-16 h-16 bg-primary-600 rounded-2xl shadow-lg mb-4">
            <span class="text-white font-bold text-2xl">HF</span>
          </div>
          <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">HumanFlow</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Sistema de Gestão de RH</p>
        </div>

        <!-- Form -->
        <form @submit.prevent="handleLogin" class="space-y-5">
          <div>
            <label for="email" class="form-label">E-mail corporativo</label>
            <input
              id="email"
              v-model="form.email"
              type="email"
              autocomplete="email"
              required
              :class="['form-input', errors.email && 'border-red-500 focus:ring-red-500']"
              placeholder="seu@email.com.br"
            />
            <p v-if="errors.email" class="form-error">{{ errors.email[0] }}</p>
          </div>

          <div>
            <div class="flex items-center justify-between mb-1">
              <label for="password" class="form-label">Senha</label>
              <a href="#" class="text-xs text-primary-600 hover:underline">Esqueceu a senha?</a>
            </div>
            <div class="relative">
              <input
                id="password"
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                autocomplete="current-password"
                required
                :class="['form-input pr-10', errors.password && 'border-red-500']"
                placeholder="••••••••"
              />
              <button
                type="button"
                @click="showPassword = !showPassword"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
              >
                <EyeIcon v-if="!showPassword" class="w-4 h-4" />
                <EyeSlashIcon v-else class="w-4 h-4" />
              </button>
            </div>
            <p v-if="errors.password" class="form-error">{{ errors.password[0] }}</p>
          </div>

          <!-- Error -->
          <div v-if="loginError" class="rounded-lg bg-red-50 dark:bg-red-900/20 p-3 border border-red-200 dark:border-red-800">
            <p class="text-sm text-red-700 dark:text-red-400 flex items-center gap-2">
              <ExclamationCircleIcon class="w-4 h-4 flex-shrink-0" />
              {{ loginError }}
            </p>
          </div>

          <button
            type="submit"
            :disabled="loading"
            class="btn-primary w-full justify-center py-2.5"
          >
            <span v-if="loading" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" />
            <span v-else>Entrar</span>
          </button>
        </form>

        <!-- Demo accounts -->
        <div class="mt-6 p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
          <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 mb-2">Contas de demonstração</p>
          <div class="space-y-1">
            <button
              v-for="account in demoAccounts"
              :key="account.email"
              @click="fillDemo(account)"
              class="w-full text-left px-3 py-1.5 rounded text-xs text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors flex items-center justify-between"
            >
              <span>{{ account.label }}</span>
              <span class="font-mono text-gray-400">{{ account.email }}</span>
            </button>
          </div>
          <p class="text-xs text-gray-400 mt-2">Senha: Password@123</p>
        </div>
      </div>

      <p class="text-center text-xs text-primary-200 mt-6">
        &copy; {{ new Date().getFullYear() }} HumanFlow — Enterprise HR System
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { EyeIcon, EyeSlashIcon, ExclamationCircleIcon } from '@heroicons/vue/24/outline'
import { useAuthStore } from '@/stores/auth'
import { useToast } from 'vue-toastification'

const auth   = useAuthStore()
const router = useRouter()
const route  = useRoute()
const toast  = useToast()

const form = ref({ email: '', password: '' })
const loading      = ref(false)
const loginError   = ref('')
const showPassword = ref(false)
const errors       = ref<Record<string, string[]>>({})

const demoAccounts = [
  { label: 'Administrador', email: 'admin@humanflow.com.br' },
  { label: 'RH',            email: 'rh@humanflow.com.br' },
  { label: 'Gestor',        email: 'gestor@humanflow.com.br' },
  { label: 'Colaborador',   email: 'colaborador@humanflow.com.br' },
]

function fillDemo(account: { email: string }) {
  form.value.email    = account.email
  form.value.password = 'Password@123'
}

async function handleLogin() {
  loading.value    = true
  loginError.value = ''
  errors.value     = {}

  try {
    await auth.login(form.value.email, form.value.password)
    toast.success(`Bem-vindo(a), ${auth.user?.name}!`)
    const redirect = (route.query.redirect as string) ?? '/dashboard'
    router.push(redirect)
  } catch (err: unknown) {
    const e = err as { response?: { status: number; data?: { message?: string; errors?: Record<string, string[]> } } }
    if (e.response?.status === 422) {
      errors.value     = e.response.data?.errors ?? {}
      loginError.value = e.response.data?.message ?? 'Credenciais inválidas.'
    } else if (e.response?.status === 423) {
      loginError.value = 'Conta bloqueada temporariamente. Tente novamente em 30 minutos.'
    } else {
      loginError.value = e.response?.data?.message ?? 'Erro ao fazer login. Tente novamente.'
    }
  } finally {
    loading.value = false
  }
}
</script>
