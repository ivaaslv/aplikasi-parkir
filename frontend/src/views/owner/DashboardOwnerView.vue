<script setup>
import {
  TrendingUp,
  ReceiptText,
  Clock,
  ParkingSquare,
  Car,
  Bike,
  Truck,
  Sparkles,
  FileSpreadsheet,
  ArrowRight,
  RefreshCw,
  CalendarDays,
} from 'lucide-vue-next'
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import DashboardLayout from '../layouts/DashboardLayout.vue'
import api from '../../services/api'
import { getAuthUser } from '../../router'

const router = useRouter()
const authState = getAuthUser()

const currentRole = ref(String(authState.role || 'owner').toLowerCase())
const authUser = ref(authState.user)
const activeMenu = ref('dashboard-owner')

const selectedPeriod = ref('7d') // 'today' | '7d' | '30d' | '6m'
const isLoading = ref(false)
const isMountedAnim = ref(false)
const errorMessage = ref('')

const reportPayload = ref({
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

const periods = [
  { key: 'today', label: 'Hari Ini' },
  { key: '7d', label: '7 Hari' },
  { key: '30d', label: '30 Hari' },
  { key: '6m', label: '6 Bulan' },
]

const formatRupiah = (amount) =>
  new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(Number(amount) || 0)

const toIsoDateInput = (dateObj) => {
  const y = dateObj.getFullYear()
  const m = String(dateObj.getMonth() + 1).padStart(2, '0')
  const d = String(dateObj.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

const getDateRangeByPeriod = (periodKey) => {
  const now = new Date()
  const endStr = toIsoDateInput(now)

  if (periodKey === 'today') {
    return { tanggal_mulai: endStr, tanggal_selesai: endStr }
  }

  if (periodKey === '30d') {
    const start = new Date(now)
    start.setDate(now.getDate() - 29)
    return { tanggal_mulai: toIsoDateInput(start), tanggal_selesai: endStr }
  }

  if (periodKey === '6m') {
    const start = new Date(now)
    start.setMonth(now.getMonth() - 6)
    return { tanggal_mulai: toIsoDateInput(start), tanggal_selesai: endStr }
  }

  // Default: 7 hari terakhir
  const start = new Date(now)
  start.setDate(now.getDate() - 6)
  return { tanggal_mulai: toIsoDateInput(start), tanggal_selesai: endStr }
}

const ownerName = computed(
  () =>
    authUser.value?.nama_lengkap ||
    authUser.value?.nama ||
    authUser.value?.name ||
    authUser.value?.username ||
    'Owner'
)

const greetingText = computed(() => {
  const hour = new Date().getHours()
  if (hour < 11) return 'Selamat Pagi'
  if (hour < 15) return 'Selamat Siang'
  if (hour < 18) return 'Selamat Sore'
  return 'Selamat Malam'
})

const totalPendapatan = computed(
  () => Number(reportPayload.value?.ringkasan?.total_pendapatan ?? 0)
)

const jumlahTransaksi = computed(
  () => Number(reportPayload.value?.ringkasan?.jumlah_transaksi ?? 0)
)

const totalDurasiJam = computed(
  () => Number(reportPayload.value?.ringkasan?.total_durasi_jam ?? 0)
)

const rataRataDurasiJam = computed(() => {
  if (jumlahTransaksi.value <= 0) return '0.0'
  return (totalDurasiJam.value / jumlahTransaksi.value).toFixed(1)
})

const rataRataPendapatanPerTransaksi = computed(() => {
  if (jumlahTransaksi.value <= 0) return 0
  return Math.round(totalPendapatan.value / jumlahTransaksi.value)
})

// Data titik grafik pendapatan berdasarkan transaksi keluar
const revenueChartSeries = computed(() => {
  const list = Array.isArray(reportPayload.value?.data) ? reportPayload.value.data : []
  if (list.length === 0) {
    return [18, 26, 22, 38, 34, 48, 42]
  }

  const groupedByDay = new Map()
  list.forEach((trx) => {
    const rawDate = trx.waktu_keluar || trx.created_at
    const d = rawDate ? new Date(rawDate) : new Date()
    const key = Number.isNaN(d.getTime()) ? 'hari' : toIsoDateInput(d)
    const prev = groupedByDay.get(key) || 0
    groupedByDay.set(key, prev + Number(trx.biaya_total ?? 0))
  })

  const values = Array.from(groupedByDay.entries())
    .sort((a, b) => a[0].localeCompare(b[0]))
    .slice(-7)
    .map((entry) => entry[1])

  return values.length === 1 ? [values[0] * 0.65, values[0]] : values
})

const revenueSparkline = computed(() => {
  const series = revenueChartSeries.value
  const width = 220
  const height = 56
  const padX = 6
  const padY = 8

  const minVal = Math.min(...series)
  const maxVal = Math.max(...series)
  const span = maxVal - minVal || 1

  const coords = series.map((val, idx) => {
    const x =
      series.length === 1
        ? width / 2
        : padX + (idx / (series.length - 1)) * (width - padX * 2)
    const normalized = (val - minVal) / span
    const y = height - padY - normalized * (height - padY * 2)
    return { x, y }
  })

  const linePath = coords
    .map((pt, i) => `${i === 0 ? 'M' : 'L'} ${pt.x.toFixed(1)} ${pt.y.toFixed(1)}`)
    .join(' ')

  const areaPath =
    coords.length > 0
      ? `${linePath} L ${coords[coords.length - 1].x.toFixed(1)} ${(height - 2).toFixed(1)} L ${coords[0].x.toFixed(1)} ${(height - 2).toFixed(1)} Z`
      : ''

  return {
    width,
    height,
    linePath,
    areaPath,
    lastPoint: coords[coords.length - 1] || { x: width - padX, y: height / 2 },
  }
})

const getVehicleIcon = (jenisRaw) => {
  const j = String(jenisRaw || '').toLowerCase()
  if (j.includes('motor') || j.includes('roda 2')) return Bike
  if (j.includes('truk') || j.includes('box') || j.includes('bus')) return Truck
  if (j.includes('vip') || j.includes('valet')) return Sparkles
  return Car
}

const breakdownKendaraan = computed(() => {
  const items = Array.isArray(reportPayload.value?.breakdown?.per_jenis_kendaraan)
    ? reportPayload.value.breakdown.per_jenis_kendaraan
    : []
  const totalOmzet = totalPendapatan.value

  return items.map((item) => {
    const omzet = Number(item.total_pendapatan ?? 0)
    const unit = Number(item.jumlah_transaksi ?? 0)
    const jam = Number(item.total_durasi_jam ?? 0)
    const avgJam = unit > 0 ? (jam / unit).toFixed(1) : '0.0'
    const sharePct = totalOmzet > 0 ? ((omzet / totalOmzet) * 100).toFixed(1) : '0.0'
    const jenisSlug = String(item.jenis_kendaraan || 'kendaraan')
    const jenisLabel = jenisSlug
      .split(' ')
      .filter(Boolean)
      .map((w) => w.charAt(0).toUpperCase() + w.slice(1))
      .join(' ')

    return {
      key: jenisSlug,
      label: jenisLabel,
      unit,
      avgJam,
      omzet,
      sharePct,
      barWidth: Math.min(100, Math.max(6, Number(sharePct))),
      icon: getVehicleIcon(jenisSlug),
    }
  })
})

const breakdownArea = computed(() => {
  const items = Array.isArray(reportPayload.value?.breakdown?.per_area)
    ? reportPayload.value.breakdown.per_area
    : []
  const maxOmzet = Math.max(
    1,
    ...items.map((i) => Number(i.total_pendapatan ?? 0))
  )

  return items.map((item, idx) => {
    const omzet = Number(item.total_pendapatan ?? 0)
    const unit = Number(item.jumlah_transaksi ?? 0)
    const namaArea = item.nama_area || `Area ${idx + 1}`
    const initial = namaArea.trim().charAt(0).toUpperCase() || 'A'
    const ratioPct = Math.round((omzet / maxOmzet) * 100)

    return {
      key: `${namaArea}-${idx}`,
      initial,
      namaArea,
      unit,
      omzet,
      ratioPct,
    }
  })
})

const fetchOwnerReport = async () => {
  isLoading.value = true
  errorMessage.value = ''

  try {
    const range = getDateRangeByPeriod(selectedPeriod.value)
    const { data } = await api.get('/laporan/pendapatan', {
      params: range,
    })

    reportPayload.value = {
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
  } catch (err) {
    errorMessage.value =
      err?.response?.data?.message || 'Gagal memuat data laporan pendapatan.'
  } finally {
    isLoading.value = false
  }
}

watch(selectedPeriod, () => {
  fetchOwnerReport()
})

const goToLaporanPendapatan = () => {
  router.push('/owner/laporan-pendapatan')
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

  if (authState.token) {
    try {
      const { data } = await api.get('/auth/me')
      if (data?.user) {
        authUser.value = data.user
        currentRole.value = String(data.user.role || currentRole.value).toLowerCase()
        localStorage.setItem('user', JSON.stringify(data.user))
      }
    } catch {
      // Ditangani interceptor
    }
  }

  await fetchOwnerReport()
})
</script>

<template>
  <DashboardLayout
    :current-role="currentRole"
    :active-menu="activeMenu"
    :user="authUser"
    @update:active-menu="(val) => (activeMenu = val)"
    @logout="handleLogout"
  >
    <!-- Header Dashboard Owner -->
    <div
      :class="[
        'mb-6 flex flex-wrap items-start justify-between gap-4 transition-all duration-500 ease-out',
        isMountedAnim ? 'translate-y-0 opacity-100' : 'translate-y-3 opacity-0',
      ]"
    >
      <div>
        <span class="inline-flex items-center gap-1.5 rounded-full border border-[#DCE8BE] bg-[#F3F8E4] px-3 py-1 text-[10px] font-extrabold tracking-wider text-[#3E4E14] uppercase dark:border-lime-800/70 dark:bg-lime-900/50 dark:text-lime-200">
          <span>EXECUTIVE INSIGHT</span>
        </span>
        <h1 class="mt-2 text-2xl font-extrabold text-[#0F172A] dark:text-slate-100">
          Dashboard Eksekutif Owner
        </h1>
        <p class="mt-1 text-xs text-[#64748B] dark:text-slate-300">
          {{ greetingText }}, <strong class="text-[#334155] dark:text-slate-100">{{ ownerName }}</strong> • Ringkasan pendapatan &amp; aktivitas keluar terverifikasi.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <div class="inline-flex rounded-full border border-[#E2E8F0] bg-white p-1 shadow-2xs dark:border-slate-700/80 dark:bg-slate-800/90">
          <button
            v-for="item in periods"
            :key="item.key"
            type="button"
            @click="selectedPeriod = item.key"
            :class="[
              'cursor-pointer rounded-full px-3.5 py-1.5 text-[11px] font-bold transition-all duration-200',
              selectedPeriod === item.key
                ? 'bg-[#0F172A] text-white shadow-2xs dark:bg-[#6D8729]'
                : 'text-[#64748B] hover:text-[#0F172A] dark:text-slate-300 dark:hover:text-slate-100',
            ]"
          >
            {{ item.label }}
          </button>
        </div>

        <button
          type="button"
          @click="fetchOwnerReport"
          :disabled="isLoading"
          class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-[#E2E8F0] bg-white px-4 py-2 text-[11px] font-bold text-[#334155] transition-all duration-200 hover:border-olive hover:bg-[#F4F8EA] hover:text-olive active:scale-95 disabled:opacity-60 dark:border-slate-600 dark:bg-slate-800/90 dark:hover:bg-slate-800/90 dark:text-slate-200 dark:hover:border-[#94B83D] dark:hover:text-lime-200"
        >
          <RefreshCw :size="12" :class="isLoading ? 'animate-spin' : ''" />
          <span>{{ isLoading ? 'Memuat...' : 'Refresh' }}</span>
        </button>
      </div>
    </div>

    <p
      v-if="errorMessage"
      class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700 dark:border-rose-800/70 dark:bg-rose-900/40 dark:text-rose-200"
    >
      {{ errorMessage }}
    </p>

    <!-- 4 Kartu Metrik Utama (Grafik Total Pendapatan Dipertahankan) -->
    <div
      :class="[
        'mb-6 grid gap-4 transition-all duration-500 delay-75 ease-out sm:grid-cols-2 xl:grid-cols-4',
        isMountedAnim ? 'translate-y-0 opacity-100' : 'translate-y-3 opacity-0',
      ]"
    >
      <!-- Kartu Total Pendapatan + Grafik -->
      <div class="group flex flex-col justify-between rounded-[24px] border border-[#DCE8BE] bg-white p-5 shadow-2xs transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md dark:border-slate-700/80 dark:bg-slate-800/90 dark:hover:border-[#94B83D]/60">
        <div>
          <div class="flex items-center justify-between gap-2">
            <span class="text-[10px] font-extrabold tracking-wider text-[#64748B] uppercase dark:text-slate-400">
              TOTAL PENDAPATAN
            </span>
            <span class="inline-flex items-center gap-1 rounded-full bg-[#EAF6C9] px-2 py-0.5 text-[10px] font-extrabold text-[#3E4E14] dark:bg-lime-900/50 dark:text-lime-200">
              <TrendingUp :size="11" />
              <span>Terverifikasi</span>
            </span>
          </div>

          <p class="mt-2.5 text-2xl font-extrabold text-[#0F172A] transition-colors duration-200 group-hover:text-olive dark:text-slate-100">
            {{ formatRupiah(totalPendapatan) }}
          </p>
          <p class="mt-0.5 text-[11px] text-[#64748B] dark:text-slate-300">
            Rata-rata {{ formatRupiah(rataRataPendapatanPerTransaksi) }} / transaksi
          </p>
        </div>

        <div class="mt-3 rounded-2xl border border-[#EEF3E0] bg-[#FAFBF9] px-2.5 pt-2 pb-1 dark:border-slate-700/80 dark:bg-slate-900">
          <svg
            :viewBox="`0 0 ${revenueSparkline.width} ${revenueSparkline.height}`"
            class="h-14 w-full overflow-visible"
          >
            <defs>
              <linearGradient id="ownerRevenueFill" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#84B528" stop-opacity="0.34" />
                <stop offset="100%" stop-color="#84B528" stop-opacity="0.02" />
              </linearGradient>
            </defs>
            <path
              v-if="revenueSparkline.areaPath"
              :d="revenueSparkline.areaPath"
              fill="url(#ownerRevenueFill)"
            />
            <path
              v-if="revenueSparkline.linePath"
              :d="revenueSparkline.linePath"
              fill="none"
              stroke="#84B528"
              stroke-width="2.4"
              stroke-linecap="round"
              stroke-linejoin="round"
            />
            <circle
              :cx="revenueSparkline.lastPoint.x"
              :cy="revenueSparkline.lastPoint.y"
              r="3.6"
              fill="#84B528"
              stroke="#FFFFFF"
              stroke-width="1.5"
            />
          </svg>
        </div>
      </div>

      <!-- Kartu Transaksi Selesai -->
      <div class="group flex flex-col justify-between rounded-[24px] border border-[#E2E8F0] bg-white p-5 shadow-2xs transition-all duration-300 hover:-translate-y-0.5 hover:border-[#DCE8BE] hover:shadow-md dark:border-slate-700/80 dark:bg-slate-800/90 dark:hover:border-[#94B83D]/60">
        <div>
          <div class="flex items-center justify-between gap-2">
            <span class="text-[10px] font-extrabold tracking-wider text-[#64748B] uppercase dark:text-slate-400">
              TRANSAKSI KELUAR
            </span>
            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#F3F8E4] text-olive transition-transform duration-300 group-hover:scale-110 dark:bg-lime-900/50 dark:text-[#B5D85A]">
              <ReceiptText :size="15" />
            </span>
          </div>

          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-extrabold text-[#0F172A] dark:text-slate-100">
              {{ jumlahTransaksi }}
            </span>
            <span class="text-xs font-semibold text-[#64748B] dark:text-slate-400">transaksi</span>
          </div>
          <p class="mt-1 text-[11px] text-[#64748B] dark:text-slate-300">
            Status selesai &amp; tercatat di laporan
          </p>
        </div>

        <div class="mt-4 rounded-2xl bg-[#FAFBF9] px-3.5 py-2.5 text-[11px] font-semibold text-[#475569] dark:bg-slate-900 dark:text-slate-300">
          Total akumulasi waktu: <strong class="text-[#0F172A] dark:text-slate-100">{{ totalDurasiJam }} jam</strong>
        </div>
      </div>

      <!-- Kartu Rata-Rata Durasi -->
      <div class="group flex flex-col justify-between rounded-[24px] border border-[#E2E8F0] bg-white p-5 shadow-2xs transition-all duration-300 hover:-translate-y-0.5 hover:border-[#DCE8BE] hover:shadow-md dark:border-slate-700/80 dark:bg-slate-800/90 dark:hover:border-[#94B83D]/60">
        <div>
          <div class="flex items-center justify-between gap-2">
            <span class="text-[10px] font-extrabold tracking-wider text-[#64748B] uppercase dark:text-slate-400">
              RATA-RATA DURASI
            </span>
            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#F3F8E4] text-olive transition-transform duration-300 group-hover:scale-110 dark:bg-lime-900/50 dark:text-[#B5D85A]">
              <Clock :size="15" />
            </span>
          </div>

          <div class="mt-3 flex items-baseline gap-1.5">
            <span class="text-3xl font-extrabold text-[#0F172A] dark:text-slate-100">
              {{ rataRataDurasiJam }}
            </span>
            <span class="text-xs font-semibold text-[#64748B] dark:text-slate-400">jam / kendaraan</span>
          </div>
          <p class="mt-1 text-[11px] text-[#64748B] dark:text-slate-300">
            Dihitung dari total jam transaksi selesai
          </p>
        </div>

        <div class="mt-4 rounded-2xl bg-[#FAFBF9] px-3.5 py-2.5 text-[11px] font-semibold text-[#475569] dark:bg-slate-900 dark:text-slate-300">
          Basis perhitungan: <strong class="text-olive">Durasi Jam Tercatat</strong>
        </div>
      </div>

      <!-- Kartu Area Tercatat -->
      <div class="group flex flex-col justify-between rounded-[24px] border border-[#E2E8F0] bg-white p-5 shadow-2xs transition-all duration-300 hover:-translate-y-0.5 hover:border-[#DCE8BE] hover:shadow-md dark:border-slate-700/80 dark:bg-slate-800/90 dark:hover:border-[#94B83D]/60">
        <div>
          <div class="flex items-center justify-between gap-2">
            <span class="text-[10px] font-extrabold tracking-wider text-[#64748B] uppercase dark:text-slate-400">
              AREA AKTIF DILAPORKAN
            </span>
            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#F3F8E4] text-olive transition-transform duration-300 group-hover:scale-110 dark:bg-lime-900/50 dark:text-[#B5D85A]">
              <ParkingSquare :size="15" />
            </span>
          </div>

          <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-extrabold text-[#0F172A] dark:text-slate-100">
              {{ breakdownArea.length }}
            </span>
            <span class="text-xs font-semibold text-[#64748B] dark:text-slate-400">area parkir</span>
          </div>
          <p class="mt-1 text-[11px] text-[#64748B] dark:text-slate-300">
            Jenis kendaraan terdata: <strong class="text-[#334155] dark:text-slate-100">{{ breakdownKendaraan.length }}</strong>
          </p>
        </div>

        <div class="mt-4 rounded-2xl bg-[#FAFBF9] px-3.5 py-2.5 text-[11px] font-semibold text-[#475569] dark:bg-slate-900 dark:text-slate-300">
          Data sinkron dengan <strong class="text-[#0F172A] dark:text-slate-100">Laporan Pendapatan</strong>
        </div>
      </div>
    </div>

    <!-- Bagian Tengah: Breakdown per Jenis Kendaraan + Ringkasan per Area -->
    <div
      :class="[
        'grid gap-6 transition-all duration-500 delay-100 ease-out xl:grid-cols-[1.35fr_0.95fr]',
        isMountedAnim ? 'translate-y-0 opacity-100' : 'translate-y-3 opacity-0',
      ]"
    >
      <!-- Breakdown Pendapatan Kendaraan -->
      <section class="rounded-[24px] border border-[#E2E8F0] bg-white p-6 shadow-2xs transition-colors duration-200 dark:border-slate-700/80 dark:bg-slate-800/90">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4 dark:border-slate-700/80">
          <div>
            <p class="text-[10px] font-extrabold tracking-widest text-olive uppercase">
              REVENUE DISTRIBUTION
            </p>
            <h2 class="mt-0.5 text-base font-extrabold text-[#0F172A] dark:text-slate-100">
              Breakdown Pendapatan Kendaraan
            </h2>
          </div>

          <span class="rounded-full bg-[#F3F8E4] px-3 py-1 text-[11px] font-bold text-[#3E4E14] dark:bg-lime-900/50 dark:text-lime-200">
            {{ breakdownKendaraan.length }} Kategori
          </span>
        </div>

        <div v-if="breakdownKendaraan.length > 0" class="mt-5 space-y-4">
          <div
            v-for="item in breakdownKendaraan"
            :key="item.key"
            class="rounded-2xl border border-slate-100 bg-[#FAFBF9] p-3.5 transition-colors duration-200 hover:border-[#DCE8BE] dark:border-slate-700/80 dark:bg-slate-900 dark:hover:border-[#94B83D]/60"
          >
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl border border-[#E2E8F0] bg-white text-olive dark:border-slate-700 dark:bg-slate-800">
                  <component :is="item.icon" :size="16" />
                </span>
                <div>
                  <p class="text-xs font-extrabold text-[#0F172A] dark:text-slate-100">{{ item.label }}</p>
                  <p class="text-[11px] text-[#64748B] dark:text-slate-400">
                    {{ item.unit }} transaksi • rata-rata {{ item.avgJam }} jam
                  </p>
                </div>
              </div>

              <div class="text-right">
                <p class="text-xs font-extrabold text-[#0F172A] dark:text-slate-100">
                  {{ formatRupiah(item.omzet) }}
                </p>
                <p class="text-[10.5px] font-bold text-olive">
                  {{ item.sharePct }}% omzet
                </p>
              </div>
            </div>

            <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-200/80 dark:bg-slate-700/80">
              <div
                class="h-full rounded-full bg-[#77A61D] transition-all duration-500 dark:bg-[#94B83D]"
                :style="{ width: `${item.barWidth}%` }"
              />
            </div>
          </div>
        </div>

        <div
          v-else
          class="mt-5 rounded-2xl border border-dashed border-slate-200 py-10 text-center text-xs text-[#64748B] dark:border-slate-700/80 dark:text-slate-300"
        >
          Belum ada transaksi keluar pada rentang waktu ini.
        </div>
      </section>

      <!-- Pendapatan per Area Parkir -->
      <section class="rounded-[24px] border border-[#E2E8F0] bg-white p-6 shadow-2xs transition-colors duration-200 dark:border-slate-700/80 dark:bg-slate-800/90">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4 dark:border-slate-700/80">
          <div>
            <p class="text-[10px] font-extrabold tracking-widest text-olive uppercase">
              AREA PERFORMANCE
            </p>
            <h2 class="mt-0.5 text-base font-extrabold text-[#0F172A] dark:text-slate-100">
              Pendapatan per Area Parkir
            </h2>
          </div>

          <CalendarDays :size="16" class="text-[#94A3B8] dark:text-slate-400" />
        </div>

        <div v-if="breakdownArea.length > 0" class="mt-5 space-y-3.5">
          <div
            v-for="area in breakdownArea"
            :key="area.key"
            class="flex items-center justify-between gap-3 rounded-2xl border border-[#E2E8F0] bg-[#FAFBF9] px-4 py-3 dark:border-slate-700/80 dark:bg-slate-900"
          >
            <div class="flex min-w-0 items-center gap-3">
              <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#EAF6C9] font-mono text-xs font-extrabold text-[#3E4E14] dark:bg-lime-900/50 dark:text-lime-200">
                {{ area.initial }}
              </span>
              <div class="min-w-0">
                <p class="truncate text-xs font-extrabold text-[#0F172A] dark:text-slate-100">
                  {{ area.namaArea }}
                </p>
                <p class="text-[10.5px] text-[#64748B] dark:text-slate-400">
                  {{ area.unit }} transaksi keluar
                </p>
              </div>
            </div>

            <div class="shrink-0 text-right">
              <p class="text-xs font-extrabold text-[#0F172A] dark:text-slate-100">
                {{ formatRupiah(area.omzet) }}
              </p>
              <p class="text-[10px] font-bold text-olive">
                {{ area.ratioPct }}% dari area tertinggi
              </p>
            </div>
          </div>
        </div>

        <div
          v-else
          class="mt-5 rounded-2xl border border-dashed border-slate-200 py-10 text-center text-xs text-[#64748B] dark:border-slate-700/80 dark:text-slate-300"
        >
          Belum ada data area pada periode yang dipilih.
        </div>
      </section>
    </div>

    <!-- Bagian Bawah: Kartu Laporan Lengkap -->
    <section
      :class="[
        'mt-6 flex flex-wrap items-center justify-between gap-4 rounded-[24px] border border-[#DCE8BE] bg-[#FAFBF9] p-6 shadow-2xs transition-all duration-500 delay-150 ease-out dark:border-slate-700/80 dark:bg-slate-800/90',
        isMountedAnim ? 'translate-y-0 opacity-100' : 'translate-y-3 opacity-0',
      ]"
    >
      <div class="flex items-start gap-3.5">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-[#DCE8BE] bg-white text-olive dark:border-slate-700 dark:bg-slate-900">
          <FileSpreadsheet :size="18" />
        </span>
        <div>
          <p class="text-[10px] font-extrabold tracking-widest text-olive uppercase">
            LAPORAN KEUANGAN &amp; REKAP
          </p>
          <h2 class="mt-0.5 text-base font-extrabold text-[#0F172A] dark:text-slate-100">
            Perlu Rincian Lengkap Pendapatan Parkir?
          </h2>
          <p class="mt-1 max-w-xl text-xs text-[#64748B] dark:text-slate-300">
            Buka halaman Laporan Pendapatan untuk melihat daftar transaksi keluar per tanggal, area, dan jenis kendaraan secara mendetail.
          </p>
        </div>
      </div>

      <button
        type="button"
        @click="goToLaporanPendapatan"
        class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-[#6D8729] px-5 py-2.5 text-xs font-extrabold text-white transition-all duration-200 hover:-translate-y-0.5 hover:bg-[#50631D] active:translate-y-0 active:scale-95"
      >
        <span>Buka Laporan Pendapatan</span>
        <ArrowRight :size="14" />
      </button>
    </section>
  </DashboardLayout>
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
</style>