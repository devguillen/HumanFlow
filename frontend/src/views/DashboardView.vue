<template>
  <div class="space-y-6">
    <!-- Page header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Dashboard</h1>
        <p class="text-sm text-gray-500 mt-0.5">{{ greeting }}, {{ auth.user?.name?.split(' ')[0] }}</p>
      </div>
      <div class="flex items-center gap-2 text-sm text-gray-500">
        <CalendarIcon class="w-4 h-4" />
        {{ formatDate(new Date()) }}
      </div>
    </div>

    <!-- KPI Cards -->
    <div v-if="dashboard.loading" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <div v-for="i in 7" :key="i" class="card p-6 animate-pulse">
        <div class="h-4 bg-gray-200 dark:bg-gray-800 rounded w-3/4 mb-3" />
        <div class="h-8 bg-gray-200 dark:bg-gray-800 rounded w-1/2" />
      </div>
    </div>
    <div v-else class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <KpiCard
        title="Funcionários Ativos"
        :value="kpis?.total_employees ?? 0"
        icon="UsersIcon"
        color="blue"
      />
      <KpiCard
        title="Admissões no Mês"
        :value="kpis?.hired_this_month ?? 0"
        icon="UserPlusIcon"
        color="green"
        trend="up"
      />
      <KpiCard
        title="Desligamentos"
        :value="kpis?.terminated_this_month ?? 0"
        icon="UserMinusIcon"
        color="red"
      />
      <KpiCard
        title="Turnover Mensal"
        :value="`${kpis?.turnover_rate ?? 0}%`"
        icon="ArrowPathIcon"
        color="yellow"
      />
      <KpiCard
        title="Férias Pendentes"
        :value="kpis?.pending_vacations ?? 0"
        icon="SunIcon"
        color="orange"
        :clickable="true"
        @click="$router.push('/vacations?status=pending')"
      />
      <KpiCard
        title="Avaliações Pendentes"
        :value="kpis?.pending_evaluations ?? 0"
        icon="StarIcon"
        color="purple"
        :clickable="true"
        @click="$router.push('/evaluations?status=pending')"
      />
      <KpiCard
        title="Docs. Vencendo"
        :value="kpis?.expiring_documents ?? 0"
        icon="DocumentTextIcon"
        color="red"
        :clickable="true"
        @click="$router.push('/documents')"
      />
    </div>

    <!-- Charts + Actions row -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Growth chart -->
      <div class="card lg:col-span-2">
        <div class="card-header">
          <h3 class="font-semibold text-gray-900 dark:text-gray-100">Headcount nos Últimos 12 Meses</h3>
        </div>
        <div class="card-body h-64">
          <GrowthChart v-if="dashboard.growthChart.length" :data="dashboard.growthChart" />
          <div v-else class="h-full flex items-center justify-center text-gray-400">
            <p class="text-sm">Sem dados disponíveis</p>
          </div>
        </div>
      </div>

      <!-- Pending actions -->
      <div class="card">
        <div class="card-header">
          <h3 class="font-semibold text-gray-900 dark:text-gray-100">Ações Pendentes</h3>
        </div>
        <div class="card-body space-y-3">
          <PendingActionItem
            v-if="(pendingActions?.vacations_to_approve ?? 0) > 0"
            :count="pendingActions.vacations_to_approve"
            label="Férias para aprovar"
            icon="SunIcon"
            to="/vacations?status=pending"
            color="orange"
          />
          <PendingActionItem
            v-if="(pendingActions?.evaluations_pending ?? 0) > 0"
            :count="pendingActions.evaluations_pending"
            label="Avaliações pendentes"
            icon="StarIcon"
            to="/evaluations?mine=true"
            color="purple"
          />
          <PendingActionItem
            v-if="(pendingActions?.documents_to_sign ?? 0) > 0"
            :count="pendingActions.documents_to_sign"
            label="Documentos p/ assinar"
            icon="DocumentTextIcon"
            to="/documents?status=pending_signature"
            color="blue"
          />
          <div
            v-if="!hasPendingActions"
            class="text-center py-8 text-gray-400"
          >
            <CheckCircleIcon class="w-10 h-10 mx-auto mb-2 text-green-400" />
            <p class="text-sm">Tudo em dia!</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Alerts + Upcoming vacations -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Headcount by dept -->
      <div class="card">
        <div class="card-header">
          <h3 class="font-semibold text-gray-900 dark:text-gray-100">Headcount por Departamento</h3>
        </div>
        <div class="card-body">
          <HeadcountChart
            v-if="dashboard.headcountByDept.length"
            :data="dashboard.headcountByDept"
          />
        </div>
      </div>

      <!-- Upcoming vacations -->
      <div class="card">
        <div class="card-header">
          <h3 class="font-semibold text-gray-900 dark:text-gray-100">Próximas Férias (30 dias)</h3>
          <router-link to="/vacations/calendar" class="text-xs text-primary-600 hover:underline">
            Ver calendário
          </router-link>
        </div>
        <div class="divide-y divide-gray-100 dark:divide-gray-800">
          <div
            v-for="v in dashboard.vacationCalendar.slice(0, 5)"
            :key="(v as {employee: string}).employee"
            class="px-6 py-3 flex items-center justify-between"
          >
            <div>
              <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ (v as any).employee }}</p>
              <p class="text-xs text-gray-500">{{ (v as any).department }}</p>
            </div>
            <div class="text-right">
              <p class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ (v as any).start_date }}</p>
              <p class="text-xs text-gray-400">{{ (v as any).days }} dias</p>
            </div>
          </div>
          <div
            v-if="!dashboard.vacationCalendar.length"
            class="px-6 py-8 text-center text-gray-400 text-sm"
          >
            Nenhuma férias programada
          </div>
        </div>
      </div>
    </div>

    <!-- Alerts -->
    <div v-if="dashboard.alerts.length" class="space-y-2">
      <AlertBanner
        v-for="(alert, i) in dashboard.alerts"
        :key="i"
        :type="alert.type"
        :message="alert.message"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { CalendarIcon, CheckCircleIcon } from '@heroicons/vue/24/outline'
import { useDashboardStore } from '@/stores/dashboard'
import { useAuthStore } from '@/stores/auth'
import { format } from 'date-fns'
import { ptBR } from 'date-fns/locale'
import KpiCard from '@/components/dashboard/KpiCard.vue'
import GrowthChart from '@/components/charts/GrowthChart.vue'
import HeadcountChart from '@/components/charts/HeadcountChart.vue'
import PendingActionItem from '@/components/dashboard/PendingActionItem.vue'
import AlertBanner from '@/components/ui/AlertBanner.vue'

const dashboard = useDashboardStore()
const auth      = useAuthStore()

const kpis           = computed(() => dashboard.kpis)
const pendingActions = computed(() => dashboard.pendingActions)
const hasPendingActions = computed(() =>
  Object.values(pendingActions.value).some((v) => (v as number) > 0)
)

const greeting = computed(() => {
  const h = new Date().getHours()
  if (h < 12) return 'Bom dia'
  if (h < 18) return 'Boa tarde'
  return 'Boa noite'
})

function formatDate(d: Date) {
  return format(d, "EEEE, dd 'de' MMMM 'de' yyyy", { locale: ptBR })
}

onMounted(() => dashboard.fetchDashboard())
</script>
