import { computed, ref } from 'vue'

const activeCount = ref(0)
const loadingText = ref('Memuat data...')
const isClosingGrace = ref(false)

let hideTimer = null
const HIDE_DELAY_MS = 180

export function useGlobalLoading() {
  const isGlobalLoading = computed(
    () => activeCount.value > 0 || isClosingGrace.value
  )

  const startLoading = (text = 'Memuat data...') => {
    if (hideTimer) {
      clearTimeout(hideTimer)
      hideTimer = null
    }
    isClosingGrace.value = false
    loadingText.value = text
    activeCount.value += 1
  }

  const stopLoading = () => {
    activeCount.value = Math.max(0, activeCount.value - 1)

    if (activeCount.value === 0) {
      isClosingGrace.value = true
      if (hideTimer) clearTimeout(hideTimer)

      hideTimer = setTimeout(() => {
        if (activeCount.value === 0) {
          isClosingGrace.value = false
          loadingText.value = 'Memuat data...'
        }
        hideTimer = null
      }, HIDE_DELAY_MS)
    }
  }

  const withLoading = async (asyncFn, text = 'Memuat data...') => {
    startLoading(text)
    try {
      return await asyncFn()
    } finally {
      stopLoading()
    }
  }

  return {
    isGlobalLoading,
    loadingText,
    activeCount,
    startLoading,
    stopLoading,
    withLoading,
  }
}