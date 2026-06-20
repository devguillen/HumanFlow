<script setup lang="ts">
import { ref, onMounted } from 'vue'
import http from '@/api/http'

interface Notification {
  id: string
  type: string
  data: { title?: string; message?: string; body?: string }
  read_at: string | null
  created_at: string
}

const notifications = ref<Notification[]>([])
const loading = ref(false)
const unreadCount = ref(0)

async function fetchNotifications() {
  loading.value = true
  try {
    const { data } = await http.get('/notifications')
    notifications.value = data.data ?? data
    unreadCount.value = notifications.value.filter(n => !n.read_at).length
  } finally {
    loading.value = false
  }
}

async function markAllRead() {
  await http.post('/notifications/mark-all-read')
  notifications.value = notifications.value.map(n => ({ ...n, read_at: new Date().toISOString() }))
  unreadCount.value = 0
}

function timeAgo(date: string) {
  const diff = Math.floor((Date.now() - new Date(date).getTime()) / 1000)
  if (diff < 60) return `${diff}s`
  if (diff < 3600) return `${Math.floor(diff/60)}min`
  if (diff < 86400) return `${Math.floor(diff/3600)}h`
  return `${Math.floor(diff/86400)}d`
}

onMounted(fetchNotifications)
defineExpose({ unreadCount })
</script>

<template>
  <div class="w-80 bg-white rounded-xl shadow-xl border border-gray-200 overflow-hidden">
    <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
      <h3 class="font-semibold text-gray-900">Notificações</h3>
      <button v-if="unreadCount > 0" @click="markAllRead" class="text-xs text-indigo-600 hover:underline">Marcar todas como lidas</button>
    </div>
    <div class="max-h-96 overflow-y-auto">
      <div v-if="loading" class="text-center py-6 text-gray-400 text-sm">Carregando...</div>
      <div v-else-if="!notifications.length" class="text-center py-6 text-gray-400 text-sm">Nenhuma notificação.</div>
      <div
        v-for="n in notifications" :key="n.id"
        class="px-4 py-3 border-b border-gray-50 hover:bg-gray-50 transition-colors cursor-pointer"
        :class="!n.read_at ? 'bg-indigo-50/40' : ''"
      >
        <div class="flex items-start gap-3">
          <div class="w-2 h-2 rounded-full mt-2 flex-shrink-0" :class="!n.read_at ? 'bg-indigo-500' : 'bg-gray-200'"></div>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-gray-900">{{ n.data.title ?? 'Notificação' }}</p>
            <p class="text-xs text-gray-500 mt-0.5">{{ n.data.message ?? n.data.body }}</p>
            <p class="text-xs text-gray-400 mt-1">{{ timeAgo(n.created_at) }}</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
