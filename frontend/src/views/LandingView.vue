<script setup>
import {
  Car,
  LogIn,
  ShieldCheck,
  Zap,
  Clock3,
  QrCode,
  ScanBarcode,
  Activity,
  CheckCircle2,
  Radio,
  Users,
  UserRound,
  ChartNoAxesCombined,
  ArrowRight,
  ArrowUpRight,
  CarFront,
  ReceiptText,
  FileText,
  Menu,
  X,
} from 'lucide-vue-next'
import { AnimatePresence, motion } from 'motion-v'
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'

const router = useRouter()

// Path foto hero dipertahankan seperti semula.
const heroParkingPhoto = '../src/assets/login-image.jpe'
const heroFailed = ref(false)

const goToLogin = () => {
  router.push('/login')
}

/* -------------------------------------------------------------------------- */
/*  Motion helpers                                                            */
/*  Semua helper mengembalikan {} bila pengguna memilih prefers-reduced-motion */
/*  sehingga elemen langsung tampil statis tanpa animasi.                     */
/* -------------------------------------------------------------------------- */
const reducedMotion =
  typeof window !== 'undefined' && typeof window.matchMedia === 'function'
    ? window.matchMedia('(prefers-reduced-motion: reduce)').matches
    : false

const EASE = [0.22, 1, 0.36, 1]

// Entrance saat halaman dimuat
const enter = (delay = 0, y = 14) =>
  reducedMotion
    ? {}
    : {
        initial: { opacity: 0, y },
        animate: { opacity: 1, y: 0, transition: { duration: 0.6, delay, ease: EASE } },
      }

// Entrance saat masuk viewport (sekali saja)
const reveal = (delay = 0, y = 16) =>
  reducedMotion
    ? {}
    : {
        initial: { opacity: 0, y },
        whileInView: { opacity: 1, y: 0, transition: { duration: 0.55, delay, ease: EASE } },
        inViewOptions: { once: true, amount: 0.2 },
      }

// Hover & tap halus untuk tombol
const press = (lift = -1, scale = 1.03) =>
  reducedMotion
    ? {}
    : {
        whileHover: { y: lift, scale },
        whilePress: { scale: 0.97 },
        transition: { type: 'spring', stiffness: 400, damping: 26 },
      }

// Bar kapasitas yang "mengisi" saat terlihat
const bar = (percent, delay = 0.15) =>
  reducedMotion
    ? { style: { width: `${percent}%` } }
    : {
        initial: { width: '0%' },
        whileInView: { width: `${percent}%`, transition: { duration: 0.9, delay, ease: EASE } },
        inViewOptions: { once: true, amount: 0.6 },
      }

// Foto hero: zoom-out tipis saat dimuat
const imageIntro = reducedMotion
  ? {}
  : {
      initial: { opacity: 0, scale: 1.06 },
      animate: { opacity: 1, scale: 1, transition: { duration: 1.1, ease: EASE } },
    }

const menuMotion = reducedMotion
  ? {}
  : {
      initial: { opacity: 0, y: -8 },
      animate: { opacity: 1, y: 0 },
      exit: { opacity: 0, y: -8 },
      transition: { duration: 0.2, ease: EASE },
    }

const pillTransition = reducedMotion
  ? { duration: 0 }
  : { type: 'spring', stiffness: 380, damping: 34 }

/* -------------------------------------------------------------------------- */
/*  Class tokens: satu sistem agar tombol, kartu, dan judul konsisten         */
/* -------------------------------------------------------------------------- */
const container = 'mx-auto w-full max-w-[1200px] px-5 sm:px-8'
const eyebrow = 'text-xs font-semibold uppercase tracking-[0.14em] text-[#50631D]'
const h2 = 'mt-3 text-3xl font-semibold tracking-tight text-[#0F172A] sm:text-4xl'
const card =
  'group rounded-2xl border border-[#E2E8F0] bg-white transition duration-300 hover:-translate-y-1 hover:border-[#50631D]/30 hover:shadow-[0_16px_36px_-20px_rgba(15,23,42,0.22)] motion-reduce:transition-none motion-reduce:hover:translate-y-0'
const btnPrimary =
  'group inline-flex cursor-pointer items-center gap-2 rounded-full bg-[#50631D] px-6 py-3 text-sm font-semibold text-white shadow-[0_10px_24px_-12px_rgba(80,99,29,0.7)] transition-colors duration-200 hover:bg-[#3D4D15] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#50631D]'
