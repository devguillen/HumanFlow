<template>
  <div
    :class="['stat-card group', clickable && 'cursor-pointer hover:shadow-md transition-shadow']"
    @click="clickable && $emit('click')"
  >
    <div>
      <p class="stat-label">{{ title }}</p>
      <p class="stat-value mt-1">{{ value }}</p>
      <div v-if="trend" class="flex items-center gap-1 mt-1.5">
        <ArrowUpIcon v-if="trend === 'up'" class="w-3 h-3 text-green-500" />
        <ArrowDownIcon v-if="trend === 'down'" class="w-3 h-3 text-red-500" />
        <span :class="['text-xs', trend === 'up' ? 'text-green-600' : 'text-red-600']">
          vs. mês anterior
        </span>
      </div>
    </div>
    <div :class="['w-12 h-12 rounded-xl flex items-center justify-center', colorClasses]">
      <component :is="iconComponent" class="w-6 h-6" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { ArrowUpIcon, ArrowDownIcon } from '@heroicons/vue/24/outline'
import * as HeroIcons from '@heroicons/vue/24/outline'

const props = defineProps<{
  title: string
  value: string | number
  icon: string
  color?: string
  trend?: 'up' | 'down'
  clickable?: boolean
}>()

defineEmits(['click'])

const iconComponent = computed(() => (HeroIcons as Record<string, unknown>)[props.icon])

const colorClasses = computed(() => ({
  blue:   'bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400',
  green:  'bg-green-100 text-green-600 dark:bg-green-900/30 dark:text-green-400',
  red:    'bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400',
  yellow: 'bg-yellow-100 text-yellow-600 dark:bg-yellow-900/30 dark:text-yellow-400',
  orange: 'bg-orange-100 text-orange-600 dark:bg-orange-900/30 dark:text-orange-400',
  purple: 'bg-purple-100 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400',
}[props.color ?? 'blue']))
</script>
