<script setup>
import {
  UserRound,
  Lock,
  Eye,
  EyeOff,
  Info,
  ArrowRight,
  Users,
  FileText,
  ArrowLeft,
  Car,
  KeyRound,
  X,
  Loader2,
} from 'lucide-vue-next'
import { AnimatePresence, motion } from 'motion-v'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api, { clearAuthStorage } from '../services/api'
import { roleHomeMap } from '../router'
import { useTheme } from '../composables/useTheme'
import parkingHeroPhoto from '../assets/login-image.jpg'
import parkflowLogo from '../assets/logo.svg'

const REMEMBER_USERNAME_KEY = 'parkflow_remembered_username'

const router = useRouter()
const route = useRoute()
useTheme()

const username = ref('')
const password = ref('')
const showPassword = ref(false)
const rememberMe = ref(false)
const showForgotModal = ref(false)
const selectedRole = ref('')
const statusMessage = ref('')
const errorMessage = ref('')
const isSubmitting = ref(false)

const quickRoles = [
  { id: 'admin', label: 'Admin', sampleUser: 'admin', icon: UserRound },
  { id: 'petugas', label: 'Petugas', sampleUser: 'petugas', icon: Users },
  { id: 'owner', label: 'Owner', sampleUser: 'owner', icon: FileText },
]

const targetResetUsername = computed(() =>
  username.value.trim() ? username.value.trim() : 'akun kamu'
)

const fillRole = (role) => {
  if (isSubmitting.value) return
  selectedRole.value = role.id
  username.value = role.sampleUser
  errorMessage.value = ''
  statusMessage.value = `Username "${role.sampleUser}" terisi. Masukkan kata sandi lalu klik Masuk ke Sistem.`
}

const openForgotModal = () => {
  if (isSubmitting.value) return
  errorMessage.value = ''
  showForgotModal.value = true
}

const closeForgotModal = () => {
  showForgotModal.value = false
}

const handleKeyDown = (event) => {
  if (event.key === 'Escape' && showForgotModal.value) {
    closeForgotModal()
  }
}

const handleSubmit = async () => {
  if (isSubmitting.value) return
  errorMessage.value = ''
  statusMessage.value = ''

  if (!username.value.trim() || !password.value) {
    errorMessage.value = 'Username dan kata sandi wajib diisi.'
    return
  }

  isSubmitting.value = true
  try {
    const cleanUsername = username.value.trim()
    const { data } = await api.post('/auth/login', {
      username: cleanUsername,
      password: password.value,
      remember: rememberMe.value,
    })

    const token = data.access_token
    const user = data.user

    if (!token || !user) {
      errorMessage.value = 'Respons login tidak valid dari server.'
      isSubmitting.value = false
      return
    }

    clearAuthStorage()

    if (rememberMe.value) {
      localStorage.setItem(REMEMBER_USERNAME_KEY, cleanUsername)
      localStorage.setItem('token', token)
      localStorage.setItem('user', JSON.stringify(user))
    } else {
      localStorage.removeItem(REMEMBER_USERNAME_KEY)
      sessionStorage.setItem('token', token)
      sessionStorage.setItem('user', JSON.stringify(user))
    }

    statusMessage.value = data.message || 'Login berhasil, menyiapkan dasbor...'
    await new Promise((resolve) => setTimeout(resolve, 1600))
    const targetPath =
      (typeof route.query.redirect === 'string' && route.query.redirect) ||
      roleHomeMap[user.role] ||
      '/admin/dashboard'

    await router.push(targetPath)
  } catch (err) {
    errorMessage.value =
      err.response?.data?.message ||
      'Gagal terhubung ke server. Pastikan backend berjalan dan CORS sudah diizinkan.'
    isSubmitting.value = false
  }
}

onMounted(() => {
  const savedUsername = localStorage.getItem(REMEMBER_USERNAME_KEY)
  if (savedUsername) {
    username.value = savedUsername
    rememberMe.value = true
  }
  window.addEventListener('keydown', handleKeyDown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleKeyDown)
})
</script>

