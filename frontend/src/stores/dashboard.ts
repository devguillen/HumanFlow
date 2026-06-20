import { defineStore } from 'pinia'
import { ref } from 'vue'
import http from '@/api/http'
import type { DashboardKpis } from '@/types'

export const useDashboardStore = defineStore('dashboard', () => {
  const kpis            = ref<DashboardKpis | null>(null)
  const pendingActions  = ref<Record<string, number>>({})
  const vacationCalendar= ref<unknown[]>([])
  const headcountByDept = ref<unknown[]>([])
  const growthChart     = ref<unknown[]>([])
  const alerts          = ref<Array<{ type: string; message: string }>>([])
  const loading         = ref(false)

  async function fetchDashboard() {
    loading.value = true
    try {
      const { data } = await http.get('/dashboard')
      kpis.value            = data.kpis
      pendingActions.value  = data.pending_actions
      vacationCalendar.value= data.vacation_calendar
      headcountByDept.value = data.headcount_by_dept
      growthChart.value     = data.growth_chart
      alerts.value          = data.alerts
    } finally {
      loading.value = false
    }
  }

  return {
    kpis, pendingActions, vacationCalendar, headcountByDept, growthChart, alerts, loading,
    fetchDashboard,
  }
})