const btnGhost =
  'group inline-flex cursor-pointer items-center gap-2 rounded-full border border-[#E2E8F0] bg-white px-6 py-3 text-sm font-semibold text-[#334155] transition-colors duration-200 hover:border-[#50631D] hover:text-[#50631D] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#50631D]'
const btnSoft =
  'group/btn mt-6 inline-flex w-full cursor-pointer items-center justify-center gap-1.5 rounded-full border border-[#E2E8F0] bg-[#F8FAFC] px-4 py-2.5 text-sm font-semibold text-[#475569] transition-colors duration-200 hover:border-[#50631D] hover:text-[#50631D] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#50631D]'
const btnWhite =
  'group inline-flex shrink-0 cursor-pointer items-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-semibold text-[#0F172A] transition-colors duration-200 hover:bg-[#D5EC96] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white'

/* -------------------------------------------------------------------------- */
/*  Navbar                                                                    */
/* -------------------------------------------------------------------------- */
const mobileMenuOpen = ref(false)
const activeNav = ref('beranda')
const scrolled = ref(false)

const navLinks = [
  { id: 'beranda', label: 'Beranda', href: '#beranda' },
  { id: 'fitur', label: 'Fitur', href: '#fitur' },
  { id: 'alur-kerja', label: 'Alur Kerja', href: '#alur-kerja' },
  { id: 'peran', label: 'Peran', href: '#peran' },
]

const selectNav = (id) => {
  activeNav.value = id
  mobileMenuOpen.value = false
}

const onScroll = () => {
  scrolled.value = window.scrollY > 8
}

let observer = null

onMounted(() => {
  window.addEventListener('scroll', onScroll, { passive: true })
  onScroll()

  const elements = navLinks.map((n) => document.getElementById(n.id)).filter(Boolean)
  if (!elements.length || typeof IntersectionObserver === 'undefined') return

  observer = new IntersectionObserver(
    (entries) => {
      const visible = entries
        .filter((entry) => entry.isIntersecting)
        .sort((a, b) => b.intersectionRatio - a.intersectionRatio)

      if (visible.length > 0) {
        activeNav.value = visible[0].target.id
      }
    },
    {
      rootMargin: '-18% 0px -55% 0px',
      threshold: [0.1, 0.25, 0.5],
    }
  )

  elements.forEach((el) => observer.observe(el))
})

onBeforeUnmount(() => {
  window.removeEventListener('scroll', onScroll)
  if (observer) {
    observer.disconnect()
    observer = null
  }
})

/* -------------------------------------------------------------------------- */
/*  Data (dummy / ilustrasi, tanpa API)                                       */
/* -------------------------------------------------------------------------- */
const heroPoints = [
  { label: 'Barcode Code128', icon: ShieldCheck },
  { label: 'Tarif otomatis', icon: Zap },
  { label: 'Slot real-time', icon: Clock3 },
]

const stats = [
  {
    value: '99.9%',
    title: 'Akurasi Hitung Tarif',
    description: 'Durasi dan biaya dihitung otomatis per jam.',
    icon: ShieldCheck,
  },
  {
    value: '< 20 detik',
    title: 'Masuk & Keluar Cepat',
    description: 'Catat, cetak karcis, dan proses keluar dalam hitungan detik.',
    icon: Zap,
  },
  {
    value: 'Multi-Area',
    title: 'Kapasitas Terpantau',
    description: 'Slot terisi dan tersisa di setiap area.',
    icon: Radio,
  },
  {
    value: '100%',
    title: 'Laporan & Log',
    description: 'Pendapatan per area dan riwayat aktivitas.',
    icon: Activity,
  },
]

const overviewPoints = [
  { label: 'Kapasitas real-time', icon: CheckCircle2 },
  { label: 'Aktivitas masuk & keluar', icon: Activity },
  { label: 'Ringkasan performa', icon: ChartNoAxesCombined },
]

const overview = [
  { label: 'Kendaraan', value: '128', hint: 'Hari ini' },
  { label: 'Slot Terisi', value: '72%', hint: '18 dari 25' },
  { label: 'Area Aktif', value: '04', hint: 'Semua normal' },
]

const areas = [
  { name: 'Area A', used: 72, count: '18 / 25' },
  { name: 'Area B', used: 54, count: '13 / 24' },
  { name: 'Area C', used: 86, count: '43 / 50' },
]

