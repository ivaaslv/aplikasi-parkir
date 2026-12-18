<script setup>
import {
  SquareParking,
  Bike,
  CarFront,
  Truck,
  Layers,
  Plus,
  Pencil,
  Trash2,
  SlidersHorizontal,
  Search,
  CheckCircle2,
  AlertCircle,
  X,
  MapPin,
  ParkingSquare,
  Compass,
} from 'lucide-vue-next'
import { AnimatePresence, motion } from 'motion-v'
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import DashboardLayout from '../layouts/DashboardLayout.vue'
import api from '../../services/api'
import { getAuthUser } from '../../router'


const JENIS_OPTIONS = [
  {
    value: 'semua',
    label: 'Semua Kendaraan',
    shortLabel: 'Semua',
    icon: Layers,
    badgeClass:
      'bg-[#F4F8EA] text-olive border-[#C7E182] dark:bg-lime-900/50 dark:text-lime-200 dark:border-lime-700/60',
    iconBg:
      'bg-[#EAF6C9] text-[#50631D] dark:bg-lime-900/50 dark:text-[#B5D85A]',
  },
  {
    value: 'mobil',
    label: 'Mobil',
    shortLabel: 'Mobil',
    icon: CarFront,
    badgeClass:
      'bg-[#F3E8E2] text-[#8C4A32] border-[#E7CFC3] dark:bg-amber-900/50 dark:text-amber-200 dark:border-amber-700/60',
    iconBg:
      'bg-[#F3E8E2] text-[#8C4A32] dark:bg-amber-900/50 dark:text-amber-200',
  },
  {
    value: 'motor',
    label: 'Motor',
    shortLabel: 'Motor',
    icon: Bike,
    badgeClass:
      'bg-sky-50 text-sky-800 border-sky-200 dark:bg-sky-900/50 dark:text-sky-200 dark:border-sky-700/60',
    iconBg:
      'bg-sky-100 text-sky-800 dark:bg-sky-900/50 dark:text-sky-200',
  },
  {
    value: 'lainnya',
    label: 'Lainnya',
    shortLabel: 'Lainnya',
    icon: Truck,
    badgeClass:
      'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-700/80 dark:text-slate-100 dark:border-slate-600',
    iconBg:
      'bg-slate-100 text-slate-700 dark:bg-slate-700/80 dark:text-slate-100',
  },
]

const router = useRouter()
const authState = getAuthUser()

const currentRole = ref(authState.role || 'admin')
const authUser = ref(authState.user)
const activeMenu = ref('kelola-area')

const areaList = ref([])
const isLoading = ref(false)
const isSubmitting = ref(false)
const isCalibrating = ref(false)
const deletingId = ref(null)

const searchQuery = ref('')
const activeJenisFilter = ref('semua_tab')
const selectedMapAreaId = ref(null)

const MAP_COORDS_STORAGE_KEY = 'parkflow_area_map_coords_v1'
const mapCoords = reactive({})
const mapPickerRef = ref(null)
const isDraggingPin = ref(false)

const loadMapCoords = () => {
  try {
    const raw = localStorage.getItem(MAP_COORDS_STORAGE_KEY)
    if (!raw) return
    const parsed = JSON.parse(raw)
    if (parsed && typeof parsed === 'object') {
      Object.assign(mapCoords, parsed)
    }
  } catch {
    // Abaikan jika storage tidak tersedia
  }
}

const saveMapCoords = () => {
  try {
    localStorage.setItem(MAP_COORDS_STORAGE_KEY, JSON.stringify(mapCoords))
  } catch {
    // Abaikan jika storage penuh
  }
}

const getFallbackCoords = (area, index = 0) => {
  const idNum = Number(area?.id_area) || index + 1
  const presets = [
    { x: 24, y: 34 },
    { x: 66, y: 30 },
    { x: 45, y: 68 },
    { x: 76, y: 64 },
  ]
  return presets[(idNum - 1) % presets.length]
}

const getAreaCoords = (area, index = 0) => {
  const key = String(area?.id_area ?? `idx-${index}`)
  if (mapCoords[key]) return mapCoords[key]
  return getFallbackCoords(area, index)
}

const getActiveFormKey = () =>
  editingAreaId.value ? String(editingAreaId.value) : 'draft_new_area'

const ensureDraftCoordsEntry = (key) => {
  if (!mapCoords[key]) {
    mapCoords[key] = { x: 50, y: 50 }
  }
  return mapCoords[key]
}

const setAreaCoords = (areaKey, x, y, persist = true) => {
  const key = String(areaKey)
  const clampedX = Math.min(94, Math.max(6, Math.round(Number(x) || 0)))
  const clampedY = Math.min(90, Math.max(10, Math.round(Number(y) || 0)))
  mapCoords[key] = { x: clampedX, y: clampedY }
  if (persist) {
    saveMapCoords()
  }
}

const updateCoordsFromClientPoint = (clientX, clientY, persist = false) => {
  if (!mapPickerRef.value) return
  const rect = mapPickerRef.value.getBoundingClientRect()
  if (!rect.width || !rect.height) return
  const x = ((clientX - rect.left) / rect.width) * 100
  const y = ((clientY - rect.top) / rect.height) * 100
  setAreaCoords(getActiveFormKey(), x, y, persist)
}

const handleFormPointerDown = (event) => {
  isDraggingPin.value = true
  updateCoordsFromClientPoint(event.clientX, event.clientY, false)
}

const handleWindowPointerMove = (event) => {
  if (!isDraggingPin.value) return
  updateCoordsFromClientPoint(event.clientX, event.clientY, false)
}

const handleWindowPointerUp = () => {
  if (!isDraggingPin.value) return
  isDraggingPin.value = false
  saveMapCoords()
}

const isModalOpen = ref(false)
const editingAreaId = ref(null)
const formError = ref('')

const form = reactive({
  nama_area: '',
  deskripsi: '',
  jenis_kendaraan: 'semua',
  kapasitas: '',
  terisi: 0,
})

const draftFormCoords = computed(() => {
  const key = getActiveFormKey()
  return mapCoords[key] || { x: 50, y: 50 }
})

const updateDraftAxis = (axis, value) => {
  const current = ensureDraftCoordsEntry(getActiveFormKey())
  const nextX = axis === 'x' ? value : current.x
  const nextY = axis === 'y' ? value : current.y
  setAreaCoords(getActiveFormKey(), nextX, nextY, true)
}

const calibratingArea = ref(null)
const kalibrasiTerisi = ref(0)
const kalibrasiError = ref('')

const areaToDelete = ref(null)

const toast = reactive({
  show: false,
  type: 'success',
  message: '',
})
let toastTimer = null

const showToast = (message, type = 'success') => {
  toast.message = message
  toast.type = type
  toast.show = true
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => {
    toast.show = false
  }, 3200)
}

const formatAngka = (num) =>
  new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(
    Number(num) || 0
  )

const getJenisMeta = (jenis) => {
  const key = String(jenis || 'semua').toLowerCase().trim()
  return (
    JENIS_OPTIONS.find((opt) => opt.value === key) || {
      value: key || 'semua',
      label: key
        ? key.charAt(0).toUpperCase() + key.slice(1)
        : 'Semua Kendaraan',
      shortLabel: key || 'Semua',
      icon: SquareParking,
      badgeClass:
        'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-700/80 dark:text-slate-100 dark:border-slate-600',
      iconBg:
        'bg-[#F4F8EA] text-olive dark:bg-lime-900/50 dark:text-[#B5D85A]',
    }
  )
}

