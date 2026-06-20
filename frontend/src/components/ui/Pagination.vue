<template>
  <div class="flex items-center justify-between">
    <p class="text-sm text-gray-500 dark:text-gray-400">
      Mostrando <span class="font-medium">{{ meta.from }}</span>–<span class="font-medium">{{ meta.to }}</span>
      de <span class="font-medium">{{ meta.total }}</span> registros
    </p>
    <div class="flex items-center gap-1">
      <button
        @click="$emit('page-change', meta.current_page - 1)"
        :disabled="meta.current_page === 1"
        class="p-2 rounded-lg text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 disabled:opacity-30 disabled:cursor-not-allowed transition-colors"
      >
        <ChevronLeftIcon class="w-4 h-4" />
      </button>

      <template v-for="page in visiblePages" :key="page">
        <span v-if="page === '...'" class="px-2 text-gray-400">...</span>
        <button
          v-else
          @click="$emit('page-change', page)"
          :class="[
            'w-8 h-8 rounded-lg text-sm transition-colors',
            page === meta.current_page
              ? 'bg-primary-600 text-white'
              : 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800'
          ]"
        >{{ page }}</button>
      </template>

      <button
        @click="$emit('page-change', meta.current_page + 1)"
        :disabled="meta.current_page === meta.last_page"
        class="p-2 rounded-lg text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 disabled:opacity-30 disabled:cursor-not-allowed transition-colors"
      >
        <ChevronRightIcon class="w-4 h-4" />
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { ChevronLeftIcon, ChevronRightIcon } from '@heroicons/vue/24/outline'

const props = defineProps<{
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
    from: number
    to: number
  }
}>()

defineEmits<{ (e: 'page-change', page: number): void }>()

const visiblePages = computed(() => {
  const { current_page: current, last_page: last } = props.meta
  const pages: (number | string)[] = []
  if (last <= 7) {
    for (let i = 1; i <= last; i++) pages.push(i)
  } else {
    pages.push(1)
    if (current > 3) pages.push('...')
    const start = Math.max(2, current - 1)
    const end   = Math.min(last - 1, current + 1)
    for (let i = start; i <= end; i++) pages.push(i)
    if (current < last - 2) pages.push('...')
    pages.push(last)
  }
  return pages
})
</script>
