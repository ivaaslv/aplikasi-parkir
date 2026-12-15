<script setup>
import { Car, LogIn, Menu, Moon, Sun, X } from 'lucide-vue-next'
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useTheme } from '../composables/useTheme'

const { isDark, toggleTheme } = useTheme()
const mobileOpen = ref(false)
const activeNav = ref('beranda')
const scrolled = ref(false)

const navItems = [
  { id: 'beranda', label: 'Beranda', href: '#beranda' },
  { id: 'fitur', label: 'Fitur', href: '#fitur' },
  { id: 'alur-kerja', label: 'Alur Kerja', href: '#alur-kerja' },
  { id: 'peran', label: 'Peran', href: '#peran' },
  { id: 'panduan', label: 'Panduan', href: '#panduan' },
]

const selectNav = (id) => {
  activeNav.value = id
  mobileOpen.value = false
}

const onScroll = () => {
  scrolled.value = window.scrollY > 8
}

let observer = null

onMounted(() => {
  window.addEventListener('scroll', onScroll, { passive: true })
  onScroll()

  const elements = navItems.map((item) => document.getElementById(item.id)).filter(Boolean)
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
</script>

<template>
  <header
    :class="[
      'sticky top-0 z-50 border-b backdrop-blur-md transition-colors duration-300',
      scrolled
        ? 'border-[#E2E8F0] bg-white/90 dark:border-slate-800 dark:bg-slate-950/90'
        : 'border-transparent bg-white/75 dark:bg-slate-950/75',
    ]"
  >
    <div class="mx-auto flex h-16 max-w-[1200px] items-center justify-between px-5 sm:px-8">
      <!-- Logo Kiri -->
      <a href="#beranda" @click="selectNav('beranda')" class="flex items-center gap-2.5" aria-label="ParkFlow beranda">
        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#50631D] text-white dark:bg-[#6D8729]">
          <Car :size="18" />
        </span>
        <span class="text-lg font-semibold tracking-tight text-[#0F172A] dark:text-slate-100">
          Park<span class="text-[#50631D] dark:text-[#A3C644]">Flow</span>
        </span>
      </a>

      <!-- Menu Tengah (Pill Container) -->
      <nav
        aria-label="Navigasi Utama"
        class="hidden items-center gap-1 rounded-full border border-[#E2E8F0] bg-[#F8FAFC] p-1 text-sm text-[#64748B] dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400 md:flex"
      >
        <a
          v-for="item in navItems"
          :key="item.id"
          :href="item.href"
          @click="selectNav(item.id)"
          :class="[
            'rounded-full px-4 py-1.5 transition-colors duration-200',
            activeNav === item.id
              ? 'bg-white font-semibold text-[#50631D] shadow-[0_1px_3px_rgba(15,23,42,0.08)] dark:bg-slate-800 dark:text-[#A3C644]'
              : 'hover:text-[#50631D] dark:hover:text-slate-200',
          ]"
        >
          {{ item.label }}
        </a>
      </nav>

      <!-- Tombol Kanan -->
      <div class="flex items-center gap-2">
        <button
          type="button"
          @click="toggleTheme"
          :aria-label="isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
          :title="isDark ? 'Mode Terang' : 'Mode Gelap'"
          class="flex h-10 w-10 cursor-pointer items-center justify-center rounded-full border border-[#E2E8F0] bg-[#F8FAFC] text-[#475569] transition-colors duration-200 hover:border-[#50631D] hover:text-[#50631D] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-[#A3C644] dark:hover:text-[#A3C644]"
        >
          <Sun v-if="isDark" :size="16" class="text-amber-400" />
          <Moon v-else :size="16" />
        </button>

        <RouterLink
          to="/login"
          class="group hidden items-center gap-2 rounded-full bg-[#50631D] px-6 py-2.5 text-sm font-semibold text-white shadow-[0_10px_24px_-12px_rgba(80,99,29,0.7)] transition-colors duration-200 hover:bg-[#3D4D15] dark:bg-[#6D8729] dark:hover:bg-[#7E9C31] sm:inline-flex"
        >
          <span>Masuk</span>
          <LogIn :size="15" class="transition-transform duration-200 ease-out group-hover:translate-x-0.5" />
        </RouterLink>

        <button
          type="button"
          class="rounded-lg p-2 text-[#475569] transition-colors hover:text-[#50631D] dark:text-slate-300 dark:hover:text-[#A3C644] md:hidden"
          :aria-expanded="mobileOpen"
          aria-label="Toggle Menu"
          @click="mobileOpen = !mobileOpen"
        >
          <X v-if="mobileOpen" :size="22" />
          <Menu v-else :size="22" />
        </button>
      </div>
    </div>

    <!-- Mobile Dropdown -->
    <div
      v-if="mobileOpen"
      class="border-t border-[#E2E8F0] bg-white px-5 py-3 dark:border-slate-800 dark:bg-slate-900 md:hidden"
    >
      <div class="mx-auto flex max-w-[1200px] flex-col gap-1">
        <a
          v-for="item in navItems"
          :key="item.id"
          :href="item.href"
          :class="[
            'rounded-xl px-3.5 py-2.5 text-sm transition-colors hover:bg-[#F8FAFC] dark:hover:bg-slate-800',
            activeNav === item.id
              ? 'font-semibold text-[#50631D] dark:text-[#A3C644]'
              : 'text-[#475569] dark:text-slate-300',
          ]"
          @click="selectNav(item.id)"
        >
          {{ item.label }}
        </a>
        <RouterLink
          to="/login"
          class="rounded-xl px-3.5 py-2.5 text-sm font-semibold text-[#50631D] transition-colors hover:bg-[#F8FAFC] dark:text-[#A3C644] dark:hover:bg-slate-800"
          @click="mobileOpen = false"
        >
          Masuk
        </RouterLink>
      </div>
    </div>
  </header>
</template>