const getOccupancyPercent = (area) => {
  const cap = Number(area?.kapasitas || 0)
  const used = Number(area?.terisi || 0)
  if (cap <= 0) return 0
  return Math.min(100, Math.max(0, Math.round((used / cap) * 100)))
}

const getStatusBadge = (area) => {
  const pct = getOccupancyPercent(area)
  if (pct >= 90) {
    return {
      text: '• Padat',
      cls: 'bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-900/50 dark:text-rose-200 dark:border-rose-700/60',
      barCls: 'bg-rose-500',
      pinCls: 'bg-rose-600 text-white ring-rose-200 dark:ring-rose-800/70',
      textCls: 'text-rose-600 dark:text-rose-300',
      note: 'Kepadatan Ruang (Hampir Penuh)',
    }
  }
  if (pct >= 65) {
    return {
      text: 'Sedang',
      cls: 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-900/50 dark:text-amber-200 dark:border-amber-700/60',
      barCls: 'bg-olive',
      pinCls: 'bg-amber-600 text-white ring-amber-200 dark:ring-amber-800/70',
      textCls: 'text-[#0F172A] dark:text-slate-100',
      note: 'Kepadatan Ruang',
    }
  }
  return {
    text: 'Aman / Lancar',
    cls: 'bg-[#EAF6C9] text-[#50631D] border border-[#C7E182] dark:bg-lime-900/50 dark:text-lime-200 dark:border-lime-700/60',
    barCls: 'bg-[#94B83D]',
    pinCls: 'bg-olive text-white ring-[#D5EC96] dark:ring-lime-800/70',
    textCls: 'text-[#0F172A] dark:text-slate-100',
    note: 'Kepadatan Ruang',
  }
}

const extractList = (payload) => {
  if (Array.isArray(payload)) return payload
  if (Array.isArray(payload?.data)) return payload.data
  if (Array.isArray(payload?.data?.data)) return payload.data.data
  return []
}

const fetchAreas = async () => {
  isLoading.value = true
  try {
    const { data } = await api.get('/admin/area-parkir')
    const list = extractList(data)
    areaList.value = list
    if (list.length > 0 && !selectedMapAreaId.value) {
      selectedMapAreaId.value = list[0].id_area
    }
  } catch (err) {
    showToast(
      err?.response?.data?.message ||
        'Gagal memuat data area parkir dari server.',
      'error'
    )
  } finally {
    isLoading.value = false
  }
}

const handleLogout = async () => {
  try {
    await api.post('/auth/logout')
  } catch {
    // Abaikan jika token expired
  } finally {
    localStorage.removeItem('token')
    localStorage.removeItem('user')
    router.push('/login')
  }
}

onMounted(async () => {
  loadMapCoords()
  window.addEventListener('pointermove', handleWindowPointerMove)
  window.addEventListener('pointerup', handleWindowPointerUp)

  if (authState.token) {
    try {
      const { data } = await api.get('/auth/me')
      if (data?.user) {
        authUser.value = data.user
        currentRole.value = String(
          data.user.role || currentRole.value
        ).toLowerCase()
        localStorage.setItem('user', JSON.stringify(data.user))
      }
    } catch {
      // Ditangani interceptor
    }
  }
  await fetchAreas()
})

onBeforeUnmount(() => {
  window.removeEventListener('pointermove', handleWindowPointerMove)
  window.removeEventListener('pointerup', handleWindowPointerUp)
  clearTimeout(toastTimer)
})

const totalKapasitas = computed(() =>
  areaList.value.reduce((sum, a) => sum + (Number(a.kapasitas) || 0), 0)
)

const totalTerisi = computed(() =>
  areaList.value.reduce((sum, a) => sum + (Number(a.terisi) || 0), 0)
)

const totalSlotKosong = computed(() =>
  Math.max(0, totalKapasitas.value - totalTerisi.value)
)

const rataRataOkupansi = computed(() => {
  if (totalKapasitas.value <= 0) return '0.0'
  return ((totalTerisi.value / totalKapasitas.value) * 100).toFixed(1)
})

const filteredAreas = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  return areaList.value.filter((area) => {
    const jenis = String(area.jenis_kendaraan || 'semua').toLowerCase()
    const matchesJenis =
      activeJenisFilter.value === 'semua_tab' || jenis === activeJenisFilter.value

    if (!matchesJenis) return false
    if (!q) return true

    return (
      String(area.nama_area || '').toLowerCase().includes(q) ||
      String(area.deskripsi || '').toLowerCase().includes(q) ||
      jenis.includes(q) ||
      getJenisMeta(jenis).label.toLowerCase().includes(q)
    )
  })
})

const activeMapArea = computed(() => {
  if (!filteredAreas.value.length) return null
  return (
    filteredAreas.value.find((a) => a.id_area === selectedMapAreaId.value) ||
    filteredAreas.value[0]
  )
})

const openCreateModal = () => {
  editingAreaId.value = null
  formError.value = ''
  form.nama_area = ''
  form.deskripsi = ''
  form.jenis_kendaraan = 'semua'
  form.kapasitas = ''
  form.terisi = 0
  ensureDraftCoordsEntry('draft_new_area')
  isModalOpen.value = true
}

const openEditModal = (area) => {
  editingAreaId.value = area.id_area
  formError.value = ''
  form.nama_area = area.nama_area || ''
  form.deskripsi = area.deskripsi || ''
  form.jenis_kendaraan = String(area.jenis_kendaraan || 'semua').toLowerCase()
  form.kapasitas = Number(area.kapasitas || 0)
  form.terisi = Number(area.terisi || 0)
  if (!mapCoords[String(area.id_area)]) {
    mapCoords[String(area.id_area)] = getFallbackCoords(area)
  }
  isModalOpen.value = true
}

const closeModal = () => {
  if (isSubmitting.value) return
  isDraggingPin.value = false
  isModalOpen.value = false
  formError.value = ''
}

const submitAreaForm = async () => {
  formError.value = ''
  const nama = form.nama_area.trim()
  const kapasitas = Number(form.kapasitas)
  const terisi = Number(form.terisi || 0)

  if (!nama) {
    formError.value = 'Nama area parkir wajib diisi.'
    return
  }

  if (nama.length > 50) {
    formError.value = 'Nama area parkir maksimal 50 karakter.'
    return
  }

  if (!Number.isInteger(kapasitas) || kapasitas < 1) {
    formError.value = 'Kapasitas harus berupa bilangan bulat minimal 1.'
    return
  }

  if (!Number.isInteger(terisi) || terisi < 0) {
    formError.value = 'Jumlah slot terisi tidak boleh negatif.'
    return
  }

  if (terisi > kapasitas) {
    formError.value = 'Jumlah slot terisi tidak boleh melebihi kapasitas area.'
    return
  }

  isSubmitting.value = true

  try {
    const payload = {
      nama_area: nama,
      deskripsi: form.deskripsi.trim() ? form.deskripsi.trim() : null,
      jenis_kendaraan: form.jenis_kendaraan || 'semua',
      kapasitas,
      terisi,
    }

    if (editingAreaId.value) {
      await api.put(`/admin/area-parkir/${editingAreaId.value}`, payload)
      saveMapCoords()
      selectedMapAreaId.value = editingAreaId.value
      showToast(`Area "${nama}" berhasil diperbarui.`, 'success')
    } else {
      const { data } = await api.post('/admin/area-parkir', payload)
      const createdId = data?.data?.id_area ?? data?.id_area
      if (createdId && mapCoords.draft_new_area) {
        mapCoords[String(createdId)] = { ...mapCoords.draft_new_area }
        saveMapCoords()
        selectedMapAreaId.value = createdId
      }
      showToast(`Area "${nama}" berhasil ditambahkan.`, 'success')
    }

    isModalOpen.value = false
    await fetchAreas()
  } catch (err) {
    const resData = err?.response?.data
    if (resData?.errors) {
      const firstErr = Object.values(resData.errors).flat()[0]
      formError.value = firstErr || resData?.message || 'Validasi data gagal.'
    } else {
      formError.value = resData?.message || 'Gagal menyimpan data area parkir.'
    }
  } finally {
    isSubmitting.value = false
  }
}

