<template>
  <div class="text-center py-16 px-6">
    <component :is="iconComponent" class="w-12 h-12 mx-auto text-gray-300 dark:text-gray-700 mb-4" />
    <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ title }}</h3>
    <p class="text-sm text-gray-500 mt-1">{{ description }}</p>
    <slot />
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import * as HeroIcons from '@heroicons/vue/24/outline'

const props = defineProps<{
  title: string
  description?: string
  icon?: string
}>()

const iconComponent = computed(() =>
  props.icon ? (HeroIcons as Record<string, unknown>)[props.icon] : HeroIcons.InboxIcon
)
</script>
