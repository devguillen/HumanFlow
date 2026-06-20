<script setup lang="ts">
defineProps<{ regime: string }>()

const map: Record<string, { label: string; cls: string }> = {
  on_site:  { label: 'Presencial', cls: 'bg-gray-100 text-gray-600' },
  remote:   { label: 'Remoto',     cls: 'bg-indigo-100 text-indigo-700' },
  hybrid:   { label: 'Híbrido',    cls: 'bg-teal-100 text-teal-700' },
}
</script>

<template>
  <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium" :class="map[regime]?.cls ?? 'bg-gray-100 text-gray-600'">
    {{ map[regime]?.label ?? regime }}
  </span>
</template>
