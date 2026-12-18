<script setup>
import {
  Printer,
  Download,
  RotateCcw,
  RefreshCw,
  Search,
  Wallet,
  ReceiptText,
  Clock,
  Car,
  Bike,
  Truck,
  Sparkles,
  MapPin,
  ChevronLeft,
  ChevronRight,
} from 'lucide-vue-next'
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import DashboardLayout from '../layouts/DashboardLayout.vue'
import api from '../../services/api'
import { getAuthUser } from '../../router'

const router = useRouter()
const authState = getAuthUser()

const currentRole = ref(String(authState.role || 'owner').toLowerCase())
const authUser = ref(authState.user)
const activeMenu = ref('laporan-pendapatan')

const isLoading = ref(false)
const isMountedAnim = ref(false)
const errorMessage = ref('')

const toIsoDateInput = (dateObj) => {
  const y = dateObj.getFullYear()
  const m = String(dateObj.getMonth() + 1).padStart(2, '0')
  const d = String(dateObj.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

const getDefaultStartDate = () => {
  const d = new Date()
  d.setDate(d.getDate() - 29)
  return toIsoDateInput(d)
}

const getDefaultEndDate = () => toIsoDateInput(new Date())

const tanggalMulai = ref(getDefaultStartDate())
const tanggalSelesai = ref(getDefaultEndDate())
const selectedAreaId = ref('')
const selectedJenis = ref('')
const searchLog = ref('')
const currentPage = ref(1)
const pageSize = 8

const reportData = ref({
  ringkasan: {
    total_pendapatan: 0,
    jumlah_transaksi: 0,
    total_durasi_jam: 0,
  },
  breakdown: {
    per_jenis_kendaraan: [],
    per_area: [],
  },
  data: [],
})

const rupiahFormatter = new Intl.NumberFormat('id-ID', {
  style: 'currency',
  currency: 'IDR',
  maximumFractionDigits: 0,
})

const formalDateFormatter = new Intl.DateTimeFormat('id-ID', {
  day: '2-digit',
  month: 'long',
  year: 'numeric',
})

const shortDateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
  day: '2-digit',
  month: 'short',
  hour: '2-digit',
  minute: '2-digit',
})

const formatRupiah = (amount) => rupiahFormatter.format(Number(amount) || 0)

const formatTanggalFormal = (dateInput) => {
  if (!dateInput) return '-'
  const d = new Date(dateInput)
  return Number.isNaN(d.getTime()) ? String(dateInput) : formalDateFormatter.format(d)
}

const formatTanggalJam = (dateInput) => {
  if (!dateInput) return '-'
  const d = new Date(dateInput)
  return Number.isNaN(d.getTime()) ? String(dateInput) : shortDateTimeFormatter.format(d)
}

const formatNoTransaksi = (trx, fallbackIndex = 0) => {
  if (trx?.no_transaksi) return trx.no_transaksi
  const id = trx?.id_parkir ?? trx?.id ?? fallbackIndex + 1
  return `PRK-${String(id).padStart(6, '0')}`
}

const formatLabel = (text) => {
  const s = String(text || 'kendaraan').trim()
  if (!s) return 'Kendaraan'
  return s
    .split(/\s+/)
    .map((w) => w.charAt(0).toUpperCase() + w.slice(1).toLowerCase())
    .join(' ')
}

const getVehicleIcon = (jenisRaw) => {
  const j = String(jenisRaw || '').toLowerCase()
  if (j.includes('motor') || j.includes('roda 2')) return Bike
  if (j.includes('truk') || j.includes('box') || j.includes('bus')) return Truck
  if (j.includes('vip') || j.includes('valet')) return Sparkles
  return Car
}

const ownerName = computed(
  () =>
    authUser.value?.nama_lengkap ||
    authUser.value?.nama ||
    authUser.value?.name ||
    authUser.value?.username ||
    'Owner'
)

const totalPendapatan = computed(
  () => Number(reportData.value?.ringkasan?.total_pendapatan ?? 0)
)

const jumlahTransaksi = computed(
  () => Number(reportData.value?.ringkasan?.jumlah_transaksi ?? 0)
)

const totalDurasiJam = computed(
  () => Number(reportData.value?.ringkasan?.total_durasi_jam ?? 0)
)

const rataRataDurasiJam = computed(() =>
  jumlahTransaksi.value > 0
    ? (totalDurasiJam.value / jumlahTransaksi.value).toFixed(1)
    : '0.0'
)

const areaFilterOptions = computed(() => {
  const map = new Map()
  const list = Array.isArray(reportData.value?.data) ? reportData.value.data : []
  for (const trx of list) {
    const id = trx?.id_area ?? trx?.area_parkir?.id_area ?? trx?.area_parkir?.id
    const nama = trx?.area_parkir?.nama_area || trx?.areaParkir?.nama_area
    if (id && nama && !map.has(String(id))) {
      map.set(String(id), { id: String(id), nama })
    }
  }
  return Array.from(map.values())
})

const selectedAreaLabel = computed(() => {
  if (!selectedAreaId.value) return 'Semua Area'
  const found = areaFilterOptions.value.find((a) => a.id === selectedAreaId.value)
  return found?.nama || 'Area Terpilih'
})

const selectedJenisLabel = computed(() =>
  selectedJenis.value ? formatLabel(selectedJenis.value) : 'Semua Jenis'
)

