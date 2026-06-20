<script setup lang="ts">
defineProps<{ level: string; label?: string }>()

const colors: Record<string, string> = {
  junior: 'bg-gray-100 text-gray-600',
  pleno: 'bg-blue-100 text-blue-700',
  senior: 'bg-green-100 text-green-700',
  lead: 'bg-yellow-100 text-yellow-700',
  manager: 'bg-orange-100 text-orange-700',
  director: 'bg-red-100 text-red-700',
  c_level: 'bg-purple-100 text-purple-700',
}
</script>

<template>
  <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium" :class="colors[level] ?? 'bg-gray-100 text-gray-600'">
    {{ label ?? level }}
  </span>
</template>