const activities = [
  { title: 'Kendaraan masuk', meta: 'N 1234 AB · 14:32', icon: CarFront, accent: true },
  { title: 'Barcode dipindai', meta: 'B 1020 XY · 14:28', icon: ScanBarcode, accent: false },
  { title: 'Transaksi selesai', meta: 'Rp 5.000 · 14:20', icon: CheckCircle2, accent: true },
]

const steps = [
  {
    number: '01',
    title: 'Masuk & Cetak Karcis',
    description: 'Input kendaraan dan pilih area, lalu karcis barcode Code128 tercetak.',
    note: 'Slot area ter-update otomatis',
    icon: QrCode,
    noteIcon: CheckCircle2,
  },
  {
    number: '02',
    title: 'Scan Keluar',
    description: 'Scan barcode atau masukkan kode/plat. Durasi dan biaya langsung terhitung.',
    note: 'Tarif per jam otomatis',
    icon: ScanBarcode,
    noteIcon: ReceiptText,
  },
  {
    number: '03',
    title: 'Rekap & Audit',
    description: 'Transaksi dan riwayat aktivitas tersimpan rapi untuk dipantau.',
    note: 'Log aktivitas tercatat',
    icon: ChartNoAxesCombined,
    noteIcon: Activity,
  },
]

const roles = [
  {
    title: 'Admin Sistem',
    description: 'Atur pengguna, tarif, area, dan pantau log aktivitas.',
    items: ['Kelola User & Role', 'Tarif & Area Parkir', 'Data Kendaraan & Log'],
    button: 'Akses Kelola Sistem',
    icon: UserRound,
    photo: 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=700&q=75',
  },
  {
    title: 'Petugas',
    description: 'Catat masuk, scan keluar, dan cek transaksi.',
    items: ['Catat Masuk & Cetak Barcode', 'Scan Keluar & Hitung Biaya', 'Riwayat & Cetak Struk'],
    button: 'Akses Operasional',
    icon: Users,
    photo: 'https://images.unsplash.com/photo-1590674899484-d5640e854abe?auto=format&fit=crop&w=700&q=75',
  },
  {
    title: 'Owner',
    description: 'Pantau ringkasan dan laporan pendapatan.',
    items: ['Ringkasan Pendapatan & Slot', 'Filter Tanggal, Area & Jenis', 'Breakdown & Cetak Laporan'],
    button: 'Akses Laporan',
    icon: FileText,
    photo: 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=700&q=75',
  },
]
</script>

