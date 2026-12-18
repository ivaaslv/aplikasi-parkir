<script setup>
import { Loader2 } from 'lucide-vue-next'
import { ref, watch } from 'vue'
import { useGlobalLoading } from '../composables/useGlobalLoading'
import loadingGif from '../assets/Loading.gif'

defineProps({
  gifSrc: {
    type: String,
    default: loadingGif,
  },
})

const { isGlobalLoading, loadingText } = useGlobalLoading()
const gifFailed = ref(false)

watch(isGlobalLoading, (val) => {
  if (val) {
    gifFailed.value = false
  }
})
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-150 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-200 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="isGlobalLoading"
        class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-950/80 px-4 backdrop-blur-xs"
        role="status"
        aria-live="polite"
      >
        <div
          class="flex w-full max-w-xs flex-col items-center gap-3.5 rounded-3xl p-6 text-center"
        >
          <!-- GIF + Fallback Spinner -->
          <img
            v-if="gifSrc && !gifFailed"
            :src="gifSrc"
            alt="Sedang memuat"
            @error="gifFailed = true"
            class="h-32 w-32 object-cover"
          />

       

          <!-- Teks Status -->
          <div>
            <p class="text-xs font-extrabold text-[#ffffff] dark:text-slate-100">
              {{ loadingText }}
            </p>
            <p class="mt-0.5 text-[11px] text-white/80 dark:text-slate-300">
              Mohon tunggu sebentar...
            </p>
          </div>

          <!-- Loading Bar di Dalam Pop-Up -->
          <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#E2E8F0] dark:bg-slate-800">
            <div
              class="parkflow-popup-bar h-full w-1/2 rounded-full bg-[#84A92C] dark:bg-[#C8E86B]"
            />
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
@keyframes parkflowPopupSlide {
  0% {
    transform: translateX(-110%);
  }
  50% {
    transform: translateX(85%);
  }
  100% {
    transform: translateX(220%);
  }
}

.parkflow-popup-bar {
  animation: parkflowPopupSlide 1.1s cubic-bezier(0.4, 0, 0.2, 1) infinite;
}
</style>