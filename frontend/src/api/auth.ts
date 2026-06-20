import http from './http'
import type { User } from '@/types'

export const authApi = {
  login(email: string, password: string) {
    return http.post<{ token: string; expires_at: string; user: User }>('/auth/login', {
      email,
      password,
      device_name: 'web',
    })
  },

  me() {
    return http.get<{ user: User }>('/auth/me')
  },

  logout() {
    return http.post('/auth/logout')
  },

  refresh() {
    return http.post<{ token: string; expires_at: string }>('/auth/refresh')
  },
}
