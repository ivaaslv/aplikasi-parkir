<script setup>
import {
  LayoutGrid,
  Users,
  Tag,
  SquareParking,
  CarFront,
  History,
  ClipboardList,
  LogIn,
  QrCode,
  ReceiptText,
  TrendingUp,
  FileBarChart2,
  Lock,
  LogOut,
  X,
  Car,
} from 'lucide-vue-next'
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import parkflowLogo from '../assets/logo.svg'

const SIDEBAR_SCROLL_KEY = 'parkflow_sidebar_scroll_top'

const props = defineProps({
  collapsed: { type: Boolean, default: false },
  mobileOpen: { type: Boolean, default: false },
  currentRole: { type: String, default: 'admin' },
  activeMenu: { type: String, default: '' },
  user: { type: Object, default: null },
})

const emit = defineEmits(['close-mobile', 'select-menu', 'logout'])

const route = useRoute()
const router = useRouter()

const navRef = ref(null)
const lockedToast = ref('')
const showLogoutConfirm = ref(false)
let toastTimer = null

const normalizedRole = computed(() =>
  String(props.currentRole || props.user?.role || 'admin').trim().toLowerCase()
)

const menuGroups = [
  {
    id: 'admin-group',
    title: 'ADMIN WORKSPACE',
    badge: 'Admin',
    badgeClass: 'bg-[#161F00] text-white dark:bg-slate-700 dark:text-slate-100',
    allowedRoles: ['admin'],
    items: [
      { id: 'dashboard-admin', label: 'Dashboard Admin', to: '/admin/dashboard', icon: LayoutGrid },
      { id: 'kelola-users', label: 'Kelola Users', to: '/admin/users', icon: Users },
      { id: 'kelola-tarif', label: 'Kelola Tarif', to: '/admin/tarif', icon: Tag },
      { id: 'kelola-area', label: 'Kelola Area Parkir', to: '/admin/area-parkir', icon: SquareParking },
      { id: 'kelola-kendaraan', label: 'Kelola Kendaraan', to: '/admin/kendaraan', icon: CarFront },
      { id: 'log-aktivitas', label: 'Log Aktivitas', to: '/admin/log-aktivitas', icon: History },
    ],
  },
  {
    id: 'petugas-group',
    title: 'OPERASIONAL',
    badge: 'Petugas',
    badgeClass: 'bg-[#D5EC96] text-[#50631D] dark:bg-lime-900/50 dark:text-lime-200',
    allowedRoles: ['petugas'],
    items: [
      { id: 'dashboard-petugas', label: 'Dashboard Petugas', to: '/petugas/dashboard', icon: ClipboardList },
      { id: 'area-parkir-petugas', label: 'Area Parkir', to: '/petugas/area-parkir', icon: SquareParking },
      { id: 'parkir-masuk', label: 'Parkir Masuk', to: '/petugas/parkir-masuk', icon: LogIn },
      { id: 'parkir-keluar', label: 'Parkir Keluar & Scan', to: '/petugas/parkir-keluar', icon: QrCode },
      { id: 'daftar-transaksi', label: 'Daftar Transaksi', to: '/petugas/transaksi', icon: ReceiptText },
    ],
  },
  {
    id: 'owner-group',
    title: 'EXECUTIVE',
    badge: 'Owner',
    badgeClass: 'bg-[#F3E8E2] text-[#8C4A32] dark:bg-amber-900/50 dark:text-amber-200',
    allowedRoles: ['owner'],
    items: [
      { id: 'dashboard-owner', label: 'Dashboard Owner', to: '/owner/dashboard', icon: TrendingUp },
      { id: 'laporan-pendapatan', label: 'Laporan Pendapatan', to: '/owner/laporan-pendapatan', icon: FileBarChart2 },
    ],
  },
]

