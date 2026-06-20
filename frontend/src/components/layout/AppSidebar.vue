<template>
  <aside
    :class="[
      'flex flex-col bg-white dark:bg-gray-900 border-r border-gray-200 dark:border-gray-800',
      'transition-all duration-300 z-30',
      collapsed
        ? 'w-0 overflow-hidden lg:w-16'
        : 'fixed inset-y-0 left-0 w-64 lg:relative lg:w-64'
    ]"
  >
    <!-- Logo -->
    <div class="flex items-center gap-3 px-4 h-16 border-b border-gray-200 dark:border-gray-800">
      <div class="w-8 h-8 bg-primary-600 rounded-lg flex items-center justify-center flex-shrink-0">
        <span class="text-white font-bold text-sm">HF</span>
      </div>
      <span v-if="!collapsed" class="font-semibold text-gray-900 dark:text-gray-100 text-sm">
        HumanFlow
      </span>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
      <template v-for="group in navGroups" :key="group.label">
        <p
          v-if="!collapsed && group.label"
          class="px-3 mb-1 mt-4 first:mt-0 text-xs font-semibold text-gray-400 dark:text-gray-600 uppercase tracking-wider"
        >
          {{ group.label }}
        </p>
        <router-link
          v-for="item in visibleItems(group.items)"
          :key="item.to"
          :to="item.to"
          :title="collapsed ? item.label : ''"
          class="sidebar-link"
          active-class="active"
        >
          <component :is="item.icon" class="w-5 h-5 flex-shrink-0" />
          <span v-if="!collapsed" class="truncate">{{ item.label }}</span>
          <span
            v-if="!collapsed && item.badge"
            class="ml-auto badge badge-danger text-xs"
          >{{ item.badge }}</span>
        </router-link>
      </template>
    </nav>

    <!-- User section -->
    <div class="p-3 border-t border-gray-200 dark:border-gray-800">
      <router-link to="/profile" class="sidebar-link">
        <img
          v-if="auth.user?.avatar_url"
          :src="auth.user.avatar_url"
          class="w-7 h-7 rounded-full object-cover flex-shrink-0"
          :alt="auth.user?.name"
        />
        <div
          v-else
          class="w-7 h-7 rounded-full bg-primary-600 flex items-center justify-center flex-shrink-0"
        >
          <span class="text-white text-xs font-medium">
            {{ auth.user?.name?.charAt(0)?.toUpperCase() }}
          </span>
        </div>
        <span v-if="!collapsed" class="truncate text-sm">{{ auth.user?.name }}</span>
      </router-link>
    </div>
  </aside>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import {
  HomeIcon, UsersIcon, BuildingOfficeIcon, BriefcaseIcon,
  SunIcon, StarIcon, DocumentTextIcon, CheckCircleIcon,
  ChartBarIcon, ShieldCheckIcon, Cog6ToothIcon, ClipboardDocumentListIcon,
} from '@heroicons/vue/24/outline'
import { useAuthStore } from '@/stores/auth'
import { useDashboardStore } from '@/stores/dashboard'

defineProps<{ collapsed: boolean }>()
defineEmits(['toggle'])

const auth      = useAuthStore()
const dashboard = useDashboardStore()

const navGroups = computed(() => [
  {
    label: '',
    items: [
      { to: '/dashboard', label: 'Dashboard', icon: HomeIcon },
    ],
  },
  {
    label: 'Gestão de Pessoas',
    items: [
      { to: '/employees',         label: 'Funcionários',   icon: UsersIcon,              permission: 'employees.view' },
      { to: '/employees/org-chart',label: 'Organograma',   icon: BuildingOfficeIcon,     permission: 'employees.view' },
      { to: '/departments',       label: 'Departamentos',  icon: BuildingOfficeIcon,     permission: 'departments.view' },
      { to: '/positions',         label: 'Cargos',         icon: BriefcaseIcon,          permission: 'positions.view' },
    ],
  },
  {
    label: 'Operações',
    items: [
      { to: '/vacations',         label: 'Férias',         icon: SunIcon,                permission: 'vacations.view',
        badge: dashboard.pendingActions?.vacations_to_approve || null },
      { to: '/vacations/calendar',label: 'Calendário',     icon: ClipboardDocumentListIcon },
      { to: '/evaluations',       label: 'Avaliações',     icon: StarIcon,               permission: 'evaluations.view',
        badge: dashboard.pendingActions?.evaluations_pending || null },
      { to: '/documents',         label: 'Documentos',     icon: DocumentTextIcon,       permission: 'documents.view' },
    ],
  },
  {
    label: 'Relatórios & Admin',
    items: [
      { to: '/reports',           label: 'Relatórios',     icon: ChartBarIcon,           permission: 'reports.view' },
      { to: '/audit',             label: 'Auditoria',      icon: ShieldCheckIcon,        permission: 'audit.view' },
      { to: '/settings',          label: 'Configurações',  icon: Cog6ToothIcon },
    ],
  },
])

function visibleItems(items: typeof navGroups.value[0]['items']) {
  return items.filter(item => {
    if (!('permission' in item) || !item.permission) return true
    return auth.hasPermission(item.permission as string)
  })
}
</script>