const periodeLaporanText = computed(() => {
  if (tanggalMulai.value && tanggalSelesai.value) {
    return `${formatTanggalFormal(tanggalMulai.value)} s.d. ${formatTanggalFormal(tanggalSelesai.value)}`
  }
  if (tanggalMulai.value) return `Mulai ${formatTanggalFormal(tanggalMulai.value)}`
  if (tanggalSelesai.value) return `Sampai ${formatTanggalFormal(tanggalSelesai.value)}`
  return 'Seluruh Periode'
})

const waktuCetakFormal = computed(() =>
  new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }).format(new Date())
)

const jenisFilterOptions = computed(() => {
  const perJenis = Array.isArray(reportData.value?.breakdown?.per_jenis_kendaraan)
    ? reportData.value.breakdown.per_jenis_kendaraan
    : []
  const options = []
  for (const item of perJenis) {
    if (item?.jenis_kendaraan) {
      const slug = String(item.jenis_kendaraan).toLowerCase()
      if (!options.includes(slug)) options.push(slug)
    }
  }
  return options
})

const rincianKendaraan = computed(() => {
  const list = Array.isArray(reportData.value?.breakdown?.per_jenis_kendaraan)
    ? reportData.value.breakdown.per_jenis_kendaraan
    : []
  const omzetTotal = totalPendapatan.value

  return list.map((item) => {
    const omzet = Number(item.total_pendapatan ?? 0)
    const unit = Number(item.jumlah_transaksi ?? 0)
    const jam = Number(item.total_durasi_jam ?? 0)
    const pct = omzetTotal > 0 ? ((omzet / omzetTotal) * 100).toFixed(1) : '0.0'

    return {
      jenisRaw: String(item.jenis_kendaraan || ''),
      jenisLabel: formatLabel(item.jenis_kendaraan),
      unit,
      jam,
      omzet,
      pct,
      icon: getVehicleIcon(item.jenis_kendaraan),
    }
  })
})

const rincianArea = computed(() => {
  const list = Array.isArray(reportData.value?.breakdown?.per_area)
    ? reportData.value.breakdown.per_area
    : []
  const omzetTotal = totalPendapatan.value

  return list.map((item, idx) => {
    const omzet = Number(item.total_pendapatan ?? 0)
    const unit = Number(item.jumlah_transaksi ?? 0)
    const namaArea = item.nama_area || `Area ${idx + 1}`
    const pct = omzetTotal > 0 ? ((omzet / omzetTotal) * 100).toFixed(1) : '0.0'

    return {
      key: `${namaArea}-${idx}`,
      namaArea,
      unit,
      omzet,
      pct,
    }
  })
})

// Single-pass transform + filter agar tidak mengulang loop dua kali
const normalizedTransactions = computed(() => {
  const list = Array.isArray(reportData.value?.data) ? reportData.value.data : []
  const q = searchLog.value.trim().toUpperCase()
  const result = []

  for (let idx = 0; idx < list.length; idx++) {
    const trx = list[idx]
    const noTransaksi = formatNoTransaksi(trx, idx)
    const plat = String(trx.kendaraan?.plat_nomor || '-').toUpperCase()
    const jenisLabel = formatLabel(
      trx.kendaraan?.jenis_kendaraan || trx.tarif?.jenis_kendaraan || 'kendaraan'
    )
    const areaNama = trx.area_parkir?.nama_area || trx.areaParkir?.nama_area || '-'

    if (
      q &&
      !noTransaksi.toUpperCase().includes(q) &&
      !plat.includes(q) &&
      !jenisLabel.toUpperCase().includes(q) &&
      !areaNama.toUpperCase().includes(q)
    ) {
      continue
    }

    result.push({
      id: trx.id_parkir ?? trx.id ?? idx + 1,
      noTransaksi,
      plat,
      jenisLabel,
      areaNama,
      petugas: trx.user?.nama_lengkap || trx.user?.nama || trx.user?.name || '-',
      waktuMasukText: formatTanggalJam(trx.waktu_masuk),
      waktuKeluarText: formatTanggalJam(trx.waktu_keluar),
      durasiJam: Number(trx.durasi_jam ?? 0),
      biayaDenda: Number(trx.biaya_denda ?? 0),
      biayaTotal: Number(trx.biaya_total ?? 0),
      karcisHilang: Boolean(trx.karcis_hilang),
    })
  }

  return result
})

const totalPages = computed(() =>
  Math.max(1, Math.ceil(normalizedTransactions.value.length / pageSize))
)

const paginatedTransactions = computed(() => {
  const safePage = Math.min(Math.max(1, currentPage.value), totalPages.value)
  const start = (safePage - 1) * pageSize
  return normalizedTransactions.value.slice(start, start + pageSize)
})

const pageNumbers = computed(() => {
  const total = totalPages.value
  const curr = Math.min(Math.max(1, currentPage.value), total)
  const start = Math.max(1, curr - 1)
  const end = Math.min(total, start + 2)
  const adjustedStart = Math.max(1, end - 2)
  const pages = []
  for (let p = adjustedStart; p <= end; p += 1) {
    pages.push(p)
  }
  return pages
})

const goToPage = (page) => {
  currentPage.value = Math.min(Math.max(1, page), totalPages.value)
}

