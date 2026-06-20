<template>
  <header class="h-16 bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between px-6 flex-shrink-0">
    <!-- Left: toggle + breadcrumb -->
    <div class="flex items-center gap-4">
      <button
        @click="$emit('toggle-sidebar')"
        class="p-2 rounded-lg text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
      >
        <Bars3Icon class="w-5 h-5" />
      </button>

      <nav class="hidden sm:flex items-center gap-1 text-sm">
        <span class="text-gray-400 dark:text-gray-500">HumanFlow</span>
        <ChevronRightIcon class="w-4 h-4 text-gray-400" />
        <span class="font-medium text-gray-700 dark:text-gray-300">{{ currentTitle }}</span>
      </nav>
    </div>

    <!-- Right: search, notifications, user -->
    <div class="flex items-center gap-3">
      <!-- Search -->
      <div class="hidden md:flex items-center gap-2 bg-gray-100 dark:bg-gray-800 rounded-lg px-3 py-2 w-64">
        <MagnifyingGlassIcon class="w-4 h-4 text-gray-400" />
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Buscar funcionário..."
          class="bg-transparent text-sm text-gray-600 dark:text-gray-400 outline-none w-full placeholder-gray-400"
          @keydown.enter="handleSearch"
        />
        <kbd class="hidden lg:block text-xs text-gray-400 font-mono bg-gray-200 dark:bg-gray-700 px-1.5 py-0.5 rounded">
          ⌘K
        </kbd>
      </div>

      <!-- Notifications -->
      <div class="relative">
        <button
          @click="notifOpen = !notifOpen"
          class="relative p-2 rounded-lg text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
        >
          <BellIcon class="w-5 h-5" />
          <span
            v-if="unreadCount > 0"
            class="absolute top-1 right-1 w-4 h-4 bg-red-500 text-white text-xs rounded-full flex items-center justify-center"
          >{{ unreadCount > 9 ? '9+' : unreadCount }}</span>
        </button>

        <!-- Notifications panel -->
        <NotificationsPanel v-if="notifOpen" @close="notifOpen = false" />
      </div>

      <!-- Dark mode -->
      <button
        @click="toggleDark()"
        class="p-2 rounded-lg text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
        :title="isDark ? 'Modo claro' : 'Modo escuro'"
      >
        <SunIcon v-if="isDark" class="w-5 h-5" />
        <MoonIcon v-else class="w-5 h-5" />
      </button>

      <!-- User menu -->
      <UserMenu />
    </div>
  </header>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useDark, useToggle } from '@vueuse/core'
import {
  Bars3Icon, ChevronRightIcon, MagnifyingGlassIcon,
  BellIcon, SunIcon, MoonIcon,
} from '@heroicons/vue/24/outline'
import NotificationsPanel from '@/components/notifications/NotificationsPanel.vue'
import UserMenu from '@/components/layout/UserMenu.vue'
import http from '@/api/http'

defineProps<{ sidebarCollapsed: boolean }>()
defineEmits(['toggle-sidebar'])

const route      = useRoute()
const router     = useRouter()
const isDark     = useDark()
const toggleDark = useToggle(isDark)
const notifOpen  = ref(false)
const searchQuery= ref('')
const unreadCount= ref(0)

const currentTitle = computed(() => route.meta?.title as string ?? '')

async function fetchUnreadCount() {
  try {
    const { data } = await http.get('/notifications?per_page=1')
    unreadCount.value = data.unread_count
  } catch {}
}

function handleSearch() {
  if (searchQuery.value.trim()) {
    router.push({ name: 'employees', query: { search: searchQuery.value } })
    searchQuery.value = ''
  }
}

fetchUnreadCount()
</script>
