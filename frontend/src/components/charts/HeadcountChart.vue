<template>
  <div class="space-y-2">
    <div
      v-for="item in sortedData"
      :key="item.department_id"
      class="flex items-center gap-3"
    >
      <p class="text-xs text-gray-600 dark:text-gray-400 w-32 truncate flex-shrink-0">
        {{ item.department?.name ?? 'N/A' }}
      </p>
      <div class="flex-1 h-2 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
        <div
          class="h-full bg-primary-500 rounded-full transition-all duration-500"
          :style="{ width: `${percentage(item.total)}%` }"
        />
      </div>
      <span class="text-xs font-semibold text-gray-700 dark:text-gray-300 w-8 text-right">
        {{ item.total }}
      </span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{
  data: Array<{ department_id: number; total: number; department?: { id: number; name: string } }>
}>()

const max = computed(() => Math.max(...props.data.map(d => d.total)))
const sortedData = computed(() => [...props.data].sort((a, b) => b.total - a.total).slice(0, 8))
const percentage = (total: number) => max.value ? (total / max.value) * 100 : 0
</script>
