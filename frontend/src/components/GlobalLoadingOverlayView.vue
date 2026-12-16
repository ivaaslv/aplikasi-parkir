<script setup>
import { Loader2 } from 'lucide-vue-next'
import { ref, watch } from 'vue'
import { useGlobalLoading } from '../composables/useGlobalLoading'

defineProps({
  gifSrc: {
    type: String,
    default: '/loading-parkir.gif',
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
        class="fixed inset-0 z-[9999] flex flex-col items-center justify-center bg-slate-950/60 px-4 backdrop-blur-xs"
        role="status"
        aria-live="polite"
      >
        <div
          class="flex w-full max-w-xs flex-col items-center gap-3 rounded-3xl border border-white/15 bg-white/95 p-6 text-center shadow-2xl dark:border-slate-700 dark:bg-slate-900/95"
        >
          <img
            v-if="gifSrc && !gifFailed"
            :src="gifSrc"
            alt="Sedang memuat"
            @error="gifFailed = true"
            class="h-24 w-24 rounded-2xl object-cover shadow-xs"
          />

          <div
            v-else
            class="relative flex h-16 w-16 items-center justify-center rounded-2xl bg-[#EAF6C9] dark:bg-lime-900/50"
          >
            <Loader2
              :size="28"
              class="animate-spin text-[#50631D] dark:text-[#B5D85A]"
            />
          </div>

          <div>
            <p class="text-xs font-extrabold text-[#0F172A] dark:text-slate-100">
              {{ loadingText }}
            </p>
            <p class="mt-0.5 text-[11px] text-[#64748B] dark:text-slate-400">
              Mohon tunggu sebentar...
            </p>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>