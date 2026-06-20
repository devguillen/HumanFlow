import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { authApi } from '@/api/auth'
import type { User } from '@/types'

export const useAuthStore = defineStore('auth', () => {
  const user  = ref<User | null>(null)
  const token = ref<string | null>(localStorage.getItem('hf_token'))

  const isAuthenticated = computed(() => !!token.value && !!user.value)
  const hasRole         = (role: string) => user.value?.roles?.includes(role) ?? false
  const hasPermission   = (perm: string) => user.value?.permissions?.includes(perm) ?? false
  const hasAnyRole      = (roles: string[]) => roles.some(r => hasRole(r))

  async function login(email: string, password: string) {
    const { data } = await authApi.login(email, password)
    token.value = data.token
    user.value  = data.user
    localStorage.setItem('hf_token', data.token)
    return data
  }

  async function fetchUser() {
    try {
      const { data } = await authApi.me()
      user.value = data.user
    } catch {
      logout()
    }
  }

  async function logout() {
    try {
      await authApi.logout()
    } finally {
      user.value  = null
      token.value = null
      localStorage.removeItem('hf_token')
    }
  }

  async function init() {
    if (token.value && !user.value) {
      await fetchUser()
    }
  }

  return {
    user, token, isAuthenticated,
    hasRole, hasPermission, hasAnyRole,
    login, logout, fetchUser, init,
  }
})
