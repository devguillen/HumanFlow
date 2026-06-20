<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import http from '@/api/http'

const today = new Date()
const year = ref(today.getFullYear())
const month = ref(today.getMonth() + 1)
const calendarData = ref<Record<string, string[]>>({})
const loading = ref(false)

const monthName = computed(() => {
  return new Date(year.value, month.value - 1).toLocaleString('pt-BR', { month: 'long', year: 'numeric' })
})

const daysInMonth = computed(() => new Date(year.value, month.value, 0).getDate())
const firstDayOfWeek = computed(() => new Date(year.value, month.value - 1, 1).getDay())
const days = computed(() => Array.from({ length: daysInMonth.value }, (_, i) => i + 1))
const emptyDays = computed(() => Array.from({ length: firstDayOfWeek.value }))

async function fetchCalendar() {
  loading.value = true
  try {
    const { data } = await http.get('/vacations/calendar', { params: { year: year.value, month: month.value } })
    calendarData.value = data.calendar ?? {}
  } finally {
    loading.value = false
  }
}

function key(day: number) {
  return `${year.value}-${String(month.value).padStart(2, '0')}-${String(day).padStart(2, '0')}`
}

function prev() { if (month.value === 1) { month.value = 12; year.value-- } else { month.value-- }; fetchCalendar() }
function next() { if (month.value === 12) { month.value = 1; year.value++ } else { month.value++ }; fetchCalendar() }

onMounted(fetchCalendar)
</script>

<template>
  <div class="p-6 space-y-6">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">Calendário de Férias</h1>
      <RouterLink to="/vacations" class="btn btn-ghost">← Lista</RouterLink>
    </div>

    <div class="card">
      <div class="card-header flex items-center justify-between">
        <button @click="prev" class="btn btn-ghost text-sm">← Anterior</button>
        <h2 class="font-semibold capitalize text-gray-900">{{ monthName }}</h2>
        <button @click="next" class="btn btn-ghost text-sm">Próximo →</button>
      </div>
      <div class="card-body">
        <div class="grid grid-cols-7 gap-1 mb-2">
          <div v-for="d in ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb']" :key="d" class="text-center text-xs font-semibold text-gray-500 py-1">{{ d }}</div>
        </div>
        <div class="grid grid-cols-7 gap-1">
          <div v-for="_ in emptyDays" :key="`e${_}`" class="h-20"></div>
          <div
            v-for="day in days" :key="day"
            class="h-20 border border-gray-100 rounded-lg p-1 overflow-hidden"
            :class="key(day) === `${today.getFullYear()}-${String(today.getMonth()+1).padStart(2,'0')}-${String(today.getDate()).padStart(2,'0')}` ? 'bg-indigo-50 border-indigo-300' : 'bg-white'"
          >
            <p class="text-xs font-semibold text-gray-700 mb-1">{{ day }}</p>
            <div class="space-y-0.5">
              <div
                v-for="(name, i) in (calendarData[key(day)] ?? []).slice(0, 2)"
                :key="i"
                class="text-xs bg-indigo-100 text-indigo-700 rounded px-1 truncate"
              >{{ name }}</div>
              <div v-if="(calendarData[key(day)] ?? []).length > 2" class="text-xs text-gray-400">+{{ calendarData[key(day)].length - 2 }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