const fetchLaporan = async () => {
  isLoading.value = true
  errorMessage.value = ''

  try {
    const params = {}
    if (tanggalMulai.value) params.tanggal_mulai = tanggalMulai.value
    if (tanggalSelesai.value) params.tanggal_selesai = tanggalSelesai.value
    if (selectedAreaId.value) params.id_area = selectedAreaId.value
    if (selectedJenis.value) params.jenis_kendaraan = selectedJenis.value

    const { data } = await api.get('/laporan/pendapatan', { params })

    reportData.value = {
      ringkasan: data?.ringkasan ?? {
        total_pendapatan: 0,
        jumlah_transaksi: 0,
        total_durasi_jam: 0,
      },
      breakdown: data?.breakdown ?? {
        per_jenis_kendaraan: [],
        per_area: [],
      },
      data: Array.isArray(data?.data) ? data.data : [],
    }
    currentPage.value = 1
  } catch (err) {
    errorMessage.value =
      err?.response?.data?.message || 'Gagal memuat laporan pendapatan.'
  } finally {
    isLoading.value = false
  }
}

const handleResetFilter = async () => {
  tanggalMulai.value = getDefaultStartDate()
  tanggalSelesai.value = getDefaultEndDate()
  selectedAreaId.value = ''
  selectedJenis.value = ''
  searchLog.value = ''
  await fetchLaporan()
}

const handleExportCsv = () => {
  const headers = [
    'No Transaksi',
    'Plat Nomor',
    'Jenis Kendaraan',
    'Area Parkir',
    'Waktu Masuk',
    'Waktu Keluar',
    'Durasi (Jam)',
    'Denda',
    'Total Biaya',
  ]

  const csvLines = [
    headers.map((h) => `"${h}"`).join(','),
    ...normalizedTransactions.value.map((r) =>
      [
        r.noTransaksi,
        r.plat,
        r.jenisLabel,
        r.areaNama,
        r.waktuMasukText,
        r.waktuKeluarText,
        r.durasiJam,
        r.biayaDenda,
        r.biayaTotal,
      ]
        .map((cell) => `"${String(cell ?? '').replace(/"/g, '""')}"`)
        .join(',')
    ),
  ]

  const csvContent = 'data:text/csv;charset=utf-8,' + csvLines.join('\n')
  const link = document.createElement('a')
  link.setAttribute('href', encodeURI(csvContent))
  link.setAttribute(
    'download',
    `laporan-pendapatan-${tanggalMulai.value || 'all'}-sd-${tanggalSelesai.value || 'now'}.csv`
  )
  document.body.appendChild(link)
  link.click()
  document.body.removeChild(link)
}

const handlePrintReport = () => {
  window.print()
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
  requestAnimationFrame(() => {
    isMountedAnim.value = true
  })

  const tasks = [fetchLaporan()]
  if (authState.token) {
    tasks.push(
      api
        .get('/auth/me')
        .then(({ data }) => {
          if (data?.user) {
            authUser.value = data.user
            currentRole.value = String(data.user.role || currentRole.value).toLowerCase()
            localStorage.setItem('user', JSON.stringify(data.user))
          }
        })
        .catch(() => {})
    )
  }

  await Promise.all(tasks)
})
</script>