<template>
  <div class="min-h-screen bg-white text-[#0F172A] antialiased">
    <!-- Navbar -->
    <motion.header
      v-bind="enter(0, -10)"
      :class="[
        'sticky top-0 z-50 border-b backdrop-blur-md transition-colors duration-300',
        scrolled ? 'border-[#E2E8F0] bg-white/85' : 'border-transparent bg-white/70',
      ]"
    >
      <div :class="[container, 'flex h-16 items-center justify-between']">
        <a href="#beranda" @click="selectNav('beranda')" class="flex items-center gap-2.5" aria-label="ParkFlow beranda">
          <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#50631D] text-white">
            <Car :size="18" />
          </span>
          <span class="text-lg font-semibold tracking-tight">Park<span class="text-[#50631D]">Flow</span></span>
        </a>

        <nav class="hidden items-center gap-1 rounded-full border border-[#E2E8F0] bg-[#F8FAFC] p-1 text-sm text-[#64748B] md:flex">
          <a
            v-for="nav in navLinks"
            :key="nav.id"
            :href="nav.href"
            @click="selectNav(nav.id)"
            :class="[
              'relative rounded-full px-4 py-1.5 transition-colors duration-200',
              activeNav === nav.id ? 'font-semibold text-[#50631D]' : 'hover:text-[#50631D]',
            ]"
          >
            <motion.span
              v-if="activeNav === nav.id"
              layout-id="navbar-smooth-pill"
              :transition="pillTransition"
              class="absolute inset-0 rounded-full bg-white shadow-[0_1px_3px_rgba(15,23,42,0.08)]"
            />
            <span class="relative z-10">{{ nav.label }}</span>
          </a>
        </nav>

        <div class="flex items-center gap-2">
          <motion.button
            type="button"
            @click="goToLogin"
            v-bind="press()"
            :class="[btnPrimary, 'hidden py-2.5 sm:inline-flex']"
          >
            <span>Masuk</span>
            <LogIn :size="15" class="transition-transform duration-200 ease-out group-hover:translate-x-0.5 motion-reduce:transform-none" />
          </motion.button>

          <button
            type="button"
            class="rounded-lg p-2 text-[#475569] transition-colors hover:text-[#50631D] md:hidden"
            @click="mobileMenuOpen = !mobileMenuOpen"
            :aria-expanded="mobileMenuOpen"
            aria-label="Buka menu"
          >
            <X v-if="mobileMenuOpen" :size="22" />
            <Menu v-else :size="22" />
          </button>
        </div>
      </div>

      <AnimatePresence>
        <motion.div
          v-if="mobileMenuOpen"
          key="mobile-menu"
          v-bind="menuMotion"
          class="absolute inset-x-5 top-full mt-2 grid gap-1 rounded-2xl border border-[#E2E8F0] bg-white p-3 text-sm shadow-lg md:hidden"
        >
          <a
            v-for="nav in navLinks"
            :key="nav.id"
            :href="nav.href"
            @click="selectNav(nav.id)"
            :class="[
              'rounded-xl px-3 py-2.5 transition-colors hover:bg-[#F8FAFC]',
              activeNav === nav.id ? 'font-semibold text-[#50631D]' : 'text-[#475569]',
            ]"
          >
            {{ nav.label }}
          </a>
          <button
            type="button"
            @click="goToLogin"
            class="rounded-xl px-3 py-1 text-left font-semibold text-[#50631D] transition-colors hover:bg-[#F8FAFC]"
          >
            Masuk
          </button>
        </motion.div>
      </AnimatePresence>
    </motion.header>

    <main>
      <!-- Hero -->
      <section id="beranda" class="pb-20 pt-10 lg:pb-28 lg:pt-8">
        <div :class="[container, 'grid items-center gap-12 lg:grid-cols-[1fr_1.05fr] lg:gap-16']">
          <div>
            <motion.h1
              v-bind="enter(0.05)"
              class="text-[40px] font-semibold leading-[1.08] tracking-tight sm:text-5xl lg:text-[56px]"
            >
              Manajemen Parkir &amp; <span class="text-[#50631D]">Karcis Barcode.</span>
            </motion.h1>

            <motion.p v-bind="enter(0.14)" class="mt-5 max-w-md text-base leading-7 text-[#64748B]">
              Catat kendaraan, scan karcis Code128, dan pantau slot dalam satu dashboard.
            </motion.p>

            <motion.div v-bind="enter(0.22)" class="mt-8 flex flex-wrap gap-3">
              <motion.button type="button" @click="goToLogin" v-bind="press()" :class="btnPrimary">
                <span>Mulai Sekarang</span>
                <ArrowRight :size="15" class="transition-transform duration-200 ease-out group-hover:translate-x-1 motion-reduce:transform-none" />
              </motion.button>

              <motion.a href="#alur-kerja" @click="selectNav('alur-kerja')" v-bind="press()" :class="btnGhost">
                <span>Lihat Alur Kerja</span>
                <ArrowUpRight :size="15" class="transition-transform duration-200 ease-out group-hover:-translate-y-0.5 group-hover:translate-x-0.5 motion-reduce:transform-none" />
              </motion.a>
            </motion.div>

            <motion.ul v-bind="enter(0.3)" class="mt-10 flex flex-wrap gap-x-6 gap-y-3 text-sm text-[#64748B]">
              <li v-for="point in heroPoints" :key="point.label" class="inline-flex items-center gap-2">
                <component :is="point.icon" :size="16" class="text-[#50631D]" />
                {{ point.label }}
              </li>
            </motion.ul>
          </div>

          <!-- Visual hero: foto dengan frame + dua elemen UI kecil -->
          <motion.div
            v-bind="enter(0.1, 20)"
            class="relative rounded-[32px] border border-[#E2E8F0] bg-[#F8FAFC] p-2 lg:h-[520px]"
          >
            <div class="relative h-72 overflow-hidden rounded-[24px] bg-[#EEF3DD] sm:h-96 lg:h-full">
              <motion.img
                v-if="!heroFailed"
                v-bind="imageIntro"
                :src="heroParkingPhoto"
                alt="Area parkir ParkFlow"
                class="h-full w-full object-cover object-center"
                @error="heroFailed = true"
              />
              <div v-else class="flex h-full w-full items-center justify-center text-[#50631D]/40">
                <Car :size="72" />
              </div>
            </div>

            <motion.div
              v-bind="enter(0.6, 10)"
              class="absolute bottom-6 left-6 w-52 rounded-2xl border border-white/60 bg-white/90 p-4 shadow-[0_18px_40px_-18px_rgba(15,23,42,0.35)] backdrop-blur-md"
            >
              <div class="flex items-center justify-between text-xs">
                <span class="font-medium text-[#64748B]">Slot Area A</span>
                <span class="font-semibold text-[#0F172A]">18 / 25</span>
              </div>
              <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-[#E2E8F0]">
                <motion.div v-bind="bar(72, 0.9)" class="h-full rounded-full bg-[#50631D]" />
              </div>
            </motion.div>

            <motion.div
              v-bind="enter(0.75, 10)"
              class="absolute right-6 top-6 inline-flex items-center gap-2 rounded-full bg-white/90 px-3.5 py-2 text-xs font-semibold text-[#0F172A] shadow-[0_12px_28px_-14px_rgba(15,23,42,0.35)] backdrop-blur-md"
            >
              <QrCode :size="14" class="text-[#50631D]" />
              Karcis Code128
            </motion.div>
          </motion.div>
        </div>
      </section>

      <!-- Fitur -->
      <section id="fitur" class="pb-20 lg:pb-28">
        <div :class="container">
          <motion.div v-bind="reveal()" class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
              <p :class="eyebrow">Keunggulan</p>
              <h2 :class="h2">Operasional parkir, lebih rapi.</h2>
            </div>
            <p class="max-w-sm text-base leading-7 text-[#64748B]">
              Dari pencatatan hingga laporan harian, dalam satu sistem.
            </p>
          </motion.div>

          <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <motion.div v-for="(item, index) in stats" :key="item.title" v-bind="reveal(index * 0.06)" class="h-full">
              <article :class="[card, 'h-full p-6']">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#F1F5F9] text-[#50631D] transition-colors duration-300 group-hover:bg-[#D5EC96]/60">
                  <component :is="item.icon" :size="18" />
                </span>
                <p class="mt-8 text-3xl font-semibold tracking-tight">{{ item.value }}</p>
                <h3 class="mt-2 text-sm font-semibold">{{ item.title }}</h3>
                <p class="mt-2 text-sm leading-6 text-[#64748B]">{{ item.description }}</p>
              </article>
            </motion.div>
          </div>
        </div>
      </section>

      <!-- Dashboard preview -->
      <section class="pb-20 lg:pb-28">
        <div :class="container">
          <motion.div
            v-bind="reveal(0, 20)"
            class="grid items-center gap-10 rounded-[28px] border border-[#E2E8F0] bg-[#F8FAFC] p-6 sm:p-10 lg:grid-cols-[0.8fr_1.2fr] lg:gap-14 lg:p-14"
          >
            <div class="max-w-md">
              <p :class="eyebrow">Parking Overview</p>
              <h2 :class="h2">Semua area, satu dashboard.</h2>
              <p class="mt-4 text-base leading-7 text-[#64748B]">
                Kapasitas, aktivitas, dan ringkasan operasional tanpa pindah halaman.
              </p>
              <ul class="mt-6 space-y-3 text-sm text-[#475569]">
                <li v-for="point in overviewPoints" :key="point.label" class="flex items-center gap-3">
                  <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#D5EC96]/60 text-[#50631D]">
                    <component :is="point.icon" :size="15" />
                  </span>
                  {{ point.label }}
                </li>
              </ul>
            </div>

            <div class="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-1 motion-reduce:transition-none motion-reduce:hover:translate-y-0 sm:p-6">
              <div class="flex items-center justify-between gap-3 border-b border-[#E2E8F0] pb-4">
                <div>
                  <p class="text-sm font-semibold">Ringkasan Parkir</p>
                  <p class="mt-0.5 text-xs text-[#94A3B8]">Pantauan hari ini</p>
                </div>
                <span class="inline-flex items-center gap-2 rounded-full bg-[#D5EC96]/40 px-3 py-1.5 text-xs font-semibold text-[#50631D]">
                  <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-[#5A920A] motion-reduce:animate-none"></span>
                  Live
                </span>
              </div>

              <div class="mt-5 grid grid-cols-3 gap-2 sm:gap-3">
                <div v-for="item in overview" :key="item.label" class="rounded-xl bg-[#F8FAFC] p-3">
                  <p class="text-xs text-[#64748B]">{{ item.label }}</p>
                  <p class="mt-2 text-xl font-semibold">{{ item.value }}</p>
                  <p class="mt-1 text-xs text-[#50631D]">{{ item.hint }}</p>
                </div>
              </div>

              <div class="mt-4 grid gap-4 sm:grid-cols-[1.15fr_0.85fr]">
                <div class="rounded-xl border border-[#E2E8F0] p-4">
                  <p class="text-sm font-semibold">Kapasitas Area</p>
                  <div class="mt-4 space-y-4">
                    <div v-for="(area, index) in areas" :key="area.name">
                      <div class="mb-2 flex justify-between text-xs">
                        <span class="font-medium text-[#334155]">{{ area.name }}</span>
                        <span class="text-[#64748B]">{{ area.count }}</span>
                      </div>
                      <div class="h-2 overflow-hidden rounded-full bg-[#E2E8F0]">
                        <motion.div v-bind="bar(area.used, 0.2 + index * 0.1)" class="h-full rounded-full bg-[#50631D]" />
                      </div>
                    </div>
                  </div>
                </div>

                <div class="rounded-xl border border-[#E2E8F0] p-4">
                  <p class="text-sm font-semibold">Aktivitas Terbaru</p>
                  <div class="mt-4 space-y-4">
                    <div v-for="activity in activities" :key="activity.title" class="flex items-start gap-3">
                      <span
                        :class="[
                          'mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full',
                          activity.accent ? 'bg-[#D5EC96]/60 text-[#50631D]' : 'bg-[#F1F5F9] text-[#475569]',
                        ]"
                      >
                        <component :is="activity.icon" :size="13" />
                      </span>
                      <div>
                        <p class="text-xs font-semibold">{{ activity.title }}</p>
                        <p class="mt-0.5 text-xs text-[#94A3B8]">{{ activity.meta }}</p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <p class="mt-4 text-center text-[11px] text-[#94A3B8]">*Ilustrasi tampilan dashboard ParkFlow</p>
            </div>
          </motion.div>
        </div>
      </section>

      <!-- Alur kerja -->
      <section id="alur-kerja" class="pb-20 lg:pb-28">
        <div :class="container">
          <motion.div v-bind="reveal()" class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
              <p :class="eyebrow">Alur Kerja</p>
              <h2 :class="h2">Tiga langkah di lapangan.</h2>
            </div>
            <p class="max-w-sm text-base leading-7 text-[#64748B]">
              Dari kendaraan masuk sampai rekap laporan.
            </p>
          </motion.div>

          <div class="mt-12 grid gap-4 lg:grid-cols-3">
            <motion.div v-for="(step, index) in steps" :key="step.number" v-bind="reveal(index * 0.07)" class="h-full">
              <article :class="[card, 'flex h-full min-h-[240px] flex-col p-6']">
                <div class="flex items-center justify-between">
                  <span class="rounded-full bg-[#F1F5F9] px-3 py-1 text-xs font-semibold text-[#50631D] transition-colors duration-300 group-hover:bg-[#D5EC96]/60">
                    {{ step.number }}
                  </span>
                  <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#D5EC96]/70 text-[#50631D]">
                    <component :is="step.icon" :size="18" />
                  </span>
                </div>
                <h3 class="mt-6 text-lg font-semibold tracking-tight">{{ step.title }}</h3>
                <p class="mt-2 flex-1 text-sm leading-6 text-[#64748B]">{{ step.description }}</p>
                <div class="mt-6 flex items-center gap-2 border-t border-[#F1F5F9] pt-4 text-xs font-medium text-[#50631D]">
                  <component :is="step.noteIcon" :size="14" />
                  {{ step.note }}
                </div>
              </article>
            </motion.div>
          </div>
        </div>
      </section>

      <!-- Peran -->
      <section id="peran" class="pb-20 lg:pb-28">
        <div :class="container">
          <motion.div v-bind="reveal()" class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
              <p :class="eyebrow">Peran</p>
              <h2 :class="h2">Dirancang untuk setiap peran.</h2>
            </div>
            <p class="max-w-sm text-base leading-7 text-[#64748B]">
              Tampilan berbeda untuk staf lapangan dan pengambil keputusan.
            </p>
          </motion.div>

          <div class="mt-12 grid gap-4 lg:grid-cols-3">
            <motion.div v-for="(role, index) in roles" :key="role.title" v-bind="reveal(index * 0.07)" class="h-full">
              <article :class="[card, 'flex h-full flex-col p-5']">
                <div class="aspect-[16/9] overflow-hidden rounded-xl bg-[#F1F5F9]">
                  <img
                    :src="role.photo"
                    :alt="role.title"
                    loading="lazy"
                    class="h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105 motion-reduce:transform-none"
                  />
                </div>

                <div class="mt-5 flex items-center gap-3">
                  <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#D5EC96]/70 text-[#50631D]">
                    <component :is="role.icon" :size="18" />
                  </span>
                  <h3 class="text-base font-semibold tracking-tight">{{ role.title }}</h3>
                </div>

                <p class="mt-4 text-sm leading-6 text-[#64748B]">{{ role.description }}</p>

                <ul class="mt-4 flex-1 space-y-2">
                  <li v-for="item in role.items" :key="item" class="flex items-start gap-2 text-sm text-[#475569]">
                    <CheckCircle2 :size="15" class="mt-0.5 shrink-0 text-[#50631D]" />
                    {{ item }}
                  </li>
                </ul>

                <motion.button type="button" @click="goToLogin" v-bind="press(-1, 1.02)" :class="btnSoft">
                  <span>{{ role.button }}</span>
                  <ArrowUpRight :size="14" class="transition-transform duration-200 ease-out group-hover/btn:-translate-y-0.5 group-hover/btn:translate-x-0.5 motion-reduce:transform-none" />
                </motion.button>
              </article>
            </motion.div>
          </div>
        </div>
      </section>

      <!-- CTA -->
      <section id="masuk">
        <div :class="container">
          <motion.div
            v-bind="reveal(0, 18)"
            class="flex flex-col items-start justify-between gap-6 rounded-[28px] bg-[#50631D] px-7 py-10 text-white sm:px-12 md:flex-row md:items-center lg:py-14"
          >
            <div>
              <h2 class="text-2xl font-semibold tracking-tight sm:text-3xl">Siap mengelola parkir lebih tertata?</h2>
              <p class="mt-2 max-w-md text-sm leading-6 text-white/75">
                Masuk untuk mulai mencatat kendaraan dan memantau laporan.
              </p>
            </div>
            <motion.button type="button" @click="goToLogin" v-bind="press()" :class="btnWhite">
              <span>Masuk Sekarang</span>
              <ArrowRight :size="16" class="transition-transform duration-200 ease-out group-hover:translate-x-1 motion-reduce:transform-none" />
            </motion.button>
          </motion.div>
        </div>
      </section>
    </main>

    <!-- Footer -->
    <footer class="mt-20 border-t border-[#E2E8F0]">
      <div :class="[container, 'flex flex-col items-center justify-between gap-4 py-8 sm:flex-row']">
        <a href="#beranda" @click="selectNav('beranda')" class="flex items-center gap-2.5 text-sm font-semibold">
          <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#D5EC96] text-[#50631D]">
            <Car :size="15" />
          </span>
          ParkFlow System
        </a>
        <p class="text-center text-xs text-[#94A3B8]">© 2026 ParkFlow Smart Parking Management. Seluruh hak cipta dilindungi.</p>
        <span class="inline-flex items-center gap-2 text-xs text-[#475569]">
          <span class="h-1.5 w-1.5 rounded-full bg-[#5A920A]"></span>
          Sistem aktif normal
        </span>
      </div>
    </footer>
  </div>
</template>

<style>
:root {
  font-family: "Plus Jakarta Sans", Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
  font-synthesis: none;
  text-rendering: optimizeLegibility;
  color: #0F172A;
  background: #FFFFFF;
}
html { scroll-behavior: smooth; scroll-padding-top: 88px; }
body { margin: 0; }

/* Dipertahankan agar view lain yang memakai kelas ini tidak terdampak */
.text-olive { color: #50631D; }
.bg-olive { background-color: #50631D; }
.bg-olive-dark { background-color: #161F00; }

@media (prefers-reduced-motion: reduce) {
  html { scroll-behavior: auto; }
}
</style>