<template>
  <span :class="['badge', colorClass]">{{ label }}</span>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{ status: string }>()

const map: Record<string, { label: string; color: string }> = {
  active:      { label: 'Ativo',        color: 'badge-success' },
  inactive:    { label: 'Inativo',      color: 'badge-neutral' },
  on_vacation: { label: 'Férias',       color: 'badge-info' },
  on_leave:    { label: 'Afastado',     color: 'badge-warning' },
  terminated:  { label: 'Desligado',    color: 'badge-danger' },
}

const label     = computed(() => map[props.status]?.label ?? props.status)
const colorClass= computed(() => map[props.status]?.color ?? 'badge-neutral')
</script>
