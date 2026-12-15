// composables/useTheme.js
import { ref, watch } from 'vue'

const THEME_STORAGE_KEY = 'parkflow_theme_dark'

const getInitialDark = () => {
  if (typeof window === 'undefined') return false
  const saved = localStorage.getItem(THEME_STORAGE_KEY)
  if (saved !== null) return saved === 'true'
  return false
}

const isDark = ref(getInitialDark())

const applyThemeToDom = (dark) => {
  if (typeof document === 'undefined') return
  const root = document.documentElement
  root.classList.toggle('dark', Boolean(dark))
  root.style.colorScheme = dark ? 'dark' : 'light'
}

applyThemeToDom(isDark.value)

watch(
  isDark,
  (val) => {
    applyThemeToDom(val)
    try {
      localStorage.setItem(THEME_STORAGE_KEY, String(val))
    } catch {
      // Abaikan jika storage tidak tersedia
    }
  },
  { immediate: true }
)

export function useTheme() {
  const toggleTheme = () => {
    isDark.value = !isDark.value
  }

  const setTheme = (dark) => {
    isDark.value = Boolean(dark)
  }

  return {
    isDark,
    toggleTheme,
    setTheme,
  }
}