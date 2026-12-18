import axios from 'axios'
import { useGlobalLoading } from '../composables/useGlobalLoading'

const { startLoading, stopLoading } = useGlobalLoading()

const LOADING_METHODS = new Set(['get', 'post', 'put', 'patch'])

const shouldShowLoading = (config = {}) => {
  if (config.skipGlobalLoading) return false
  const method = String(config.method || '').toLowerCase()
  return LOADING_METHODS.has(method)
}

const getLoadingMessage = (config = {}) => {
  if (config.loadingText) return config.loadingText

  const method = String(config.method || '').toLowerCase()
  if (method === 'get') return 'Memuat data...'
  if (method === 'post') return 'Menyimpan data...'
  if (method === 'put' || method === 'patch') return 'Memperbarui data...'
  return 'Memuat data...'
}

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

    if (shouldShowLoading(config)) {
      config.__trackedLoading = true
      startLoading(getLoadingMessage(config))
    } else {
      config.__trackedLoading = false
    }

    return config
  },
  (error) => {
    if (error.config?.__trackedLoading) {
      stopLoading()
    }
    return Promise.reject(error)
  }
)

api.interceptors.response.use(
  (response) => {
    if (response.config?.__trackedLoading) {
      stopLoading()
    }
    return response
  },
  (error) => {
    if (error.config?.__trackedLoading) {
      stopLoading()
    }
    if (error.response?.status === 401) {
      clearAuthStorage()
    }
    return Promise.reject(error)
  }
)

export default api