const openCalibrateModal = (area) => {
  calibratingArea.value = area
  kalibrasiTerisi.value = Number(area.terisi || 0)
  kalibrasiError.value = ''
}

const submitCalibration = async () => {
  if (!calibratingArea.value) return
  kalibrasiError.value = ''

  const cap = Number(calibratingArea.value.kapasitas || 0)
  const val = Number(kalibrasiTerisi.value)

  if (!Number.isInteger(val) || val < 0) {
    kalibrasiError.value = 'Jumlah slot terisi minimal 0.'
    return
  }
  if (val > cap) {
    kalibrasiError.value = `Slot terisi tidak boleh melebihi kapasitas (${cap} slot).`
    return
  }

  isCalibrating.value = true
  try {
    await api.put(`/admin/area-parkir/${calibratingArea.value.id_area}`, {
      nama_area: calibratingArea.value.nama_area,
      deskripsi: calibratingArea.value.deskripsi || null,
      jenis_kendaraan: calibratingArea.value.jenis_kendaraan || 'semua',
      kapasitas: cap,
      terisi: val,
    })
    showToast(
      `Slot terisi "${calibratingArea.value.nama_area}" dikalibrasi menjadi ${val}/${cap}.`,
      'success'
    )
    calibratingArea.value = null
    await fetchAreas()
  } catch (err) {
    kalibrasiError.value =
      err?.response?.data?.message || 'Gagal mengkalibrasi jumlah slot.'
  } finally {
    isCalibrating.value = false
  }
}

const confirmDeleteArea = (area) => {
  areaToDelete.value = area
}

const handleDeleteArea = async () => {
  if (!areaToDelete.value) return
  const target = areaToDelete.value
  deletingId.value = target.id_area

  try {
    await api.delete(`/admin/area-parkir/${target.id_area}`)
    showToast(
      `Area parkir "${target.nama_area}" berhasil dihapus.`,
      'success'
    )
    areaToDelete.value = null
    await fetchAreas()
  } catch (err) {
    showToast(
      err?.response?.data?.message ||
        'Gagal menghapus area parkir. Pastikan tidak ada slot terisi atau transaksi terkait.',
      'error'
    )
  } finally {
    deletingId.value = null
  }
}
</script>