<template>
  <div class="laporan-pendapatan-root">
    <div class="screen-only">
      <DashboardLayout
        :current-role="currentRole"
        :active-menu="activeMenu"
        :user="authUser"
        @update:active-menu="(val) => (activeMenu = val)"
        @logout="handleLogout"
      >
        <!-- Header Halaman -->
        <div
          :class="[
            'mb-6 flex flex-wrap items-start justify-between gap-4 transition-all duration-500 ease-out',
            isMountedAnim ? 'translate-y-0 opacity-100' : 'translate-y-3 opacity-0',
          ]"
        >
          <div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#DCE8BE] bg-[#F3F8E4] px-3 py-1 text-[10px] font-extrabold tracking-wider text-[#3E4E14] uppercase dark:border-lime-800/70 dark:bg-lime-900/50 dark:text-lime-200">
              <span>LAPORAN KEUANGAN</span>
            </span>
            <h1 class="mt-2 text-2xl font-extrabold text-[#0F172A] dark:text-slate-100">
              Laporan Pendapatan Parkir
            </h1>
            <p class="mt-1 text-xs text-[#64748B] dark:text-slate-300">
              Rekap pendapatan, durasi parkir, dan rincian transaksi keluar terverifikasi • <strong class="text-[#334155] dark:text-slate-100">{{ ownerName }}</strong>
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <button
              type="button"
              @click="handlePrintReport"
              class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-[#E2E8F0] bg-white px-4 py-2 text-xs font-bold text-[#334155] transition-all duration-200 hover:border-olive hover:text-olive active:scale-95 dark:border-slate-600 dark:bg-slate-800/90 dark:text-slate-200 dark:hover:border-[#94B83D] dark:hover:text-lime-200"
            >
              <Printer :size="14" />
              <span>Cetak Laporan</span>
            </button>

            <button
              type="button"
              @click="handleExportCsv"
              class="inline-flex cursor-pointer items-center gap-1.5 rounded-full bg-[#6D8729] px-4 py-2 text-xs font-extrabold text-white transition-all duration-200 hover:-translate-y-0.5 hover:bg-[#50631D] active:translate-y-0 active:scale-95"
            >
              <Download :size="14" />
              <span>Ekspor CSV</span>
            </button>
          </div>
        </div>

        <!-- Bar Filter Parameter -->
        <section
          :class="[
            'mb-6 rounded-[24px] border border-[#E2E8F0] bg-white p-5 shadow-2xs transition-all duration-500 delay-75 ease-out dark:border-slate-700/80 dark:bg-slate-800/90',
            isMountedAnim ? 'translate-y-0 opacity-100' : 'translate-y-3 opacity-0',
          ]"
        >
          <form @submit.prevent="fetchLaporan" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_1fr_auto_auto] lg:items-end">
            <div>
              <label class="mb-1 block text-[10px] font-extrabold tracking-wider text-[#64748B] uppercase dark:text-slate-400">
                TANGGAL MULAI
              </label>
              <input
                v-model="tanggalMulai"
                type="date"
                class="w-full rounded-2xl border border-[#E2E8F0] bg-[#FAFBF9] px-3.5 py-2 text-xs font-semibold text-[#0F172A] focus:border-olive focus:bg-white focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:focus:border-[#94B83D] dark:focus:bg-slate-900"
              />
            </div>

            <div>
              <label class="mb-1 block text-[10px] font-extrabold tracking-wider text-[#64748B] uppercase dark:text-slate-400">
                TANGGAL SELESAI
              </label>
              <input
                v-model="tanggalSelesai"
                type="date"
                class="w-full rounded-2xl border border-[#E2E8F0] bg-[#FAFBF9] px-3.5 py-2 text-xs font-semibold text-[#0F172A] focus:border-olive focus:bg-white focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:focus:border-[#94B83D] dark:focus:bg-slate-900"
              />
            </div>

            <div>
              <label class="mb-1 block text-[10px] font-extrabold tracking-wider text-[#64748B] uppercase dark:text-slate-400">
                AREA PARKIR
              </label>
              <select
                v-model="selectedAreaId"
                class="w-full cursor-pointer rounded-2xl border border-[#E2E8F0] bg-[#FAFBF9] px-3.5 py-2 text-xs font-semibold text-[#0F172A] focus:border-olive focus:bg-white focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:focus:border-[#94B83D] dark:focus:bg-slate-900"
              >
                <option value="">Semua Area</option>
                <option
                  v-for="area in areaFilterOptions"
                  :key="area.id"
                  :value="area.id"
                >
                  {{ area.nama }}
                </option>
              </select>
            </div>

            <div>
              <label class="mb-1 block text-[10px] font-extrabold tracking-wider text-[#64748B] uppercase dark:text-slate-400">
                JENIS KENDARAAN
              </label>
              <select
                v-model="selectedJenis"
                class="w-full cursor-pointer rounded-2xl border border-[#E2E8F0] bg-[#FAFBF9] px-3.5 py-2 text-xs font-semibold text-[#0F172A] focus:border-olive focus:bg-white focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:focus:border-[#94B83D] dark:focus:bg-slate-900"
              >
                <option value="">Semua Jenis</option>
                <option
                  v-for="jenis in jenisFilterOptions"
                  :key="jenis"
                  :value="jenis"
                >
                  {{ formatLabel(jenis) }}
                </option>
              </select>
            </div>

            <button
              type="submit"
              :disabled="isLoading"
              class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-2xl bg-[#0F172A] px-4 py-2.5 text-xs font-extrabold text-white transition-colors hover:bg-[#1E293B] disabled:opacity-60 dark:bg-[#6D8729] dark:hover:bg-[#50631D]"
            >
              <RefreshCw :size="13" :class="isLoading ? 'animate-spin' : ''" />
              <span>Terapkan</span>
            </button>

            <button
              type="button"
              @click="handleResetFilter"
              class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-2xl border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-xs font-bold text-[#475569] transition-colors hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-700"
            >
              <RotateCcw :size="13" />
              <span>Reset</span>
            </button>
          </form>
        </section>

        <p
          v-if="errorMessage"
          class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700 dark:border-rose-800/70 dark:bg-rose-900/40 dark:text-rose-200"
        >
          {{ errorMessage }}
        </p>

        <!-- 3 Kartu Ringkasan -->
        <div
          :class="[
            'mb-6 grid gap-4 transition-all duration-500 delay-100 ease-out md:grid-cols-3',
            isMountedAnim ? 'translate-y-0 opacity-100' : 'translate-y-3 opacity-0',
          ]"
        >
          <div class="rounded-[24px] border border-[#DCE8BE] bg-white p-5 shadow-2xs transition-colors duration-200 dark:border-slate-700/80 dark:bg-slate-800/90">
            <div class="flex items-center justify-between">
              <span class="text-[10px] font-extrabold tracking-wider text-[#64748B] uppercase dark:text-slate-400">
                TOTAL PENDAPATAN
              </span>
              <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#F3F8E4] text-olive dark:bg-lime-900/50 dark:text-[#B5D85A]">
                <Wallet :size="15" />
              </span>
            </div>
            <p class="mt-3 text-2xl font-extrabold text-[#0F172A] dark:text-slate-100">
              {{ formatRupiah(totalPendapatan) }}
            </p>
            <p class="mt-1.5 text-[11px] text-[#64748B] dark:text-slate-300">
              Akumulasi transaksi keluar sesuai filter
            </p>
          </div>

          <div class="rounded-[24px] border border-[#E2E8F0] bg-white p-5 shadow-2xs transition-colors duration-200 dark:border-slate-700/80 dark:bg-slate-800/90">
            <div class="flex items-center justify-between">
              <span class="text-[10px] font-extrabold tracking-wider text-[#64748B] uppercase dark:text-slate-400">
                JUMLAH TRANSAKSI KELUAR
              </span>
              <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#F3F8E4] text-olive dark:bg-lime-900/50 dark:text-[#B5D85A]">
                <ReceiptText :size="15" />
              </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
              <span class="text-3xl font-extrabold text-[#0F172A] dark:text-slate-100">
                {{ jumlahTransaksi }}
              </span>
              <span class="text-xs text-[#64748B] dark:text-slate-400">transaksi</span>
            </div>
            <p class="mt-1.5 text-[11px] text-[#64748B] dark:text-slate-300">
              Berstatus selesai &amp; memiliki waktu keluar
            </p>
          </div>

          <div class="rounded-[24px] border border-[#E2E8F0] bg-white p-5 shadow-2xs transition-colors duration-200 dark:border-slate-700/80 dark:bg-slate-800/90">
            <div class="flex items-center justify-between">
              <span class="text-[10px] font-extrabold tracking-wider text-[#64748B] uppercase dark:text-slate-400">
                TOTAL DURASI PARKIR
              </span>
              <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#F3F8E4] text-olive dark:bg-lime-900/50 dark:text-[#B5D85A]">
                <Clock :size="15" />
              </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
              <span class="text-3xl font-extrabold text-[#0F172A] dark:text-slate-100">
                {{ totalDurasiJam }}
              </span>
              <span class="text-xs text-[#64748B] dark:text-slate-400">jam</span>
            </div>
            <p class="mt-1.5 text-[11px] text-[#64748B] dark:text-slate-300">
              Rata-rata <strong class="text-[#334155] dark:text-slate-100">{{ rataRataDurasiJam }} jam</strong> per transaksi
            </p>
          </div>
        </div>

        <!-- Rincian per Jenis Kendaraan & per Area -->
        <div
          :class="[
            'mb-6 grid gap-6 transition-all duration-500 delay-150 ease-out xl:grid-cols-2',
            isMountedAnim ? 'translate-y-0 opacity-100' : 'translate-y-3 opacity-0',
          ]"
        >
          <section class="rounded-[24px] border border-[#E2E8F0] bg-white p-6 shadow-2xs transition-colors duration-200 dark:border-slate-700/80 dark:bg-slate-800/90">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3.5 dark:border-slate-700/80">
              <div>
                <p class="text-[10px] font-extrabold tracking-widest text-olive uppercase">
                  BREAKDOWN KENDARAAN
                </p>
                <h2 class="mt-0.5 text-base font-extrabold text-[#0F172A] dark:text-slate-100">
                  Rincian per Jenis Kendaraan
                </h2>
              </div>
              <span class="rounded-full bg-[#F3F8E4] px-3 py-1 text-[11px] font-bold text-[#3E4E14] dark:bg-lime-900/50 dark:text-lime-200">
                {{ rincianKendaraan.length }} Jenis
              </span>
            </div>

            <div class="mt-4 overflow-x-auto">
              <table class="w-full text-left text-xs">
                <thead>
                  <tr class="border-b border-slate-100 text-[10px] font-extrabold tracking-wider text-[#94A3B8] uppercase dark:border-slate-700/80 dark:text-slate-400">
                    <th class="py-2.5 pr-3">JENIS</th>
                    <th class="py-2.5 px-3 text-right">TRANSAKSI</th>
                    <th class="py-2.5 px-3 text-right">DURASI (JAM)</th>
                    <th class="py-2.5 pl-3 text-right">PENDAPATAN</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700/80">
                  <tr v-for="row in rincianKendaraan" :key="row.jenisLabel">
                    <td class="py-3 pr-3 font-bold text-[#0F172A] dark:text-slate-100">
                      <span class="inline-flex items-center gap-2">
                        <component :is="row.icon" :size="14" class="text-olive" />
                        <span>{{ row.jenisLabel }}</span>
                      </span>
                    </td>
                    <td class="py-3 px-3 text-right font-semibold text-[#334155] dark:text-slate-200">
                      {{ row.unit }}
                    </td>
                    <td class="py-3 px-3 text-right font-mono text-[11px] text-[#475569] dark:text-slate-300">
                      {{ row.jam }}j
                    </td>
                    <td class="py-3 pl-3 text-right font-extrabold text-[#0F172A] dark:text-slate-100">
                      {{ formatRupiah(row.omzet) }}
                      <span class="block text-[10px] font-bold text-olive">{{ row.pct }}%</span>
                    </td>
                  </tr>
                  <tr v-if="rincianKendaraan.length === 0">
                    <td colspan="4" class="py-8 text-center text-xs text-[#64748B] dark:text-slate-300">
                      Tidak ada rincian jenis kendaraan pada periode ini.
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>

          <section class="rounded-[24px] border border-[#E2E8F0] bg-white p-6 shadow-2xs transition-colors duration-200 dark:border-slate-700/80 dark:bg-slate-800/90">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3.5 dark:border-slate-700/80">
              <div>
                <p class="text-[10px] font-extrabold tracking-widest text-olive uppercase">
                  BREAKDOWN AREA
                </p>
                <h2 class="mt-0.5 text-base font-extrabold text-[#0F172A] dark:text-slate-100">
                  Rincian per Area Parkir
                </h2>
              </div>
              <span class="rounded-full bg-[#F3F8E4] px-3 py-1 text-[11px] font-bold text-[#3E4E14] dark:bg-lime-900/50 dark:text-lime-200">
                {{ rincianArea.length }} Area
              </span>
            </div>

            <div class="mt-4 overflow-x-auto">
              <table class="w-full text-left text-xs">
                <thead>
                  <tr class="border-b border-slate-100 text-[10px] font-extrabold tracking-wider text-[#94A3B8] uppercase dark:border-slate-700/80 dark:text-slate-400">
                    <th class="py-2.5 pr-3">AREA PARKIR</th>
                    <th class="py-2.5 px-3 text-right">TRANSAKSI</th>
                    <th class="py-2.5 pl-3 text-right">PENDAPATAN</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700/80">
                  <tr v-for="area in rincianArea" :key="area.key">
                    <td class="py-3 pr-3 font-bold text-[#0F172A] dark:text-slate-100">
                      <span class="inline-flex items-center gap-2">
                        <MapPin :size="14" class="text-olive" />
                        <span>{{ area.namaArea }}</span>
                      </span>
                    </td>
                    <td class="py-3 px-3 text-right font-semibold text-[#334155] dark:text-slate-200">
                      {{ area.unit }}
                    </td>
                    <td class="py-3 pl-3 text-right font-extrabold text-[#0F172A] dark:text-slate-100">
                      {{ formatRupiah(area.omzet) }}
                      <span class="block text-[10px] font-bold text-olive">{{ area.pct }}%</span>
                    </td>
                  </tr>
                  <tr v-if="rincianArea.length === 0">
                    <td colspan="3" class="py-8 text-center text-xs text-[#64748B] dark:text-slate-300">
                      Tidak ada rincian area parkir pada periode ini.
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>
        </div>

        <!-- Log Rincian Transaksi Keluar -->
        <section class="rounded-[24px] border border-[#E2E8F0] bg-white p-6 shadow-2xs transition-colors duration-200 dark:border-slate-700/80 dark:bg-slate-800/90">
          <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4 dark:border-slate-700/80">
            <div>
              <h2 class="text-base font-extrabold text-[#0F172A] dark:text-slate-100">
                Rincian Transaksi Keluar
              </h2>
              <p class="mt-0.5 text-xs text-[#64748B] dark:text-slate-300">
                Daftar transaksi keluar terverifikasi pada rentang tanggal terpilih.
              </p>
            </div>

            <div class="relative w-full sm:w-64">
              <Search :size="14" class="absolute top-1/2 left-3.5 -translate-y-1/2 text-[#94A3B8] dark:text-slate-400" />
              <input
                v-model="searchLog"
                @input="currentPage = 1"
                type="text"
                placeholder="Cari Plat / No Transaksi / Area..."
                class="w-full rounded-full border border-[#E2E8F0] bg-[#FAFBF9] py-2 pr-4 pl-9 text-xs text-[#0F172A] focus:border-olive focus:bg-white focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-400 dark:focus:border-[#94B83D] dark:focus:bg-slate-900"
              />
            </div>
          </div>

          <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead>
                <tr class="border-b border-slate-100 text-[10px] font-extrabold tracking-wider text-[#94A3B8] uppercase dark:border-slate-700/80 dark:text-slate-400">
                  <th class="py-3 pr-3">NO TRANSAKSI</th>
                  <th class="py-3 px-3">PLAT NOMOR</th>
                  <th class="py-3 px-3">JENIS</th>
                  <th class="py-3 px-3">AREA</th>
                  <th class="py-3 px-3">MASUK</th>
                  <th class="py-3 px-3">KELUAR</th>
                  <th class="py-3 px-3 text-right">DURASI</th>
                  <th class="py-3 pl-3 text-right">TOTAL BIAYA</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-700/80">
                <tr
                  v-for="trx in paginatedTransactions"
                  :key="trx.id"
                  class="hover:bg-[#FAFBF9] dark:hover:bg-slate-900/60"
                >
                  <td class="py-3 pr-3 font-mono text-[11px] font-bold text-olive">
                    {{ trx.noTransaksi }}
                  </td>
                  <td class="py-3 px-3 font-mono text-xs font-extrabold text-[#0F172A] dark:text-slate-100">
                    {{ trx.plat }}
                  </td>
                  <td class="py-3 px-3 font-semibold text-[#334155] dark:text-slate-200">
                    {{ trx.jenisLabel }}
                  </td>
                  <td class="py-3 px-3 text-[#475569] dark:text-slate-300">
                    {{ trx.areaNama }}
                  </td>
                  <td class="py-3 px-3 font-mono text-[11px] text-[#475569] dark:text-slate-300">
                    {{ trx.waktuMasukText }}
                  </td>
                  <td class="py-3 px-3 font-mono text-[11px] text-[#475569] dark:text-slate-300">
                    {{ trx.waktuKeluarText }}
                  </td>
                  <td class="py-3 px-3 text-right font-bold text-[#334155] dark:text-slate-200">
                    {{ trx.durasiJam }}j
                  </td>
                  <td class="py-3 pl-3 text-right">
                    <span class="font-extrabold text-[#0F172A] dark:text-slate-100">
                      {{ formatRupiah(trx.biayaTotal) }}
                    </span>
                    <span
                      v-if="trx.karcisHilang && trx.biayaDenda > 0"
                      class="block text-[10px] font-semibold text-rose-600 dark:text-rose-300"
                    >
                      Denda {{ formatRupiah(trx.biayaDenda) }}
                    </span>
                  </td>
                </tr>

                <tr v-if="!isLoading && paginatedTransactions.length === 0">
                  <td colspan="8" class="py-10 text-center text-xs text-[#64748B] dark:text-slate-300">
                    Tidak ada transaksi keluar yang cocok dengan filter.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Paginasi -->
          <div class="mt-5 flex flex-col items-center justify-between gap-3 border-t border-slate-100 pt-4 text-[11px] text-[#64748B] dark:border-slate-700/70 dark:text-slate-300 sm:flex-row">
  <span>
    Menampilkan {{ paginatedTransactions.length }} dari {{ normalizedTransactions.length }} transaksi
  </span>

  <div class="flex items-center gap-1.5">
    <button
      type="button"
      :disabled="currentPage <= 1 || isLoading"
      @click="goToPage(currentPage - 1)"
      class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-full border border-[#E2E8F0] text-[#64748B] transition-colors hover:border-olive hover:text-olive dark:border-slate-600 dark:text-slate-200 disabled:cursor-not-allowed disabled:opacity-40"
    >
      <ChevronLeft :size="13" />
    </button>

    <button
      v-for="p in pageNumbers"
      :key="p"
      type="button"
      :disabled="isLoading"
      @click="goToPage(p)"
      :class="[
        'h-7 min-w-7 cursor-pointer rounded-full px-2.5 text-[10.5px] font-bold transition-colors',
        currentPage === p
          ? 'bg-olive text-white'
          : 'border border-[#E2E8F0] text-[#475569] hover:border-olive hover:text-olive dark:border-slate-600 dark:text-slate-200',
      ]"
    >
      {{ p }}
    </button>

    <button
      type="button"
      :disabled="currentPage >= totalPages || isLoading"
      @click="goToPage(currentPage + 1)"
      class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-full border border-[#E2E8F0] text-[#64748B] transition-colors hover:border-olive hover:text-olive dark:border-slate-600 dark:text-slate-200 disabled:cursor-not-allowed disabled:opacity-40"
    >
      <ChevronRight :size="13" />
    </button>
  </div>
</div>
        </section>
      </DashboardLayout>
    </div>

    <!-- Lembar Cetak Formal (Hanya Muncul Saat Cetak / Print Preview) -->
    <div class="formal-print-sheet">
      <header class="formal-header">
        <div>
          <p class="formal-kicker">PARKFLOW • REKAPITULASI KEUANGAN PARKIR</p>
          <h1 class="formal-title">LAPORAN PENDAPATAN PARKIR</h1>
          <p class="formal-subtitle">
            Dokumen rekapitulasi transaksi kendaraan keluar terverifikasi
          </p>
        </div>
        <div class="formal-doc-meta">
          <div><span>Dicetak:</span> <strong>{{ waktuCetakFormal }}</strong></div>
          <div><span>Pengguna:</span> <strong>{{ ownerName }}</strong></div>
        </div>
      </header>

      <section class="formal-meta-box">
        <div class="formal-meta-grid">
          <div>
            <span class="formal-meta-label">Periode Laporan</span>
            <strong class="formal-meta-value">{{ periodeLaporanText }}</strong>
          </div>
          <div>
            <span class="formal-meta-label">Filter Area Parkir</span>
            <strong class="formal-meta-value">{{ selectedAreaLabel }}</strong>
          </div>
          <div>
            <span class="formal-meta-label">Filter Jenis Kendaraan</span>
            <strong class="formal-meta-value">{{ selectedJenisLabel }}</strong>
          </div>
        </div>
      </section>

      <section class="formal-summary-grid">
        <div class="formal-summary-card">
          <span class="formal-summary-title">Total Pendapatan</span>
          <strong class="formal-summary-num">{{ formatRupiah(totalPendapatan) }}</strong>
          <small>Akumulasi biaya transaksi keluar</small>
        </div>
        <div class="formal-summary-card">
          <span class="formal-summary-title">Jumlah Transaksi Keluar</span>
          <strong class="formal-summary-num">{{ jumlahTransaksi }} Transaksi</strong>
          <small>Status selesai terverifikasi</small>
        </div>
        <div class="formal-summary-card">
          <span class="formal-summary-title">Total Durasi Parkir</span>
          <strong class="formal-summary-num">{{ totalDurasiJam }} Jam</strong>
          <small>Rata-rata {{ rataRataDurasiJam }} jam / transaksi</small>
        </div>
      </section>

      <section class="formal-two-col">
        <div class="formal-block">
          <h2 class="formal-section-title">I. Rincian per Jenis Kendaraan</h2>
          <table class="formal-table">
            <thead>
              <tr>
                <th>Jenis Kendaraan</th>
                <th class="text-right">Transaksi</th>
                <th class="text-right">Durasi</th>
                <th class="text-right">Pendapatan</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in rincianKendaraan" :key="row.jenisLabel">
                <td>{{ row.jenisLabel }}</td>
                <td class="text-right">{{ row.unit }}</td>
                <td class="text-right">{{ row.jam }}j</td>
                <td class="text-right"><strong>{{ formatRupiah(row.omzet) }}</strong> ({{ row.pct }}%)</td>
              </tr>
              <tr v-if="rincianKendaraan.length === 0">
                <td colspan="4" class="text-center text-muted">Tidak ada data pada periode ini.</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="formal-block">
          <h2 class="formal-section-title">II. Rincian per Area Parkir</h2>
          <table class="formal-table">
            <thead>
              <tr>
                <th>Area Parkir</th>
                <th class="text-right">Transaksi</th>
                <th class="text-right">Pendapatan</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="area in rincianArea" :key="area.key">
                <td>{{ area.namaArea }}</td>
                <td class="text-right">{{ area.unit }}</td>
                <td class="text-right"><strong>{{ formatRupiah(area.omzet) }}</strong> ({{ area.pct }}%)</td>
              </tr>
              <tr v-if="rincianArea.length === 0">
                <td colspan="3" class="text-center text-muted">Tidak ada data pada periode ini.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <section class="formal-block formal-mt">
        <h2 class="formal-section-title">III. Rincian Transaksi Keluar</h2>
        <table class="formal-table">
          <thead>
            <tr>
              <th>No. Transaksi</th>
              <th>Plat Nomor</th>
              <th>Jenis</th>
              <th>Area</th>
              <th>Masuk</th>
              <th>Keluar</th>
              <th class="text-right">Durasi</th>
              <th class="text-right">Total Biaya</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="trx in normalizedTransactions" :key="trx.id">
              <td class="mono">{{ trx.noTransaksi }}</td>
              <td class="mono"><strong>{{ trx.plat }}</strong></td>
              <td>{{ trx.jenisLabel }}</td>
              <td>{{ trx.areaNama }}</td>
              <td>{{ trx.waktuMasukText }}</td>
              <td>{{ trx.waktuKeluarText }}</td>
              <td class="text-right">{{ trx.durasiJam }}j</td>
              <td class="text-right"><strong>{{ formatRupiah(trx.biayaTotal) }}</strong></td>
            </tr>
            <tr v-if="normalizedTransactions.length === 0">
              <td colspan="8" class="text-center text-muted">Tidak ada transaksi keluar pada periode ini.</td>
            </tr>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="6" class="text-right"><strong>Total Keseluruhan</strong></td>
              <td class="text-right"><strong>{{ totalDurasiJam }}j</strong></td>
              <td class="text-right"><strong>{{ formatRupiah(totalPendapatan) }}</strong></td>
            </tr>
          </tfoot>
        </table>
      </section>

      <footer class="formal-sign-area">
        <div class="formal-sign-box">
          <p>Mengetahui / Disahkan oleh,</p>
          <p class="formal-sign-role">Owner / Penanggung Jawab</p>
          <div class="formal-sign-space" />
          <p class="formal-sign-name">{{ ownerName }}</p>
        </div>
      </footer>
    </div>
  </div>
</template>

<style>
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

.formal-print-sheet {
  display: none;
}

@page {
  size: A4 portrait;
  margin: 14mm 14mm 16mm 14mm;
}

@media print {
  html,
  body {
    width: 100%;
    height: auto;
    margin: 0 !important;
    padding: 0 !important;
    background: #ffffff !important;
    color: #0f172a !important;
    font-family: 'Segoe UI', Arial, sans-serif;
  }

  body > *:not(#app) {
    display: none !important;
  }

  #app > *:not(.laporan-pendapatan-root) {
    display: none !important;
  }

  .laporan-pendapatan-root .screen-only {
    display: none !important;
  }

  .laporan-pendapatan-root .formal-print-sheet {
    display: block !important;
    width: 100%;
    color: #0f172a;
    background: #ffffff;
  }

  .formal-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    padding-bottom: 10px;
    border-bottom: 2px solid #1e293b;
  }

  .formal-kicker {
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: #50631d;
    margin: 0 0 3px 0;
  }

  .formal-title {
    font-size: 18px;
    font-weight: 800;
    letter-spacing: 0.02em;
    margin: 0;
    color: #0f172a;
  }

  .formal-subtitle {
    font-size: 10.5px;
    color: #475569;
    margin: 2px 0 0 0;
  }

  .formal-doc-meta {
    text-align: right;
    font-size: 10px;
    color: #334155;
    line-height: 1.5;
  }

  .formal-meta-box {
    margin-top: 10px;
    padding: 8px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    background: #f8fafc;
  }

  .formal-meta-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
  }

  .formal-meta-label {
    display: block;
    font-size: 9px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748b;
  }

  .formal-meta-value {
    font-size: 10.5px;
    color: #0f172a;
  }

  .formal-summary-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    margin-top: 12px;
    break-inside: avoid;
    page-break-inside: avoid;
  }

  .formal-summary-card {
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 9px 11px;
    background: #ffffff;
  }

  .formal-summary-title {
    display: block;
    font-size: 9px;
    font-weight: 700;
    text-transform: uppercase;
    color: #64748b;
  }

  .formal-summary-num {
    display: block;
    font-size: 14px;
    font-weight: 800;
    color: #0f172a;
    margin-top: 3px;
  }

  .formal-summary-card small {
    display: block;
    font-size: 9.5px;
    color: #475569;
    margin-top: 2px;
  }

  .formal-two-col {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin-top: 14px;
    break-inside: avoid;
    page-break-inside: avoid;
  }

  .formal-block {
    break-inside: avoid;
    page-break-inside: avoid;
  }

  .formal-mt {
    margin-top: 14px;
  }

  .formal-section-title {
    font-size: 11px;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 6px 0;
  }

  .formal-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 9.5px;
  }

  .formal-table th,
  .formal-table td {
    border: 1px solid #cbd5e1;
    padding: 5px 7px;
    vertical-align: middle;
  }

  .formal-table th {
    background: #f1f5f9;
    font-weight: 700;
    text-align: left;
    color: #0f172a;
  }

  .formal-table tr {
    break-inside: avoid;
    page-break-inside: avoid;
  }

  .formal-table tfoot td {
    background: #f8fafc;
    border-top: 1.5px solid #334155;
  }

  .formal-table .text-right {
    text-align: right;
  }

  .formal-table .text-center {
    text-align: center;
  }

  .formal-table .mono {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 9px;
  }

  .formal-table .text-muted {
    color: #64748b;
  }

  .formal-sign-area {
    display: flex;
    justify-content: flex-end;
    margin-top: 22px;
    break-inside: avoid;
    page-break-inside: avoid;
  }

  .formal-sign-box {
    width: 210px;
    text-align: center;
    font-size: 10px;
    color: #0f172a;
  }

  .formal-sign-box p {
    margin: 0;
  }

  .formal-sign-role {
    font-weight: 700;
    margin-top: 2px !important;
  }

  .formal-sign-space {
    height: 48px;
  }

  .formal-sign-name {
    font-weight: 700;
    border-top: 1px solid #334155;
    padding-top: 4px;
    display: inline-block;
    min-width: 150px;
  }
}
</style>