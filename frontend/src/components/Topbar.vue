<!-- src/components/Topbar.vue -->
<script setup>
import { CalendarDays, Bell, LogOut, Menu, PanelLeftClose, PanelLeftOpen, X } from 'lucide-vue-next'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'

const props = defineProps({
  collapsed: { type: Boolean, default: false },
  currentRole: { type: String, default: 'admin' },
  user: { type: Object, default: null },
})

const emit = defineEmits(['open-mobile', 'toggle-collapse', 'logout'])

const showLogoutConfirm = ref(false)

const displayName = computed(
  () =>
    props.user?.nama_lengkap ||
    props.user?.nama ||
    props.user?.name ||
    props.user?.username ||
    (props.currentRole === 'petugas'
      ? 'Petugas Operasional'
      : props.currentRole === 'owner'
        ? 'Owner Executive'
        : 'Administrator')
)

const displayInitials = computed(
  () =>
    displayName.value
      .split(' ')
      .filter(Boolean)
      .slice(0, 2)
      .map((part) => part[0]?.toUpperCase())
      .join('') || 'PF'
)

const roleBadge = computed(() => {
  if (props.currentRole === 'petugas') {
    return { text: 'Petugas', cls: 'bg-sky-100 text-sky-800' }
  }
  if (props.currentRole === 'owner') {
    return { text: 'Owner', cls: 'bg-[#F3E8E2] text-[#8C4A32]' }
  }
  return { text: 'Admin', cls: 'bg-[#D5EC96] text-[#50631D]' }
})

const formattedToday = computed(() =>
  new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  }).format(new Date())
)

const openLogoutModal = () => {
  showLogoutConfirm.value = true
}

const closeLogoutModal = () => {
  showLogoutConfirm.value = false
}

const confirmLogout = () => {
  showLogoutConfirm.value = false
  emit('logout')
}

const handleKeyDown = (event) => {
  if (event.key === 'Escape' && showLogoutConfirm.value) {
    closeLogoutModal()
  }
}

onMounted(() => {
  window.addEventListener('keydown', handleKeyDown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleKeyDown)
})
</script>

<template>
  <header class="sticky top-0 z-30 flex h-[65px] w-full items-center justify-between gap-3 border-b border-[#E2E8F0] bg-[#FFFFFF] px-4 lg:px-6">
    <!-- Kiri: Toggle Sidebar + Tanggal -->
    <div class="flex min-w-0 items-center gap-2">
      <button
        type="button"
        @click="emit('open-mobile')"
        class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] text-[#475569] transition-colors hover:border-olive hover:text-olive lg:hidden"
        aria-label="Buka menu"
      >
        <Menu :size="15" />
      </button>

      <button
        type="button"
        @click="emit('toggle-collapse')"
        :title="collapsed ? 'Buka sidebar' : 'Tutup sidebar'"
        class="hidden h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] text-[#475569] transition-colors hover:border-olive hover:text-olive lg:inline-flex"
      >
        <PanelLeftOpen v-if="collapsed" :size="15" />
        <PanelLeftClose v-else :size="15" />
      </button>

      <div class="inline-flex shrink-0 items-center gap-2 rounded-full border border-[#E2E8F0] bg-[#F8FAFC] px-3.5 py-1.5 text-[10.5px] font-medium text-[#475569]">
        <CalendarDays :size="13" class="shrink-0 text-olive" />
        <span class="whitespace-nowrap capitalize">{{ formattedToday }}</span>
      </div>
    </div>

    <!-- Kanan: Notif + Profil Akun Login + Logout -->
    <div class="flex shrink-0 items-center gap-2.5">
      <button
        type="button"
        class="relative flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full border border-[#E2E8F0] bg-[#FFFFFF] text-[#475569] transition-colors hover:border-olive hover:text-olive"
        aria-label="Notifikasi"
      >
        <Bell :size="14" />
        <span class="absolute right-1.5 top-1.5 h-1.5 w-1.5 rounded-full bg-olive" />
      </button>

      <div class="flex shrink-0 items-center gap-2 rounded-full border border-[#E2E8F0] bg-[#FFFFFF] py-2 pt-3 pl-1.5 pr-4">
        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#161F00] text-[10px] font-bold text-white">
          {{ displayInitials }}
        </span>
        <div class="hidden text-left sm:block">
          <p class="whitespace-nowrap text-[11px] font-bold leading-1 text-[#0F172A]">{{ displayName }}</p>
          <span
            :class="[
              'inline-block rounded-full px-2 py-0.5 text-[8.5px] font-bold',
              roleBadge.cls,
            ]"
          >
            {{ roleBadge.text }}
          </span>
        </div>
      </div>

      <button
        type="button"
        @click="openLogoutModal"
        title="Keluar sistem"
        class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full border border-[#E2E8F0] bg-[#FFFFFF] text-[#64748B] transition-colors hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600"
      >
        <LogOut :size="14" />
      </button>
    </div>
  </header>

  <!-- Modal Konfirmasi Logout -->
  <Teleport to="body">
    <Transition
      enter-active-class="transition-opacity duration-200"
      enter-from-class="opacity-0"
      leave-active-class="transition-opacity duration-150"
      leave-to-class="opacity-0"
    >
      <div
        v-if="showLogoutConfirm"
        class="fixed inset-0 z-70 flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="topbar-logout-modal-title"
      >
        <div
          @click="closeLogoutModal"
          class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"
        />

        <div class="relative z-10 w-full max-w-sm rounded-[24px] border border-[#E2E8F0] bg-white p-6 shadow-xl">
          <div class="flex items-start justify-between gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-rose-50 text-rose-600">
              <LogOut :size="18" />
            </span>
            <button
              type="button"
              @click="closeLogoutModal"
              aria-label="Tutup modal"
              class="cursor-pointer rounded-xl border border-[#E2E8F0] p-1.5 text-[#64748B] transition-colors hover:border-rose-200 hover:text-rose-600"
            >
              <X :size="14" />
            </button>
          </div>

          <h3 id="topbar-logout-modal-title" class="mt-4 text-base font-extrabold text-[#0F172A]">
            Keluar dari Sesi?
          </h3>
          <p class="mt-1.5 text-xs leading-relaxed text-[#64748B]">
            Kamu akan keluar dari akun <strong class="text-[#0F172A]">{{ displayName }}</strong>
            (<span class="font-semibold text-olive">{{ roleBadge.text }}</span>). Pastikan pekerjaan atau transaksi aktifmu sudah tersimpan.
          </p>

          <div class="mt-6 flex items-center justify-end gap-2.5">
            <button
              type="button"
              @click="closeLogoutModal"
              class="cursor-pointer rounded-full border border-[#E2E8F0] bg-white px-4 py-2 text-xs font-semibold text-[#475569] transition-colors hover:bg-slate-50"
            >
              Batal
            </button>
            <button
              type="button"
              @click="confirmLogout"
              class="cursor-pointer rounded-full bg-rose-600 px-5 py-2 text-xs font-bold text-white transition-colors hover:bg-rose-700"
            >
              Ya, Keluar
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>