const displayName = computed(
  () =>
    props.user?.nama_lengkap ||
    props.user?.nama ||
    props.user?.name ||
    props.user?.username ||
    (normalizedRole.value === 'petugas'
      ? 'Petugas Operasional'
      : normalizedRole.value === 'owner'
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

const roleLabel = computed(() => {
  if (normalizedRole.value === 'petugas') return 'Petugas'
  if (normalizedRole.value === 'owner') return 'Owner'
  return 'Admin'
})

const isGroupLocked = (group) => !group.allowedRoles.includes(normalizedRole.value)

const isItemActive = (item) => {
  if (props.activeMenu && props.activeMenu === item.id) return true
  return route.path === item.to || route.path.startsWith(`${item.to}/`)
}

const saveSidebarScroll = () => {
  if (!navRef.value) return
  localStorage.setItem(SIDEBAR_SCROLL_KEY, String(navRef.value.scrollTop))
}

const restoreSidebarScroll = async () => {
  await nextTick()
  if (!navRef.value) return
  const savedTop = Number(localStorage.getItem(SIDEBAR_SCROLL_KEY) || 0)
  if (!Number.isNaN(savedTop)) {
    navRef.value.scrollTop = savedTop
  }
}

const handleLockedClick = (item) => {
  lockedToast.value = `Menu "${item.label}" terkunci untuk role ${roleLabel.value}.`
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => {
    lockedToast.value = ''
  }, 2600)
}

const handleNavigate = (item) => {
  saveSidebarScroll()
  emit('select-menu', item.id)
  emit('close-mobile')
  if (route.path !== item.to) {
    router.push(item.to)
  }
}

const openLogoutModal = () => {
  showLogoutConfirm.value = true
}

const closeLogoutModal = () => {
  showLogoutConfirm.value = false
}

const confirmLogout = () => {
  showLogoutConfirm.value = false
  emit('close-mobile')
  emit('logout')
}

const handleKeyDown = (event) => {
  if (event.key === 'Escape' && showLogoutConfirm.value) {
    closeLogoutModal()
  }
}

watch(
  () => [route.path, props.collapsed],
  () => {
    restoreSidebarScroll()
  }
)

onMounted(() => {
  restoreSidebarScroll()
  window.addEventListener('keydown', handleKeyDown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleKeyDown)
  clearTimeout(toastTimer)
})
</script>

<template>
  <!-- Backdrop Mobile -->
  <Transition
    enter-active-class="transition-opacity duration-200"
    enter-from-class="opacity-0"
    leave-active-class="transition-opacity duration-200"
    leave-to-class="opacity-0"
  >
    <div
      v-if="mobileOpen"
      @click="emit('close-mobile')"
      class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-xs dark:bg-slate-950/65 lg:hidden"
    />
  </Transition>

  <aside
    :class="[
      'fixed inset-y-0 left-0 z-50 flex h-screen flex-col border-r border-[#E2E8F0] bg-[#FFFFFF] transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] dark:border-slate-700/80 dark:bg-slate-800/95 lg:sticky lg:top-0 lg:translate-x-0',
      collapsed ? 'lg:w-[80px]' : 'lg:w-[272px]',
      mobileOpen ? 'w-[272px] translate-x-0' : 'w-[272px] -translate-x-full',
    ]"
  >
    <!-- Header Brand -->
    <div
      :class="[
        'flex h-[65px] shrink-0 items-center border-b border-[#E2E8F0] px-4 dark:border-slate-700/80',
        collapsed ? 'lg:justify-center lg:px-2' : 'justify-between gap-2',
      ]"
    >
      <div
        :class="[
          'flex items-center overflow-hidden',
          collapsed ? 'lg:justify-center' : 'gap-2.5',
        ]"
      >
        <span class="flex h-9 w-9 shrink-0 items-center justify-center text-olive  dark:text-[#B5D85A]">
          <img :src="parkflowLogo" alt="ParkFlow" class="h-9 w-9" />
        </span>
        <div v-if="!collapsed" class="min-w-0">
          <p class="truncate text-[13px] font-extrabold tracking-tight text-[#0F172A] dark:text-slate-100">
            Park<span class="text-olive dark:text-[#B5D85A]">Flow</span>
          </p>
          <p class="truncate text-[9.5px] text-[#94A3B8] dark:text-slate-400">Smart Parking</p>
        </div>
      </div>

      <button
        type="button"
        @click="emit('close-mobile')"
        class="rounded-xl p-1.5 text-[#64748B] hover:text-olive dark:text-slate-300 dark:hover:text-lime-200 lg:hidden"
      >
        <X :size="16" />
      </button>
    </div>

    <!-- Toast saat klik menu terkunci -->
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0 -translate-y-1"
      leave-active-class="transition duration-150 ease-in"
      leave-to-class="opacity-0 -translate-y-1"
    >
      <div
        v-if="lockedToast && !collapsed"
        class="mx-4 mt-3 flex shrink-0 items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[10.5px] font-medium text-amber-800 dark:border-amber-700/70 dark:bg-amber-900/60 dark:text-amber-100"
      >
        <Lock :size="12" class="shrink-0" />
        <span>{{ lockedToast }}</span>
      </div>
    </Transition>

    <!-- Menu List -->
    <nav
      ref="navRef"
      @scroll="saveSidebarScroll"
      class="no-scrollbar min-h-0 flex-1 space-y-6 overflow-y-auto px-3.5 py-4"
    >
      <div v-for="group in menuGroups" :key="group.id">
        <div
          v-if="!collapsed"
          class="mb-2.5 flex items-center justify-between px-2"
        >
          <span class="text-[9px] font-bold tracking-wider text-[#94A3B8] dark:text-slate-400">
            {{ group.title }}
          </span>
          <span
            :class="[
              'rounded-full px-2 py-0.5 text-[8.5px] font-bold',
              group.badgeClass,
            ]"
          >
            {{ group.badge }}
          </span>
        </div>
        <div v-else class="mb-2.5 border-t border-slate-100 pt-2 text-center dark:border-slate-700/70">
          <span class="text-[8.5px] font-bold uppercase text-[#94A3B8] dark:text-slate-400">
            {{ group.badge }}
          </span>
        </div>

        <ul class="space-y-1.5">
          <li v-for="item in group.items" :key="item.id">
            <!-- Jika terkunci: button dengan toast peringatan -->
            <button
              v-if="isGroupLocked(group)"
              type="button"
              @click="handleLockedClick(item)"
              :title="collapsed ? `${item.label} (Terkunci)` : undefined"
              :class="[
                'group relative flex w-full cursor-not-allowed items-center rounded-2xl text-left text-[11px] text-[#94A3B8] opacity-65 transition-all duration-200 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-700/40',
                collapsed ? 'justify-center px-2 py-3' : 'gap-3.5 px-4 py-3',
              ]"
            >
              <component :is="item.icon" :size="15" class="shrink-0 text-[#94A3B8] dark:text-slate-400" />
              <span v-if="!collapsed" class="flex-1 truncate leading-snug">
                {{ item.label }}
              </span>
              <span
                v-if="!collapsed"
                class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[#94A3B8] dark:bg-slate-900 dark:text-slate-400"
              >
                <Lock :size="10" />
              </span>
              <span
                v-else
                class="flex h-3.5 w-3.5 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[#94A3B8] dark:bg-slate-900 dark:text-slate-400"
              >
                <Lock :size="8.5" />
              </span>
            </button>

            <!-- Jika aktif/unlocked: RouterLink langsung ke path halaman -->
            <RouterLink
              v-else
              :to="item.to"
              @click="handleNavigate(item)"
              :title="collapsed ? item.label : undefined"
              :class="[
                'group relative flex w-full cursor-pointer items-center rounded-2xl text-left text-[11px] transition-all duration-200',
                collapsed ? 'justify-center px-2 py-3' : 'gap-3.5 px-4 py-3',
                isItemActive(item)
                  ? 'bg-olive font-semibold text-white shadow-2xs dark:bg-[#6D8729] dark:text-white'
                  : 'font-medium text-[#475569] hover:bg-[#F4F8EA] hover:text-olive dark:text-slate-300 dark:hover:bg-slate-700/60 dark:hover:text-lime-200',
              ]"
            >
              <component
                :is="item.icon"
                :size="15"
                :class="[
                  'shrink-0 transition-transform duration-200',
                  isItemActive(item)
                    ? 'text-white'
                    : 'text-[#64748B] group-hover:scale-105 group-hover:text-olive dark:text-slate-400 dark:group-hover:text-lime-200',
                ]"
              />
              <span v-if="!collapsed" class="flex-1 truncate leading-snug">
                {{ item.label }}
              </span>
            </RouterLink>
          </li>
        </ul>
      </div>
    </nav>

    <!-- Footer Sesi User -->
    <div class="shrink-0 border-t border-[#E2E8F0] p-3.5 dark:border-slate-700/80">
      <div
        :class="[
          'flex items-center rounded-2xl border border-[#E2E8F0] bg-[#F8FAFC] p-2.5 dark:border-slate-700/80 dark:bg-slate-900',
          collapsed ? 'justify-center' : 'justify-between gap-2.5',
        ]"
      >
        <div class="flex min-w-0 items-center gap-2.5">
          <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#D5EC96] text-[10.5px] font-bold text-olive dark:bg-lime-900/50 dark:text-lime-200">
            {{ displayInitials }}
          </span>
          <div v-if="!collapsed" class="min-w-0">
            <p class="truncate text-[11px] font-bold text-[#0F172A] dark:text-slate-100">{{ displayName }}</p>
            <p class="truncate text-[9.5px] text-olive dark:text-[#B5D85A]">● {{ roleLabel }} Aktif</p>
          </div>
        </div>

        <button
          v-if="!collapsed"
          type="button"
          @click="openLogoutModal"
          title="Keluar"
          class="shrink-0 cursor-pointer rounded-xl p-1.5 text-[#64748B] transition-colors hover:bg-white hover:text-rose-600 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-rose-300"
        >
          <LogOut :size="14" />
        </button>
      </div>
    </div>
  </aside>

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
        aria-labelledby="logout-modal-title"
      >
        <div
          @click="closeLogoutModal"
          class="fixed inset-0 bg-slate-900/45 backdrop-blur-xs dark:bg-slate-950/65"
        />

        <div class="relative z-10 w-full max-w-sm rounded-[24px] border border-[#E2E8F0] bg-white p-6 shadow-xl dark:border-slate-700 dark:bg-slate-800">
          <div class="flex items-start justify-between gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 dark:bg-rose-900/50 dark:text-rose-200">
              <LogOut :size="18" />
            </span>
            <button
              type="button"
              @click="closeLogoutModal"
              aria-label="Tutup modal"
              class="cursor-pointer rounded-xl border border-[#E2E8F0] p-1.5 text-[#64748B] transition-colors hover:border-rose-200 hover:text-rose-600 dark:border-slate-600 dark:text-slate-300 dark:hover:border-rose-700 dark:hover:text-rose-300"
            >
              <X :size="14" />
            </button>
          </div>

          <h3 id="logout-modal-title" class="mt-4 text-base font-extrabold text-[#0F172A] dark:text-slate-100">
            Keluar dari Sesi?
          </h3>
          <p class="mt-1.5 text-xs leading-relaxed text-[#64748B] dark:text-slate-300">
            Kamu akan keluar dari akun <strong class="text-[#0F172A] dark:text-slate-100">{{ displayName }}</strong>
            (<span class="font-semibold text-olive dark:text-[#B5D85A]">{{ roleLabel }}</span>). Pastikan pekerjaan atau transaksi aktifmu sudah tersimpan.
          </p>

          <div class="mt-6 flex items-center justify-end gap-2.5">
            <button
              type="button"
              @click="closeLogoutModal"
              class="cursor-pointer rounded-full border border-[#E2E8F0] bg-white px-4 py-2 text-xs font-semibold text-[#475569] transition-colors hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-700"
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

<style scoped>
.no-scrollbar::-webkit-scrollbar {
  display: none;
}
.no-scrollbar {
  -ms-overflow-style: none;
  scrollbar-width: none;
}
</style>