<template>
  <div :class="['rounded-full flex-shrink-0 overflow-hidden', sizeClass]">
    <img
      v-if="employee.photo_url"
      :src="employee.photo_url"
      :alt="employee.display_name"
      class="w-full h-full object-cover"
    />
    <div
      v-else
      class="w-full h-full bg-primary-600 flex items-center justify-center"
    >
      <span :class="['text-white font-semibold', textClass]">
        {{ initials }}
      </span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { Employee, EmployeeSummary } from '@/types'

const props = defineProps<{
  employee: Pick<Employee, 'display_name' | 'photo_url'> | EmployeeSummary
  size?: 'xs' | 'sm' | 'md' | 'lg' | 'xl'
}>()

const sizeClass = computed(() => ({
  xs: 'w-6 h-6',
  sm: 'w-9 h-9',
  md: 'w-10 h-10',
  lg: 'w-14 h-14',
  xl: 'w-20 h-20',
}[props.size ?? 'md']))

const textClass = computed(() => ({
  xs: 'text-xs',
  sm: 'text-sm',
  md: 'text-sm',
  lg: 'text-lg',
  xl: 'text-2xl',
}[props.size ?? 'md']))

const initials = computed(() => {
  const name = (props.employee as Employee).display_name || (props.employee as EmployeeSummary).display_name
  return name
    ?.split(' ')
    .slice(0, 2)
    .map((n: string) => n[0])
    .join('')
    .toUpperCase()
})
</script>
