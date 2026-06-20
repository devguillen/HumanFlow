import axios from 'axios'
import { useToast } from 'vue-toastification'
import router from '@/router'

const http = axios.create({
  baseURL: import.meta.env.VITE_API_URL ?? '/api/v1',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
  timeout: 30_000,
})

// Attach token
http.interceptors.request.use((config) => {
  const token = localStorage.getItem('hf_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

// Handle responses
http.interceptors.response.use(
  (response) => response,
  (error) => {
    const toast = useToast()
    const { response } = error

    if (!response) {
      toast.error('Erro de conexão. Verifique sua internet.')
      return Promise.reject(error)
    }

    switch (response.status) {
      case 401:
        localStorage.removeItem('hf_token')
        router.push({ name: 'login' })
        break
      case 403:
        toast.error('Você não tem permissão para realizar esta ação.')
        break
      case 422:
        // Handled by forms
        break
      case 429:
        toast.warning('Muitas requisições. Aguarde um momento.')
        break
      case 500:
        toast.error('Erro interno do servidor. Tente novamente.')
        break
    }

    return Promise.reject(error)
  }
)

export default http