<template>
  <DashboardLayout
    :current-role="currentRole"
    :active-menu="activeMenu"
    :user="authUser"
    @update:active-menu="(val) => (activeMenu = val)"
    @logout="handleLogout"
  >
    <!-- Toast Notifikasi -->
    <AnimatePresence>
      <motion.div
        v-if="toast.show"
        :initial="{ opacity: 0, y: -14, scale: 0.96 }"
        :animate="{ opacity: 1, y: 0, scale: 1 }"
        :exit="{ opacity: 0, y: -10, scale: 0.96 }"
        :transition="{ duration: 0.2 }"
        :class="[
          'fixed right-6 top-20 z-60 flex items-center gap-2.5 rounded-2xl border px-4 py-3 text-xs font-semibold shadow-lg will-change-transform',
          toast.type === 'error'
            ? 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-700/70 dark:bg-rose-900/80 dark:text-rose-100'
            : 'border-[#C7E182] bg-[#F4F8EA] text-[#3E4E14] dark:border-lime-700/70 dark:bg-lime-900/80 dark:text-lime-100',
        ]"
      >
        <AlertCircle
          v-if="toast.type === 'error'"
          :size="15"
          class="shrink-0 text-rose-600 dark:text-rose-300"
        />
        <CheckCircle2
          v-else
          :size="15"
          class="shrink-0 text-olive dark:text-lime-300"
        />
        <span>{{ toast.message }}</span>
      </motion.div>
    </AnimatePresence>

    <!-- Header Halaman -->
    <motion.div
      :initial="{ opacity: 0, y: 10 }"
      :animate="{ opacity: 1, y: 0 }"
      :transition="{ duration: 0.3, ease: [0.22, 1, 0.36, 1] }"
      class="mb-7 flex flex-col justify-between gap-4 sm:flex-row sm:items-center will-change-transform"
    >
      <div>
        <p class="text-[9.5px] font-bold tracking-[0.16em] text-olive dark:text-[#B5D85A]">
          INFRASTRUKTUR &amp; ZONA
        </p>
        <h1 class="mt-1 text-xl font-extrabold tracking-tight text-[#0F172A] sm:text-2xl dark:text-slate-100">
          Kelola Area &amp; Slot Parkir
        </h1>
        <p class="mt-1 max-w-2xl text-[11.5px] text-[#64748B] dark:text-slate-300">
          Atur kapasitas slot, lokasi spesifik, dan aturan jenis kendaraan untuk setiap zona parkir secara terintegrasi dengan database.
        </p>
      </div>

      <motion.button
        type="button"
        @click="openCreateModal"
        :while-hover="{ scale: 1.02 }"
        :while-press="{ scale: 0.97 }"
        class="inline-flex shrink-0 cursor-pointer items-center gap-2 rounded-full bg-olive px-5 py-2.5 text-xs font-bold text-white shadow-xs transition-colors hover:bg-olive-dark will-change-transform"
      >
        <Plus :size="15" />
        <span>Tambah Area Baru</span>
      </motion.button>
    </motion.div>

    <!-- 4 Kartu KPI Ringkasan -->
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <article class="relative overflow-hidden rounded-[24px] border border-[#E2E8F0] bg-white p-5 shadow-2xs dark:border-slate-700/80 dark:bg-slate-800/90">
        <div class="flex items-center justify-between">
          <span class="text-[9.5px] font-bold tracking-wider text-[#94A3B8] dark:text-slate-300">
            TOTAL KAPASITAS
          </span>
          <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#EAF6C9] text-olive dark:bg-lime-900/50 dark:text-[#B5D85A]">
            <ParkingSquare :size="15" />
          </span>
        </div>
        <div class="mt-3 flex items-baseline gap-1.5">
          <span class="text-2xl font-extrabold text-[#0F172A] dark:text-slate-100">
            {{ formatAngka(totalKapasitas) }}
          </span>
          <span class="text-[11px] font-medium text-[#64748B] dark:text-slate-300">
            Slot
          </span>
        </div>
        <p class="mt-3 text-[10.5px] font-medium text-olive dark:text-[#B5D85A]">
          {{ areaList.length }} Zona Terdaftar
        </p>
      </article>

      <article class="relative overflow-hidden rounded-[24px] border border-[#E2E8F0] bg-white p-5 shadow-2xs dark:border-slate-700/80 dark:bg-slate-800/90">
        <div class="flex items-center justify-between">
          <span class="text-[9.5px] font-bold tracking-wider text-[#94A3B8] dark:text-slate-300">
            TERISI SAAT INI
          </span>
          <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#F3E8E2] text-[#8C4A32] dark:bg-amber-900/50 dark:text-amber-200">
            <CarFront :size="15" />
          </span>
        </div>
        <div class="mt-3 flex items-baseline gap-1.5">
          <span class="text-2xl font-extrabold text-[#0F172A] dark:text-slate-100">
            {{ formatAngka(totalTerisi) }}
          </span>
          <span class="text-[11px] font-medium text-[#64748B] dark:text-slate-300">
            Unit
          </span>
        </div>
        <p class="mt-3 text-[10.5px] text-[#64748B] dark:text-slate-300">
          Akumulasi slot terpakai
        </p>
      </article>

      <article class="relative overflow-hidden rounded-[24px] border border-[#E2E8F0] bg-white p-5 shadow-2xs dark:border-slate-700/80 dark:bg-slate-800/90">
        <div class="flex items-center justify-between">
          <span class="text-[9.5px] font-bold tracking-wider text-[#94A3B8] dark:text-slate-300">
            SLOT KOSONG
          </span>
          <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#EAF6C9] text-[#50631D] dark:bg-lime-900/50 dark:text-lime-200">
            <CheckCircle2 :size="15" />
          </span>
        </div>
        <div class="mt-3 flex items-baseline gap-1.5">
          <span class="text-2xl font-extrabold text-olive dark:text-[#B5D85A]">
            {{ formatAngka(totalSlotKosong) }}
          </span>
          <span class="text-[11px] font-medium text-[#64748B] dark:text-slate-300">
            Slot Tersedia
          </span>
        </div>
        <p class="mt-3 text-[10.5px] text-[#64748B] dark:text-slate-300">
          Siap menampung kendaraan masuk
        </p>
      </article>

      <article class="relative overflow-hidden rounded-[24px] border border-[#E2E8F0] bg-white p-5 shadow-2xs dark:border-slate-700/80 dark:bg-slate-800/90">
        <div class="flex items-center justify-between">
          <span class="text-[9.5px] font-bold tracking-wider text-[#94A3B8] dark:text-slate-300">
            RATA-RATA OKUPANSI
          </span>
          <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-slate-100 text-[#475569] dark:bg-slate-700 dark:text-slate-200">
            <SquareParking :size="15" />
          </span>
        </div>
        <div class="mt-3 flex items-baseline gap-1">
          <span class="text-2xl font-extrabold text-[#0F172A] dark:text-slate-100">
            {{ rataRataOkupansi }}%
          </span>
        </div>
        <p class="mt-3 text-[10.5px] text-[#64748B] dark:text-slate-300">
          Rasio terisi terhadap kapasitas
        </p>
      </article>
    </div>

    <!-- Bar Pencarian & Filter Jenis Kendaraan -->
    <div class="mt-6 flex flex-col justify-between gap-3 rounded-[22px] border border-[#E2E8F0] bg-white p-3.5 shadow-2xs md:flex-row md:items-center dark:border-slate-700/80 dark:bg-slate-800/90">
      <div class="relative flex-1">
        <Search
          :size="14"
          class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[#94A3B8] dark:text-slate-400"
        />
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Cari nama area, lokasi/deskripsi, atau jenis kendaraan..."
          class="w-full rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] py-2 pl-9 pr-4 text-xs text-[#0F172A] placeholder-[#94A3B8] transition-colors focus:border-olive focus:bg-white focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:placeholder-slate-400 dark:focus:border-[#94B83D]"
        />
      </div>

      <div class="flex flex-wrap items-center gap-1.5">
        <button
          type="button"
          @click="activeJenisFilter = 'semua_tab'"
          :class="[
            'cursor-pointer rounded-full px-3.5 py-1.5 text-[11px] font-bold transition-colors',
            activeJenisFilter === 'semua_tab'
              ? 'bg-[#161F00] text-white dark:bg-olive dark:text-white'
              : 'bg-[#F8FAFC] text-[#475569] hover:bg-[#F4F8EA] hover:text-olive dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-700 dark:hover:text-lime-200',
          ]"
        >
          Semua ({{ areaList.length }})
        </button>

        <button
          v-for="opt in JENIS_OPTIONS"
          :key="opt.value"
          type="button"
          @click="activeJenisFilter = opt.value"
          :class="[
            'cursor-pointer rounded-full px-3.5 py-1.5 text-[11px] font-semibold transition-colors',
            activeJenisFilter === opt.value
              ? 'bg-olive text-white'
              : 'bg-[#F8FAFC] text-[#475569] hover:bg-[#F4F8EA] hover:text-olive dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-700 dark:hover:text-lime-200',
          ]"
        >
          {{ opt.shortLabel }}
        </button>
      </div>
    </div>

    <!-- Grid Kartu Area Parkir -->
    <div v-if="filteredAreas.length > 0" class="mt-6 grid gap-5 md:grid-cols-2">
      <article
        v-for="area in filteredAreas"
        :key="area.id_area"
        :class="[
          'flex flex-col justify-between rounded-[26px] border bg-white p-6 shadow-2xs transition-colors dark:bg-slate-800/90',
          selectedMapAreaId === area.id_area
            ? 'border-olive/60 ring-2 ring-[#D5EC96]/60 dark:border-[#94B83D] dark:ring-lime-700/40'
            : 'border-[#E2E8F0] hover:border-[#CBD5E1] dark:border-slate-700/80 dark:hover:border-slate-600',
        ]"
      >
        <div>
          <div class="flex items-start justify-between gap-3">
            <div class="flex min-w-0 items-start gap-3.5">
              <span
                :class="[
                  'flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl',
                  getJenisMeta(area.jenis_kendaraan).iconBg,
                ]"
              >
                <component
                  :is="getJenisMeta(area.jenis_kendaraan).icon"
                  :size="19"
                />
              </span>

              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                  <h2 class="truncate text-sm font-extrabold text-[#0F172A] dark:text-slate-100">
                    {{ area.nama_area }}
                  </h2>
                  <span
                    :class="[
                      'inline-flex items-center rounded-full border px-2.5 py-0.5 text-[9.5px] font-bold',
                      getJenisMeta(area.jenis_kendaraan).badgeClass,
                    ]"
                  >
                    {{ getJenisMeta(area.jenis_kendaraan).label }}
                  </span>
                </div>

                <p class="mt-1 flex items-start gap-1 text-[11px] leading-relaxed text-[#64748B] dark:text-slate-300">
                  <MapPin
                    :size="12"
                    class="mt-0.5 shrink-0 text-[#94A3B8] dark:text-slate-400"
                  />
                  <span class="break-words">
                    {{ area.deskripsi || 'Lokasi belum dideskripsikan' }}
                  </span>
                </p>
              </div>
            </div>

            <span
              :class="[
                'shrink-0 rounded-full px-2.5 py-1 text-[9.5px] font-bold',
                getStatusBadge(area).cls,
              ]"
            >
              {{ getStatusBadge(area).text }}
            </span>
          </div>

          <div class="mt-5 grid grid-cols-3 gap-2.5 rounded-2xl border border-[#F1F5F9] bg-[#F8FAFC] p-3.5 text-center dark:border-slate-700/70 dark:bg-slate-900">
            <div>
              <p class="text-[9.5px] font-medium text-[#64748B] dark:text-slate-400">
                Kapasitas
              </p>
              <p class="mt-0.5 text-sm font-extrabold text-[#0F172A] dark:text-slate-100">
                {{ formatAngka(area.kapasitas) }}
              </p>
            </div>

            <div class="border-x border-[#E2E8F0] dark:border-slate-700/70">
              <p class="text-[9.5px] font-medium text-[#64748B] dark:text-slate-400">
                Terisi
              </p>
              <p
                :class="[
                  'mt-0.5 text-sm font-extrabold',
                  getOccupancyPercent(area) >= 90
                    ? 'text-rose-600 dark:text-rose-300'
                    : 'text-[#0F172A] dark:text-slate-100',
                ]"
              >
                {{ formatAngka(area.terisi) }}
              </p>
            </div>

            <div>
              <p class="text-[9.5px] font-medium text-[#64748B] dark:text-slate-400">
                Sisa Slot
              </p>
              <p class="mt-0.5 text-sm font-extrabold text-olive dark:text-[#B5D85A]">
                {{
                  formatAngka(
                    Math.max(
                      0,
                      (Number(area.kapasitas) || 0) - (Number(area.terisi) || 0)
                    )
                  )
                }}
              </p>
            </div>
          </div>

          <div class="mt-4">
            <div class="mb-1.5 flex items-center justify-between text-[10.5px]">
              <span class="font-medium text-[#64748B] dark:text-slate-300">
                {{ getStatusBadge(area).note }}
              </span>
              <span :class="['font-extrabold', getStatusBadge(area).textCls]">
                {{ getOccupancyPercent(area) }}%
              </span>
            </div>
            <div class="h-2 w-full overflow-hidden rounded-full bg-[#F1F5F9] dark:bg-slate-700">
              <div
                :style="{ width: `${getOccupancyPercent(area)}%` }"
                :class="[
                  'h-full rounded-full transition-colors duration-200',
                  getStatusBadge(area).barCls,
                ]"
              />
            </div>
          </div>
        </div>

        <div class="mt-5 flex items-center justify-between gap-2 border-t border-slate-100 pt-4 dark:border-slate-700/70">
          <div class="flex flex-wrap items-center gap-2">
            <button
              type="button"
              @click="selectedMapAreaId = area.id_area"
              class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-[#E2E8F0] bg-white px-3 py-1.5 text-[11px] font-semibold text-[#334155] transition-colors hover:border-olive hover:bg-[#F4F8EA] hover:text-olive dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-[#94B83D] dark:hover:text-lime-200"
            >
              <Compass :size="12" />
              <span>Fokus Peta</span>
            </button>

            <button
              type="button"
              @click="openCalibrateModal(area)"
              class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-1.5 text-[11px] font-semibold text-[#334155] transition-colors hover:border-olive hover:bg-[#F4F8EA] hover:text-olive dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-[#94B83D] dark:hover:text-lime-200"
            >
              <SlidersHorizontal :size="12" />
              <span>Kalibrasi</span>
            </button>

            <button
              type="button"
              @click="openEditModal(area)"
              class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-[#E2E8F0] bg-white px-3 py-1.5 text-[11px] font-semibold text-[#334155] transition-colors hover:border-olive hover:bg-[#F4F8EA] hover:text-olive dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-[#94B83D] dark:hover:text-lime-200"
            >
              <Pencil :size="12" />
              <span>Edit Area</span>
            </button>
          </div>

          <button
            type="button"
            @click="confirmDeleteArea(area)"
            title="Hapus area parkir"
            class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full border border-[#E2E8F0] bg-white text-[#64748B] transition-colors hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-rose-700 dark:hover:bg-rose-900/50 dark:hover:text-rose-300"
          >
            <Trash2 :size="13" />
          </button>
        </div>
      </article>
    </div>

    <!-- Empty / Loading State -->
    <div
      v-else
      class="mt-6 rounded-[26px] border border-dashed border-[#CBD5E1] bg-white px-6 py-12 text-center dark:border-slate-600 dark:bg-slate-800/90"
    >
      <p class="text-xs font-semibold text-[#475569] dark:text-slate-200">
        {{
          isLoading
            ? 'Memuat data area parkir dari server...'
            : 'Area parkir tidak tersedia.'
        }}
      </p>
      <button
        v-if="!isLoading"
        type="button"
        @click="openCreateModal"
        class="mt-4 inline-flex cursor-pointer items-center gap-1.5 rounded-full bg-olive px-4 py-2 text-xs font-bold text-white hover:bg-olive-dark"
      >
        <Plus :size="14" />
        <span>Tambah Area Parkir</span>
      </button>
    </div>

    <!-- PETA LOKASI ZONA -->
    <section
      v-if="filteredAreas.length > 0"
      class="mt-8 rounded-[26px] border border-[#E2E8F0] bg-white p-6 shadow-2xs dark:border-slate-700/80 dark:bg-slate-800/90"
    >
      <div class="flex flex-col justify-between gap-3 border-b border-[#F1F5F9] pb-4 sm:flex-row sm:items-center dark:border-slate-700/70">
        <div>
          <p class="text-[9.5px] font-bold tracking-[0.16em] text-olive dark:text-[#B5D85A]">
            PETA DENAH ZONA
          </p>
          <h2 class="mt-0.5 text-base font-extrabold text-[#0F172A] dark:text-slate-100">
            Sebaran Lokasi Area Parkir
          </h2>
          <p class="mt-0.5 text-[11px] text-[#64748B] dark:text-slate-300">
            Klik pin zona pada peta atau pilih area di samping untuk melihat detail lokasi &amp; ketersediaan slot.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-[10px] font-semibold text-[#475569] dark:text-slate-200">
          <span class="inline-flex items-center gap-1.5 rounded-full bg-[#F4F8EA] px-2.5 py-1 text-olive dark:bg-lime-900/50 dark:text-lime-200">
            <span class="h-2 w-2 rounded-full bg-olive" /> Aman (&lt;65%)
          </span>
          <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200">
            <span class="h-2 w-2 rounded-full bg-amber-600" /> Sedang
          </span>
          <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-rose-700 dark:bg-rose-900/50 dark:text-rose-200">
            <span class="h-2 w-2 rounded-full bg-rose-600" /> Padat (≥90%)
          </span>
        </div>
      </div>

      <div class="mt-5 grid gap-5 lg:grid-cols-[1.45fr_0.85fr]">
        <div class="relative min-h-[270px] overflow-hidden rounded-2xl border border-[#DCE8BE] bg-[#F4F8EA] p-4 dark:border-slate-600 dark:bg-slate-900">
          <div
            class="pointer-events-none absolute inset-0 opacity-30 dark:opacity-20"
            style="background-image: radial-gradient(#50631D 1px, transparent 1px); background-size: 20px 20px;"
          />

          <div class="relative z-10 flex items-center justify-between">
            <span class="rounded-full border border-[#DCE8BE] bg-white px-3 py-1 text-[10px] font-bold text-[#334155] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
              Kawasan Parkir Terpantau
            </span>
            <span class="rounded-full border border-[#DCE8BE] bg-white px-2.5 py-1 font-mono text-[10px] text-[#64748B] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
              {{ filteredAreas.length }} Titik
            </span>
          </div>

          <button
            v-for="(area, idx) in filteredAreas"
            :key="`pin-${area.id_area}`"
            type="button"
            @click="selectedMapAreaId = area.id_area"
            :style="{
              left: `${getAreaCoords(area, idx).x}%`,
              top: `${getAreaCoords(area, idx).y}%`,
            }"
            :class="[
              'group absolute z-20 -translate-x-1/2 -translate-y-1/2 cursor-pointer focus:outline-none',
              activeMapArea?.id_area === area.id_area ? 'z-30' : '',
            ]"
          >
            <div class="flex flex-col items-center">
              <span
                :class="[
                  'inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-extrabold shadow-sm ring-4',
                  getStatusBadge(area).pinCls,
                  activeMapArea?.id_area === area.id_area ? 'ring-8' : '',
                ]"
              >
                <MapPin :size="11" />
                <span class="max-w-[110px] truncate">{{ area.nama_area }}</span>
              </span>
              <span class="mt-1 rounded-md border border-[#E2E8F0] bg-white px-1.5 py-0.5 font-mono text-[9px] font-bold text-[#334155] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                {{ area.terisi || 0 }}/{{ area.kapasitas || 0 }}
              </span>
            </div>
          </button>
        </div>

        <div
          v-if="activeMapArea"
          class="flex flex-col justify-between rounded-2xl border border-[#E2E8F0] bg-[#F8FAFC] p-4 dark:border-slate-700/70 dark:bg-slate-900"
        >
          <div>
            <div class="flex items-start justify-between gap-2">
              <div>
                <span class="text-[9.5px] font-bold tracking-wider text-olive dark:text-[#B5D85A]">
                  AREA TERPILIH
                </span>
                <h3 class="mt-0.5 text-sm font-extrabold text-[#0F172A] dark:text-slate-100">
                  {{ activeMapArea.nama_area }}
                </h3>
              </div>
              <span
                :class="[
                  'rounded-full px-2.5 py-0.5 text-[9.5px] font-bold',
                  getStatusBadge(activeMapArea).cls,
                ]"
              >
                {{ getStatusBadge(activeMapArea).text }}
              </span>
            </div>

            <p class="mt-2.5 flex items-start gap-1.5 text-[11px] leading-relaxed text-[#475569] dark:text-slate-300">
              <MapPin :size="13" class="mt-0.5 shrink-0 text-olive dark:text-lime-300" />
              <span>
                {{ activeMapArea.deskripsi || 'Lokasi belum dideskripsikan' }}
              </span>
            </p>

            <div class="mt-4 grid grid-cols-2 gap-2 rounded-xl border border-[#E2E8F0] bg-white p-3 text-xs dark:border-slate-700/70 dark:bg-slate-800">
              <div>
                <p class="text-[9.5px] text-[#64748B] dark:text-slate-400">
                  Jenis Kendaraan
                </p>
                <p class="mt-0.5 font-bold text-[#0F172A] dark:text-slate-100">
                  {{ getJenisMeta(activeMapArea.jenis_kendaraan).label }}
                </p>
              </div>
              <div>
                <p class="text-[9.5px] text-[#64748B] dark:text-slate-400">
                  Slot Kosong
                </p>
                <p class="mt-0.5 font-bold text-olive dark:text-[#B5D85A]">
                  {{
                    formatAngka(
                      Math.max(
                        0,
                        (Number(activeMapArea.kapasitas) || 0) -
                          (Number(activeMapArea.terisi) || 0)
                      )
                    )
                  }}
                  Slot
                </p>
              </div>
            </div>
          </div>

          <div class="mt-4 flex items-center justify-between gap-2 border-t border-[#E2E8F0] pt-3 dark:border-slate-700/70">
            <button
              type="button"
              @click="openEditModal(activeMapArea)"
              class="inline-flex cursor-pointer items-center gap-1.5 rounded-full bg-olive px-3.5 py-1.5 text-[11px] font-bold text-white transition-colors hover:bg-olive-dark"
            >
              <Pencil :size="12" />
              <span>Atur Titik &amp; Detail</span>
            </button>
            <span class="font-mono text-[10px] text-[#64748B] dark:text-slate-300">
              {{ getOccupancyPercent(activeMapArea) }}% terisi
            </span>
          </div>
        </div>
      </div>
    </section>

    <!-- MODAL TAMBAH / EDIT AREA PARKIR -->
    <AnimatePresence>
      <div
        v-if="isModalOpen"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
      >
        <motion.div
          :initial="{ opacity: 0 }"
          :animate="{ opacity: 1 }"
          :exit="{ opacity: 0 }"
          :transition="{ duration: 0.16 }"
          @click="closeModal"
          class="fixed inset-0 bg-slate-900/45 dark:bg-slate-950/65"
        />

        <motion.div
          :initial="{ opacity: 0, scale: 0.96, y: 10 }"
          :animate="{ opacity: 1, scale: 1, y: 0 }"
          :exit="{ opacity: 0, scale: 0.96, y: 8 }"
          :transition="{ duration: 0.18 }"
          class="relative z-10 max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-[26px] border border-[#E2E8F0] bg-white p-6 shadow-xl dark:border-slate-700 dark:bg-slate-800 will-change-transform"
        >
          <div class="flex items-start justify-between gap-3 border-b border-[#E2E8F0] pb-4 dark:border-slate-700">
            <div>
              <p class="text-[9.5px] font-bold tracking-[0.16em] text-olive dark:text-[#B5D85A]">
                {{ editingAreaId ? 'PERBARUI ZONA' : 'ZONA BARU' }}
              </p>
              <h3 class="mt-0.5 text-base font-extrabold text-[#0F172A] dark:text-slate-100">
                {{ editingAreaId ? 'Edit Area Parkir' : 'Tambah Area Parkir Baru' }}
              </h3>
              <p class="mt-0.5 text-[11px] text-[#64748B] dark:text-slate-300">
                Isi nama zona, lokasi spesifik, kapasitas slot, dan atur posisi titik pada denah.
              </p>
            </div>

            <button
              type="button"
              @click="closeModal"
              class="cursor-pointer rounded-xl border border-[#E2E8F0] p-1.5 text-[#64748B] transition-colors hover:border-rose-200 hover:text-rose-600 dark:border-slate-600 dark:text-slate-300 dark:hover:border-rose-700 dark:hover:text-rose-300"
            >
              <X :size="15" />
            </button>
          </div>

          <form @submit.prevent="submitAreaForm" class="mt-5 space-y-4">
            <p
              v-if="formError"
              class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700 dark:border-rose-700/70 dark:bg-rose-900/60 dark:text-rose-100"
            >
              {{ formError }}
            </p>

            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label class="mb-1.5 block text-[10px] font-bold tracking-wider text-[#475569] dark:text-slate-300">
                  NAMA AREA (MAKS. 50 KARAKTER)
                </label>
                <input
                  v-model="form.nama_area"
                  type="text"
                  maxlength="50"
                  required
                  placeholder="Contoh: Zona A / Basement 1"
                  class="w-full rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] px-3.5 py-2.5 text-xs font-semibold text-[#0F172A] placeholder-[#94A3B8] focus:border-olive focus:bg-white focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:placeholder-slate-400 dark:focus:border-[#94B83D]"
                />
              </div>

              <div>
                <label class="mb-1.5 block text-[10px] font-bold tracking-wider text-[#475569] dark:text-slate-300">
                  JENIS KENDARAAN DIIZINKAN
                </label>
                <select
                  v-model="form.jenis_kendaraan"
                  class="w-full cursor-pointer rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] px-3.5 py-2.5 text-xs font-semibold text-[#0F172A] focus:border-olive focus:bg-white focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:focus:border-[#94B83D]"
                >
                  <option
                    v-for="opt in JENIS_OPTIONS"
                    :key="opt.value"
                    :value="opt.value"
                  >
                    {{ opt.label }}
                  </option>
                </select>
              </div>
            </div>

            <div>
              <label class="mb-1.5 block text-[10px] font-bold tracking-wider text-[#475569] dark:text-slate-300">
                DESKRIPSI / LOKASI PASTI
              </label>
              <textarea
                v-model="form.deskripsi"
                rows="2"
                maxlength="255"
                placeholder="Contoh: Lantai Basement 1 dekat pintu masuk utama atau sisi timur gedung"
                class="w-full rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] px-3.5 py-2.5 text-xs text-[#0F172A] placeholder-[#94A3B8] focus:border-olive focus:bg-white focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:placeholder-slate-400 dark:focus:border-[#94B83D]"
              />
            </div>

            <div class="rounded-2xl border border-[#E2E8F0] bg-[#F8FAFC] p-3.5 dark:border-slate-700 dark:bg-slate-900">
              <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                <div>
                  <label class="block text-[10px] font-bold tracking-wider text-[#475569] dark:text-slate-200">
                    DENAH TITIK LOKASI (KLIK ATAU GESER PIN)
                  </label>
                  <p class="text-[10px] text-[#64748B] dark:text-slate-400">
                    Patokan kuadran &amp; garis bantu aktif agar posisi pin mudah dipresisikan.
                  </p>
                </div>

                <div class="flex items-center gap-2 font-mono text-[10px] font-bold text-olive dark:text-[#B5D85A]">
                  <span>X: {{ draftFormCoords.x }}%</span>
                  <span>·</span>
                  <span>Y: {{ draftFormCoords.y }}%</span>
                </div>
              </div>

              <div
                ref="mapPickerRef"
                @pointerdown="handleFormPointerDown"
                class="relative h-56 w-full cursor-crosshair select-none touch-none overflow-hidden rounded-xl border border-[#DCE8BE] bg-[#F4F8EA] sm:h-60 dark:border-slate-700 dark:bg-slate-800"
              >
                <div
                  class="pointer-events-none absolute inset-0"
                  style="background-image: linear-gradient(to right, rgba(80,99,29,0.08) 1px, transparent 1px), linear-gradient(to bottom, rgba(80,99,29,0.08) 1px, transparent 1px); background-size: 10% 10%;"
                />

                <div class="pointer-events-none absolute inset-y-0 left-1/2 w-px border-l border-dashed border-olive/30" />
                <div class="pointer-events-none absolute inset-x-0 top-1/2 h-px border-t border-dashed border-olive/30" />

                <span class="pointer-events-none absolute left-2.5 top-2 rounded bg-white/90 px-1.5 py-0.5 text-[9px] font-bold text-[#475569] dark:bg-slate-900/90 dark:text-slate-200">
                  Barat Laut (Kiri Atas)
                </span>
                <span class="pointer-events-none absolute right-2.5 top-2 rounded bg-white/90 px-1.5 py-0.5 text-[9px] font-bold text-[#475569] dark:bg-slate-900/90 dark:text-slate-200">
                  Timur Laut (Kanan Atas)
                </span>
                <span class="pointer-events-none absolute bottom-2 left-2.5 rounded bg-white/90 px-1.5 py-0.5 text-[9px] font-bold text-[#475569] dark:bg-slate-900/90 dark:text-slate-200">
                  Barat Daya (Kiri Bawah)
                </span>
                <span class="pointer-events-none absolute bottom-2 right-2.5 rounded bg-white/90 px-1.5 py-0.5 text-[9px] font-bold text-[#475569] dark:bg-slate-900/90 dark:text-slate-200">
                  Tenggara (Kanan Bawah)
                </span>

                <div
                  v-for="(otherArea, idx) in areaList.filter(
                    (a) => String(a.id_area) !== String(editingAreaId || '')
                  )"
                  :key="`ref-pin-${otherArea.id_area}`"
                  :style="{
                    left: `${getAreaCoords(otherArea, idx).x}%`,
                    top: `${getAreaCoords(otherArea, idx).y}%`,
                  }"
                  class="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-1/2 rounded-full border border-[#CBD5E1] bg-white/85 px-2 py-0.5 text-[9px] font-semibold text-[#64748B] dark:border-slate-600 dark:bg-slate-900/85 dark:text-slate-300"
                >
                  {{ otherArea.nama_area }}
                </div>

                <div
                  :style="{ left: `${draftFormCoords.x}%` }"
                  class="pointer-events-none absolute inset-y-0 z-10 w-px bg-olive/45"
                />
                <div
                  :style="{ top: `${draftFormCoords.y}%` }"
                  class="pointer-events-none absolute inset-x-0 z-10 h-px bg-olive/45"
                />

                <span
                  :style="{
                    left: `${draftFormCoords.x}%`,
                    top: `${draftFormCoords.y}%`,
                  }"
                  class="pointer-events-none absolute z-20 inline-flex -translate-x-1/2 -translate-y-1/2 items-center gap-1 rounded-full bg-olive px-3 py-1 text-[10px] font-extrabold text-white shadow-md ring-4 ring-[#D5EC96] dark:ring-lime-800/70"
                >
                  <MapPin :size="11" />
                  <span>{{ form.nama_area.trim() || 'Titik Area' }}</span>
                </span>
              </div>

              <div class="mt-3 grid grid-cols-2 gap-3">
                <div class="flex items-center justify-between gap-2 rounded-xl border border-[#E2E8F0] bg-white px-3 py-1.5 dark:border-slate-700 dark:bg-slate-800">
                  <label class="text-[10px] font-bold text-[#475569] dark:text-slate-200">
                    POSISI X (%)
                  </label>
                  <div class="flex items-center gap-1">
                    <button
                      type="button"
                      @click="updateDraftAxis('x', draftFormCoords.x - 1)"
                      class="h-6 w-6 cursor-pointer rounded-md border border-[#E2E8F0] text-xs font-bold text-[#334155] hover:bg-[#F4F8EA] dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                      -
                    </button>
                    <input
                      :value="draftFormCoords.x"
                      @input="updateDraftAxis('x', $event.target.value)"
                      type="number"
                      min="6"
                      max="94"
                      class="w-12 rounded border border-[#E2E8F0] bg-transparent px-1.5 py-0.5 text-center font-mono text-[11px] font-bold text-[#0F172A] focus:border-olive focus:outline-none dark:border-slate-600 dark:text-slate-100"
                    />
                    <button
                      type="button"
                      @click="updateDraftAxis('x', draftFormCoords.x + 1)"
                      class="h-6 w-6 cursor-pointer rounded-md border border-[#E2E8F0] text-xs font-bold text-[#334155] hover:bg-[#F4F8EA] dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                      +
                    </button>
                  </div>
                </div>

                <div class="flex items-center justify-between gap-2 rounded-xl border border-[#E2E8F0] bg-white px-3 py-1.5 dark:border-slate-700 dark:bg-slate-800">
                  <label class="text-[10px] font-bold text-[#475569] dark:text-slate-200">
                    POSISI Y (%)
                  </label>
                  <div class="flex items-center gap-1">
                    <button
                      type="button"
                      @click="updateDraftAxis('y', draftFormCoords.y - 1)"
                      class="h-6 w-6 cursor-pointer rounded-md border border-[#E2E8F0] text-xs font-bold text-[#334155] hover:bg-[#F4F8EA] dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                      -
                    </button>
                    <input
                      :value="draftFormCoords.y"
                      @input="updateDraftAxis('y', $event.target.value)"
                      type="number"
                      min="10"
                      max="90"
                      class="w-12 rounded border border-[#E2E8F0] bg-transparent px-1.5 py-0.5 text-center font-mono text-[11px] font-bold text-[#0F172A] focus:border-olive focus:outline-none dark:border-slate-600 dark:text-slate-100"
                    />
                    <button
                      type="button"
                      @click="updateDraftAxis('y', draftFormCoords.y + 1)"
                      class="h-6 w-6 cursor-pointer rounded-md border border-[#E2E8F0] text-xs font-bold text-[#334155] hover:bg-[#F4F8EA] dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                      +
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label class="mb-1.5 block text-[10px] font-bold tracking-wider text-[#475569] dark:text-slate-300">
                  KAPASITAS TOTAL (SLOT)
                </label>
                <input
                  v-model.number="form.kapasitas"
                  type="number"
                  min="1"
                  step="1"
                  required
                  placeholder="Contoh: 100"
                  class="w-full rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] px-3.5 py-2.5 text-xs font-semibold text-[#0F172A] placeholder-[#94A3B8] focus:border-olive focus:bg-white focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:placeholder-slate-400 dark:focus:border-[#94B83D]"
                />
              </div>

              <div>
                <label class="mb-1.5 block text-[10px] font-bold tracking-wider text-[#475569] dark:text-slate-300">
                  SLOT TERISI SAAT INI
                </label>
                <input
                  v-model.number="form.terisi"
                  type="number"
                  min="0"
                  step="1"
                  placeholder="0"
                  class="w-full rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] px-3.5 py-2.5 text-xs font-semibold text-[#0F172A] placeholder-[#94A3B8] focus:border-olive focus:bg-white focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:placeholder-slate-400 dark:focus:border-[#94B83D]"
                />
              </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 border-t border-[#E2E8F0] pt-4 dark:border-slate-700">
              <button
                type="button"
                @click="closeModal"
                :disabled="isSubmitting"
                class="cursor-pointer rounded-full border border-[#E2E8F0] bg-white px-4 py-2 text-xs font-semibold text-[#475569] transition-colors hover:bg-slate-50 disabled:opacity-50 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-700"
              >
                Batal
              </button>

              <button
                type="submit"
                :disabled="isSubmitting"
                class="cursor-pointer rounded-full bg-olive px-5 py-2 text-xs font-bold text-white transition-colors hover:bg-olive-dark disabled:opacity-60"
              >
                {{
                  isSubmitting
                    ? 'Menyimpan...'
                    : editingAreaId
                      ? 'Simpan Perubahan'
                      : 'Simpan Area'
                }}
              </button>
            </div>
          </form>
        </motion.div>
      </div>
    </AnimatePresence>

    <!-- MODAL KALIBRASI SLOT TERISI -->
    <AnimatePresence>
      <div
        v-if="calibratingArea"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
      >
        <motion.div
          :initial="{ opacity: 0 }"
          :animate="{ opacity: 1 }"
          :exit="{ opacity: 0 }"
          :transition="{ duration: 0.16 }"
          @click="calibratingArea = null"
          class="fixed inset-0 bg-slate-900/45 dark:bg-slate-950/65"
        />

        <motion.div
          :initial="{ opacity: 0, scale: 0.96, y: 10 }"
          :animate="{ opacity: 1, scale: 1, y: 0 }"
          :exit="{ opacity: 0, scale: 0.96, y: 8 }"
          :transition="{ duration: 0.18 }"
          class="relative z-10 w-full max-w-sm rounded-[24px] border border-[#E2E8F0] bg-white p-6 shadow-xl dark:border-slate-700 dark:bg-slate-800 will-change-transform"
        >
          <h3 class="text-base font-extrabold text-[#0F172A] dark:text-slate-100">
            Kalibrasi Slot Terisi
          </h3>
          <p class="mt-1 text-xs text-[#64748B] dark:text-slate-300">
            Sesuaikan jumlah unit terisi di
            <span class="font-bold text-[#0F172A] dark:text-slate-100">
              {{ calibratingArea.nama_area }}
            </span>
            (Kapasitas maks: {{ calibratingArea.kapasitas }} slot).
          </p>

          <form @submit.prevent="submitCalibration" class="mt-4 space-y-4">
            <p
              v-if="kalibrasiError"
              class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700 dark:border-rose-700/70 dark:bg-rose-900/60 dark:text-rose-100"
            >
              {{ kalibrasiError }}
            </p>

            <div>
              <label class="mb-1.5 block text-[10px] font-bold tracking-wider text-[#475569] dark:text-slate-300">
                JUMLAH TERISI
              </label>
              <input
                v-model.number="kalibrasiTerisi"
                type="number"
                min="0"
                :max="calibratingArea.kapasitas"
                required
                class="w-full rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] px-3.5 py-2.5 text-xs font-semibold text-[#0F172A] focus:border-olive focus:bg-white focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:focus:border-[#94B83D]"
              />
            </div>

            <div class="flex items-center justify-end gap-2">
              <button
                type="button"
                @click="calibratingArea = null"
                :disabled="isCalibrating"
                class="cursor-pointer rounded-full border border-[#E2E8F0] bg-white px-4 py-2 text-xs font-semibold text-[#475569] hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-700"
              >
                Batal
              </button>
              <button
                type="submit"
                :disabled="isCalibrating"
                class="cursor-pointer rounded-full bg-olive px-5 py-2 text-xs font-bold text-white hover:bg-olive-dark disabled:opacity-60"
              >
                {{ isCalibrating ? 'Menyimpan...' : 'Simpan Slot' }}
              </button>
            </div>
          </form>
        </motion.div>
      </div>
    </AnimatePresence>

    <!-- MODAL KONFIRMASI HAPUS AREA -->
    <AnimatePresence>
      <div
        v-if="areaToDelete"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
      >
        <motion.div
          :initial="{ opacity: 0 }"
          :animate="{ opacity: 1 }"
          :exit="{ opacity: 0 }"
          :transition="{ duration: 0.16 }"
          @click="areaToDelete = null"
          class="fixed inset-0 bg-slate-900/45 dark:bg-slate-950/65"
        />

        <motion.div
          :initial="{ opacity: 0, scale: 0.96, y: 10 }"
          :animate="{ opacity: 1, scale: 1, y: 0 }"
          :exit="{ opacity: 0, scale: 0.96, y: 8 }"
          :transition="{ duration: 0.18 }"
          class="relative z-10 w-full max-w-md rounded-[24px] border border-[#E2E8F0] bg-white p-6 shadow-xl dark:border-slate-700 dark:bg-slate-800 will-change-transform"
        >
          <h3 class="text-base font-extrabold text-[#0F172A] dark:text-slate-100">
            Hapus Area Parkir?
          </h3>
          <p class="mt-2 text-xs leading-relaxed text-[#64748B] dark:text-slate-300">
            Area
            <span class="font-bold text-[#0F172A] dark:text-slate-100">
              {{ areaToDelete.nama_area }}
            </span>
            (Kapasitas {{ areaToDelete.kapasitas }} slot) akan dihapus permanen. Area yang masih memiliki slot terisi tidak dapat dihapus.
          </p>

          <div class="mt-6 flex items-center justify-end gap-2.5">
            <button
              type="button"
              @click="areaToDelete = null"
              :disabled="deletingId !== null"
              class="cursor-pointer rounded-full border border-[#E2E8F0] bg-white px-4 py-2 text-xs font-semibold text-[#475569] hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-700"
            >
              Batal
            </button>

            <button
              type="button"
              @click="handleDeleteArea"
              :disabled="deletingId !== null"
              class="cursor-pointer rounded-full bg-rose-600 px-5 py-2 text-xs font-bold text-white transition-colors hover:bg-rose-700 disabled:opacity-60"
            >
              {{ deletingId !== null ? 'Menghapus...' : 'Ya, Hapus' }}
            </button>
          </div>
        </motion.div>
      </div>
    </AnimatePresence>
  </DashboardLayout>
</template>