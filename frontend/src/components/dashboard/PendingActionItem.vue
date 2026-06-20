<script setup lang="ts">
defineProps<{
  title: string
  subtitle?: string
  type: 'vacation' | 'evaluation' | 'document' | 'generic'
  link?: string
  date?: string
}>()

const icons: Record<string, string> = {
  vacation: '🏖️',
  evaluation: '⭐',
  document: '📄',
  generic: '📌',
}
</script>

<template>
  <component :is="link ? 'RouterLink' : 'div'" :to="link" class="flex items-center gap-3 p-3 rounded-lg hover:bg-gray-50 transition-colors group">
    <span class="text-xl">{{ icons[type] }}</span>
    <div class="flex-1 min-w-0">
      <p class="text-sm font-medium text-gray-900 truncate">{{ title }}</p>
      <p v-if="subtitle" class="text-xs text-gray-400 truncate">{{ subtitle }}</p>
    </div>
    <span v-if="date" class="text-xs text-gray-400 flex-shrink-0">{{ date }}</span>
  </component>
</template>
