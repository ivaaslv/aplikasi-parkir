import axios from 'axios'
import { useGlobalLoading } from '../composables/useGlobalLoading'

const { startLoading, stopLoading } = useGlobalLoading()

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

export function getStoredToken() {
  return sessionStorage.getItem('token') || localStorage.getItem('token') || null
}

export function clearAuthStorage() {
  sessionStorage.removeItem('token')
  sessionStorage.removeItem('user')
  localStorage.removeItem('token')
  localStorage.removeItem('user')
}

api.interceptors.request.use(
  (config) => {
    const token = getStoredToken()
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }

    if (!config.skipGlobalLoading) {
      startLoading(config.loadingText || 'Loading...')
    }
    return config
  },
  (error) => {
    stopLoading()
    return Promise.reject(error)
  }
)

api.interceptors.response.use(
  (response) => {
    if (!response.config?.skipGlobalLoading) {
      stopLoading()
    }
    return response
  },
  (error) => {
    if (!error.config?.skipGlobalLoading) {
      stopLoading()
    }
    if (error.response?.status === 401) {
      clearAuthStorage()
    }
    return Promise.reject(error)
  }
)

export default api