<template>
  <div class="relative min-h-screen bg-[#FFFFFF] text-[#0F172A] transition-colors duration-200 dark:bg-slate-900 dark:text-slate-100">
    <!-- Overlay Loading Saat Autentikasi & Pengalihan -->
    <AnimatePresence>
      <motion.div
        v-if="isSubmitting"
        :initial="{ opacity: 0 }"
        :animate="{ opacity: 1 }"
        :exit="{ opacity: 0 }"
        :transition="{ duration: 0.16 }"
        class="fixed inset-0 z-40 flex items-center justify-center bg-slate-900/35 p-4 backdrop-blur-[2px] dark:bg-slate-950/60"
      >
        <div class="flex items-center gap-3.5 rounded-2xl border border-[#E2E8F0] bg-white px-5 py-4 shadow-xl dark:border-slate-700 dark:bg-slate-800">
          <Loader2 :size="20" class="animate-spin text-olive dark:text-[#B5D85A]" />
          <div>
            <p class="text-xs font-extrabold text-[#0F172A] dark:text-slate-100">
              {{ statusMessage || 'Memverifikasi akun...' }}
            </p>
            <p class="text-[11px] text-[#64748B] dark:text-slate-300">
              Mohon tunggu sebentar
            </p>
          </div>
        </div>
      </motion.div>
    </AnimatePresence>

    <div class="mx-auto flex min-h-screen max-w-[1280px] flex-col justify-between px-5 py-6 sm:px-8 lg:px-10">
      <div class="flex items-center justify-between">
        <button
          type="button"
          :disabled="isSubmitting"
          @click="router.push('/')"
          class="group inline-flex cursor-pointer items-center gap-2 rounded-full border border-[#E2E8F0] bg-[#F8FAFC] px-4 py-2 text-xs font-semibold text-[#475569] transition-colors hover:border-olive hover:text-olive disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700/80 dark:bg-slate-800/90 dark:text-slate-200 dark:hover:border-[#94B83D] dark:hover:text-lime-200"
        >
          <ArrowLeft :size="14" class="transition-transform duration-200 ease-out group-hover:-translate-x-0.5" />
          <span>Kembali ke Beranda</span>
        </button>

        <span class="hidden items-center gap-1.5 rounded-full border border-[#E2E8F0] px-3 py-1.5 text-[11px] font-medium text-[#64748B] dark:border-slate-700/80 dark:text-slate-300 sm:inline-flex">
          <img :src="parkflowLogo" alt="ParkFlow" class="h-5 w-5" />
          ParkFlow
        </span>
      </div>

      <div class="my-6 grid items-center gap-8 lg:grid-cols-[3fr_2fr] lg:gap-10">
        <motion.div
          :initial="{ opacity: 0, y: 12 }"
          :animate="{ opacity: 1, y: 0 }"
          :transition="{ duration: 0.35, ease: [0.22, 1, 0.36, 1] }"
          class="mx-auto w-full max-w-[400px] will-change-transform"
        >
          <div class="flex flex-col items-center text-center">
            <div class="relative mb-3.5">
              <div class="flex h-14 w-14 items-center justify-center text-2xl font-extrabold text-olive shadow-2xs dark:text-[#B5D85A]">
                <img :src="parkflowLogo" alt="ParkFlow" class="h-16 w-16" />
              </div>
            </div>

            <h1 class="text-2xl font-extrabold tracking-tight text-[#0F172A] dark:text-slate-100 sm:text-[26px]">
              Log in ke ParkFlow
            </h1>
            <p class="mt-1 text-xs text-[#64748B] dark:text-slate-300">
              Sistem Operasional Parkir Terpadu
            </p>
          </div>

          <form @submit.prevent="handleSubmit" class="mt-6 space-y-4">
            <div>
              <label for="username" class="mb-1.5 block text-xs font-semibold text-[#334155] dark:text-slate-200">
                Username Akun
              </label>
              <div class="relative flex items-center">
                <UserRound :size="16" class="pointer-events-none absolute left-4 text-[#94A3B8] dark:text-slate-400" />
                <input
                  id="username"
                  v-model="username"
                  type="text"
                  :disabled="isSubmitting"
                  autocomplete="username"
                  placeholder="admin / petugas / owner"
                  class="w-full rounded-full border border-[#E2E8F0] bg-[#FFFFFF] py-3 pl-10 pr-4 text-xs text-[#0F172A] placeholder:text-[#94A3B8] transition-colors focus:border-olive focus:outline-none disabled:opacity-60 dark:border-slate-600 dark:bg-slate-800/90 dark:text-slate-100 dark:placeholder:text-slate-400 dark:focus:border-[#94B83D]"
                />
              </div>
            </div>

            <div>
              <div class="mb-1.5 flex items-center justify-between">
                <label for="password" class="block text-xs font-semibold text-[#334155] dark:text-slate-200">
                  Kata Sandi
                </label>
                <button
                  type="button"
                  :disabled="isSubmitting"
                  @click="openForgotModal"
                  class="cursor-pointer text-[11px] font-semibold text-olive hover:underline disabled:opacity-50 dark:text-[#B5D85A]"
                >
                  Lupa sandi?
                </button>
              </div>
              <div class="relative flex items-center">
                <Lock :size="16" class="pointer-events-none absolute left-4 text-[#94A3B8] dark:text-slate-400" />
                <input
                  id="password"
                  v-model="password"
                  :type="showPassword ? 'text' : 'password'"
                  :disabled="isSubmitting"
                  autocomplete="current-password"
                  placeholder="••••••••••••"
                  class="w-full rounded-full border border-[#E2E8F0] bg-[#FFFFFF] py-3 pl-10 pr-11 text-xs text-[#0F172A] placeholder:text-[#94A3B8] transition-colors focus:border-olive focus:outline-none disabled:opacity-60 dark:border-slate-600 dark:bg-slate-800/90 dark:text-slate-100 dark:placeholder:text-slate-400 dark:focus:border-[#94B83D]"
                />
                <button
                  type="button"
                  :disabled="isSubmitting"
                  @click="showPassword = !showPassword"
                  class="absolute right-3.5 cursor-pointer rounded-full p-1 text-[#64748B] transition-colors hover:text-olive disabled:opacity-50 dark:text-slate-300 dark:hover:text-lime-200"
                  aria-label="Tampilkan atau sembunyikan kata sandi"
                >
                  <EyeOff v-if="showPassword" :size="16" />
                  <Eye v-else :size="16" />
                </button>
              </div>
            </div>

            <div class="flex items-center justify-between px-1">
              <label class="inline-flex cursor-pointer select-none items-center gap-2 text-xs text-[#475569] dark:text-slate-300">
                <input
                  v-model="rememberMe"
                  type="checkbox"
                  :disabled="isSubmitting"
                  class="h-4 w-4 cursor-pointer rounded border-[#CBD5E1] accent-[#50631D] dark:border-slate-600"
                />
                <span>Remember me</span>
              </label>
              <span class="text-[10.5px] text-[#94A3B8] dark:text-slate-400">
                {{ rememberMe ? 'Sesi disimpan di browser' : 'Sesi berlaku selama tab aktif' }}
              </span>
            </div>

            <div class="flex items-center gap-3 rounded-2xl border border-[#E2E8F0]/80 bg-[#F4F8EA]/70 px-3.5 py-2.5 text-[11px] leading-4 text-[#475569] dark:border-slate-700/80 dark:bg-slate-800/90 dark:text-slate-300">
              <Info :size="15" class="shrink-0 text-olive dark:text-[#B5D85A]" />
              <span>Sistem otomatis mengarahkan ke dashboard berdasarkan role akun</span>
            </div>

            <button
              type="submit"
              :disabled="isSubmitting"
              class="group mt-2 flex w-full cursor-pointer items-center justify-center gap-2 rounded-full bg-olive px-6 py-3.5 text-xs font-bold text-white shadow-2xs transition-colors hover:bg-olive-dark disabled:cursor-not-allowed disabled:opacity-75"
            >
              <Loader2 v-if="isSubmitting" :size="16" class="animate-spin" />
              <span>{{ isSubmitting ? 'Sedang masuk...' : 'Masuk ke Sistem' }}</span>
              <ArrowRight
                v-if="!isSubmitting"
                :size="15"
                class="transition-transform duration-200 ease-out group-hover:translate-x-1"
              />
            </button>

            <p v-if="errorMessage" class="text-center text-[11px] font-semibold text-rose-600 dark:text-rose-300">
              {{ errorMessage }}
            </p>
            <p v-else-if="statusMessage" class="text-center text-[11px] font-medium text-olive dark:text-[#B5D85A]">
              {{ statusMessage }}
            </p>
          </form>

          <div class="mt-6 pt-1">
            <p class="text-center text-[10px] font-bold tracking-[0.14em] text-[#94A3B8] dark:text-slate-400">
              AKSES CEPAT SIMULATOR ROLE
            </p>

            <div class="mt-3 grid grid-cols-3 gap-2.5">
              <button
                v-for="role in quickRoles"
                :key="role.id"
                type="button"
                :disabled="isSubmitting"
                @click="fillRole(role)"
                :class="[
                  'flex cursor-pointer items-center justify-center gap-1.5 rounded-full border px-3 py-2 text-xs font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-50',
                  selectedRole === role.id
                    ? 'border-olive bg-[#D5EC96]/55 text-olive dark:border-[#94B83D] dark:bg-lime-900/50 dark:text-lime-200'
                    : 'border-[#E2E8F0] bg-[#FFFFFF] text-[#334155] hover:border-olive/50 hover:text-olive dark:border-slate-700/80 dark:bg-slate-800/90 dark:text-slate-200 dark:hover:border-[#94B83D] dark:hover:text-lime-200'
                ]"
              >
                <component :is="role.icon" :size="14" class="shrink-0 text-olive dark:text-[#B5D85A]" />
                <span>{{ role.label }}</span>
              </button>
            </div>
          </div>
        </motion.div>

        <div class="hidden lg:block">
          <div class="relative aspect-[4/5] max-h-[560px] w-full overflow-hidden rounded-[24px] border border-[#E2E8F0] bg-[#F8FAFC] dark:border-slate-700/80 dark:bg-slate-800/90">
            <img
              :src="parkingHeroPhoto"
              alt="Area parkir teratur ParkFlow"
              class="block h-full w-full object-cover object-center"
            />
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-900/55 via-transparent to-transparent" />
            <div class="absolute bottom-4 left-4 right-4 flex items-center justify-between gap-3 rounded-2xl border border-white/30 bg-white/90 px-4 py-3 dark:border-slate-700/80 dark:bg-slate-900/90">
              <div>
                <p class="text-xs font-bold text-[#0F172A] dark:text-slate-100">Pemantauan Slot &amp; Karcis Barcode</p>
                <p class="text-[11px] text-[#64748B] dark:text-slate-300">Akses terpusat untuk Admin, Petugas, dan Owner</p>
              </div>
              <span class="shrink-0 rounded-full bg-[#D5EC96] px-3 py-1 text-[10px] font-bold text-olive dark:bg-lime-900/60 dark:text-lime-200">
                Real-Time
              </span>
            </div>
          </div>
        </div>
      </div>

      <p class="text-center text-[10px] text-[#94A3B8] dark:text-slate-400 lg:text-left">
        © 2026 ParkFlow Smart Parking Management
      </p>
    </div>

    <!-- Modal Informasi Lupa Kata Sandi -->
    <AnimatePresence>
      <div
        v-if="showForgotModal"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="forgot-password-title"
      >
        <motion.div
          :initial="{ opacity: 0 }"
          :animate="{ opacity: 1 }"
          :exit="{ opacity: 0 }"
          :transition="{ duration: 0.2 }"
          @click="closeForgotModal"
          class="fixed inset-0 bg-slate-900/45 backdrop-blur-xs dark:bg-slate-950/65"
        />

        <motion.div
          :initial="{ opacity: 0, scale: 0.94, y: 12 }"
          :animate="{ opacity: 1, scale: 1, y: 0 }"
          :exit="{ opacity: 0, scale: 0.95, y: 10 }"
          :transition="{ duration: 0.2 }"
          class="relative z-10 w-full max-w-md rounded-[24px] border border-[#E2E8F0] bg-white p-6 shadow-xl dark:border-slate-700 dark:bg-slate-800 will-change-transform"
        >
          <div class="flex items-start justify-between gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-[#F4F8EA] text-olive dark:bg-lime-900/50 dark:text-[#B5D85A]">
              <KeyRound :size="18" />
            </span>
            <button
              type="button"
              @click="closeForgotModal"
              aria-label="Tutup modal"
              class="cursor-pointer rounded-xl border border-[#E2E8F0] p-1.5 text-[#64748B] transition-colors hover:border-rose-200 hover:text-rose-600 dark:border-slate-600 dark:text-slate-300 dark:hover:border-rose-700 dark:hover:text-rose-300"
            >
              <X :size="14" />
            </button>
          </div>

          <h2 id="forgot-password-title" class="mt-4 text-base font-extrabold text-[#0F172A] dark:text-slate-100">
            Lupa Kata Sandi?
          </h2>
          <p class="mt-1.5 text-xs leading-relaxed text-[#64748B] dark:text-slate-300">
            Reset kata sandi untuk <strong class="text-[#0F172A] dark:text-slate-100">{{ targetResetUsername }}</strong> diproses oleh <strong class="text-[#0F172A] dark:text-slate-100">Admin Sistem</strong> melalui menu <strong class="text-olive dark:text-[#B5D85A]">Kelola Users</strong>.
          </p>

          <div class="mt-4 rounded-2xl border border-[#E2E8F0] bg-[#F8FAFC] p-3.5 text-[11px] leading-relaxed text-[#475569] dark:border-slate-700/80 dark:bg-slate-900 dark:text-slate-300">
            <p class="font-bold text-[#0F172A] dark:text-slate-100">Langkah reset:</p>
            <p class="mt-1">1. Hubungi Admin Sistem dan sebutkan username akun kamu.</p>
            <p>2. Admin akan memperbarui kata sandi akun kamu.</p>
            <p>3. Masuk kembali menggunakan kata sandi baru.</p>
          </div>

          <div class="mt-6 flex justify-end">
            <button
              type="button"
              @click="closeForgotModal"
              class="cursor-pointer rounded-full bg-olive px-5 py-2 text-xs font-bold text-white transition-colors hover:bg-olive-dark"
            >
              Mengerti
            </button>
          </div>
        </motion.div>
      </div>
    </AnimatePresence>
  </div>
</template>

<style scoped>
.text-olive {
  color: #50631D;
}
.dark .text-olive {
  color: #B5D85A;
}
.bg-olive {
  background-color: #50631D;
}
.dark .bg-olive {
  background-color: #6D8729;
}
.hover\:bg-olive-dark:hover {
  background-color: #3B4A14;
}
.dark .hover\:bg-olive-dark:hover {
  background-color: #50631D;
}
</style>